<?php

namespace Tests\Feature;

use App\Models\DeliveryZone;
use App\Models\Package;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TiffinOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_order_is_recorded_before_whatsapp_redirect(): void
    {
        [$package, $zone] = $this->createPackageAndZone();
        $startDate = now()->next(Carbon::MONDAY);

        $response = $this->post(route('orders.store'), [
            'customer_name' => 'Test Customer',
            'phone' => '0123456789',
            'package_id' => $package->id,
            'delivery_zone_id' => $zone->id,
            'meal_shift' => 'lunch',
            'start_date' => $startDate->toDateString(),
            'address' => 'Bandar Melaka',
            'google_maps_url' => null,
            'notes' => null,
        ]);

        $response->assertRedirect();
        $this->assertStringContainsString('wa.me/60107126726', $response->headers->get('Location'));
        $this->assertDatabaseHas('orders', [
            'customer_name' => 'Test Customer',
            'subtotal_cents' => 6500,
            'delivery_fee_cents' => 2500,
            'total_cents' => 9000,
            'status' => 'pending',
        ]);
    }

    public function test_start_date_must_be_a_weekday(): void
    {
        [$package, $zone] = $this->createPackageAndZone();

        $response = $this->from('/')->post(route('orders.store'), [
            'customer_name' => 'Test Customer',
            'phone' => '0123456789',
            'package_id' => $package->id,
            'delivery_zone_id' => $zone->id,
            'meal_shift' => 'lunch',
            'start_date' => now()->next(Carbon::SATURDAY)->toDateString(),
            'address' => 'Bandar Melaka',
        ]);

        $response->assertSessionHasErrors('start_date');
        $this->assertDatabaseCount('orders', 0);
    }

    private function createPackageAndZone(): array
    {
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

        return [$package, $zone];
    }
}
