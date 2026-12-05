<x-filament-panels::page>
    @php
        $stops = $this->routeStops();
        $routeUrls = $this->googleMapsRouteUrls();
    @endphp

    <style>
        .route-planner-grid { display: grid; gap: 1.5rem; grid-template-columns: minmax(280px, 360px) minmax(0, 1fr); }
        @media (max-width: 1100px) { .route-planner-grid { grid-template-columns: 1fr; } }
    </style>

    <div class="route-planner-grid">
        <x-filament::section>
            <x-slot name="heading">Tetapan laluan</x-slot>
            <x-slot name="description">Pilih tarikh dan shift; sistem susun hentian menggunakan lokasi terdekat berturut-turut dari titik mula.</x-slot>

            <form method="GET" action="{{ url('/admin/delivery-route-planner') }}" class="space-y-4">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">
                    Tarikh delivery
                    <input type="date" name="date" value="{{ $date }}" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                </label>

                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">
                    Shift
                    <select name="meal_shift" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <option value="lunch" @selected($mealShift === 'lunch')>Lunch</option>
                        <option value="dinner" @selected($mealShift === 'dinner')>Dinner</option>
                    </select>
                </label>

                <div class="grid grid-cols-2 gap-3">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">
                        Origin lat
                        <input type="number" step="any" name="origin_latitude" value="{{ $originLatitude }}" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    </label>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">
                        Origin lng
                        <input type="number" step="any" name="origin_longitude" value="{{ $originLongitude }}" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    </label>
                </div>

                <button type="submit" class="inline-flex w-full items-center justify-center rounded-lg bg-gray-950 px-4 py-2 text-sm font-semibold text-white dark:bg-white dark:text-gray-950">
                    Kemas kini laluan
                </button>

                <div class="rounded-xl bg-primary-50 p-4 text-sm text-primary-900 dark:bg-primary-950 dark:text-primary-100">
                    <strong>{{ count($stops) }}</strong> hentian · sekitar <strong>{{ $this->totalDistanceKilometers() }} km</strong> jarak jalan terdekat.
                </div>

                @foreach($routeUrls as $routeLink)
                    <a href="{{ $routeLink['url'] }}" target="_blank" class="fi-btn fi-btn-color-primary inline-flex w-full items-center justify-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white">
                        {{ $routeLink['label'] }}
                    </a>
                @endforeach
            </form>
        </x-filament::section>

        <div class="space-y-6">
            <x-filament::section>
                <x-slot name="heading">Susunan penghantaran</x-slot>

                @if($stops === [])
                    <p class="text-sm text-gray-500">Tiada order confirmed/active dengan koordinat GPS untuk tarikh dan shift ini.</p>
                @else
                    <ol class="space-y-3">
                        @foreach($stops as $index => $stop)
                            @php($order = $stop['order'])
                            <li class="flex gap-4 rounded-xl border border-gray-200 p-4 dark:border-gray-800">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary-600 font-bold text-white">{{ $index + 1 }}</div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                        <strong>{{ $order->customer_name }}</strong>
                                        <span class="text-sm text-gray-500">{{ $order->order_number }} · {{ $order->phone }}</span>
                                    </div>
                                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $order->address }}</p>
                                    <p class="mt-1 text-xs uppercase tracking-wide text-gray-500">
                                        {{ $order->deliveryZone?->name }} · {{ number_format($stop['distance_from_previous'], 1) }} km dari hentian sebelumnya
                                    </p>
                                </div>
                                <a class="text-sm font-semibold text-primary-600" target="_blank" href="https://www.google.com/maps?q={{ $order->latitude }},{{ $order->longitude }}">Map</a>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">Peta laluan</x-slot>
                <div id="delivery-route-map" style="height: 320px" class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-800"></div>
            </x-filament::section>
        </div>
    </div>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (() => {
            const element = document.getElementById('delivery-route-map');
            if (!element || !window.L) return;

            if (window.deliveryRouteMap) {
                window.deliveryRouteMap.remove();
                window.deliveryRouteMap = null;
            }

            const origin = [{{ (float) $originLatitude }}, {{ (float) $originLongitude }}];
            const points = @js($this->mapPoints());
            const pointCoordinates = points.map((point) => [Number(point.latitude), Number(point.longitude)]);
            const coordinates = [origin, ...pointCoordinates];
            const map = L.map(element).setView(origin, 13);
            window.deliveryRouteMap = map;

            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors',
            }).addTo(map);

            L.marker(origin).addTo(map).bindPopup('Titik mula');
            points.forEach((point) => {
                const popup = document.createElement('div');
                const title = document.createElement('strong');
                const address = document.createElement('div');

                title.textContent = `#${point.sequence} ${point.label}`;
                address.textContent = point.address;
                popup.append(title, address);

                L.marker([Number(point.latitude), Number(point.longitude)]).addTo(map).bindPopup(popup);
            });

            if (coordinates.length > 1) {
                L.polyline(coordinates, { color: '#173f32', weight: 4, opacity: 0.75 }).addTo(map);

                const fitRoute = () => {
                    map.invalidateSize();
                    map.fitBounds(L.latLngBounds(coordinates), { padding: [28, 28], maxZoom: 16 });
                };

                fitRoute();
                window.addEventListener('load', fitRoute, { once: true });
                setTimeout(fitRoute, 250);
            }
        })();
    </script>
</x-filament-panels::page>
