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
    camera.position.set(0, 2.05, 8.2);
    camera.lookAt(0, 0.8, 0);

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

    renderer.outputEncoding = THREE.sRGBEncoding;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.08;

    scene.add(new THREE.AmbientLight(0xfff4e0, 0.75));

    const keyLight = new THREE.DirectionalLight(0xffffff, 2.05);
    keyLight.position.set(4, 6, 5);
    scene.add(keyLight);

    const fillLight = new THREE.DirectionalLight(0xffdf7d, 0.9);
    fillLight.position.set(-4, 2, -2);
    scene.add(fillLight);

    const rimLight = new THREE.DirectionalLight(0x9ff5e8, 0.75);
    rimLight.position.set(0, 4, -5);
    scene.add(rimLight);

    const createFloralTexture = () => {
        const canvas = document.createElement('canvas');
        canvas.width = 512;
        canvas.height = 512;

        const context = canvas.getContext('2d');
        context.fillStyle = '#12aa9c';
        context.fillRect(0, 0, canvas.width, canvas.height);

        let seed = 18;
        const random = () => {
            seed = (seed * 16807) % 2147483647;
            return (seed - 1) / 2147483646;
        };

        const drawLeaf = (x, y, length, width, rotation, color) => {
            context.save();
            context.translate(x, y);
            context.rotate(rotation);
            context.fillStyle = color;
            context.beginPath();
            context.moveTo(0, -length / 2);
            context.bezierCurveTo(width, -length * 0.22, width, length * 0.2, 0, length / 2);
            context.bezierCurveTo(-width, length * 0.2, -width, -length * 0.22, 0, -length / 2);
            context.fill();
            context.strokeStyle = 'rgba(62, 37, 18, .13)';
            context.lineWidth = 1.4;
            context.beginPath();
            context.moveTo(0, -length * 0.38);
            context.lineTo(0, length * 0.38);
            context.stroke();
            context.restore();
        };

        const drawFlower = (x, y, size, rotation) => {
            context.save();
            context.translate(x, y);
            context.rotate(rotation);

            for (let petal = 0; petal < 5; petal++) {
                context.save();
                context.rotate((Math.PI * 2 * petal) / 5);
                context.fillStyle = '#fffdf7';
                context.beginPath();
                context.ellipse(0, -size * 0.38, size * 0.22, size * 0.42, 0, 0, Math.PI * 2);
                context.fill();
                context.restore();
            }

            context.fillStyle = '#ef5f7d';
            context.beginPath();
            context.arc(0, 0, size * 0.16, 0, Math.PI * 2);
            context.fill();
            context.restore();
        };

        const drawWrapped = (draw, x, y, ...args) => {
            [-512, 0, 512].forEach((offsetX) => {
                [-512, 0, 512].forEach((offsetY) => {
                    draw(x + offsetX, y + offsetY, ...args);
                });
            });
        };

        for (let index = 0; index < 34; index++) {
            drawWrapped(
                drawLeaf,
                random() * 512,
                random() * 512,
                54 + random() * 32,
                13 + random() * 10,
                random() * Math.PI * 2,
                random() > 0.45 ? '#d8ec39' : '#67bd47'
            );
        }

        for (let index = 0; index < 20; index++) {
            drawWrapped(drawFlower, random() * 512, random() * 512, 52 + random() * 22, random() * Math.PI * 2);
        }

        const drawDot = (x, y, radius) => {
            context.fillStyle = 'rgba(255, 253, 247, .72)';
            context.beginPath();
            context.arc(x, y, radius, 0, Math.PI * 2);
            context.fill();
        };

        for (let index = 0; index < 52; index++) {
            drawWrapped(drawDot, random() * 512, random() * 512, 1.2 + random() * 1.4);
        }

        const texture = new THREE.CanvasTexture(canvas);
        texture.wrapS = THREE.RepeatWrapping;
        texture.wrapT = THREE.RepeatWrapping;
        texture.repeat.set(3, 1);
        texture.encoding = THREE.sRGBEncoding;

        return texture;
    };

    const floralTexture = createFloralTexture();
    const floralMaterial = new THREE.MeshStandardMaterial({ map: floralTexture, metalness: 0.02, roughness: 0.28 });
    const metalMaterial = new THREE.MeshStandardMaterial({ color: 0xfffbef, metalness: 0.58, roughness: 0.18 });
    const paperMaterial = new THREE.MeshStandardMaterial({ color: 0xfffdf7, metalness: 0.35, roughness: 0.24 });
    const goldMaterial = new THREE.MeshStandardMaterial({ color: 0xf7b731, metalness: 0.36, roughness: 0.27 });

    const group = new THREE.Group();
    group.position.y = -0.95;
    group.rotation.set(0.08, -0.55, 0);
    scene.add(group);

    const createTier = (baseY, radius, height) => {
        const tier = new THREE.Group();
        tier.userData.baseY = baseY;

        const body = new THREE.Mesh(new THREE.CylinderGeometry(radius * 0.96, radius, height, 96), floralMaterial);
        tier.add(body);

        const topRim = new THREE.Mesh(new THREE.TorusGeometry(radius * 0.96, 0.038, 14, 96), metalMaterial);
        topRim.rotation.x = Math.PI / 2;
        topRim.position.y = height / 2;
        tier.add(topRim);

        const bottomRim = topRim.clone();
        bottomRim.position.y = -height / 2;
        tier.add(bottomRim);

        tier.position.y = baseY;
        group.add(tier);

        return tier;
    };

    const tiers = [
        createTier(0, 1.16, 0.78),
        createTier(0.74, 1.1, 0.78),
        createTier(1.48, 1.04, 0.78),
        createTier(2.22, 0.98, 0.78),
    ];

    const lid = new THREE.Group();
    lid.userData.baseY = 2.82;

    const lidBody = new THREE.Mesh(new THREE.CylinderGeometry(0.82, 1.02, 0.24, 96), paperMaterial);
    lid.add(lidBody);

    const lidRim = new THREE.Mesh(new THREE.TorusGeometry(0.98, 0.045, 14, 96), metalMaterial);
    lidRim.rotation.x = Math.PI / 2;
    lidRim.position.y = -0.11;
    lid.add(lidRim);

    const knob = new THREE.Mesh(new THREE.CylinderGeometry(0.12, 0.15, 0.07, 32), goldMaterial);
    knob.position.y = 0.16;
    lid.add(knob);

    lid.position.y = lid.userData.baseY;
    group.add(lid);

    const handle = new THREE.Group();
    const handleMaterial = metalMaterial;
    const uprightGeometry = new THREE.CylinderGeometry(0.045, 0.045, 0.82, 16);
    const leftHandle = new THREE.Mesh(uprightGeometry, handleMaterial);
    leftHandle.position.set(-0.68, 3.12, 0);
    handle.add(leftHandle);

    const rightHandle = leftHandle.clone();
    rightHandle.position.x = 0.68;
    handle.add(rightHandle);

    const topHandle = new THREE.Mesh(new THREE.CylinderGeometry(0.045, 0.045, 1.36, 16), handleMaterial);
    topHandle.rotation.z = Math.PI / 2;
    topHandle.position.y = 3.53;
    handle.add(topHandle);

    [-0.68, 0.68].forEach((x) => {
        const corner = new THREE.Mesh(new THREE.SphereGeometry(0.055, 16, 12), handleMaterial);
        corner.position.set(x, 3.53, 0);
        handle.add(corner);
    });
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
            tier.position.y = tier.userData.baseY + (openFactor * index * 0.16);
            tier.rotation.y = openFactor * index * 0.18;
        });

        lid.position.y = lid.userData.baseY + (openFactor * 0.5);
        lid.rotation.z = openFactor * 0.12;
        shadow.scale.setScalar(1 + openFactor * 0.12);

        renderer.render(scene, camera);
    };

    animate();
}
