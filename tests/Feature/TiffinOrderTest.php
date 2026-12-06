<?php

namespace Tests\Feature;

use App\Filament\Pages\DeliveryRoutePlanner;
use App\Jobs\SendWhatsAppAdminNotification;
use App\Models\DeliveryZone;
use App\Models\MenuDay;
use App\Models\Order;
use App\Models\Package;
use App\Services\WhatsAppAdminNotifier;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TiffinOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_logout_response_targets_customer_landing_page(): void
    {
        $response = app(\Filament\Http\Responses\Auth\Contracts\LogoutResponse::class)->toResponse(request());

        $this->assertSame(url('/'), $response->getTargetUrl());
    }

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

    public function test_public_order_submissions_are_rate_limited(): void
    {
        [$package, $zone] = $this->createPackageAndZone();
        $payload = [
            'customer_name' => 'Rate Limit Customer',
            'phone' => '0123456789',
            'package_id' => $package->id,
            'delivery_zone_id' => $zone->id,
            'meal_shift' => 'lunch',
            'start_date' => now()->next(Carbon::MONDAY)->toDateString(),
            'address' => 'Bandar Melaka',
        ];

        foreach (range(1, 3) as $attempt) {
            $this->post(route('orders.store'), $payload)->assertRedirect();
        }

        $this->post(route('orders.store'), $payload)->assertStatus(429);
        $this->assertDatabaseCount('orders', 3);
    }

    public function test_configured_whatsapp_api_notifies_admin_after_order_is_saved(): void
    {
        config()->set('services.whatsapp.token', 'test-token');
        config()->set('services.whatsapp.phone_number_id', '123456789');
        config()->set('services.whatsapp.admin_number', '+60 10-712 6726');
        config()->set('services.whatsapp.template', null);

        Http::fake([
            'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.test']]], 200),
        ]);

        [$package, $zone] = $this->createPackageAndZone();

        $response = $this->post(route('orders.store'), [
            'customer_name' => 'WhatsApp Customer',
            'phone' => '0123456789',
            'package_id' => $package->id,
            'delivery_zone_id' => $zone->id,
            'meal_shift' => 'lunch',
            'start_date' => now()->next(Carbon::MONDAY)->toDateString(),
            'address' => 'Bandar Melaka',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('orders', ['customer_name' => 'WhatsApp Customer']);
        Http::assertSent(function ($request) {
            return $request->url() === 'https://graph.facebook.com/v21.0/123456789/messages'
                && $request->hasHeader('Authorization', 'Bearer test-token')
                && $request['messaging_product'] === 'whatsapp'
                && $request['recipient_type'] === 'individual'
                && $request['to'] === '60107126726'
                && $request['type'] === 'text'
                && str_contains($request['text']['body'], 'WhatsApp Customer');
        });
    }

    public function test_database_queue_connection_can_queue_whatsapp_notification(): void
    {
        config()->set('queue.default', 'database');

        [$package, $zone] = $this->createPackageAndZone();

        $response = $this->post(route('orders.store'), [
            'customer_name' => 'Database Queue Customer',
            'phone' => '0123456789',
            'package_id' => $package->id,
            'delivery_zone_id' => $zone->id,
            'meal_shift' => 'lunch',
            'start_date' => now()->next(Carbon::MONDAY)->toDateString(),
            'address' => 'Bandar Melaka',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('orders', ['customer_name' => 'Database Queue Customer']);
        $this->assertDatabaseCount('jobs', 1);
    }

    public function test_whatsapp_api_failure_does_not_block_customer_order(): void
    {
        config()->set('services.whatsapp.token', 'test-token');
        config()->set('services.whatsapp.phone_number_id', '123456789');
        config()->set('services.whatsapp.admin_number', '60107126726');

        Http::fake([
            'graph.facebook.com/*' => Http::response(['error' => 'failed'], 500),
        ]);

        [$package, $zone] = $this->createPackageAndZone();

        $response = $this->post(route('orders.store'), [
            'customer_name' => 'Failure Customer',
            'phone' => '0123456789',
            'package_id' => $package->id,
            'delivery_zone_id' => $zone->id,
            'meal_shift' => 'lunch',
            'start_date' => now()->next(Carbon::MONDAY)->toDateString(),
            'address' => 'Bandar Melaka',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('orders', ['customer_name' => 'Failure Customer']);
    }

    public function test_failed_whatsapp_notification_job_throws_for_queue_retry(): void
    {
        config()->set('services.whatsapp.token', 'test-token');
        config()->set('services.whatsapp.phone_number_id', '123456789');
        config()->set('services.whatsapp.admin_number', '60107126726');

        Http::fake([
            'graph.facebook.com/*' => Http::response(['error' => 'temporary'], 500),
        ]);

        [$package, $zone] = $this->createPackageAndZone();
        $order = $this->createOrderAt($package, $zone, now()->next(Carbon::MONDAY), 'Retry', 2.1883, 102.2529);

        $this->expectException(\RuntimeException::class);

        (new SendWhatsAppAdminNotification($order))->handle(app(WhatsAppAdminNotifier::class));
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

    public function test_route_planner_excludes_weekends_and_closed_menu_days(): void
    {
        [$package, $zone] = $this->createPackageAndZone();
        $startDate = now()->next(Carbon::MONDAY);
        $order = $this->createOrderAt($package, $zone, $startDate, 'ServiceDay', 2.1883, 102.2529);
        $order->update(['end_date' => null]);

        $planner = new DeliveryRoutePlanner;
        $planner->mealShift = 'lunch';
        $planner->date = $startDate->copy()->addDay()->toDateString();
        $this->assertCount(1, $planner->routeStops());

        $planner->date = $startDate->copy()->next(Carbon::SATURDAY)->toDateString();
        $this->assertSame([], $planner->routeStops());

        $closedDate = $startDate->copy()->addDay();
        MenuDay::create(['service_date' => $closedDate->toDateString(), 'is_closed' => true]);
        $planner->date = $closedDate->toDateString();
        $this->assertSame([], $planner->routeStops());
    }

    public function test_long_routes_are_split_into_mobile_compatible_map_links(): void
    {
        [$package, $zone] = $this->createPackageAndZone();
        $startDate = now()->next(Carbon::MONDAY);

        foreach (range(1, 5) as $index) {
            $this->createOrderAt($package, $zone, $startDate, 'Stop'.$index, 2.1880 + ($index / 1000), 102.2520 + ($index / 1000));
        }

        $planner = new DeliveryRoutePlanner;
        $planner->date = $startDate->toDateString();
        $planner->mealShift = 'lunch';

        $urls = $planner->googleMapsRouteUrls();

        $this->assertCount(2, $urls);
        $this->assertSame('Laluan bahagian 1', $urls[0]['label']);
        $this->assertSame('Laluan bahagian 2', $urls[1]['label']);
    }

    public function test_reopened_weekday_replaces_the_makeup_delivery_day(): void
    {
        [$package, $zone] = $this->createPackageAndZone();
        $startDate = now()->next(Carbon::MONDAY);
        $closedDay = MenuDay::create(['service_date' => $startDate->copy()->addDays(2)->toDateString(), 'is_closed' => true]);
        $order = $this->createOrderAt($package, $zone, $startDate, 'Reopened', 2.1883, 102.2529);
        $order->update(['end_date' => $startDate->copy()->addWeek()->toDateString()]);

        $closedDay->update(['is_closed' => false]);

        $planner = new DeliveryRoutePlanner;
        $planner->mealShift = 'lunch';
        $planner->date = $startDate->copy()->addDays(2)->toDateString();
        $this->assertSame([$order->id], array_map(fn (array $stop) => $stop['order']->id, $planner->routeStops()));

        $planner->date = $startDate->copy()->addWeek()->toDateString();
        $this->assertSame([], $planner->routeStops());
    }

    public function test_closed_weekdays_extend_the_five_day_subscription(): void
    {
        [$package, $zone] = $this->createPackageAndZone();
        $startDate = now()->next(Carbon::MONDAY);
        MenuDay::create(['service_date' => $startDate->copy()->addDays(2)->toDateString(), 'is_closed' => true]);

        $response = $this->post(route('orders.store'), [
            'customer_name' => 'Closure Customer',
            'phone' => '0123456789',
            'package_id' => $package->id,
            'delivery_zone_id' => $zone->id,
            'meal_shift' => 'lunch',
            'start_date' => $startDate->toDateString(),
            'address' => 'Bandar Melaka',
        ]);

        $response->assertRedirect();
        $order = Order::where('customer_name', 'Closure Customer')->firstOrFail();
        $this->assertTrue($order->end_date->isSameDay($startDate->copy()->addWeek()));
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
