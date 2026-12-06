<?php

namespace App\Filament\Pages;

use App\Models\MenuDay;
use App\Models\Order;
use Carbon\Carbon;
use Filament\Pages\Page;

class DeliveryRoutePlanner extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-map';

    protected static ?string $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Route planner';

    protected static ?string $title = 'Delivery route planner';

    protected static string $view = 'filament.pages.delivery-route-planner';

    public ?string $date = null;

    public string $mealShift = 'lunch';

    public string $originLatitude = '2.1896000';

    public string $originLongitude = '102.2501000';

    public function mount(): void
    {
        $this->date = request()->query('date', $this->nextServiceDate());
        $this->mealShift = request()->query('meal_shift', 'lunch');
        $this->originLatitude = request()->query('origin_latitude', '2.1896000');
        $this->originLongitude = request()->query('origin_longitude', '102.2501000');
    }

    public function routeStops(): array
    {
        $serviceDate = Carbon::parse($this->date ?: now()->toDateString());

        if ($serviceDate->isWeekend()) {
            return [];
        }

        $isClosed = MenuDay::whereDate('service_date', $serviceDate)
            ->where('is_closed', true)
            ->exists();

        if ($isClosed) {
            return [];
        }

        $orders = Order::with(['deliveryZone', 'package'])
            ->where('meal_shift', $this->mealShift)
            ->whereIn('status', ['confirmed', 'active'])
            ->whereDate('start_date', '<=', $serviceDate)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get()
            ->filter(fn (Order $order) => $order->coversServiceDate($serviceDate))
            ->values();

        $currentLatitude = (float) $this->originLatitude;
        $currentLongitude = (float) $this->originLongitude;
        $stops = [];

        while ($orders->isNotEmpty()) {
            $next = $orders->sortBy(
                fn (Order $order) => $this->distanceKilometers($currentLatitude, $currentLongitude, $order->latitude, $order->longitude)
            )->first();

            $distance = $this->distanceKilometers($currentLatitude, $currentLongitude, $next->latitude, $next->longitude);

            $stops[] = [
                'order' => $next,
                'distance_from_previous' => $distance,
            ];

            $currentLatitude = $next->latitude;
            $currentLongitude = $next->longitude;
            $orders = $orders->reject(fn (Order $order) => $order->id === $next->id)->values();
        }

        return $stops;
    }

    public function totalDistanceKilometers(): float
    {
        return round(array_sum(array_column($this->routeStops(), 'distance_from_previous')), 1);
    }

    public function mapPoints(): array
    {
        return collect($this->routeStops())
            ->map(fn (array $stop, int $index) => [
                'sequence' => $index + 1,
                'latitude' => $stop['order']->latitude,
                'longitude' => $stop['order']->longitude,
                'label' => $stop['order']->customer_name,
                'address' => $stop['order']->address,
            ])
            ->values()
            ->all();
    }

    public function googleMapsRouteUrls(): array
    {
        $coordinates = collect($this->routeStops())
            ->map(fn (array $stop) => $stop['order']->latitude.','.$stop['order']->longitude)
            ->values();

        if ($coordinates->isEmpty()) {
            return [];
        }

        $chunks = $coordinates->chunk(4)->values();
        $urls = [];
        $origin = $this->originLatitude.','.$this->originLongitude;

        foreach ($chunks as $index => $chunk) {
            $chunk = $chunk->values();
            $query = [
                'api' => 1,
                'travelmode' => 'driving',
                'origin' => $origin,
                'destination' => $chunk->last(),
            ];

            if ($chunk->count() > 1) {
                $query['waypoints'] = $chunk->slice(0, -1)->implode('|');
            }

            $urls[] = [
                'label' => $chunks->count() === 1 ? 'Buka laluan Google Maps' : 'Laluan bahagian '.($index + 1),
                'url' => 'https://www.google.com/maps/dir/?'.http_build_query($query),
            ];

            $origin = $chunk->last();
        }

        return $urls;
    }

    public function googleMapsRouteUrl(): ?string
    {
        return $this->googleMapsRouteUrls()[0]['url'] ?? null;
    }

    private function nextServiceDate(): string
    {
        $date = now()->startOfDay();

        for ($day = 0; $day < 30; $day++) {
            $isClosed = MenuDay::whereDate('service_date', $date)->where('is_closed', true)->exists();

            if (! $date->isWeekend() && ! $isClosed) {
                return $date->toDateString();
            }

            $date->addDay();
        }

        return $date->toDateString();
    }

    private function distanceKilometers(float $fromLatitude, float $fromLongitude, float $toLatitude, float $toLongitude): float
    {
        $earthRadius = 6371;
        $latitudeDelta = deg2rad($toLatitude - $fromLatitude);
        $longitudeDelta = deg2rad($toLongitude - $fromLongitude);

        $a = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($fromLatitude)) * cos(deg2rad($toLatitude)) * sin($longitudeDelta / 2) ** 2;

        return round($earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a)), 2);
    }
}
