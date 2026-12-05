document.addEventListener('DOMContentLoaded', () => {
    initOrderEstimate();
    initLocationPicker();
});

function initOrderEstimate() {
    const packageSelect = document.querySelector('#package_id');
    const zoneSelect = document.querySelector('#delivery_zone_id');
    const estimateBox = document.querySelector('#orderEstimate');
    const estimateTotal = document.querySelector('#estimateTotal');
    const estimateBreakdown = document.querySelector('#estimateBreakdown');

    if (!packageSelect || !zoneSelect || !estimateBox) {
        return;
    }

    const money = (cents) => `RM${(cents / 100).toFixed(2)}`;

    const updateEstimate = () => {
        const packageOption = packageSelect.selectedOptions[0];
        const zoneOption = zoneSelect.selectedOptions[0];
        const packagePrice = Number(packageOption?.dataset.price || 0);
        const deliveryFee = Number(zoneOption?.dataset.fee || 0);

        if (!packagePrice || !deliveryFee) {
            estimateBox.hidden = true;
            return;
        }

        const deliveryTotal = deliveryFee * 5;
        const total = packagePrice + deliveryTotal;

        estimateTotal.textContent = money(total);
        estimateBreakdown.textContent = `${money(packagePrice)} pakej + ${money(deliveryTotal)} delivery`;
        estimateBox.hidden = false;
    };

    packageSelect.addEventListener('change', updateEstimate);
    zoneSelect.addEventListener('change', updateEstimate);
    updateEstimate();
}

function initLocationPicker() {
    const mapElement = document.querySelector('#locationMap');
    const button = document.querySelector('#useLocation');

    if (!mapElement || !button || !window.L) {
        return;
    }

    const latitudeInput = document.querySelector('#latitude');
    const longitudeInput = document.querySelector('#longitude');
    const mapsInput = document.querySelector('#google_maps_url');
    const status = document.querySelector('#locationStatus');
    const defaultLocation = [2.1896, 102.2501];
    const savedLatitude = Number.parseFloat(latitudeInput.value);
    const savedLongitude = Number.parseFloat(longitudeInput.value);
    const hasSavedLocation = Number.isFinite(savedLatitude) && Number.isFinite(savedLongitude);
    const initialLocation = hasSavedLocation ? [savedLatitude, savedLongitude] : defaultLocation;

    const map = L.map(mapElement).setView(initialLocation, hasSavedLocation ? 16 : 13);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors',
    }).addTo(map);

    const marker = L.marker(initialLocation, { draggable: true }).addTo(map);

    const setLocation = (lat, lng, source) => {
        const latitude = Number(lat.toFixed(7));
        const longitude = Number(lng.toFixed(7));

        latitudeInput.value = latitude;
        longitudeInput.value = longitude;
        status.textContent = `Pin disetkan: ${latitude}, ${longitude} (${source})`;

        if (mapsInput && (!mapsInput.value || mapsInput.dataset.autofill === '1')) {
            mapsInput.value = `https://www.google.com/maps?q=${latitude},${longitude}`;
            mapsInput.dataset.autofill = '1';
        }
    };

    marker.on('dragend', () => {
        const position = marker.getLatLng();
        setLocation(position.lat, position.lng, 'pin map');
    });

    map.on('click', (event) => {
        marker.setLatLng(event.latlng);
        setLocation(event.latlng.lat, event.latlng.lng, 'pin map');
    });

    button.addEventListener('click', () => {
        if (!navigator.geolocation) {
            status.textContent = 'Browser tidak menyokong GPS. Drag pin pada peta.';
            return;
        }

        status.textContent = 'Mengambil lokasi GPS...';
        button.disabled = true;

        navigator.geolocation.getCurrentPosition(
            (position) => {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                const location = [lat, lng];

                marker.setLatLng(location);
                map.setView(location, 17);
                setLocation(lat, lng, 'GPS');
                button.disabled = false;
            },
            () => {
                status.textContent = 'GPS tidak dapat diakses. Drag pin pada peta.';
                button.disabled = false;
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 30000 }
        );
    });

    if (hasSavedLocation) {
        status.textContent = `Pin tersimpan: ${savedLatitude}, ${savedLongitude}`;
    }
}
