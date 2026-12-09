<?php

namespace App\Modules\Notifications\Services;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

/**
 * Alerte în panou (clopoțelul din colțul de sus) pentru echipă: rezervări și cereri noi, vouchere vândute, plăți.
 * Se scriu direct în baza de date, fără coadă, ca să apară și dacă sarcinile programate nu rulează.
 * O alertă eșuată nu oprește niciodată rezervarea sau plata care a declanșat-o.
 */
class StaffAlerts
{
    public function send(string $permission, string $title, ?string $body = null, ?string $url = null, string $icon = 'heroicon-o-bell-alert', string $color = 'info'): void
    {
        try {
            $notification = Notification::make()->title($title)->body($body)->icon($icon)->iconColor($color);
            if ($url) {
                $notification->actions([Action::make('open')->label('Deschide')->url($url)->markAsRead()]);
            }
            $message = $notification->toDatabase();

            foreach ($this->recipients($permission) as $user) {
                $user->notifyNow($message);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** @return iterable<User> */
    private function recipients(string $permission): iterable
    {
        return User::query()->where('is_active', true)->get()->filter(fn (User $user) => $user->can($permission));
    }
}
