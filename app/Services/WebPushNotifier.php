<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

class WebPushNotifier
{
    public function isConfigured(): bool
    {
        return (bool) (
            config('services.webpush.vapid_public_key')
            && config('services.webpush.vapid_private_key')
            && config('services.webpush.subject')
        );
    }

    public function sendOrderNotification(Order $order): array
    {
        return $this->sendPayload([
            'title' => 'Order baharu '.$order->order_number,
            'body' => $order->customer_name.' · RM'.number_format($order->total_cents / 100, 2),
            'url' => '/admin/orders',
            'tag' => 'tiffin-order-'.$order->id,
        ]);
    }

    public function sendTestNotification(User $user): array
    {
        return $this->sendPayload([
            'title' => 'Tiffin Harian push notification',
            'body' => 'Test notification berjaya dihantar ke peranti ini.',
            'url' => '/admin/push-notifications',
            'tag' => 'tiffin-push-test-'.now()->timestamp,
        ], $user);
    }

    private function sendPayload(array $payload, ?User $user = null): array
    {
        if (! $this->isConfigured()) {
            return ['configured' => false, 'sent' => 0, 'failed' => 0];
        }

        $subscriptions = PushSubscription::query()
            ->whereHas('user', fn ($query) => $query->whereIn('email', config('app.admin_emails', [])))
            ->when($user, fn ($query) => $query->where('user_id', $user->id))
            ->get();

        if ($subscriptions->isEmpty()) {
            return ['configured' => true, 'sent' => 0, 'failed' => 0];
        }

        $result = ['configured' => true, 'sent' => 0, 'failed' => 0];

        try {
            $webPush = new WebPush([
                'VAPID' => [
                    'subject' => config('services.webpush.subject'),
                    'publicKey' => config('services.webpush.vapid_public_key'),
                    'privateKey' => config('services.webpush.vapid_private_key'),
                ],
            ], [
                'TTL' => 300,
                'urgency' => 'high',
            ], 10);

            foreach ($subscriptions as $subscription) {
                $webPush->queueNotification(
                    Subscription::create([
                        'endpoint' => $subscription->endpoint,
                        'publicKey' => $subscription->p256dh,
                        'authToken' => $subscription->auth,
                        'contentEncoding' => $subscription->content_encoding,
                    ]),
                    json_encode($payload, JSON_UNESCAPED_SLASHES),
                );
            }

            foreach ($webPush->flush() as $report) {
                $subscription = $subscriptions->firstWhere('endpoint', $report->getEndpoint());

                if ($report->isSuccess()) {
                    $result['sent']++;
                    $subscription?->update(['last_used_at' => now()]);
                    continue;
                }

                $result['failed']++;

                if ($report->isSubscriptionExpired()) {
                    $subscription?->delete();
                }

                Log::warning('Web push notification failed.', [
                    'endpoint_hash' => hash('sha256', $report->getEndpoint()),
                    'reason' => $report->getReason(),
                ]);
            }
        } catch (Throwable $exception) {
            Log::warning('Web push notification could not be sent.', [
                'error' => $exception->getMessage(),
            ]);

            $result['failed'] = max($result['failed'], $subscriptions->count());
        }

        return $result;
    }
}
