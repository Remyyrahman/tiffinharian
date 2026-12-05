<?php

namespace Tests\Feature;

use App\Filament\Pages\DeliveryRoutePlanner;
use App\Models\DeliveryZone;
use App\Models\Order;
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

    public function test_customer_can_store_gps_coordinates_with_order(): void
    {
        [$package, $zone] = $this->createPackageAndZone();

        $response = $this->post(route('orders.store'), [
            'customer_name' => 'GPS Customer',
            'phone' => '0123456789',
            'package_id' => $package->id,
            'delivery_zone_id' => $zone->id,
            'meal_shift' => 'lunch',
            'start_date' => now()->next(Carbon::MONDAY)->toDateString(),
            'address' => 'Melaka Raya',
            'latitude' => 2.1883,
            'longitude' => 102.2529,
        ]);

        $response->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertEqualsWithDelta(2.1883, $order->latitude, 0.000001);
        $this->assertEqualsWithDelta(102.2529, $order->longitude, 0.000001);
    }

    public function test_route_planner_orders_stops_by_nearest_location(): void
    {
        [$package, $zone] = $this->createPackageAndZone();
        $startDate = now()->next(Carbon::MONDAY);

        $farOrder = $this->createOrderAt($package, $zone, $startDate, 'Far', 2.2447, 102.2780);
        $nearOrder = $this->createOrderAt($package, $zone, $startDate, 'Near', 2.1883, 102.2529);

        $planner = new DeliveryRoutePlanner;
        $planner->date = $startDate->toDateString();
        $planner->mealShift = 'lunch';
        $planner->originLatitude = '2.1896';
        $planner->originLongitude = '102.2501';

        $stops = $planner->routeStops();

        $this->assertSame([$nearOrder->id, $farOrder->id], array_map(fn (array $stop) => $stop['order']->id, $stops));
        $this->assertStringContainsString('google.com/maps/dir', $planner->googleMapsRouteUrl());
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

    private function createOrderAt(Package $package, DeliveryZone $zone, Carbon $startDate, string $name, float $latitude, float $longitude): Order
    {
        return Order::create([
            'order_number' => 'TH-TEST-'.$name,
            'package_id' => $package->id,
            'delivery_zone_id' => $zone->id,
            'customer_name' => $name,
            'phone' => '0123456789',
            'address' => $name.' address',
            'latitude' => $latitude,
            'longitude' => $longitude,
            'meal_shift' => 'lunch',
            'start_date' => $startDate->toDateString(),
            'end_date' => $startDate->copy()->addDays(4)->toDateString(),
            'subtotal_cents' => 6500,
            'delivery_fee_cents' => 2500,
            'total_cents' => 9000,
            'status' => 'confirmed',
            'payment_status' => 'paid',
        ]);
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
