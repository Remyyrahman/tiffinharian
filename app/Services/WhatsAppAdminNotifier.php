<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsAppAdminNotifier
{
    public function isConfigured(): bool
    {
        return (bool) (
            config('services.whatsapp.token')
            && config('services.whatsapp.phone_number_id')
            && preg_replace('/\D+/', '', (string) config('services.whatsapp.admin_number'))
        );
    }

    public function sendOrderNotification(Order $order): bool
    {
        $token = config('services.whatsapp.token');
        $phoneNumberId = config('services.whatsapp.phone_number_id');
        $adminNumber = preg_replace('/\D+/', '', (string) config('services.whatsapp.admin_number'));

        if (! $this->isConfigured()) {
            return false;
        }

        $order->loadMissing('package');

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(10)
                ->post($this->endpoint($phoneNumberId), $this->payload($order, $adminNumber));

            if ($response->successful()) {
                return true;
            }

            Log::warning('WhatsApp admin notification failed.', [
                'order_number' => $order->order_number,
                'status' => $response->status(),
                'response' => $response->body(),
            ]);
        } catch (Throwable $exception) {
            Log::warning('WhatsApp admin notification could not be sent.', [
                'order_number' => $order->order_number,
                'error' => $exception->getMessage(),
            ]);
        }

        return false;
    }

    private function endpoint(string $phoneNumberId): string
    {
        return 'https://graph.facebook.com/'.config('services.whatsapp.api_version').'/'.$phoneNumberId.'/messages';
    }

    private function payload(Order $order, string $adminNumber): array
    {
        if ($template = config('services.whatsapp.template')) {
            return [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => $adminNumber,
                'type' => 'template',
                'template' => [
                    'name' => $template,
                    'language' => ['code' => config('services.whatsapp.template_language', 'en')],
                    'components' => [[
                        'type' => 'body',
                        'parameters' => [
                            ['type' => 'text', 'text' => $order->order_number],
                            ['type' => 'text', 'text' => $order->customer_name],
                            ['type' => 'text', 'text' => $order->package?->name ?? '-'],
                            ['type' => 'text', 'text' => 'RM'.number_format($order->total_cents / 100, 2)],
                        ],
                    ]],
                ],
            ];
        }

        return [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $adminNumber,
            'type' => 'text',
            'text' => [
                'preview_url' => true,
                'body' => $this->message($order),
            ],
        ];
    }

    private function message(Order $order): string
    {
        $location = $order->address;
        if ($order->latitude && $order->longitude) {
            $location .= ' https://www.google.com/maps?q='.$order->latitude.','.$order->longitude;
        }

        return implode("\n", [
            'Order Tiffin Harian baharu: '.$order->order_number,
            'Nama: '.$order->customer_name,
            'Telefon: '.$order->phone,
            'Pakej: '.($order->package?->name ?? '-'),
            'Masa: '.ucfirst($order->meal_shift),
            'Mula: '.$order->start_date->format('d M Y'),
            'Lokasi: '.$location,
            'Jumlah: RM'.number_format($order->total_cents / 100, 2),
        ]);
    }
}
