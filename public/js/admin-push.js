const initialisePushSetup = () => {
    const root = document.querySelector('[data-push-setup]');

    if (!root || root.dataset.pushInitialized) {
        return;
    }

    root.dataset.pushInitialized = 'true';

    const status = root.querySelector('[data-push-status]');
    const enableButton = root.querySelector('[data-push-enable]');
    const disableButton = root.querySelector('[data-push-disable]');
    const publicKey = root.dataset.vapidPublicKey;
    const subscribeUrl = root.dataset.subscribeUrl;
    const unsubscribeUrl = root.dataset.unsubscribeUrl;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    const setStatus = (message, isError = false) => {
        if (!status) {
            return;
        }

        status.textContent = message;
        status.classList.toggle('text-danger-600', isError);
        status.classList.toggle('text-success-600', !isError);
    };

    const setSubscribedState = (subscribed) => {
        if (enableButton) {
            enableButton.disabled = subscribed;
        }

        if (disableButton) {
            disableButton.disabled = !subscribed;
        }
    };

    const urlBase64ToUint8Array = (base64String) => {
        const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const rawData = window.atob(base64);

        return Uint8Array.from([...rawData].map((character) => character.charCodeAt(0)));
    };

    const request = async (url, subscription, method = 'POST') => {
        const response = await fetch(url, {
            method,
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify(subscription),
        });

        if (!response.ok) {
            throw new Error(`Push subscription request failed: ${response.status}`);
        }
    };

    const withTimeout = (promise, message) => {
        let timeoutId;
        const timeout = new Promise((_, reject) => {
            timeoutId = setTimeout(() => reject(new Error(message)), 5000);
        });

        return Promise.race([promise, timeout]).finally(() => clearTimeout(timeoutId));
    };

    const initialise = async () => {
        if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
            setStatus('Browser ini tidak menyokong Web Push. Pada iOS, gunakan iOS 16.4+ dan install PWA ke Home Screen dahulu.', true);
            setSubscribedState(false);
            return;
        }

        if (!publicKey) {
            setStatus('VAPID public key belum diset dalam server. Push notification belum aktif.', true);
            return;
        }

        const registration = await withTimeout(
            navigator.serviceWorker.register('/sw.js'),
            'Service worker tidak dapat dipasang pada browser ini.'
        );
        await withTimeout(navigator.serviceWorker.ready, 'Service worker push notification tidak aktif.');
        const subscription = await withTimeout(
            registration.pushManager.getSubscription(),
            'Browser tidak dapat membaca subscription push notification.'
        );

        if (subscription) {
            try {
                await request(subscribeUrl, subscription.toJSON(), 'POST');
                setSubscribedState(true);
                setStatus('Peranti ini sudah subscribe untuk push notification admin.');
            } catch (error) {
                setSubscribedState(false);
                setStatus('Subscription browser wujud tetapi belum tersimpan dalam server. Tekan Enable push notifications untuk cuba semula.', true);
            }
        } else {
            setSubscribedState(false);
            setStatus('Peranti ini belum subscribe. Tekan Enable push notifications.');
        }

        enableButton?.addEventListener('click', async () => {
            try {
                enableButton.disabled = true;
                setStatus('Meminta permission browser...');

                const permission = await Notification.requestPermission();

                if (permission !== 'granted') {
                    throw new Error('Permission notification tidak diberikan.');
                }

                const newSubscription = await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(publicKey),
                });

                await request(subscribeUrl, newSubscription.toJSON(), 'POST');
                setSubscribedState(true);
                setStatus('Push notification admin aktif untuk peranti ini.');
            } catch (error) {
                enableButton.disabled = false;
                setStatus(error.message || 'Push notification tidak dapat diaktifkan.', true);
            }
        });

        disableButton?.addEventListener('click', async () => {
            try {
                disableButton.disabled = true;
                const existingSubscription = await registration.pushManager.getSubscription();

                if (existingSubscription) {
                    await request(unsubscribeUrl, { endpoint: existingSubscription.endpoint }, 'DELETE');
                    await existingSubscription.unsubscribe();
                }

                setSubscribedState(false);
                setStatus('Push notification dimatikan untuk peranti ini.');
            } catch (error) {
                disableButton.disabled = false;
                setStatus(error.message || 'Push notification tidak dapat dimatikan.', true);
            }
        });
    };

    initialise().catch((error) => {
        setStatus(error.message || 'Push notification tidak dapat disediakan.', true);
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initialisePushSetup, { once: true });
} else {
    initialisePushSetup();
}
