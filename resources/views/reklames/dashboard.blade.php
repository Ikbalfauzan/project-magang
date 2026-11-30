<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Visual Dashboard — Pencarian Lokasi Reklame</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS v4 CDN -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

    <!-- Leaflet CSS & JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
        }
        .font-mono {
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, monospace;
        }
        #map {
            height: 560px;
            width: 100%;
            z-index: 1;
        }
        .custom-pin {
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 9999px;
            font-weight: 700;
            font-size: 11px;
            color: #ffffff;
            border: 2.5px solid #ffffff;
            box-shadow: 0 3px 10px rgba(15, 23, 42, 0.35);
            transition: transform 0.15s ease;
        }
        .custom-pin:hover {
            transform: scale(1.12);
        }
    </style>
</head>
<body class="bg-slate-100/80 text-slate-800 antialiased min-h-screen flex flex-col">

    <!-- Header -->
    <header class="bg-white/95 backdrop-blur-md border-b border-slate-200/80 sticky top-0 z-30 shadow-2xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-blue-600 to-indigo-700 text-white flex items-center justify-center shadow-md shadow-blue-600/20">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-lg font-extrabold tracking-tight text-slate-900">VISUAL DASHBOARD</h1>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200/80">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                            Persegi 200m × 200m
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">Mesin Pencarian Lokasi Reklame (Terdekat → Terjauh) • Data Dummy Aktif</p>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                <span class="hidden sm:inline-flex items-center gap-1.5 text-xs text-slate-600 bg-slate-100 px-3.5 py-2 rounded-xl border border-slate-200/80">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4" />
                    </svg>
                    <span>Total Database:</span>
                    <strong id="totalDbCount" class="text-slate-900 font-bold">{{ $totalDatabaseCount }}</strong>
                    <span>titik</span>
                </span>
                <button
                    type="button"
                    id="openAddModalBtn"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 active:scale-[0.99] text-white text-sm font-semibold transition cursor-pointer shadow-sm"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    Tambah Data
                </button>
            </div>
        </div>
    </header>

    <main class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 flex-1 space-y-5">

        <!-- Search Bar Card -->
        <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 sm:p-5">
            <form id="searchForm" class="space-y-3" autocomplete="off">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="searchQueryInput" class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-slate-700">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        Cari Nama Tempat, Alamat, atau Nama Pemilik
                    </label>

                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-[11px] text-slate-400 font-medium mr-0.5">Contoh:</span>
                        <button
                            type="button"
                            data-quick-query="Alun-Alun Karawang, Karawang Barat, Jawa Barat"
                            data-quick-lat="-6.31030"
                            data-quick-lng="107.29317"
                            class="quick-chip inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200/80 text-xs font-semibold transition cursor-pointer"
                        >
                            Alun-Alun Karawang
                        </button>
                        <button
                            type="button"
                            data-quick-query="IQBAL"
                            class="quick-chip inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200/80 text-xs font-semibold transition cursor-pointer"
                        >
                            IQBAL
                        </button>
                        <button
                            type="button"
                            data-quick-query="Galuh Mas, Karawang"
                            class="quick-chip inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-slate-100 hover:bg-slate-200/70 text-slate-700 border border-slate-200 text-xs font-semibold transition cursor-pointer"
                        >
                            Galuh Mas Karawang
                        </button>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row gap-2.5">
                    <div class="relative flex-1">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            </svg>
                        </div>
                        <input
                            type="text"
                            id="searchQueryInput"
                            name="q"
                            value="{{ $initialQuery }}"
                            placeholder="Ketik nama tempat, jalan, atau nama pemilik (misal: Alun-Alun Karawang, Jl. Tuparev, Iqbal)..."
                            class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-300 bg-slate-50/70 focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-500/15 outline-none text-sm text-slate-900 transition"
                            required
                        />

                        <!-- Autocomplete Dropdown -->
                        <div
                            id="suggestionsDropdown"
                            class="hidden absolute left-0 right-0 mt-1.5 bg-white rounded-xl border border-slate-200 shadow-xl z-40 max-h-72 overflow-y-auto divide-y divide-slate-100"
                        ></div>
                    </div>

                    <div class="flex gap-2">
                        <button
                            type="submit"
                            id="searchBtn"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 active:scale-[0.99] text-white font-semibold text-sm shadow-sm shadow-blue-600/20 transition cursor-pointer flex-1 sm:flex-none"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            Pencarian
                        </button>

                        <button
                            type="button"
                            id="gpsBtn"
                            title="Gunakan Lokasi GPS Saya"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-sm transition cursor-pointer"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 2v3m0 14v3m10-10h-3M5 12H2m15.364 0a5.364 5.364 0 11-10.728 0 5.364 5.364 0 0110.728 0z" />
                                <circle cx="12" cy="12" r="2" fill="currentColor" />
                            </svg>
                            <span class="hidden md:inline">Lokasi Saya</span>
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                    <span class="inline-flex items-center gap-1.5 min-w-0">
                        <span class="w-2 h-2 rounded-full bg-blue-600 shrink-0"></span>
                        <span class="truncate">
                            Pusat area: <strong id="activeLocationLabel" class="text-slate-700">{{ $initialResult['location_name'] }}</strong>
                            <span id="activeCoordLabel" class="font-mono text-[11px] text-slate-400 ml-1">({{ sprintf('%.5f, %.5f', $initialResult['center']['lat'], $initialResult['center']['lng']) }})</span>
                        </span>
                    </span>
                    <span id="searchError" class="text-rose-600 font-semibold hidden"></span>
                </div>
            </form>
        </section>

        <!-- Main 2-Column Content -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

            <!-- Left Column: Results Accordion (Sesuai Sketsa) -->
            <section class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden flex flex-col">
                <div class="px-5 py-4 border-b border-slate-200 bg-slate-50/80 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Hasil Pencarian Reklame</h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Ditemukan <strong id="resultCount" class="text-blue-700 font-bold">{{ $initialResult['count'] }}</strong> titik dalam area 200m × 200m
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                        Terdekat → Terjauh
                    </span>
                </div>

                <div id="resultsContainer" class="divide-y divide-slate-200/80 max-h-[600px] overflow-y-auto">
                    <!-- Rendered via JS -->
                </div>
            </section>

            <!-- Right Column: Interactive Map -->
            <section class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50/80 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-sm font-bold text-slate-900">Peta Area Persegi 200m × 200m</h2>
                        <button
                            type="button"
                            id="recenterMapBtn"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-xs font-medium transition cursor-pointer"
                            title="Pusatkan peta ke area 200m × 200m"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
                            </svg>
                            Pusatkan
                        </button>
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-600 cursor-pointer select-none">
                        <input type="checkbox" id="showOutsideToggle" checked class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        Tampilkan titik di luar area
                    </label>
                </div>

                <div id="map"></div>

                <div class="px-5 py-3 bg-slate-50/80 border-t border-slate-200 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-slate-600">
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-full bg-blue-600 inline-block border border-white shadow-sm"></span>
                        <span>Titik Pencarian</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3.5 h-3.5 border-2 border-dashed border-blue-600 bg-blue-500/15 inline-block rounded-xs"></span>
                        <span>Batas Persegi 200m × 200m</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-full bg-emerald-600 inline-block border border-white shadow-sm"></span>
                        <span>Reklame Dalam Area</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-full bg-slate-400 inline-block border border-white shadow-sm"></span>
                        <span>Reklame Luar Area</span>
                    </div>
                </div>
            </section>

        </div>
    </main>

    <!-- Add Reklame Modal -->
    <div id="addModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50/70">
                <h3 class="text-base font-bold text-slate-900">Tambah Data Reklame</h3>
                <button type="button" id="closeAddModalBtn" class="text-slate-400 hover:text-slate-600 cursor-pointer p-1 rounded-lg hover:bg-slate-200/60 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form id="addReklameForm" class="p-5 space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama / Pemilik *</label>
                    <input type="text" name="owner_name" required placeholder="Contoh: PT MEDIA OUTDOOR" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:border-blue-500 focus:ring-4 focus:ring-blue-500/15 outline-none transition">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Ukuran Reklame *</label>
                    <input type="text" name="size" required placeholder="Contoh: 4 x 4 x 1 muka" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:border-blue-500 focus:ring-4 focus:ring-blue-500/15 outline-none transition">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Latitude *</label>
                        <input type="number" step="any" name="latitude" id="modalLatInput" required placeholder="-6.31030" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 font-mono text-sm focus:border-blue-500 focus:ring-4 focus:ring-blue-500/15 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Longitude *</label>
                        <input type="number" step="any" name="longitude" id="modalLngInput" required placeholder="107.29317" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 font-mono text-sm focus:border-blue-500 focus:ring-4 focus:ring-blue-500/15 outline-none transition">
                    </div>
                </div>

                <div>
                    <button type="button" id="fillCenterCoordsBtn" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200/80 text-xs font-semibold transition cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        </svg>
                        Isi dengan titik pusat pencarian saat ini
                    </button>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat / Keterangan Lokasi</label>
                    <input type="text" name="address" placeholder="Opsional: Jl. Pattimura No. 20" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:border-blue-500 focus:ring-4 focus:ring-blue-500/15 outline-none transition">
                </div>

                <div id="addFormError" class="text-xs text-rose-600 font-semibold hidden"></div>

                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" id="cancelAddModalBtn" class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer transition">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold cursor-pointer transition shadow-sm">
                        Simpan Data
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const initialData = @json($initialResult);
        const searchUrl = "{{ route('reklames.search') }}";
        const suggestUrl = "{{ route('reklames.suggest') }}";
        const storeUrl = "{{ route('reklames.store') }}";
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        let currentData = initialData;
        let expandedId = initialData.results.length > 0 ? initialData.results[0].id : null;
        let map = null;
        let layerGroup = null;
        let currentRectangle = null;
        let markerById = {};
        let suggestTimer = null;

        function initMap() {
            const googleStreets = L.tileLayer('https://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
                maxZoom: 20,
                subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
                attribution: '&copy; Google Maps'
            });

            const googleHybrid = L.tileLayer('https://{s}.google.com/vt/lyrs=s,h&x={x}&y={y}&z={z}', {
                maxZoom: 20,
                subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
                attribution: '&copy; Google Satellite'
            });

            const osm = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            });

            map = L.map('map', {
                center: [currentData.center.lat, currentData.center.lng],
                zoom: 17,
                layers: [googleStreets]
            });

            L.control.layers({
                'Google Maps': googleStreets,
                'Google Satelit': googleHybrid,
                'OpenStreetMap': osm
            }, null, { position: 'topright' }).addTo(map);

            layerGroup = L.layerGroup().addTo(map);

            map.on('click', function (e) {
                const coordText = `${e.latlng.lat.toFixed(5)}, ${e.latlng.lng.toFixed(5)}`;
                document.getElementById('searchQueryInput').value = coordText;
                performSearchByCoords(e.latlng.lat, e.latlng.lng, `Titik Peta (${coordText})`);
            });

            renderAll(false);
        }

        function createPinIcon(label, bgColor) {
            return L.divIcon({
                className: '',
                html: `<div class="custom-pin" style="width:28px;height:28px;background:${bgColor};">${label}</div>`,
                iconSize: [28, 28],
                iconAnchor: [14, 14],
                popupAnchor: [0, -14],
            });
        }

        function renderMap(animate = true) {
            layerGroup.clearLayers();
            markerById = {};

            const { center, bounds, results, outside_points } = currentData;

            const squareBounds = [
                [bounds.min_lat, bounds.min_lng],
                [bounds.max_lat, bounds.max_lng],
            ];
            currentRectangle = L.rectangle(squareBounds, {
                color: '#2563eb',
                weight: 2.5,
                dashArray: '6, 6',
                fillColor: '#3b82f6',
                fillOpacity: 0.12,
            }).addTo(layerGroup);

            const centerMarker = L.marker([center.lat, center.lng], {
                icon: createPinIcon('★', '#2563eb'),
                zIndexOffset: 1000,
            }).addTo(layerGroup);
            centerMarker.bindPopup(`
                <div class="text-xs">
                    <div class="font-bold text-blue-700">Titik Pencarian</div>
                    <div class="font-mono mt-0.5">${center.lat.toFixed(5)}, ${center.lng.toFixed(5)}</div>
                    <div class="text-slate-500 mt-1">Area: Persegi 200m × 200m</div>
                </div>
            `);

            const showOutside = document.getElementById('showOutsideToggle').checked;
            if (showOutside && Array.isArray(outside_points)) {
                outside_points.forEach((item) => {
                    const marker = L.marker([item.latitude, item.longitude], {
                        icon: createPinIcon('•', '#94a3b8'),
                        opacity: 0.8,
                    }).addTo(layerGroup);

                    marker.bindPopup(`
                        <div class="text-xs space-y-1">
                            <div class="font-bold text-slate-700">${escapeHtml(item.owner_name)} <span class="text-slate-400">(Luar Area)</span></div>
                            <div>Ukuran: <strong>${escapeHtml(item.size)}</strong></div>
                            <div class="font-mono">${escapeHtml(item.coordinate_text)}</div>
                            <div>Jarak: <strong>${escapeHtml(item.distance_label)}</strong></div>
                        </div>
                    `);
                });
            }

            results.forEach((item, index) => {
                const marker = L.marker([item.latitude, item.longitude], {
                    icon: createPinIcon(String(index + 1), '#059669'),
                    zIndexOffset: 500,
                }).addTo(layerGroup);

                marker.bindPopup(`
                    <div class="text-xs space-y-1">
                        <div class="font-bold text-emerald-700">#${index + 1} ${escapeHtml(item.owner_name)}</div>
                        <div>Ukuran: <strong>${escapeHtml(item.size)}</strong></div>
                        <div class="font-mono">${escapeHtml(item.coordinate_text)}</div>
                        <div>Jarak: <strong>${escapeHtml(item.distance_label)}</strong></div>
                    </div>
                `);

                marker.on('click', function () {
                    expandedId = item.id;
                    renderResults();
                });

                markerById[item.id] = marker;
            });

            map.invalidateSize();
            map.fitBounds(currentRectangle.getBounds().pad(0.28), { animate });
        }

        function renderResults() {
            const container = document.getElementById('resultsContainer');
            const countEl = document.getElementById('resultCount');
            const results = currentData.results || [];

            countEl.textContent = results.length;

            if (results.length === 0) {
                container.innerHTML = `
                    <div class="p-10 text-center space-y-2.5">
                        <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            </svg>
                        </div>
                        <p class="text-sm font-bold text-slate-700">Tidak ada reklame dalam area 200m × 200m</p>
                        <p class="text-xs text-slate-500 max-w-xs mx-auto">Coba geser titik lokasi pada peta atau klik tombol Contoh Lokasi PUPR di atas.</p>
                    </div>
                `;
                return;
            }

            container.innerHTML = results.map((item, index) => {
                const isExpanded = expandedId === item.id;
                return `
                    <div class="transition ${isExpanded ? 'bg-blue-50/45 border-l-4 border-l-blue-600' : 'bg-white hover:bg-slate-50/80 border-l-4 border-l-transparent'}">
                        <button
                            type="button"
                            onclick="toggleAccordion(${item.id})"
                            class="w-full px-5 py-3.5 flex items-center justify-between gap-3 text-left cursor-pointer"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-7 h-7 rounded-full bg-emerald-600 text-white text-xs font-bold flex items-center justify-center shrink-0 shadow-2xs">
                                    ${index + 1}
                                </span>
                                <div class="min-w-0">
                                    <div class="font-bold text-sm text-slate-900 truncate">- ${escapeHtml(item.owner_name)}</div>
                                    <div class="text-xs text-slate-500 truncate">${escapeHtml(item.size)}</div>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200/80">
                                    ${escapeHtml(item.distance_label)}
                                </span>
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-slate-400 transition-transform duration-200 ${isExpanded ? 'rotate-180 text-blue-600' : ''}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </button>

                        ${isExpanded ? `
                            <div class="px-5 pb-4 pt-1 space-y-3">
                                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-2xs">
                                    <table class="w-full text-xs text-left">
                                        <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                                            <tr>
                                                <th class="px-3.5 py-2.5 font-semibold">Ukuran Reklame</th>
                                                <th class="px-3.5 py-2.5 font-semibold">Koordinat</th>
                                                <th class="px-3.5 py-2.5 font-semibold">Jarak</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr class="text-slate-800">
                                                <td class="px-3.5 py-2.5 font-semibold">${escapeHtml(item.size)}</td>
                                                <td class="px-3.5 py-2.5 font-mono text-[11px]">${escapeHtml(item.coordinate_text)}</td>
                                                <td class="px-3.5 py-2.5 font-bold text-emerald-700">${escapeHtml(item.distance_label)}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                ${item.address ? `
                                    <p class="text-xs text-slate-500 flex items-center gap-1.5">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        </svg>
                                        <span>${escapeHtml(item.address)}</span>
                                    </p>
                                ` : ''}

                                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <button
                                            type="button"
                                            onclick="focusMarker(${item.id})"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer transition"
                                        >
                                            Fokus di Peta
                                        </button>
                                        <button
                                            type="button"
                                            onclick="copyCoordinate('${escapeHtml(item.coordinate_text)}', this)"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold cursor-pointer transition"
                                        >
                                            Salin
                                        </button>
                                        <a
                                            href="https://www.google.com/maps?q=${item.latitude},${item.longitude}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition"
                                        >
                                            Google Maps ↗
                                        </a>
                                    </div>
                                    <button
                                        type="button"
                                        onclick="deleteReklame(${item.id}, '${escapeHtml(item.owner_name)}')"
                                        class="px-2.5 py-1.5 rounded-lg text-rose-600 hover:bg-rose-50 text-xs font-semibold cursor-pointer transition"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        ` : ''}
                    </div>
                `;
            }).join('');
        }

        function renderAll(animate = true) {
            document.getElementById('activeLocationLabel').textContent = currentData.location_name || '-';
            document.getElementById('activeCoordLabel').textContent = `(${currentData.center.lat.toFixed(5)}, ${currentData.center.lng.toFixed(5)})`;
            renderResults();
            renderMap(animate);
        }

        window.toggleAccordion = function (id) {
            expandedId = expandedId === id ? null : id;
            renderResults();
            if (expandedId !== null && markerById[expandedId]) {
                markerById[expandedId].openPopup();
            }
        };

        window.focusMarker = function (id) {
            const marker = markerById[id];
            if (!marker) {
                return;
            }
            map.setView(marker.getLatLng(), 18, { animate: true });
            marker.openPopup();
        };

        window.copyCoordinate = async function (coordText, btn) {
            try {
                await navigator.clipboard.writeText(coordText);
                const original = btn.textContent;
                btn.textContent = 'Tersalin!';
                setTimeout(() => {
                    btn.textContent = original;
                }, 1400);
            } catch (e) {
                // Ignore clipboard fallback
            }
        };

        window.deleteReklame = async function (id, name) {
            if (!confirm(`Hapus data reklame milik "${name}"?`)) {
                return;
            }

            const response = await fetch(`/reklames/${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
            });

            if (response.ok) {
                const dbCountEl = document.getElementById('totalDbCount');
                dbCountEl.textContent = Math.max(0, parseInt(dbCountEl.textContent, 10) - 1);
                await performSearchByCoords(currentData.center.lat, currentData.center.lng, currentData.location_name || '');
            }
        };

        async function performSearch(queryText) {
            const errorEl = document.getElementById('searchError');
            const searchBtn = document.getElementById('searchBtn');
            errorEl.classList.add('hidden');
            errorEl.textContent = '';
            hideSuggestions();

            searchBtn.disabled = true;
            searchBtn.classList.add('opacity-70');

            try {
                const url = `${searchUrl}?q=${encodeURIComponent(queryText)}`;
                const response = await fetch(url, {
                    headers: { 'Accept': 'application/json' },
                });
                const payload = await response.json();

                if (!response.ok) {
                    errorEl.textContent = payload.message || 'Gagal melakukan pencarian.';
                    errorEl.classList.remove('hidden');
                    return;
                }

                currentData = payload;
                expandedId = payload.results.length > 0 ? payload.results[0].id : null;
                renderAll(true);
            } catch (err) {
                errorEl.textContent = 'Terjadi kesalahan jaringan saat mencari data.';
                errorEl.classList.remove('hidden');
            } finally {
                searchBtn.disabled = false;
                searchBtn.classList.remove('opacity-70');
            }
        }

        async function performSearchByCoords(lat, lng, locationName) {
            const errorEl = document.getElementById('searchError');
            errorEl.classList.add('hidden');
            errorEl.textContent = '';
            hideSuggestions();

            try {
                const url = `${searchUrl}?lat=${encodeURIComponent(lat)}&lng=${encodeURIComponent(lng)}&location_name=${encodeURIComponent(locationName)}`;
                const response = await fetch(url, {
                    headers: { 'Accept': 'application/json' },
                });
                const payload = await response.json();

                if (!response.ok) {
                    errorEl.textContent = payload.message || 'Gagal melakukan pencarian.';
                    errorEl.classList.remove('hidden');
                    return;
                }

                currentData = payload;
                expandedId = payload.results.length > 0 ? payload.results[0].id : null;
                renderAll(true);
            } catch (err) {
                errorEl.textContent = 'Terjadi kesalahan jaringan saat mencari data.';
                errorEl.classList.remove('hidden');
            }
        }

        function hideSuggestions() {
            const dropdown = document.getElementById('suggestionsDropdown');
            dropdown.classList.add('hidden');
            dropdown.innerHTML = '';
        }

        async function fetchSuggestions(query) {
            const dropdown = document.getElementById('suggestionsDropdown');
            if (query.trim().length < 2) {
                hideSuggestions();
                return;
            }

            try {
                const response = await fetch(`${suggestUrl}?q=${encodeURIComponent(query)}`, {
                    headers: { 'Accept': 'application/json' },
                });
                if (!response.ok) {
                    return;
                }
                const data = await response.json();
                const items = data.suggestions || [];

                if (items.length === 0) {
                    hideSuggestions();
                    return;
                }

                dropdown.innerHTML = items.map((item, idx) => {
                    const isReklame = item.type === 'reklame';
                    const badge = isReklame
                        ? '<span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">Reklame</span>'
                        : '<span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200 shrink-0">Tempat</span>';

                    return `
                        <button
                            type="button"
                            data-idx="${idx}"
                            class="suggestion-item w-full px-4 py-2.5 text-left hover:bg-slate-50 flex items-center justify-between gap-3 cursor-pointer transition"
                        >
                            <div class="min-w-0">
                                <div class="text-sm font-semibold text-slate-900 truncate">${escapeHtml(item.label)}</div>
                                <div class="text-xs text-slate-500 truncate">${escapeHtml(item.sublabel)}</div>
                            </div>
                            ${badge}
                        </button>
                    `;
                }).join('');

                dropdown.classList.remove('hidden');

                dropdown.querySelectorAll('.suggestion-item').forEach((btn) => {
                    btn.addEventListener('click', function () {
                        const selected = items[parseInt(btn.getAttribute('data-idx'), 10)];
                        document.getElementById('searchQueryInput').value = selected.label;
                        performSearchByCoords(selected.lat, selected.lng, selected.label);
                    });
                });
            } catch (e) {
                // Ignore transient suggestion error
            }
        }

        document.getElementById('searchQueryInput').addEventListener('input', function (e) {
            clearTimeout(suggestTimer);
            const val = e.target.value;
            suggestTimer = setTimeout(() => fetchSuggestions(val), 320);
        });

        document.addEventListener('click', function (e) {
            const input = document.getElementById('searchQueryInput');
            const dropdown = document.getElementById('suggestionsDropdown');
            if (!input.contains(e.target) && !dropdown.contains(e.target)) {
                hideSuggestions();
            }
        });

        document.getElementById('searchForm').addEventListener('submit', function (e) {
            e.preventDefault();
            performSearch(document.getElementById('searchQueryInput').value);
        });

        document.querySelectorAll('.quick-chip').forEach((chip) => {
            chip.addEventListener('click', function () {
                const query = chip.getAttribute('data-quick-query');
                const lat = chip.getAttribute('data-quick-lat');
                const lng = chip.getAttribute('data-quick-lng');
                document.getElementById('searchQueryInput').value = query;
                if (lat && lng) {
                    performSearchByCoords(parseFloat(lat), parseFloat(lng), query);
                } else {
                    performSearch(query);
                }
            });
        });

        document.getElementById('recenterMapBtn').addEventListener('click', function () {
            if (currentRectangle) {
                map.fitBounds(currentRectangle.getBounds().pad(0.28), { animate: true });
            }
        });

        document.getElementById('showOutsideToggle').addEventListener('change', function () {
            renderMap(false);
        });

        document.getElementById('gpsBtn').addEventListener('click', function () {
            const errorEl = document.getElementById('searchError');
            if (!navigator.geolocation) {
                errorEl.textContent = 'Browser tidak mendukung fitur GPS.';
                errorEl.classList.remove('hidden');
                return;
            }

            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    const coordText = `${pos.coords.latitude.toFixed(5)}, ${pos.coords.longitude.toFixed(5)}`;
                    document.getElementById('searchQueryInput').value = `Lokasi Saya (${coordText})`;
                    performSearchByCoords(pos.coords.latitude, pos.coords.longitude, 'Lokasi GPS Saya');
                },
                function () {
                    errorEl.textContent = 'Izin lokasi ditolak atau GPS tidak tersedia.';
                    errorEl.classList.remove('hidden');
                }
            );
        });

        // Modal controls
        const addModal = document.getElementById('addModal');
        function openAddModal() {
            addModal.classList.remove('hidden');
            addModal.classList.add('flex');
        }
        function closeAddModal() {
            addModal.classList.add('hidden');
            addModal.classList.remove('flex');
            document.getElementById('addFormError').classList.add('hidden');
        }

        document.getElementById('openAddModalBtn').addEventListener('click', openAddModal);
        document.getElementById('closeAddModalBtn').addEventListener('click', closeAddModal);
        document.getElementById('cancelAddModalBtn').addEventListener('click', closeAddModal);

        document.getElementById('fillCenterCoordsBtn').addEventListener('click', function () {
            document.getElementById('modalLatInput').value = currentData.center.lat.toFixed(5);
            document.getElementById('modalLngInput').value = currentData.center.lng.toFixed(5);
        });

        document.getElementById('addReklameForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const form = e.target;
            const errorEl = document.getElementById('addFormError');
            errorEl.classList.add('hidden');

            const body = {
                owner_name: form.owner_name.value,
                size: form.size.value,
                latitude: parseFloat(form.latitude.value),
                longitude: parseFloat(form.longitude.value),
                address: form.address.value || null,
            };

            const response = await fetch(storeUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify(body),
            });

            const payload = await response.json();
            if (!response.ok) {
                errorEl.textContent = payload.message || 'Periksa kembali input Anda.';
                errorEl.classList.remove('hidden');
                return;
            }

            form.reset();
            closeAddModal();
            const dbCountEl = document.getElementById('totalDbCount');
            dbCountEl.textContent = parseInt(dbCountEl.textContent, 10) + 1;
            await performSearchByCoords(currentData.center.lat, currentData.center.lng, currentData.location_name || '');
        });

        function escapeHtml(str) {
            if (str === null || str === undefined) {
                return '';
            }
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        document.addEventListener('DOMContentLoaded', initMap);
    </script>
</body>
</html>
