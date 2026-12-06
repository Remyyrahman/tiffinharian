<?php

namespace Database\Seeders;

use App\Models\DeliveryZone;
use App\Models\MenuDay;
use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Models\TiffinContainer;
use App\Models\TiffinMovement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@tiffinharian.test'],
            ['name' => 'Tiffin Harian Admin', 'password' => bcrypt('password')]
        );

        $packages = [
            ['name' => 'Tiffin Solo', 'slug' => 'tiffin-solo', 'description' => 'Pakej harian ringkas untuk satu orang dengan nasi, lauk dan pemanis mulut.', 'price_cents' => 6500, 'servings' => 1, 'includes' => ['Nasi', '1 lauk utama', 'Pemanis mulut', '5 hari Isnin-Jumaat'], 'is_featured' => false, 'sort_order' => 1],
            ['name' => 'Tiffin Tak Makan Sayur', 'slug' => 'tiffin-tak-makan-sayur', 'description' => 'Pilihan 2-3 pax untuk pelanggan yang mahukan lauk lebih tanpa sayur.', 'price_cents' => 10000, 'servings' => 3, 'includes' => ['1 lauk utama', '1 lauk sampingan', 'Sesuai 2-3 pax', '5 hari Isnin-Jumaat'], 'is_featured' => true, 'sort_order' => 2],
            ['name' => 'Tiffin Duo Lauk', 'slug' => 'tiffin-duo-lauk', 'description' => 'Pakej seimbang dengan dua jenis lauk untuk 2-3 pax.', 'price_cents' => 12500, 'servings' => 3, 'includes' => ['2 jenis lauk', 'Sayur pilihan chef', 'Sesuai 2-3 pax', '5 hari Isnin-Jumaat'], 'is_featured' => false, 'sort_order' => 3],
        ];

        foreach ($packages as $package) {
            Package::updateOrCreate(['slug' => $package['slug']], $package + ['is_active' => true]);
        }

        $zones = [
            ['name' => 'Melaka Tengah', 'areas' => 'Bandar Melaka, Bukit Baru, Bachang, Melaka Raya', 'fee_cents' => 500],
            ['name' => 'Ayer Keroh', 'areas' => 'Ayer Keroh, Bukit Beruang, MITC, Durian Tunggal', 'fee_cents' => 800],
            ['name' => 'Klebang & Tanjong Kling', 'areas' => 'Klebang, Tanjong Kling, Kuala Sungai Baru', 'fee_cents' => 1000],
        ];

        foreach ($zones as $zone) {
            DeliveryZone::updateOrCreate(['name' => $zone['name']], $zone + ['is_active' => true]);
        }

        $menus = [
            ['Tomyam Putih Campur', 'Kailan Ikan Masin'],
            ['Sup Ayam', 'Sambal Kentang Tempe'],
            ['Udang Sweet Sour', 'Sayur Campur'],
            ['Ikan Goreng Sambal Belacan', 'Labu Masak Lemak'],
            ['Kari Ayam', 'Bendi Pecah Telur'],
            ['Ayam Masak Lemak Cili Api', 'Kobis Goreng'],
            ['Ikan Masak Kicap', 'Taugeh'],
            ['Daging Dendeng', 'Sayur Kacang Panjang'],
            ['Rendang Daging', 'Sambal Goreng Jawa'],
            ['Daging Blackpepper', 'Sup Cendawan'],
            ['Ayam Sambal Hijau', 'Bendi Telur'],
            ['Ayam Kurma', 'Terung Balado'],
            ['Udang Kamheong', 'Sayur Capcai'],
            ['Sup Daging Ala Thai', 'Telur Dadar'],
            ['Ayam Balado', 'Sayur Bayam'],
        ];

        $date = Carbon::create(2026, 12, 7);
        $index = 0;
        while ($index < 15) {
            if (! $date->isWeekend()) {
                [$main, $vegetable] = $menus[$index % count($menus)];
                MenuDay::updateOrCreate(
                    ['service_date' => $date->toDateString()],
                    [
                        'main_dish' => $main,
                        'side_dish' => null,
                        'vegetable_dish' => $vegetable,
                        'dessert' => 'Pemanis mulut chef',
                        'is_closed' => false,
                    ]
                );
                $index++;
            }
            $date->addDay();
        }

        for ($i = 1; $i <= 24; $i++) {
            TiffinContainer::updateOrCreate(
                ['code' => 'TH-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT)],
                ['status' => 'available', 'tier_count' => 3]
            );
        }

        $package = Package::where('slug', 'tiffin-solo')->first();
        $zone = DeliveryZone::where('name', 'Melaka Tengah')->first();
        $order = Order::updateOrCreate(
            ['order_number' => 'TH-DEMO-001'],
            [
                'package_id' => $package->id,
                'delivery_zone_id' => $zone->id,
                'customer_name' => 'Aina Rahman',
                'phone' => '0123456789',
                'address' => 'Bukit Baru, Melaka',
                'latitude' => 2.2447000,
                'longitude' => 102.2780000,
                'meal_shift' => 'lunch',
                'start_date' => '2026-12-07',
                'end_date' => '2026-12-11',
                'subtotal_cents' => 6500,
                'delivery_fee_cents' => 2500,
                'total_cents' => 9000,
                'status' => 'confirmed',
                'payment_status' => 'paid',
                'notes' => 'Data contoh untuk demo operasi.',
            ]
        );

        Order::updateOrCreate(
            ['order_number' => 'TH-DEMO-002'],
            [
                'package_id' => $package->id,
                'delivery_zone_id' => $zone->id,
                'customer_name' => 'Farid Osman',
                'phone' => '0134567890',
                'address' => 'Melaka Raya, Melaka',
                'latitude' => 2.1883000,
                'longitude' => 102.2529000,
                'meal_shift' => 'lunch',
                'start_date' => '2026-12-07',
                'end_date' => '2026-12-11',
                'subtotal_cents' => 6500,
                'delivery_fee_cents' => 2500,
                'total_cents' => 9000,
                'status' => 'confirmed',
                'payment_status' => 'paid',
                'notes' => 'Data contoh kedua untuk perancangan laluan.',
            ]
        );

        Payment::updateOrCreate(
            ['order_id' => $order->id, 'reference' => 'DEMO-PAY-001'],
            [
                'amount_cents' => 9000,
                'method' => 'duitnow',
                'status' => 'verified',
                'paid_at' => now(),
            ]
        );

        $container = TiffinContainer::where('code', 'TH-001')->first();
        $container->update(['status' => 'checked_out', 'current_order_id' => $order->id]);
        TiffinMovement::updateOrCreate(
            ['tiffin_container_id' => $container->id, 'order_id' => $order->id, 'action' => 'checked_out'],
            ['moved_at' => now(), 'notes' => 'Tiffin keluar untuk penghantaran pertama.']
        );
    }
}
