<?php

namespace App\Filament\Resources\VoucherOrders;

use App\Filament\Concerns\ChecksPermissions;
use App\Filament\Resources\Vouchers\VoucherResource;
use App\Modules\Finance\Services\Payments\PaymentService;
use App\Modules\Loyalty\Models\VoucherOrder;
use App\Modules\Loyalty\Services\VoucherOrderService;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Comenzile de vouchere cadou făcute pe site: cine a cumpărat, dacă plata a fost confirmată și codul emis.
 * Dacă confirmarea automată de la Stripe nu a ajuns, plata se verifică de aici sau, după verificarea în Stripe, voucherul se emite manual.
 */
class VoucherOrderResource extends Resource
{
    use ChecksPermissions;

    protected static ?string $model = VoucherOrder::class;

    protected static string $viewPermission = 'vouchers.manage';

    protected static ?string $deletePermission = null;

    protected static string|\UnitEnum|null $navigationGroup = 'Fidelizare';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $modelLabel = 'comandă de voucher';

    protected static ?string $pluralModelLabel = 'Comenzi vouchere online';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    /** Comenzile plătite pentru care voucherul nu a fost încă emis — de rezolvat imediat. */
    public static function getNavigationBadge(): ?string
    {
        $count = VoucherOrder::query()->whereNull('voucher_id')->whereHas('payment', fn (Builder $q) => $q->where('status', 'succeeded'))->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Comenzi plătite fără voucher emis';
    }

    /** Starea pe înțelesul echipei, din comandă și plată. */
    public static function state(VoucherOrder $order): string
    {
        return match (true) {
            (bool) $order->voucher_id => 'Voucher emis',
            $order->payment?->status === 'succeeded' => 'Plătită, voucher neemis',
            $order->payment?->status === 'pending' => 'Așteaptă plata',
            default => 'Neplătită / anulată',
        };
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['payment', 'voucher']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Comandată')->dateTime('d.m.Y H:i', config('aw.timezone'))->sortable(),
                TextColumn::make('state')->label('Stare')->badge()->state(fn (VoucherOrder $record) => self::state($record))
                    ->color(fn (string $state) => match ($state) {
                        'Voucher emis' => 'success', 'Plătită, voucher neemis' => 'danger', 'Așteaptă plata' => 'warning', default => 'gray'
                    }),
                TextColumn::make('product')->label('Voucher')->formatStateUsing(fn (VoucherOrder $record) => app(VoucherOrderService::class)->label($record))
                    ->description(fn (VoucherOrder $record) => Money::format($record->amount_minor)),
                TextColumn::make('voucher.code')->label('Cod')->placeholder('—')->copyable()->weight('bold')
                    ->url(fn (VoucherOrder $record) => $record->voucher_id ? VoucherResource::getUrl('view', ['record' => $record->voucher_id]) : null),
                TextColumn::make('buyer_name')->label('Cumpărător')->searchable()
                    ->description(fn (VoucherOrder $record) => trim($record->buyer_email.' '.$record->buyer_phone)),
                TextColumn::make('recipient_name')->label('Pentru')->placeholder('—')->toggleable(),
                TextColumn::make('message')->label('Mesaj')->placeholder('—')->limit(60)->wrap()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('state')->label('Stare')->options(['issued' => 'Voucher emis', 'paid_missing' => 'Plătită, voucher neemis', 'pending' => 'Așteaptă plata'])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'issued' => $query->whereNotNull('voucher_id'),
                        'paid_missing' => $query->whereNull('voucher_id')->whereHas('payment', fn (Builder $q) => $q->where('status', 'succeeded')),
                        'pending' => $query->whereNull('voucher_id')->whereHas('payment', fn (Builder $q) => $q->where('status', 'pending')),
                        default => $query,
                    }),
            ])
            ->recordActions([
                Action::make('check_payment')->label('Verifică plata la Stripe')->icon('heroicon-o-arrow-path')->color('primary')
                    ->visible(fn (VoucherOrder $record) => ! $record->voucher_id && $record->payment?->provider_reference)
                    ->action(function (VoucherOrder $record) {
                        try {
                            $payment = $record->payment;
                            if ($payment->status === 'succeeded') {
                                app(VoucherOrderService::class)->fulfil($payment);
                                $result = 'succeeded';
                            } else {
                                $result = app(PaymentService::class)->reconcile($payment, 'verificare din panou');
                            }
                        } catch (\Throwable $e) {
                            Notification::make()->danger()->title('Stripe nu a putut fi verificat')->body($e->getMessage())->persistent()->send();

                            return;
                        }
                        $record->refresh();
                        match (true) {
                            (bool) $record->voucher_id => Notification::make()->success()->title('Plata este confirmată. Voucherul '.$record->voucher?->code.' a fost emis și trimis cumpărătorului.')->send(),
                            $result === 'expired' => Notification::make()->warning()->title('Plata nu a fost finalizată: pagina de plată a expirat fără încasare.')->send(),
                            default => Notification::make()->warning()->title('Stripe nu arată încă plata ca încasată.')->send(),
                        };
                    }),
                ActionGroup::make([
                    Action::make('print')->label('Voucherul (de tipărit / trimis)')->icon('heroicon-o-printer')
                        ->visible(fn (VoucherOrder $record) => (bool) $record->voucher_id)
                        ->url(fn (VoucherOrder $record) => route('admin.vouchers.print', $record->voucher_id), shouldOpenInNewTab: true),
                    Action::make('resend')->label('Retrimite e-mailul cumpărătorului')->icon('heroicon-o-envelope')
                        ->visible(fn (VoucherOrder $record) => (bool) $record->voucher_id)
                        ->requiresConfirmation()
                        ->modalDescription(fn (VoucherOrder $record) => 'Voucherul se trimite din nou la '.$record->buyer_email.'.')
                        ->action(function (VoucherOrder $record) {
                            app(VoucherOrderService::class)->resendToBuyer($record);
                            Notification::make()->success()->title('E-mailul a fost trimis din nou.')->send();
                        }),
                    Action::make('issue_manually')->label('Emite voucherul manual')->icon('heroicon-o-gift')->color('danger')
                        ->visible(fn (VoucherOrder $record) => ! $record->voucher_id && auth()->user()?->can('finance.issue'))
                        ->modalDescription('Folosiți doar după ce ați văzut plata încasată în contul Stripe (sau ați primit banii altfel). Plata se marchează încasată, voucherul se emite și se trimite cumpărătorului; motivul rămâne în jurnalul de audit.')
                        ->schema([TextInput::make('reason')->label('Cum ați verificat plata')->placeholder('ex: plată văzută în Stripe, 09.12')->required()->maxLength(200)])
                        ->action(function (VoucherOrder $record, array $data) {
                            try {
                                $order = app(VoucherOrderService::class)->fulfilManually($record->load('payment'), $data['reason'], auth()->id());
                                Notification::make()->success()->title('Voucherul '.$order->voucher?->code.' a fost emis și trimis cumpărătorului.')->send();
                            } catch (\RuntimeException $e) {
                                Notification::make()->danger()->title($e->getMessage())->persistent()->send();
                            }
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVoucherOrders::route('/'),
        ];
    }
}
