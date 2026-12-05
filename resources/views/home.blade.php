<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tiffin Harian — Makanan rumah dihantar di Melaka</title>
    <meta name="description" content="Pakej makan tengah hari dan malam Isnin hingga Jumaat, dihantar terus ke lokasi anda di Melaka.">
    <link rel="icon" type="image/png" href="/images/tiffin-harian-logo.png">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="/css/tiffin.css">
</head>
<body>
    <header class="site-header">
        <div class="container nav">
            <a class="brand" href="#top" aria-label="Tiffin Harian">
                <img class="brand-logo" src="/images/tiffin-harian-logo.png" alt="Logo Tiffin Harian">
                <span>Tiffin Harian<small>Melaka</small></span>
            </a>
            <nav class="nav-links" aria-label="Navigasi utama">
                <a href="#pakej">Pakej</a>
                <a href="#menu">Menu</a>
                <a href="#delivery">Delivery</a>
                <a href="#order">Order</a>
            </nav>
            <a class="btn btn-primary btn-small" href="#order">Tempah sekarang</a>
        </div>
    </header>

    <main id="top">
        <section class="hero">
            <div class="container hero-grid">
                <div>
                    <span class="eyebrow">Isnin hingga Jumaat di Melaka</span>
                    <h1>Makanan rumah, <em>dihantar</em> dalam tiffin.</h1>
                    <p class="hero-copy">Busy sampai tak sempat keluar lunch? Penat balik kerja dan tak nak masak? Tiffin Harian menyediakan lunch dan dinner yang kemas, berkualiti dan terus sampai ke tempat anda.</p>
                    <div class="hero-actions">
                        <a class="btn btn-primary" href="#order">Pilih pakej saya</a>
                        <a class="btn btn-secondary" href="#menu">Lihat menu mingguan</a>
                    </div>
                    <div class="hero-note">
                        <span><i></i>Masakan rumah</span>
                        <span><i></i>Bekas tiffin mesra alam</span>
                        <span><i></i>Order melalui WhatsApp</span>
                    </div>
                </div>
                <div class="hero-visual" aria-label="Editorial food photography dan ilustrasi tiffin">
                    <div class="leaf leaf-one"></div>
                    <div class="leaf leaf-two"></div>
                    <div class="photo-card photo-main">
                        <img src="https://images.unsplash.com/photo-1512058564366-18510be2db19?auto=format&fit=crop&w=900&q=82" alt="Hidangan nasi dan lauk di atas meja">
                    </div>
                    <div class="photo-card photo-small">
                        <img src="https://images.unsplash.com/photo-1540189549336-e6e99c3679fe?auto=format&fit=crop&w=520&q=82" alt="Hidangan sayur segar">
                    </div>
                    <div class="tiffin-illustration" aria-hidden="true">
                        <div class="tiffin-handle"></div>
                        <div class="tiffin-knob"></div>
                        <div class="tiffin-tier tier-1"></div>
                        <div class="tiffin-tier tier-2"></div>
                        <div class="tiffin-tier tier-3"></div>
                    </div>
                    <div class="delivery-chip">
                        <strong>2 slot</strong>
                        <span>Lunch 11:00-12:30<br>Dinner 16:30-18:00</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="stats" aria-label="Ringkasan servis">
            <div class="container stats-grid">
                <div class="stat"><strong>{{ $packageCount }}</strong><span>Pakej berstruktur</span></div>
                <div class="stat"><strong>5</strong><span>Hari penghantaran</span></div>
                <div class="stat"><strong>{{ $containerCount }}</strong><span>Tiffin disahkan sistem</span></div>
                <div class="stat"><strong>2</strong><span>Slot lunch & dinner</span></div>
            </div>
        </section>

        <section class="section section-alt" id="pakej">
            <div class="container">
                <div class="section-head">
                    <div>
                        <div class="section-kicker">Pakej tiffin</div>
                        <h2>Pilih ikut cara anda makan.</h2>
                    </div>
                    <p class="section-copy">Setiap pakej direka untuk 5 hari bekerja, Isnin hingga Jumaat. Harga asas bermula mengikut pakej; delivery fee ditentukan mengikut zon lokasi.</p>
                </div>
                <div class="package-grid">
                    @foreach($packages as $package)
                        <article class="package-card {{ $package->is_featured ? 'featured' : '' }}">
                            <div class="package-top">
                                <h3>{{ $package->name }}</h3>
                                @if($package->is_featured)
                                    <span class="badge">Popular</span>
                                @endif
                            </div>
                            <p>{{ $package->description }}</p>
                            <div class="price">{{ $package->price }} <small>/ 5 hari</small></div>
                            <ul class="includes">
                                @foreach($package->includes ?? [] as $include)
                                    <li>{{ $include }}</li>
                                @endforeach
                            </ul>
                            <div class="servings">Sesuai untuk {{ $package->servings }} pax</div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="section">
            <div class="container">
                <div class="section-head">
                    <div>
                        <div class="section-kicker">Cara order</div>
                        <h2>Ringkas, jelas, tersusun.</h2>
                    </div>
                </div>
                <div class="process-grid">
                    <article class="process-card"><h3>Pilih pakej</h3><p>Pilih pakej dan slot masa lunch atau dinner yang sesuai dengan rutin anda.</p></article>
                    <article class="process-card"><h3>Pin lokasi</h3><p>Guna GPS atau drag pin pada peta supaya admin boleh susun laluan delivery dengan lebih tepat.</p></article>
                    <article class="process-card"><h3>Order direkod</h3><p>Sistem cipta nombor order dan anggaran jumlah sebelum anda confirm melalui WhatsApp.</p></article>
                    <article class="process-card"><h3>Tiffin dihantar</h3><p>Runner menghantar tiffin dan mengambil bekas kosong pada penghantaran seterusnya.</p></article>
                </div>
            </div>
        </section>

        <section class="section section-alt" id="menu">
            <div class="container">
                <div class="section-head">
                    <div>
                        <div class="section-kicker">Menu editorial</div>
                        <h2>Menu mingguan yang kemas.</h2>
                    </div>
                    <p class="section-copy">Menu dipaparkan mengikut tarikh supaya pelanggan tahu apa yang akan dimasak, dan admin boleh mengurusnya melalui Filament.</p>
                </div>
                <div class="menu-grid">
                    @forelse($menuDays as $menuDay)
                        <article class="menu-day {{ $menuDay->is_closed ? 'closed' : '' }}">
                            <div class="menu-date">
                                <strong>{{ $menuDay->service_date->format('d') }}</strong>
                                <span>{{ $menuDay->service_date->translatedFormat('D M') }}</span>
                            </div>
                            @if($menuDay->is_closed)
                                <h3>Cuti</h3>
                                <p>{{ $menuDay->notes ?: 'Tiada penghantaran pada tarikh ini.' }}</p>
                            @else
                                <h3>{{ $menuDay->main_dish }}</h3>
                                <p>{{ collect([$menuDay->vegetable_dish, $menuDay->side_dish, $menuDay->dessert])->filter()->implode(' + ') }}</p>
                            @endif
                            <div class="menu-note">Lunch & dinner</div>
                        </article>
                    @empty
                        <article class="menu-day"><h3>Menu akan datang</h3><p>Admin belum memuatkan menu minggu ini.</p></article>
                    @endforelse
                </div>
            </div>
        </section>

        <section class="section">
            <div class="container operations">
                <div class="ops-panel">
                    <div class="section-kicker">Operasi tiffin</div>
                    <h2>Bekas dijaga, pelanggan selesa.</h2>
                    <p>Setiap tiffin ada kod dan status dalam sistem. Ini membantu admin menjejak bekas yang keluar, pulang, dibersihkan atau rosak.</p>
                    <a class="btn btn-secondary" href="/admin">Masuk admin</a>
                </div>
                <div class="ops-list">
                    <div class="ops-item"><span class="ops-icon">01</span><div><h3>Kebersihan dahulu</h3><p>Pelanggan membersihkan sisa makanan sebelum bekas diserahkan semula kepada runner.</p></div></div>
                    <div class="ops-item"><span class="ops-icon">02</span><div><h3>Pertukaran harian</h3><p>Tiffin kosong diambil semasa runner menghantar tiffin seterusnya pada hari berikutnya.</p></div></div>
                    <div class="ops-item"><span class="ops-icon">03</span><div><h3>Rekod pergerakan</h3><p>Admin boleh merekod check-out, pulang, cuci atau rosak untuk kawalan inventori yang lebih baik.</p></div></div>
                </div>
            </div>
        </section>

        <section class="section section-alt" id="delivery">
            <div class="container">
                <div class="section-head">
                    <div>
                        <div class="section-kicker">Zon delivery</div>
                        <h2>Fee jelas mengikut kawasan.</h2>
                    </div>
                    <p class="section-copy">Caj delivery dalam borang order adalah anggaran untuk 5 hari. Admin boleh ubah zon dan caj melalui dashboard.</p>
                </div>
                <div class="zones-grid">
                    @foreach($zones as $zone)
                        <article class="zone-card">
                            <strong>{{ $zone->name }}</strong>
                            <p>{{ $zone->areas }}</p>
                            <div class="zone-fee"><span>{{ $zone->fee }}/hari</span><b>{{ 'RM'.number_format(($zone->fee_cents * 5) / 100, 0) }}/5 hari</b></div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="section order-section" id="order">
            <div class="container order-card">
                <div class="order-intro">
                    <div class="section-kicker">Tempahan</div>
                    <h2>Buat order, terus ke WhatsApp.</h2>
                    <p>Isi maklumat asas dan sistem akan cipta nombor order. Anda kemudiannya akan dibawa ke WhatsApp Jaja untuk pengesahan dan pembayaran.</p>
                    <div class="hours">
                        <div class="hour-row"><span>Lunch</span><b>11:00 pagi - 12:30 tengah hari</b></div>
                        <div class="hour-row"><span>Dinner</span><b>4:30 petang - 6:00 petang</b></div>
                        <div class="hour-row"><span>Hari</span><b>Isnin - Jumaat</b></div>
                    </div>
                </div>
                <form class="order-form" method="POST" action="{{ route('orders.store') }}">
                    @csrf
                    <div class="form-grid">
                        <div class="field">
                            <label for="customer_name">Nama</label>
                            <input id="customer_name" name="customer_name" value="{{ old('customer_name') }}" required placeholder="Nama anda">
                            @error('customer_name')<span class="error-text">{{ $message }}</span>@enderror
                        </div>
                        <div class="field">
                            <label for="phone">No telefon</label>
                            <input id="phone" name="phone" value="{{ old('phone') }}" required placeholder="01x-xxxxxxx">
                            @error('phone')<span class="error-text">{{ $message }}</span>@enderror
                        </div>
                        <div class="field">
                            <label for="package_id">Pakej</label>
                            <select id="package_id" name="package_id" required>
                                <option value="">Pilih pakej</option>
                                @foreach($packages as $package)
                                    <option value="{{ $package->id }}" data-price="{{ $package->price_cents }}" @selected(old('package_id') == $package->id)>{{ $package->name }} — {{ $package->price }}</option>
                                @endforeach
                            </select>
                            @error('package_id')<span class="error-text">{{ $message }}</span>@enderror
                        </div>
                        <div class="field">
                            <label for="delivery_zone_id">Zon delivery</label>
                            <select id="delivery_zone_id" name="delivery_zone_id" required>
                                <option value="">Pilih zon</option>
                                @foreach($zones as $zone)
                                    <option value="{{ $zone->id }}" data-fee="{{ $zone->fee_cents }}" @selected(old('delivery_zone_id') == $zone->id)>{{ $zone->name }} — {{ $zone->fee }}/hari</option>
                                @endforeach
                            </select>
                            @error('delivery_zone_id')<span class="error-text">{{ $message }}</span>@enderror
                        </div>
                        <div class="field">
                            <label for="meal_shift">Masa</label>
                            <select id="meal_shift" name="meal_shift" required>
                                <option value="lunch" @selected(old('meal_shift') === 'lunch')>Lunch</option>
                                <option value="dinner" @selected(old('meal_shift') === 'dinner')>Dinner</option>
                            </select>
                            @error('meal_shift')<span class="error-text">{{ $message }}</span>@enderror
                        </div>
                        <div class="field">
                            <label for="start_date">Tarikh mula</label>
                            <input id="start_date" type="date" name="start_date" value="{{ old('start_date') }}" min="{{ now()->toDateString() }}" required>
                            <span class="form-help">Pilih Isnin-Jumaat; pakej dikira untuk 5 hari bekerja.</span>
                            @error('start_date')<span class="error-text">{{ $message }}</span>@enderror
                        </div>
                        <div class="field full">
                            <label for="address">Alamat penghantaran</label>
                            <textarea id="address" name="address" required placeholder="Alamat penuh atau butiran lokasi">{{ old('address') }}</textarea>
                            @error('address')<span class="error-text">{{ $message }}</span>@enderror
                        </div>
                        <div class="field full">
                            <label>Lokasi GPS untuk delivery</label>
                            <div class="location-toolbar">
                                <button class="btn btn-secondary btn-small" type="button" id="useLocation">Guna lokasi saya</button>
                                <span class="form-help" id="locationStatus">Tekan butang GPS atau drag pin pada peta.</span>
                            </div>
                            <div class="location-map" id="locationMap" aria-label="Peta lokasi penghantaran"></div>
                            <input type="hidden" id="latitude" name="latitude" value="{{ old('latitude') }}">
                            <input type="hidden" id="longitude" name="longitude" value="{{ old('longitude') }}">
                            @error('latitude')<span class="error-text">{{ $message }}</span>@enderror
                            @error('longitude')<span class="error-text">{{ $message }}</span>@enderror
                        </div>
                        <div class="field full">
                            <label for="google_maps_url">Link Google Maps (optional)</label>
                            <input id="google_maps_url" name="google_maps_url" value="{{ old('google_maps_url') }}" placeholder="https://maps.google.com/...">
                            @error('google_maps_url')<span class="error-text">{{ $message }}</span>@enderror
                        </div>
                        <div class="field full">
                            <label for="notes">Nota (optional)</label>
                            <input id="notes" name="notes" value="{{ old('notes') }}" placeholder="Contoh: tak pedas, alergi, pintu guardhouse">
                            @error('notes')<span class="error-text">{{ $message }}</span>@enderror
                        </div>
                    </div>
                    <div class="estimate-box" id="orderEstimate" hidden>
                        <span>Anggaran 5 hari</span>
                        <strong id="estimateTotal">RM0.00</strong>
                        <small id="estimateBreakdown"></small>
                    </div>
                    <div class="form-footer">
                        <p>Order masih tertakluk pada pengesahan slot dan pembayaran penuh.</p>
                        <button class="btn btn-primary" type="submit">Cipta order & buka WhatsApp</button>
                    </div>
                </form>
            </div>
        </section>
    </main>

    <footer class="footer">
        <div class="container footer-grid">
            <div>
                <a class="brand" href="#top"><img class="brand-logo" src="/images/tiffin-harian-logo.png" alt="Logo Tiffin Harian"><span>Tiffin Harian<small>Selamat menjamu selera</small></span></a>
                <p>WhatsApp <a href="https://wa.me/60107126726">010-7126726</a> — Jaja</p>
            </div>
            <div>
                <a href="https://wa.me/60107126726">Order melalui WhatsApp</a><br>
                <a class="session-link" href="https://app.devin.ai/sessions/6f58cdae09434d37b7c5816edca5a7b0">Request changes</a>
            </div>
        </div>
    </footer>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" defer></script>
    <script src="/js/tiffin.js" defer></script>
</body>
</html>
