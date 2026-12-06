<x-filament-panels::page class="fi-dashboard-page tiffin-dashboard-page">
    <section class="tiffin-admin-hero" aria-label="Ringkasan operasi admin">
        <div>
            <div class="tiffin-admin-eyebrow">{{ now()->translatedFormat('l, j F Y') }} • Melaka operations</div>
            <h2>{{ $this->greeting() }}, {{ str(auth()->user()?->name ?? 'Admin')->before(' ') }}.</h2>
            <p>
                Pantau order baharu, payment, pergerakan tiffin dan laluan delivery dari satu dashboard yang lebih jelas.
                Semua data di sini adalah data sebenar daripada sistem.
            </p>

            <div class="tiffin-admin-actions">
                <a class="tiffin-admin-button primary" href="{{ \App\Filament\Resources\OrderResource::getUrl('create') }}">
                    + Order baharu
                </a>
                <a class="tiffin-admin-button secondary" href="{{ \App\Filament\Pages\DeliveryRoutePlanner::getUrl() }}">
                    Susun route hari ini
                </a>
                <a class="tiffin-admin-button secondary" href="{{ \App\Filament\Pages\PushNotifications::getUrl() }}">
                    Push notifications
                </a>
            </div>
        </div>

        <div class="tiffin-admin-glance" aria-label="Petunjuk operasi penting">
            <div class="glance-row">
                <strong>{{ $this->pendingOrdersCount() }}</strong>
                <span>order pending pengesahan</span>
            </div>
            <div class="glance-row">
                <strong>{{ $this->routeReadyOrdersCount() }}</strong>
                <span>order confirmed/active ada GPS</span>
            </div>
            <div class="glance-row">
                <strong>{{ $this->tiffinsOutCount() }}</strong>
                <span>tiffin bersama pelanggan</span>
            </div>
        </div>
    </section>

    <x-filament-widgets::widgets
        :columns="$this->getColumns()"
        :data="$this->getWidgetData()"
        :widgets="$this->getVisibleWidgets()"
    />
</x-filament-panels::page>
