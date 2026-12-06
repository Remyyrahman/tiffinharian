<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\WhatsAppAdminNotifier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use RuntimeException;

class SendWhatsAppAdminNotification implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(public Order $order) {}

    public function handle(WhatsAppAdminNotifier $whatsAppAdminNotifier): void
    {
        if (! $whatsAppAdminNotifier->isConfigured()) {
            return;
        }

        if (! $whatsAppAdminNotifier->sendOrderNotification($this->order)) {
            throw new RuntimeException('WhatsApp admin notification failed.');
        }
    }
}
