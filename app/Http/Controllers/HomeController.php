<?php

namespace App\Http\Controllers;

use App\Jobs\SendWebPushOrderNotification;
use App\Jobs\SendWhatsAppAdminNotification;
use App\Models\DeliveryZone;
use App\Models\MenuDay;
use App\Models\Order;
use App\Models\Package;
use App\Models\TiffinContainer;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('home', [
            'packages' => Package::where('is_active', true)->orderBy('sort_order')->get(),
            'zones' => DeliveryZone::where('is_active', true)->orderBy('fee_cents')->get(),
            'menuDays' => MenuDay::whereDate('service_date', '>=', now()->toDateString())->orderBy('service_date')->limit(10)->get(),
            'packageCount' => Package::where('is_active', true)->count(),
            'containerCount' => TiffinContainer::count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'package_id' => ['required', 'exists:packages,id'],
            'delivery_zone_id' => ['required', 'exists:delivery_zones,id'],
            'meal_shift' => ['required', 'in:lunch,dinner'],
            'start_date' => [
                'required',
                'date',
                'after_or_equal:today',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $date = Carbon::parse($value);

                    if ($date->isWeekend()) {
                        $fail('Tarikh mula mestilah hari bekerja, Isnin hingga Jumaat.');
                    }

                    if (MenuDay::whereDate('service_date', $date)->where('is_closed', true)->exists()) {
                        $fail('Tiffin Harian tutup pada tarikh mula ini.');
                    }
                },
            ],
            'address' => ['required', 'string', 'max:1000'],
            'google_maps_url' => ['nullable', 'url', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $package = Package::findOrFail($data['package_id']);
        $zone = DeliveryZone::findOrFail($data['delivery_zone_id']);
        $startDate = Carbon::parse($data['start_date']);
        $endDate = Order::serviceEndDate($startDate);

        $subtotal = $package->price_cents;
        $deliveryFee = $zone->fee_cents * 5;

        do {
            $orderNumber = 'TH-'.$startDate->format('ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
        } while (Order::where('order_number', $orderNumber)->exists());

        $order = Order::create([
            'order_number' => $orderNumber,
            'package_id' => $package->id,
            'delivery_zone_id' => $zone->id,
            'customer_name' => $data['customer_name'],
            'phone' => $data['phone'],
            'address' => $data['address'],
            'google_maps_url' => $data['google_maps_url'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'meal_shift' => $data['meal_shift'],
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'subtotal_cents' => $subtotal,
            'delivery_fee_cents' => $deliveryFee,
            'total_cents' => $subtotal + $deliveryFee,
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'notes' => $data['notes'] ?? null,
        ]);

        try {
            SendWhatsAppAdminNotification::dispatch($order);
        } catch (Throwable $exception) {
            Log::warning('WhatsApp admin notification could not be dispatched.', [
                'order_number' => $order->order_number,
                'error' => $exception->getMessage(),
            ]);
        }

        try {
            SendWebPushOrderNotification::dispatch($order);
        } catch (Throwable $exception) {
            Log::warning('Web push order notification could not be dispatched.', [
                'order_number' => $order->order_number,
                'error' => $exception->getMessage(),
            ]);
        }

        $locationLine = 'Lokasi: '.$order->address;
        if ($order->latitude && $order->longitude) {
            $locationLine .= ' (https://www.google.com/maps?q='.$order->latitude.','.$order->longitude.')';
        }

        $message = implode("\n", [
            'Hai Jaja, saya nak confirm order Tiffin Harian.',
            'No order: '.$order->order_number,
            'Nama: '.$order->customer_name,
            'Pakej: '.$package->name,
            'Masa: '.ucfirst($order->meal_shift),
            'Mula: '.$order->start_date->format('d M Y'),
            $locationLine,
            'Jumlah anggaran: RM'.number_format($order->total_cents / 100, 2),
        ]);

        return redirect()->away('https://wa.me/60107126726?text='.rawurlencode($message));
    }
}
