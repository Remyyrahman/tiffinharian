document.addEventListener('DOMContentLoaded', () => {
    initOrderEstimate();
    initLocationPicker();
    initTiffin3D();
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

function initTiffin3D() {
    const container = document.querySelector('#tiffin3d');

    if (!container) {
        return;
    }

    const instructions = container.closest('.tiffin-3d-card')?.querySelector('p');
    const showFallback = () => {
        container.classList.add('is-unavailable');
        container.textContent = 'Model 3D tidak dapat dipaparkan pada browser ini.';

        if (instructions) {
            instructions.textContent = 'Gambaran tiffin kekal tersedia tanpa interaksi 3D.';
        }
    };

    if (!window.THREE) {
        showFallback();
        return;
    }

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(34, 1, 0.1, 100);
    camera.position.set(0, 2.05, 7.15);
    camera.lookAt(0, 1.05, 0);

    let renderer;

    try {
        renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true });
    } catch (error) {
        showFallback();
        return;
    }

    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    container.tabIndex = 0;
    container.appendChild(renderer.domElement);

    scene.add(new THREE.AmbientLight(0xfff4e0, 1.55));

    const keyLight = new THREE.DirectionalLight(0xffffff, 2.4);
    keyLight.position.set(4, 6, 5);
    scene.add(keyLight);

    const fillLight = new THREE.DirectionalLight(0xf7b731, 0.8);
    fillLight.position.set(-4, 2, -2);
    scene.add(fillLight);

    const creamMaterial = new THREE.MeshStandardMaterial({ color: 0xfff4e0, metalness: 0.42, roughness: 0.28 });
    const paperMaterial = new THREE.MeshStandardMaterial({ color: 0xfffdf7, metalness: 0.35, roughness: 0.24 });
    const brownMaterial = new THREE.MeshStandardMaterial({ color: 0x3e2512, metalness: 0.3, roughness: 0.34 });
    const sambalMaterial = new THREE.MeshStandardMaterial({ color: 0xe4572e, metalness: 0.32, roughness: 0.3 });
    const goldMaterial = new THREE.MeshStandardMaterial({ color: 0xf7b731, metalness: 0.36, roughness: 0.27 });
    const pandanMaterial = new THREE.MeshStandardMaterial({ color: 0x5ba55b, metalness: 0.25, roughness: 0.35 });

    const group = new THREE.Group();
    group.position.y = -0.95;
    group.rotation.set(0.08, -0.55, 0);
    scene.add(group);

    const createTier = (baseY, radius, height, bandMaterial) => {
        const tier = new THREE.Group();
        tier.userData.baseY = baseY;

        const body = new THREE.Mesh(new THREE.CylinderGeometry(radius * 0.92, radius, height, 96), creamMaterial);
        tier.add(body);

        const topRim = new THREE.Mesh(new THREE.TorusGeometry(radius * 0.94, 0.035, 14, 96), brownMaterial);
        topRim.rotation.x = Math.PI / 2;
        topRim.position.y = height / 2;
        tier.add(topRim);

        const bottomRim = topRim.clone();
        bottomRim.position.y = -height / 2;
        tier.add(bottomRim);

        const band = new THREE.Mesh(new THREE.CylinderGeometry(radius * 1.006, radius * 1.006, height * 0.2, 96), bandMaterial);
        tier.add(band);

        const leftClip = new THREE.Mesh(new THREE.BoxGeometry(0.12, 0.24, 0.08), brownMaterial);
        leftClip.position.set(-radius - 0.035, 0.02, 0);
        tier.add(leftClip);

        const rightClip = leftClip.clone();
        rightClip.position.x = radius + 0.035;
        tier.add(rightClip);

        tier.position.y = baseY;
        group.add(tier);

        return tier;
    };

    const tiers = [
        createTier(0, 1.18, 0.62, pandanMaterial),
        createTier(0.68, 1.08, 0.62, goldMaterial),
        createTier(1.36, 0.98, 0.62, sambalMaterial),
    ];

    const lid = new THREE.Group();
    lid.userData.baseY = 2.03;

    const lidBody = new THREE.Mesh(new THREE.CylinderGeometry(0.86, 1.02, 0.28, 96), paperMaterial);
    lid.add(lidBody);

    const lidRim = new THREE.Mesh(new THREE.TorusGeometry(0.98, 0.04, 14, 96), brownMaterial);
    lidRim.rotation.x = Math.PI / 2;
    lidRim.position.y = -0.12;
    lid.add(lidRim);

    const knob = new THREE.Mesh(new THREE.SphereGeometry(0.16, 32, 18), goldMaterial);
    knob.scale.y = 0.68;
    knob.position.y = 0.2;
    lid.add(knob);

    lid.position.y = lid.userData.baseY;
    group.add(lid);

    const handleCurve = new THREE.CatmullRomCurve3([
        new THREE.Vector3(-1.2, 1.52, 0),
        new THREE.Vector3(-0.92, 2.64, 0),
        new THREE.Vector3(0, 3.02, 0),
        new THREE.Vector3(0.92, 2.64, 0),
        new THREE.Vector3(1.2, 1.52, 0),
    ]);
    const handle = new THREE.Mesh(new THREE.TubeGeometry(handleCurve, 48, 0.045, 14), brownMaterial);
    group.add(handle);

    const shadow = new THREE.Mesh(
        new THREE.CircleGeometry(1.42, 64),
        new THREE.MeshBasicMaterial({ color: 0x3e2512, transparent: true, opacity: 0.13 })
    );
    shadow.rotation.x = -Math.PI / 2;
    shadow.position.y = -1.3;
    scene.add(shadow);

    let dragging = false;
    let moved = false;
    let movementDistance = 0;
    let lastX = 0;
    let lastY = 0;
    let velocity = 0;
    let targetTilt = 0.08;
    let openTarget = 0;
    let openFactor = 0;

    container.addEventListener('pointerdown', (event) => {
        dragging = true;
        moved = false;
        movementDistance = 0;
        lastX = event.clientX;
        lastY = event.clientY;
        container.setPointerCapture(event.pointerId);
    });

    container.addEventListener('pointermove', (event) => {
        if (!dragging) {
            return;
        }

        const deltaX = event.clientX - lastX;
        const deltaY = event.clientY - lastY;

        movementDistance += Math.hypot(deltaX, deltaY);
        moved = movementDistance > 6;

        group.rotation.y += deltaX * 0.012;
        targetTilt = Math.max(-0.22, Math.min(0.34, targetTilt + deltaY * 0.002));
        velocity = deltaX * 0.0018;
        lastX = event.clientX;
        lastY = event.clientY;
    });

    container.addEventListener('pointerup', (event) => {
        dragging = false;
        container.releasePointerCapture(event.pointerId);

        if (!moved) {
            openTarget = openTarget ? 0 : 1;
        }
    });

    container.addEventListener('pointercancel', () => {
        dragging = false;
    });

    container.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            openTarget = openTarget ? 0 : 1;
        }

        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            event.preventDefault();
            group.rotation.y += event.key === 'ArrowLeft' ? -0.22 : 0.22;
        }
    });

    const resize = () => {
        const width = Math.max(container.clientWidth, 1);
        const height = Math.max(container.clientHeight, 1);

        renderer.setSize(width, height, false);
        camera.aspect = width / height;
        camera.updateProjectionMatrix();
    };

    new ResizeObserver(resize).observe(container);
    resize();

    const clock = new THREE.Clock();

    const animate = () => {
        requestAnimationFrame(animate);

        const delta = clock.getDelta();

        if (!dragging) {
            group.rotation.y += delta * 0.32 + velocity;
            velocity *= 0.94;
        }

        openFactor += (openTarget - openFactor) * 0.085;
        group.rotation.x += (targetTilt - group.rotation.x) * 0.08;

        tiers.forEach((tier, index) => {
            tier.position.y = tier.userData.baseY + (openFactor * index * 0.34);
            tier.rotation.y = openFactor * index * 0.24;
        });

        lid.position.y = lid.userData.baseY + (openFactor * 0.82);
        lid.rotation.z = openFactor * 0.12;
        shadow.scale.setScalar(1 + openFactor * 0.12);

        renderer.render(scene, camera);
    };

    animate();
}
