<?php

namespace App\Filament\Resources\Invoices\RelationManagers;

use App\Modules\Finance\Models\Payment;
use App\Modules\Finance\Models\PaymentAllocation;
use App\Support\Money;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Încasările înregistrate pe factură (bancă, numerar, card). */
class AllocationsRelationManager extends RelationManager
{
    protected static string $relationship = 'allocations';

    protected static ?string $title = 'Încasări';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->status === 'issued' && $ownerRecord->document_type === 'invoice';
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('payment'))
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('Nicio încasare înregistrată')
            ->emptyStateDescription('Folosiți butonul „Încasează” de sus după ce banii au intrat în cont.')
            ->columns([
                TextColumn::make('payment.succeeded_at')->label('Data încasării')->date('d.m.Y', config('aw.timezone')),
                TextColumn::make('payment.method')->label('Metoda')->formatStateUsing(fn ($state) => Payment::METHODS[$state] ?? $state),
                TextColumn::make('amount_minor')->label('Suma')->formatStateUsing(fn ($state) => Money::format((int) $state))->alignEnd(),
                TextColumn::make('payment.note')->label('Referință')->placeholder('—')->wrap(),
                TextColumn::make('created_at')->label('Înregistrată')->dateTime('d.m.Y H:i', config('aw.timezone'))->description(fn (PaymentAllocation $record) => $record->payment?->recorder?->name),
            ]);
    }
}
