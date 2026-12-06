<?php

namespace App\Filament\Pages;

use App\Models\PushSubscription;
use App\Services\WebPushNotifier;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class PushNotifications extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-bell-alert';

    protected static ?string $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Push notifications';

    protected static ?string $title = 'Admin push notifications';

    protected static string $view = 'filament.pages.push-notifications';

    public function sendTestNotification(): void
    {
        $result = app(WebPushNotifier::class)->sendTestNotification(auth()->user());

        if (! $result['configured']) {
            Notification::make()
                ->title('VAPID keys belum diset dalam server.')
                ->danger()
                ->send();

            return;
        }

        if ($result['sent'] > 0) {
            Notification::make()
                ->title('Test push notification dihantar.')
                ->success()
                ->send();

            return;
        }

        Notification::make()
            ->title('Tiada subscription aktif untuk user ini. Enable push notification dahulu.')
            ->warning()
            ->send();
    }

    public function vapidPublicKey(): ?string
    {
        return config('services.webpush.vapid_public_key');
    }

    public function isConfigured(): bool
    {
        return app(WebPushNotifier::class)->isConfigured();
    }

    public function userSubscriptionsCount(): int
    {
        return PushSubscription::where('user_id', auth()->id())->count();
    }
}
