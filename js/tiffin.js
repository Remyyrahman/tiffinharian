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
        canvas.width = 2048;
        canvas.height = 512;

        const context = canvas.getContext('2d');
        context.fillStyle = '#fff0bc';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.lineCap = 'round';
        context.lineJoin = 'round';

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

            for (let petal = 0; petal < 7; petal++) {
                context.save();
                context.rotate((Math.PI * 2 * petal) / 7);
                context.fillStyle = '#e93646';
                context.strokeStyle = 'rgba(155, 25, 38, .34)';
                context.lineWidth = 2;
                context.beginPath();
                context.ellipse(0, -size * 0.34, size * 0.15, size * 0.38, 0, 0, Math.PI * 2);
                context.fill();
                context.stroke();
                context.restore();
            }

            context.fillStyle = '#fff8d8';
            context.beginPath();
            context.arc(0, 0, size * 0.18, 0, Math.PI * 2);
            context.fill();
            context.fillStyle = '#d82839';
            context.beginPath();
            context.arc(0, 0, size * 0.075, 0, Math.PI * 2);
            context.fill();
            context.restore();
        };

        const drawWrapped = (draw, x, y, ...args) => {
            [-canvas.width, 0, canvas.width].forEach((offsetX) => {
                [-canvas.height, 0, canvas.height].forEach((offsetY) => {
                    draw(x + offsetX, y + offsetY, ...args);
                });
            });
        };

        for (let index = 0; index < 30; index++) {
            drawWrapped(
                drawLeaf,
                random() * canvas.width,
                random() * canvas.height,
                96 + random() * 30,
                20 + random() * 10,
                random() * Math.PI * 2,
                random() > 0.45 ? '#a8d65c' : '#68b84d'
            );
        }

        for (let index = 0; index < 18; index++) {
            drawWrapped(drawFlower, random() * canvas.width, random() * canvas.height, 118 + random() * 30, random() * Math.PI * 2);
        }

        const drawDot = (x, y, radius) => {
            context.fillStyle = 'rgba(227, 54, 70, .32)';
            context.beginPath();
            context.arc(x, y, radius, 0, Math.PI * 2);
            context.fill();
        };

        for (let index = 0; index < 64; index++) {
            drawWrapped(drawDot, random() * canvas.width, random() * canvas.height, 1.4 + random() * 1.8);
        }

        const texture = new THREE.CanvasTexture(canvas);
        texture.wrapS = THREE.RepeatWrapping;
        texture.wrapT = THREE.RepeatWrapping;
        texture.repeat.set(2, 1);
        texture.encoding = THREE.sRGBEncoding;
        texture.anisotropy = Math.min(renderer.capabilities.getMaxAnisotropy(), 8);

        return texture;
    };

    const floralTexture = createFloralTexture();
    const floralMaterial = new THREE.MeshStandardMaterial({ map: floralTexture, metalness: 0.02, roughness: 0.28 });
    const metalMaterial = new THREE.MeshStandardMaterial({ color: 0xd9e2e6, metalness: 0.72, roughness: 0.2 });
    const paperMaterial = new THREE.MeshStandardMaterial({ color: 0xfff0bc, metalness: 0.18, roughness: 0.3 });
    const goldMaterial = new THREE.MeshStandardMaterial({ color: 0xf7c531, metalness: 0.3, roughness: 0.25 });
    const blueMaterial = new THREE.MeshStandardMaterial({ color: 0x2d9ec4, metalness: 0.28, roughness: 0.22 });

    const group = new THREE.Group();
    group.position.y = -0.95;
    group.rotation.set(0.08, -0.55, 0);
    scene.add(group);

    const createTier = (baseY, radius, height) => {
        const tier = new THREE.Group();
        tier.userData.baseY = baseY;

        const body = new THREE.Mesh(new THREE.CylinderGeometry(radius * 0.96, radius, height, 96), floralMaterial);
        tier.add(body);

        const topRim = new THREE.Mesh(new THREE.TorusGeometry(radius * 0.96, 0.052, 16, 96), blueMaterial);
        topRim.rotation.x = Math.PI / 2;
        topRim.position.y = height / 2;
        tier.add(topRim);

        const bottomRim = topRim.clone();
        bottomRim.position.y = -height / 2;
        tier.add(bottomRim);

        const bottomTrim = new THREE.Mesh(new THREE.TorusGeometry(radius, 0.026, 12, 96), goldMaterial);
        bottomTrim.rotation.x = Math.PI / 2;
        bottomTrim.position.y = -height / 2 - 0.035;
        tier.add(bottomTrim);

        tier.position.y = baseY;
        group.add(tier);

        return tier;
    };

    const tiers = [
        createTier(0, 1.08, 0.72),
        createTier(0.74, 1.08, 0.72),
        createTier(1.48, 1.08, 0.72),
    ];

    const lid = new THREE.Group();
    lid.userData.baseY = 2.02;

    const lidBody = new THREE.Mesh(new THREE.CylinderGeometry(0.92, 1.1, 0.26, 96), paperMaterial);
    lid.add(lidBody);

    const lidBlueRim = new THREE.Mesh(new THREE.TorusGeometry(1.07, 0.055, 16, 96), blueMaterial);
    lidBlueRim.rotation.x = Math.PI / 2;
    lidBlueRim.position.y = -0.13;
    lid.add(lidBlueRim);

    const lidGoldTrim = new THREE.Mesh(new THREE.TorusGeometry(0.92, 0.032, 12, 96), goldMaterial);
    lidGoldTrim.rotation.x = Math.PI / 2;
    lidGoldTrim.position.y = 0.13;
    lid.add(lidGoldTrim);

    const lidRing = new THREE.Mesh(new THREE.TorusGeometry(0.34, 0.035, 12, 64), metalMaterial);
    lidRing.rotation.x = Math.PI / 2;
    lidRing.position.y = 0.19;
    lid.add(lidRing);

    lid.position.y = lid.userData.baseY;
    group.add(lid);

    const handle = new THREE.Group();
    const createRod = (start, end, radius = 0.045) => {
        const from = new THREE.Vector3(...start);
        const to = new THREE.Vector3(...end);
        const direction = to.clone().sub(from);
        const rod = new THREE.Mesh(new THREE.CylinderGeometry(radius, radius, direction.length(), 16), metalMaterial);

        rod.position.copy(from).add(to).multiplyScalar(0.5);
        rod.quaternion.setFromUnitVectors(new THREE.Vector3(0, 1, 0), direction.normalize());

        return rod;
    };

    [-1, 1].forEach((side) => {
        const outerX = side * 1.18;
        const innerX = side * 0.66;

        handle.add(createRod([outerX, -0.36, 0], [outerX, 2.2, 0]));
        handle.add(createRod([outerX, 2.2, 0], [innerX, 2.86, 0]));
        handle.add(createRod([innerX, 2.86, 0], [innerX, 3.34, 0]));

        [-0.05, 0.72, 1.46].forEach((y) => {
            const clamp = new THREE.Mesh(new THREE.CylinderGeometry(0.075, 0.075, 0.13, 20), goldMaterial);
            clamp.position.set(outerX, y, 0);
            handle.add(clamp);
        });

        const shoulderJoint = new THREE.Mesh(new THREE.SphereGeometry(0.07, 20, 14), metalMaterial);
        shoulderJoint.position.set(outerX, 2.2, 0);
        handle.add(shoulderJoint);
    });

    handle.add(createRod([-0.66, 3.34, 0], [0.66, 3.34, 0], 0.04));

    const grip = new THREE.Mesh(new THREE.CylinderGeometry(0.105, 0.105, 1.16, 28), goldMaterial);
    grip.rotation.z = Math.PI / 2;
    grip.position.y = 3.38;
    handle.add(grip);

    [-0.42, -0.14, 0.14, 0.42].forEach((x) => {
        const scallop = new THREE.Mesh(new THREE.SphereGeometry(0.105, 20, 14), goldMaterial);
        scallop.scale.y = 0.72;
        scallop.position.set(x, 3.31, 0);
        handle.add(scallop);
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
            const dropOrder = tiers.length - index - 1;

            tier.position.y = tier.userData.baseY - (openFactor * dropOrder * 0.18);
            tier.rotation.y = openFactor * (index - 1) * 0.14;
        });

        lid.position.y = lid.userData.baseY + (openFactor * 0.1);
        lid.rotation.z = openFactor * 0.03;
        shadow.scale.setScalar(1 + openFactor * 0.12);

        renderer.render(scene, camera);
    };

    animate();
}
