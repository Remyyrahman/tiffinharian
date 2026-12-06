<x-filament-panels::page>
    <div
        class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]"
        data-push-setup
        data-vapid-public-key="{{ $this->vapidPublicKey() }}"
        data-subscribe-url="{{ route('push-subscriptions.store') }}"
        data-unsubscribe-url="{{ route('push-subscriptions.destroy') }}"
    >
        <div class="space-y-6">
            <x-filament::section>
                <x-slot name="heading">Push notification peranti ini</x-slot>
                <x-slot name="description">Aktifkan notification order baharu terus pada phone atau desktop admin. iOS memerlukan PWA yang diinstall ke Home Screen dahulu.</x-slot>

                <div class="space-y-4">
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div class="rounded-xl bg-gray-50 p-4 dark:bg-gray-900">
                            <div class="text-xs uppercase tracking-wide text-gray-500">Server</div>
                            <div class="mt-1 font-semibold {{ $this->isConfigured() ? 'text-success-600' : 'text-danger-600' }}">
                                {{ $this->isConfigured() ? 'VAPID configured' : 'VAPID belum diset' }}
                            </div>
                        </div>
                        <div class="rounded-xl bg-gray-50 p-4 dark:bg-gray-900">
                            <div class="text-xs uppercase tracking-wide text-gray-500">Subscription</div>
                            <div class="mt-1 font-semibold">{{ $this->userSubscriptionsCount() }} peranti</div>
                        </div>
                        <div class="rounded-xl bg-gray-50 p-4 dark:bg-gray-900">
                            <div class="text-xs uppercase tracking-wide text-gray-500">Trigger</div>
                            <div class="mt-1 font-semibold">Order baharu</div>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <button type="button" data-push-enable class="fi-btn fi-btn-color-primary inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white">
                            Enable push notifications
                        </button>
                        <button type="button" data-push-disable disabled class="inline-flex items-center rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-200">
                            Disable pada peranti ini
                        </button>
                        <button type="button" wire:click="sendTestNotification" class="inline-flex items-center rounded-lg border border-primary-300 px-4 py-2 text-sm font-semibold text-primary-700 dark:border-primary-700 dark:text-primary-300">
                            Hantar test notification
                        </button>
                    </div>

                    <p data-push-status class="text-sm font-medium text-gray-600 dark:text-gray-300">Menyemak sokongan push notification...</p>
                </div>
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">Cara ia berfungsi</x-slot>

                <ol class="list-decimal space-y-2 pl-5 text-sm text-gray-600 dark:text-gray-300">
                    <li>Admin install PWA dan enable notification pada setiap peranti.</li>
                    <li>Browser menghantar subscription endpoint ke sistem dan disimpan dalam database.</li>
                    <li>Apabila customer submit order, queue job menghantar Web Push kepada semua peranti admin yang subscribe.</li>
                    <li>Tekan notification untuk terus buka halaman Orders dalam admin.</li>
                </ol>
            </x-filament::section>
        </div>

        <x-filament::section>
            <x-slot name="heading">Install pada iPhone/iPad</x-slot>
            <x-slot name="description">Apple tidak membenarkan aplikasi memaksa install atau permission; admin mesti lakukan langkah ini sekali sahaja.</x-slot>

            <ol class="list-decimal space-y-3 pl-5 text-sm text-gray-600 dark:text-gray-300">
                <li>Pastikan iOS versi 16.4 atau lebih baharu.</li>
                <li>Buka halaman admin ini melalui <strong>Safari</strong>.</li>
                <li>Tekan butang <strong>Share</strong>.</li>
                <li>Pilih <strong>Add to Home Screen</strong>.</li>
                <li>Buka ikon <strong>Tiffin Admin</strong> dari Home Screen.</li>
                <li>Login semula jika diminta, masuk semula page ini, kemudian tekan <strong>Enable push notifications</strong>.</li>
                <li>Pilih <strong>Allow</strong> apabila iOS meminta permission notification.</li>
            </ol>

            <div class="mt-5 rounded-xl bg-primary-50 p-4 text-sm text-primary-900 dark:bg-primary-950 dark:text-primary-100">
                Nota: Android/Desktop Chrome juga boleh subscribe terus selepas permission diberikan; iOS lebih ketat dan mesti guna PWA yang diinstall.
            </div>
        </x-filament::section>
    </div>

    <script src="/js/admin-push.js" defer></script>
</x-filament-panels::page>
