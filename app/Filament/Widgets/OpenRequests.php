<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Bookings\BookingResource;
use App\Modules\Booking\Models\Booking;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Cererile de rezervare încă netratate, sus pe prima pagină: un clic deschide cererea, cu butonul de confirmare. */
class OpenRequests extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Cereri noi de confirmat';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('bookings.view') && Booking::query()->where('status', 'request')->exists();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Booking::query()->with('package')->where('status', 'request')->latest())
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->columns([
                TextColumn::make('created_at')->label('Primită')->dateTime('d.m H:i', config('aw.timezone')),
                TextColumn::make('contact_name')->label('Client')->weight('bold')->description(fn (Booking $record) => $record->contact_phone),
                TextColumn::make('package.name')->label('Pachet')->formatStateUsing(fn (Booking $record) => $record->package?->getTranslation('name', 'ro')),
                TextColumn::make('starts_at')->label('Data dorită')->dateTime('D d.m.Y, H:i', config('aw.timezone'))->placeholder('—'),
                TextColumn::make('participants')->label('Pers.'),
            ])
            ->recordUrl(fn (Booking $record) => BookingResource::getUrl('view', ['record' => $record]));
    }
}
