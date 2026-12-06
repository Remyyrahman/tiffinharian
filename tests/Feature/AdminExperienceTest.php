<?php

namespace Tests\Feature;

use App\Filament\Pages\DeliveryRoutePlanner;
use App\Filament\Resources\OrderResource\Pages\ListOrders;
use App\Filament\Widgets\LatestOrders;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminExperienceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_loads_with_branded_operational_workspace(): void
    {
        $user = User::create([
            'name' => 'Tiffin Admin',
            'email' => 'admin@tiffinharian.test',
            'password' => 'password',
        ]);

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk()
            ->assertSee('tiffin-admin-theme.css')
            ->assertSee('Pantau order baharu, payment, pergerakan tiffin dan laluan delivery', false)
            ->assertSee('Susun route hari ini');

        Livewire::test(LatestOrders::class)
            ->assertSee('Order terkini');
    }

    public function test_order_quick_actions_confirm_order_and_mark_it_paid(): void
    {
        $user = User::create([
            'name' => 'Tiffin Admin',
            'email' => 'admin@tiffinharian.test',
            'password' => 'password',
        ]);
        $package = Package::create([
            'name' => 'Tiffin Solo',
            'slug' => 'tiffin-solo',
            'price_cents' => 6500,
            'servings' => 1,
            'includes' => ['Nasi'],
            'is_active' => true,
        ]);
        $zone = DeliveryZone::create([
            'name' => 'Melaka Tengah',
            'areas' => 'Bandar Melaka',
            'fee_cents' => 500,
            'is_active' => true,
        ]);
        $order = Order::create([
            'order_number' => 'TH-ACTION-001',
            'package_id' => $package->id,
            'delivery_zone_id' => $zone->id,
            'customer_name' => 'Aina Rahman',
            'phone' => '0123456789',
            'address' => 'Bukit Baru, Melaka',
            'meal_shift' => 'lunch',
            'start_date' => now()->toDateString(),
            'subtotal_cents' => 6500,
            'delivery_fee_cents' => 2500,
            'total_cents' => 9000,
            'status' => 'pending',
            'payment_status' => 'unpaid',
        ]);

        $internationalOrder = $order->replicate();
        $internationalOrder->order_number = 'TH-ACTION-002';
        $internationalOrder->phone = '006512345678';
        $internationalOrder->save();

        $expectedWhatsAppUrl = 'https://wa.me/6512345678?text='.rawurlencode(
            "Hai {$internationalOrder->customer_name}, ini Tiffin Harian berkenaan order {$internationalOrder->order_number}."
        );

        Livewire::actingAs($user)
            ->test(ListOrders::class)
            ->assertTableActionHasUrl('whatsapp', $expectedWhatsAppUrl, $internationalOrder)
            ->callTableAction('confirm', $order)
            ->callTableAction('markPaid', $order->refresh());

        $order->refresh();

        $this->assertSame('confirmed', $order->status);
        $this->assertSame('paid', $order->payment_status);
    }

    public function test_route_planner_defaults_to_next_open_service_day(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-06'));

        Livewire::test(DeliveryRoutePlanner::class)
            ->assertSet('date', '2026-12-07');

        Carbon::setTestNow();
    }
}
