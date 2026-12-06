<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\WebPushNotifier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use RuntimeException;

class SendWebPushOrderNotification implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(public Order $order) {}

    public function handle(WebPushNotifier $webPushNotifier): void
    {
        if (! $webPushNotifier->isConfigured()) {
            return;
        }

        $result = $webPushNotifier->sendOrderNotification($this->order);

        if ($result['failed'] > 0 && $result['sent'] === 0) {
            throw new RuntimeException('Web push order notification failed.');
        }
    }
}
