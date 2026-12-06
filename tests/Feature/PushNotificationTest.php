<?php

namespace Tests\Feature;

use App\Jobs\SendWebPushOrderNotification;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Package;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\WebPushNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PushNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_store_and_remove_push_subscription(): void
    {
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@tiffinharian.test',
            'password' => 'password',
        ]);

        $payload = [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/subscription-123',
            'keys' => [
                'p256dh' => 'public-key',
                'auth' => 'auth-secret',
            ],
        ];

        $this->actingAs($user)
            ->postJson(route('push-subscriptions.store'), $payload)
            ->assertOk()
            ->assertJson(['subscribed' => true]);

        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $user->id,
            'endpoint' => $payload['endpoint'],
            'p256dh' => 'public-key',
            'auth' => 'auth-secret',
            'content_encoding' => 'aes128gcm',
        ]);

        $this->actingAs($user)
            ->deleteJson(route('push-subscriptions.destroy'), ['endpoint' => $payload['endpoint']])
            ->assertOk()
            ->assertJson(['subscribed' => false]);

        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_push_subscription_rejects_non_push_provider_endpoint(): void
    {
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@tiffinharian.test',
            'password' => 'password',
        ]);

        $this->actingAs($user)
            ->postJson(route('push-subscriptions.store'), [
                'endpoint' => 'https://internal.example.test/webhook',
                'keys' => [
                    'p256dh' => 'public-key',
                    'auth' => 'auth-secret',
                ],
            ])
            ->assertUnprocessable();

        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_unconfigured_web_push_job_completes_without_sending(): void
    {
        config()->set('services.webpush.vapid_public_key', null);
        config()->set('services.webpush.vapid_private_key', null);

        [$package, $zone] = $this->createPackageAndZone();
        $order = Order::create([
            'order_number' => 'TH-PUSH-TEST',
            'package_id' => $package->id,
            'delivery_zone_id' => $zone->id,
            'customer_name' => 'Push Customer',
            'phone' => '0123456789',
            'address' => 'Melaka',
            'meal_shift' => 'lunch',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(4)->toDateString(),
            'subtotal_cents' => 6500,
            'delivery_fee_cents' => 2500,
            'total_cents' => 9000,
            'status' => 'pending',
            'payment_status' => 'unpaid',
        ]);

        (new SendWebPushOrderNotification($order))->handle(app(WebPushNotifier::class));

        $this->assertTrue(true);
    }

    public function test_admin_push_notification_page_loads(): void
    {
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@tiffinharian.test',
            'password' => 'password',
        ]);

        $this->actingAs($user)
            ->get('/admin/push-notifications')
            ->assertOk()
            ->assertSee('Enable push notifications')
            ->assertSee('Add to Home Screen');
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
