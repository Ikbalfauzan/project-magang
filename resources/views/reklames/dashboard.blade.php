<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Visual Dashboard — Pencarian Lokasi Reklame</title>
    <link rel="icon" type="image/webp" href="{{ asset('images/logo-pupr.webp') }}">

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
            height: 460px;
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
        @keyframes radar-spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(-360deg); }
        }
        @keyframes radar-pulse-ring {
            0% {
                r: 4;
                stroke-opacity: 0.85;
            }
            100% {
                r: 97;
                stroke-opacity: 0;
            }
        }
        .radar-sweep-arm {
            transform-origin: 100px 100px;
            animation: radar-spin 3.2s linear infinite;
        }
        .radar-pulse-circle {
            animation: radar-pulse-ring 2.4s ease-out infinite;
        }
        .radar-anim-off .radar-sweep-arm,
        .radar-anim-off .radar-pulse-circle {
            animation: none !important;
            opacity: 0 !important;
        }
        .radar-target-badge {
            background: rgba(30, 58, 138, 0.92);
            color: #bfdbfe;
            border: 1.5px solid #3b82f6;
            font-family: 'JetBrains Mono', monospace;
            font-size: 10px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 9999px;
            white-space: nowrap;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.35);
        }
        @keyframes reklame-pin-ripple {
            0% {
                transform: scale(1);
                opacity: 0.8;
            }
            100% {
                transform: scale(2.2);
                opacity: 0;
            }
        }
        .reklame-pin-pulse {
            position: absolute;
            inset: 0;
            border-radius: 9999px;
            background: rgba(22, 163, 74, 0.42);
            border: 1.5px solid rgba(22, 163, 74, 0.85);
            animation: reklame-pin-ripple 1.8s ease-out infinite;
            pointer-events: none;
        }
    </style>
</head>
<body class="bg-slate-100/80 text-slate-800 antialiased min-h-screen flex">

    @include('partials.sidebar', ['showDashboardActions' => true])

    <div class="flex-1 min-w-0 flex flex-col">
        <!-- Slim Top Status Bar -->
        <header class="bg-white/95 backdrop-blur-md border-b-2 border-[#F6B60B]/70 sticky top-0 z-20 shadow-2xs">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        onclick="toggleSidebar(true)"
                        class="lg:hidden p-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-[#1B2D62] cursor-pointer"
                        aria-label="Buka menu"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-lg sm:text-xl font-extrabold tracking-tight text-[#1B2D62]">Peta Lokasi Reklame</h1>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-[#1B2D62]/10 text-[#1B2D62] border border-[#1B2D62]/20">
                                <span class="w-2 h-2 rounded-full bg-[#F6B60B]"></span>
                                Radius 200 Meter
                            </span>
                        </div>
                        <p class="text-sm text-slate-600 mt-0.5">
                            Data resmi Google Sheet (Status: Konfirmasi)
                            <span class="mx-1.5 text-slate-300">•</span>
                            Diperbarui: <strong id="lastSyncedLabel" class="text-[#1B2D62]">{{ $lastSyncedAt ?? 'Belum pernah' }}</strong>
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 text-sm text-[#1B2D62] bg-amber-50/90 px-3.5 py-2 rounded-xl border border-amber-300/70">
                        <span>Total Data:</span>
                        <strong id="totalDbCount" class="text-[#1B2D62] font-extrabold">{{ $totalDatabaseCount }}</strong>
                        <span>titik</span>
                    </span>
                </div>
            </div>
        </header>

        <main class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 flex-1 space-y-5">

        <!-- Search Bar Card -->
        <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6">
            <form id="searchForm" class="space-y-4" autocomplete="off">
                <div class="flex flex-wrap items-center justify-between gap-2.5">
                    <label for="searchQueryInput" class="inline-flex items-center gap-2 text-base font-bold text-[#1B2D62]">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-[#1B2D62]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        Cari Lokasi atau Nama Pemilik Reklame
                    </label>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs text-slate-500 font-semibold">Contoh Cepat:</span>
                        <button
                            type="button"
                            data-quick-query="Pusat Kota Karawang (Area ROIS PRAMONO)"
                            data-quick-lat="-6.30911"
                            data-quick-lng="107.30008"
                            class="quick-chip inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-[#1B2D62]/10 hover:bg-[#1B2D62]/15 text-[#1B2D62] border border-[#1B2D62]/20 text-xs font-bold transition cursor-pointer"
                        >
                            Pusat Karawang
                        </button>
                        <button
                            type="button"
                            data-quick-query="ROIS PRAMONO"
                            class="quick-chip inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold transition cursor-pointer"
                        >
                            ROIS PRAMONO
                        </button>
                        <button
                            type="button"
                            data-quick-query="Juni Andika"
                            class="quick-chip inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold transition cursor-pointer"
                        >
                            Juni Andika
                        </button>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row gap-3">
                    <div class="relative flex-1">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            </svg>
                        </div>
                        <input
                            type="text"
                            id="searchQueryInput"
                            name="q"
                            value="{{ $initialQuery }}"
                            placeholder="Ketik nama tempat, jalan, atau nama pemilik (contoh: Alun-Alun Karawang)..."
                            class="w-full pl-11 pr-4 py-3 rounded-xl border border-slate-300 bg-slate-50/70 focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-500/15 outline-none text-base text-slate-900 transition"
                            required
                        />

                        <!-- Autocomplete Dropdown -->
                        <div
                            id="suggestionsDropdown"
                            class="hidden absolute left-0 right-0 mt-1.5 bg-white rounded-xl border border-slate-200 shadow-xl z-40 max-h-80 overflow-y-auto divide-y divide-slate-100"
                        ></div>
                    </div>

                    <div class="flex gap-2.5">
                        <button
                            type="submit"
                            id="searchBtn"
                            class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-[#1B2D62] hover:bg-[#14224A] active:scale-[0.99] text-white font-bold text-base shadow-sm shadow-[#1B2D62]/20 border-b-2 border-[#F6B60B] transition cursor-pointer flex-1 sm:flex-none"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            Cari Sekarang
                        </button>

                        <button
                            type="button"
                            id="gpsBtn"
                            title="Gunakan Lokasi GPS Saya"
                            class="inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-bold text-sm transition cursor-pointer"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 2v3m0 14v3m10-10h-3M5 12H2m15.364 0a5.364 5.364 0 11-10.728 0 5.364 5.364 0 0110.728 0z" />
                                <circle cx="12" cy="12" r="2" fill="currentColor" />
                            </svg>
                            <span>Lokasi Saya</span>
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 text-sm text-slate-600">
                    <span class="inline-flex items-center gap-2 min-w-0">
                        <span class="w-2.5 h-2.5 rounded-full bg-blue-600 shrink-0"></span>
                        <span class="truncate">
                            Lokasi aktif: <strong id="activeLocationLabel" class="text-slate-900">{{ $initialResult['location_name'] }}</strong>
                            <span id="activeCoordLabel" class="font-mono text-xs text-slate-500 ml-1">({{ sprintf('%.5f, %.5f', $initialResult['center']['lat'], $initialResult['center']['lng']) }})</span>
                        </span>
                    </span>
                    <span id="searchError" class="text-rose-600 font-bold hidden"></span>
                </div>

                <!-- Search History Chips (Terpisah dari Daftar Hasil Radar) -->
                <div id="searchHistoryBar" class="hidden pt-2.5 border-t border-slate-100 flex flex-wrap items-center gap-2 text-xs">
                    <span class="inline-flex items-center gap-1.5 text-xs text-slate-500 font-bold mr-1">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Riwayat Pencarian:
                    </span>
                    <div id="searchHistoryItems" class="flex flex-wrap items-center gap-1.5"></div>
                    <button
                        type="button"
                        id="clearHistoryBtn"
                        class="ml-auto text-xs font-semibold text-slate-500 hover:text-rose-600 cursor-pointer transition"
                    >
                        Hapus riwayat
                    </button>
                </div>
            </form>
        </section>

        <!-- Layer 3: Interactive Radar Map (Full Width) -->
        <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 bg-slate-50/80 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="inline-flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-blue-600 animate-pulse"></span>
                        <h2 class="text-base font-bold text-slate-900">Peta Radar Reklame (Radius 200 Meter)</h2>
                    </div>

                    <button
                        type="button"
                        id="recenterMapBtn"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 text-slate-800 border border-slate-300 text-xs font-bold transition cursor-pointer"
                        title="Kembalikan peta ke tengah lingkaran radar"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
                        </svg>
                        Pusatkan Peta
                    </button>

                    <button
                        type="button"
                        id="radarLiveBtn"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-blue-50 text-slate-800 border border-slate-300 text-xs font-bold transition cursor-pointer"
                        title="Otomatis ikuti posisi GPS saat survei lapangan"
                    >
                        <span id="radarLiveDot" class="w-2.5 h-2.5 rounded-full bg-slate-400"></span>
                        <span id="radarLiveText">Ikuti Lokasi Saya</span>
                    </button>

                    <button
                        type="button"
                        id="toggleRadarAnimBtn"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-300 text-xs font-bold transition cursor-pointer"
                        title="Nyalakan / matikan animasi sapuan radar"
                    >
                        <span id="radarAnimDot" class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                        <span id="radarAnimText">Efek Radar: Aktif</span>
                    </button>
                </div>

                <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 cursor-pointer select-none">
                    <input type="checkbox" id="showOutsideToggle" checked class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                    Tampilkan titik di luar 200m
                </label>
            </div>

            <div id="map"></div>

            <div class="px-5 py-3.5 bg-slate-50/80 border-t border-slate-200 flex flex-wrap items-center gap-x-6 gap-y-2 text-xs font-medium text-slate-700">
                <div class="flex items-center gap-2">
                    <span class="w-3.5 h-3.5 rounded-full bg-blue-700 inline-block border border-white shadow-sm"></span>
                    <span>Titik Pencarian</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-4 h-4 rounded-full border-2 border-dashed border-blue-600 bg-blue-500/20 inline-block"></span>
                    <span>Jangkauan Radar 200 Meter</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-3.5 h-3.5 rounded-full bg-emerald-600 inline-block border border-white shadow-sm ring-2 ring-emerald-400/50"></span>
                    <span>Reklame Ditemukan</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-3.5 h-3.5 rounded-full bg-slate-400 inline-block border border-white shadow-sm"></span>
                    <span>Di Luar 200 Meter</span>
                </div>
            </div>
        </section>

        <!-- Layer 4: Daftar Reklame Terdeteksi (Full Width Below Map) -->
        <section id="detailSection" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
            <div class="px-5 py-4 border-b border-slate-200 bg-slate-50/80 flex flex-wrap items-center justify-between gap-2">
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-slate-900">
                        Daftar Reklame Terdeteksi di Sekitar:
                        <span id="detailLocationName" class="text-blue-700">{{ $initialResult['location_name'] }}</span>
                    </h2>
                    <p class="text-sm text-slate-600 mt-0.5">
                        Ditemukan <strong id="resultCount" class="text-blue-700 font-extrabold">{{ $initialResult['count'] }}</strong> reklame dalam jarak 200 meter (klik nama untuk melihat detail)
                    </p>
                </div>
                <span class="inline-flex items-center gap-1 text-xs font-bold px-3 py-1.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">
                    Urut: Terdekat → Terjauh
                </span>
            </div>

            <div id="resultsContainer" class="divide-y divide-slate-200/80">
                <!-- Rendered via JS -->
            </div>
        </section>
        </main>
    </div>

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

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Foto Lokasi Reklame (Opsional)</label>
                    <input type="file" name="photo" accept="image/*" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-600 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                </div>

                <div id="addFormError" class="text-xs text-rose-600 font-semibold hidden"></div>

                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" id="cancelAddModalBtn" class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer transition">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#1B2D62] hover:bg-[#14224A] text-white text-sm font-semibold border-b-2 border-[#F6B60B] cursor-pointer transition shadow-sm">
                        Simpan Data
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Photo Lightbox Modal -->
    <div id="photoLightboxModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/85 backdrop-blur-xs p-4">
        <div class="relative max-w-3xl w-full bg-white rounded-2xl overflow-hidden shadow-2xl">
            <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                <h4 id="lightboxTitle" class="text-sm font-bold text-slate-900 truncate">Foto Reklame</h4>
                <button type="button" id="closeLightboxBtn" class="text-slate-500 hover:text-slate-800 p-1 rounded-lg hover:bg-slate-200/70 cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="bg-slate-950 flex items-center justify-center max-h-[78vh]">
                <img id="lightboxImage" src="" alt="Foto Reklame" class="max-h-[78vh] w-auto object-contain">
            </div>
        </div>
    </div>

    <!-- Hidden inline file input for uploading photo to any existing billboard -->
    <input type="file" id="inlinePhotoInput" accept="image/*" class="hidden">

    <!-- Import Google Sheet / CSV / XLSX Modal -->
    <div id="importModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50 shrink-0">
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Import Data Reklame</h3>
                    <p class="text-sm text-slate-600">Tambahkan data dari Link Google Sheet atau file Excel (.xlsx) / CSV</p>
                </div>
                <button type="button" id="closeImportModalBtn" class="text-slate-400 hover:text-slate-700 p-1.5 rounded-lg hover:bg-slate-200/60 cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-6 overflow-y-auto space-y-5">
                <!-- Step 1: Choose Source -->
                <div id="importStep1" class="space-y-4">
                    <div class="grid grid-cols-2 gap-2 p-1 rounded-xl bg-slate-100 border border-slate-200">
                        <button type="button" id="tabImportUrlBtn" class="py-2.5 px-4 rounded-lg text-sm font-bold bg-white text-blue-700 shadow-xs cursor-pointer transition">
                            Link Google Sheet
                        </button>
                        <button type="button" id="tabImportFileBtn" class="py-2.5 px-4 rounded-lg text-sm font-bold text-slate-600 hover:text-slate-900 cursor-pointer transition">
                            Upload File Excel / CSV
                        </button>
                    </div>

                    <div id="importUrlPanel" class="space-y-2">
                        <label for="importSheetUrlInput" class="block text-sm font-bold text-slate-800">Link Google Sheet</label>
                        <input
                            type="url"
                            id="importSheetUrlInput"
                            placeholder="https://docs.google.com/spreadsheets/d/..."
                            class="w-full px-4 py-3 rounded-xl border border-slate-300 text-sm focus:border-blue-500 focus:ring-4 focus:ring-blue-500/15 outline-none transition"
                        >
                        <p class="text-xs text-slate-500">Pastikan akses Google Sheet sudah diatur ke <strong>Siapa saja yang memiliki link dapat melihat</strong>.</p>
                    </div>

                    <div id="importFilePanel" class="hidden space-y-2">
                        <label for="importFileInput" class="block text-sm font-bold text-slate-800">Pilih File (.xlsx atau .csv)</label>
                        <input
                            type="file"
                            id="importFileInput"
                            accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                            class="w-full px-4 py-3 rounded-xl border border-slate-300 text-sm text-slate-700 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer"
                        >
                        <p class="text-xs text-slate-500">Mendukung file Excel (.xlsx) atau CSV (.csv) maksimal 10 MB.</p>
                    </div>

                    <div id="importStep1Error" class="hidden rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm font-semibold text-rose-700"></div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" id="cancelImportStep1Btn" class="px-5 py-2.5 rounded-xl border border-slate-300 text-sm font-bold text-slate-700 hover:bg-slate-50 cursor-pointer transition">
                            Batal
                        </button>
                        <button type="button" id="previewImportBtn" class="px-5 py-2.5 rounded-xl bg-[#1B2D62] hover:bg-[#14224A] text-white text-sm font-bold border-b-2 border-[#F6B60B] cursor-pointer transition shadow-sm">
                            Muat &amp; Cek Kolom
                        </button>
                    </div>
                </div>

                <!-- Step 2: Column Mapping & Preview -->
                <div id="importStep2" class="hidden space-y-5">
                    <div class="rounded-xl bg-blue-50 border border-blue-200 px-4 py-3 flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-semibold text-blue-900">
                            Ditemukan <span id="importTotalRowsBadge" class="font-bold">0</span> baris data. Cocokkan kolom di bawah sebelum menyimpan.
                        </p>
                        <button type="button" id="backToImportStep1Btn" class="text-xs font-bold text-blue-700 hover:underline cursor-pointer">
                            &larr; Ganti Sumber Data
                        </button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="mapOwnerCol" class="block text-sm font-bold text-slate-800 mb-1">Nama Pemohon / Pemilik <span class="text-rose-600">*</span></label>
                            <select id="mapOwnerCol" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:border-blue-500 outline-none"></select>
                        </div>

                        <div>
                            <label for="mapSizeCol" class="block text-sm font-bold text-slate-800 mb-1">Ukuran Reklame</label>
                            <select id="mapSizeCol" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:border-blue-500 outline-none"></select>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-sm font-bold text-slate-800 mb-1.5">Format Kolom Koordinat <span class="text-rose-600">*</span></label>
                            <div class="flex flex-wrap gap-3">
                                <label class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700 cursor-pointer">
                                    <input type="radio" name="importCoordMode" value="single" checked class="text-blue-600">
                                    <span>1 Kolom Gabungan (Lat, Lng)</span>
                                </label>
                                <label class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700 cursor-pointer">
                                    <input type="radio" name="importCoordMode" value="split" class="text-blue-600">
                                    <span>2 Kolom Terpisah (Latitude &amp; Longitude)</span>
                                </label>
                            </div>
                        </div>

                        <div id="mapSingleCoordWrap" class="sm:col-span-2">
                            <label for="mapCoordCol" class="block text-sm font-bold text-slate-800 mb-1">Kolom Koordinat <span class="text-rose-600">*</span></label>
                            <select id="mapCoordCol" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:border-blue-500 outline-none"></select>
                        </div>

                        <div id="mapSplitLatWrap" class="hidden">
                            <label for="mapLatCol" class="block text-sm font-bold text-slate-800 mb-1">Kolom Latitude <span class="text-rose-600">*</span></label>
                            <select id="mapLatCol" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:border-blue-500 outline-none"></select>
                        </div>

                        <div id="mapSplitLngWrap" class="hidden">
                            <label for="mapLngCol" class="block text-sm font-bold text-slate-800 mb-1">Kolom Longitude <span class="text-rose-600">*</span></label>
                            <select id="mapLngCol" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:border-blue-500 outline-none"></select>
                        </div>

                        <div>
                            <label for="mapAddressCol" class="block text-sm font-bold text-slate-800 mb-1">Alamat / Lokasi (Opsional)</label>
                            <select id="mapAddressCol" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:border-blue-500 outline-none"></select>
                        </div>

                        <div>
                            <label for="mapResiCol" class="block text-sm font-bold text-slate-800 mb-1">No. Resi / Referensi (Opsional)</label>
                            <select id="mapResiCol" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:border-blue-500 outline-none"></select>
                        </div>

                        <div>
                            <label for="mapStatusCol" class="block text-sm font-bold text-slate-800 mb-1">Kolom Status (Opsional)</label>
                            <select id="mapStatusCol" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:border-blue-500 outline-none"></select>
                        </div>

                        <div>
                            <label for="mapStatusFilter" class="block text-sm font-bold text-slate-800 mb-1">Filter Status (Opsional)</label>
                            <input type="text" id="mapStatusFilter" placeholder="Kosongkan untuk import semua baris" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-blue-500 outline-none">
                        </div>
                    </div>

                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Contoh 5 Baris Pertama</p>
                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table id="importPreviewTable" class="min-w-full text-xs text-left text-slate-700">
                                <thead class="bg-slate-100 text-slate-800 font-bold"></thead>
                                <tbody class="divide-y divide-slate-200 bg-white"></tbody>
                            </table>
                        </div>
                    </div>

                    <div id="importStep2Error" class="hidden rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm font-semibold text-rose-700"></div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" id="cancelImportStep2Btn" class="px-5 py-2.5 rounded-xl border border-slate-300 text-sm font-bold text-slate-700 hover:bg-slate-50 cursor-pointer transition">
                            Batal
                        </button>
                        <button type="button" id="confirmImportBtn" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold cursor-pointer transition shadow-sm">
                            Simpan &amp; Import Data
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const initialData = @json($initialResult);
        const searchUrl = "{{ route('reklames.search') }}";
        const suggestUrl = "{{ route('reklames.suggest') }}";
        const syncUrl = "{{ route('reklames.sync') }}";
        const storeUrl = "{{ route('reklames.store') }}";
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        let currentData = initialData;
        let expandedId = initialData.results.length > 0 ? initialData.results[0].id : null;
        let map = null;
        let layerGroup = null;
        let targetLayerGroup = null;
        let currentCircle = null;
        let markerById = {};
        let suggestTimer = null;
        let radarAnimEnabled = true;
        let radarWatchId = null;
        let lastLiveCoords = null;
        let lastLiveFetchAt = 0;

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
            targetLayerGroup = L.layerGroup().addTo(map);

            map.on('click', function (e) {
                stopRadarLive();
                const coordText = `${e.latlng.lat.toFixed(5)}, ${e.latlng.lng.toFixed(5)}`;
                document.getElementById('searchQueryInput').value = coordText;
                performSearchByCoords(e.latlng.lat, e.latlng.lng, `Titik Peta (${coordText})`);
            });

            renderAll(false);
        }

        function createRadarSvgOverlay(bounds) {
            const svgNs = 'http://www.w3.org/2000/svg';
            const svg = document.createElementNS(svgNs, 'svg');
            svg.setAttribute('xmlns', svgNs);
            svg.setAttribute('viewBox', '0 0 200 200');
            svg.setAttribute('preserveAspectRatio', 'none');

            svg.innerHTML = `
                <defs>
                    <linearGradient id="radarSweepGrad" x1="50%" y1="0%" x2="92%" y2="28%">
                        <stop offset="0%" stop-color="#3b82f6" stop-opacity="0.46" />
                        <stop offset="65%" stop-color="#3b82f6" stop-opacity="0.15" />
                        <stop offset="100%" stop-color="#3b82f6" stop-opacity="0" />
                    </linearGradient>
                    <radialGradient id="radarGlowGrad" cx="50%" cy="50%" r="50%">
                        <stop offset="0%" stop-color="#3b82f6" stop-opacity="0.22" />
                        <stop offset="70%" stop-color="#2563eb" stop-opacity="0.06" />
                        <stop offset="100%" stop-color="#2563eb" stop-opacity="0" />
                    </radialGradient>
                </defs>
                <circle cx="100" cy="100" r="98" fill="url(#radarGlowGrad)" />
                <line x1="100" y1="2" x2="100" y2="198" stroke="#2563eb" stroke-opacity="0.28" stroke-width="0.8" stroke-dasharray="3 3" />
                <line x1="2" y1="100" x2="198" y2="100" stroke="#2563eb" stroke-opacity="0.28" stroke-width="0.8" stroke-dasharray="3 3" />
                <circle class="radar-pulse-circle" cx="100" cy="100" r="8" fill="none" stroke="#3b82f6" stroke-width="1.6" />
                <g class="radar-sweep-arm">
                    <path d="M 100 100 L 100 2 A 98 98 0 0 1 184.87 51 Z" fill="url(#radarSweepGrad)" />
                    <line x1="100" y1="100" x2="100" y2="2" stroke="#60a5fa" stroke-width="1.8" stroke-opacity="0.95" />
                </g>
            `;

            return L.svgOverlay(svg, bounds, {
                interactive: false,
                opacity: 1,
            });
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

        function createPulsingPinIcon(label, bgColor) {
            return L.divIcon({
                className: '',
                html: `
                    <div class="relative flex items-center justify-center" style="width:28px;height:28px;">
                        <span class="reklame-pin-pulse"></span>
                        <div class="custom-pin relative z-10" style="width:28px;height:28px;background:${bgColor};">${label}</div>
                    </div>
                `,
                iconSize: [28, 28],
                iconAnchor: [14, 14],
                popupAnchor: [0, -14],
            });
        }

        function renderTargetLine() {
            if (!targetLayerGroup) {
                return;
            }
            targetLayerGroup.clearLayers();

            const { center, results } = currentData;
            if (!Array.isArray(results) || results.length === 0 || expandedId === null) {
                return;
            }

            const selected = results.find((item) => item.id === expandedId);
            if (!selected) {
                return;
            }

            L.polyline(
                [
                    [center.lat, center.lng],
                    [selected.latitude, selected.longitude],
                ],
                {
                    color: '#1d4ed8',
                    weight: 3,
                    dashArray: '8, 6',
                    opacity: 0.9,
                    interactive: false,
                }
            ).addTo(targetLayerGroup);

            L.circleMarker([selected.latitude, selected.longitude], {
                radius: 20,
                color: '#2563eb',
                weight: 2.5,
                fillColor: '#60a5fa',
                fillOpacity: 0.16,
                interactive: false,
            }).addTo(targetLayerGroup);

            const midLat = (center.lat + selected.latitude) / 2;
            const midLng = (center.lng + selected.longitude) / 2;
            L.marker([midLat, midLng], {
                interactive: false,
                icon: L.divIcon({
                    className: '',
                    html: `<div class="radar-target-badge">Target: ${escapeHtml(selected.distance_label)}</div>`,
                    iconSize: [0, 0],
                }),
            }).addTo(targetLayerGroup);
        }

        function renderMap(animate = true, preserveZoom = false) {
            layerGroup.clearLayers();
            markerById = {};

            const { center, radius_m, results, outside_points } = currentData;
            const radius = radius_m || 200;

            currentCircle = L.circle([center.lat, center.lng], {
                radius,
                color: '#2563eb',
                weight: 2.5,
                fillColor: '#3b82f6',
                fillOpacity: 0.08,
                interactive: false,
            }).addTo(layerGroup);

            // Blue radar sweep + pulse SVG locked to exact geographic bounds
            createRadarSvgOverlay(currentCircle.getBounds()).addTo(layerGroup);

            // Thin concentric inner rings without meter labels
            [50, 100, 150].forEach((ringMeters) => {
                if (ringMeters < radius) {
                    L.circle([center.lat, center.lng], {
                        radius: ringMeters,
                        color: '#3b82f6',
                        weight: 1.2,
                        dashArray: '4, 4',
                        fill: false,
                        interactive: false,
                    }).addTo(layerGroup);
                }
            });

            const centerMarker = L.marker([center.lat, center.lng], {
                icon: createPinIcon('★', '#1d4ed8'),
                zIndexOffset: 1000,
            }).addTo(layerGroup);
            centerMarker.bindPopup(`
                <div class="text-xs">
                    <div class="font-bold text-blue-700">Pusat Radar</div>
                    <div class="font-mono mt-0.5">${center.lat.toFixed(5)}, ${center.lng.toFixed(5)}</div>
                    <div class="text-slate-500 mt-1">Jangkauan: Radius ${radius}m</div>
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
                        <div class="text-xs space-y-1.5 min-w-[200px]">
                            ${item.photo_url ? `<img src="${escapeHtml(item.photo_url)}" alt="${escapeHtml(item.owner_name)}" class="w-full h-24 object-cover rounded-lg border border-slate-200">` : ''}
                            <div class="font-bold text-slate-700">${escapeHtml(item.owner_name)} <span class="text-slate-400">(Luar Radar)</span></div>
                            <div>Ukuran: <strong>${escapeHtml(item.size)}</strong></div>
                            <div class="font-mono text-[11px]">${escapeHtml(item.coordinate_text)}</div>
                            <div>Jarak: <strong>${escapeHtml(item.distance_label)}</strong></div>
                            <div class="pt-1 flex items-center gap-2 border-t border-slate-100">
                                <a href="${escapeHtml(item.street_view_url)}" target="_blank" rel="noopener noreferrer" class="text-blue-600 hover:underline font-semibold">Street View 360° ↗</a>
                                <a href="${escapeHtml(item.google_maps_url)}" target="_blank" rel="noopener noreferrer" class="text-slate-600 hover:underline font-semibold">Maps ↗</a>
                            </div>
                        </div>
                    `);
                });
            }

            results.forEach((item, index) => {
                const marker = L.marker([item.latitude, item.longitude], {
                    icon: createPulsingPinIcon(String(index + 1), '#16a34a'),
                    zIndexOffset: 500,
                }).addTo(layerGroup);

                marker.bindPopup(`
                    <div class="text-xs space-y-1.5 min-w-[210px]">
                        ${item.photo_url ? `<img src="${escapeHtml(item.photo_url)}" alt="${escapeHtml(item.owner_name)}" class="w-full h-24 object-cover rounded-lg border border-slate-200">` : ''}
                        <div class="font-bold text-emerald-700">#${index + 1} ${escapeHtml(item.owner_name)}</div>
                        <div>Ukuran: <strong>${escapeHtml(item.size)}</strong></div>
                        <div class="font-mono text-[11px]">${escapeHtml(item.coordinate_text)}</div>
                        <div>Jarak: <strong>${escapeHtml(item.distance_label)}</strong></div>
                        <div class="pt-1 flex items-center gap-2.5 border-t border-slate-100">
                            <a href="${escapeHtml(item.street_view_url)}" target="_blank" rel="noopener noreferrer" class="text-blue-600 hover:underline font-semibold">Street View 360° ↗</a>
                            <a href="${escapeHtml(item.google_maps_url)}" target="_blank" rel="noopener noreferrer" class="text-slate-600 hover:underline font-semibold">Google Maps ↗</a>
                        </div>
                    </div>
                `);

                marker.on('click', function () {
                    expandedId = item.id;
                    renderResults();
                    renderTargetLine();
                });

                markerById[item.id] = marker;
            });

            renderTargetLine();

            map.invalidateSize();
            if (preserveZoom) {
                map.panTo([center.lat, center.lng], { animate: true });
            } else {
                map.fitBounds(currentCircle.getBounds().pad(0.35), { animate });
            }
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
                        <p class="text-sm font-bold text-slate-700">Tidak ada reklame dalam radius 200m</p>
                        <p class="text-xs text-slate-500 max-w-xs mx-auto">Coba geser titik lokasi pada peta atau klik salah satu tombol contoh di atas.</p>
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
                            class="w-full px-5 py-4 flex items-center justify-between gap-3 text-left cursor-pointer"
                        >
                            <div class="flex items-center gap-3.5 min-w-0">
                                <span class="w-9 h-9 rounded-full bg-emerald-600 text-white text-sm font-bold flex items-center justify-center shrink-0 shadow-2xs">
                                    ${index + 1}
                                </span>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-bold text-base text-slate-900 truncate">${escapeHtml(item.owner_name)}</span>
                                        ${item.external_key
                                            ? `<span class="px-2.5 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200 font-mono text-xs font-semibold shrink-0">${escapeHtml(item.external_key)}</span>`
                                            : `<span class="px-2.5 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-200 text-xs font-semibold shrink-0">Input Manual</span>`
                                        }
                                    </div>
                                    <div class="text-sm text-slate-600 truncate mt-0.5">
                                        ${escapeHtml(item.size)}
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-2.5 shrink-0">
                                <span class="px-3 py-1.5 rounded-full text-sm font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                    ${escapeHtml(item.distance_label)}
                                </span>
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-slate-500 transition-transform duration-200 ${isExpanded ? 'rotate-180 text-blue-600' : ''}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </button>

                        ${isExpanded ? `
                            <div class="px-5 pb-5 pt-1">
                                <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-start">
                                    <!-- Media Card: Foto Asli atau Fallback Street View 360 -->
                                    <div class="md:col-span-4">
                                        ${item.photo_url ? `
                                            <div class="rounded-xl border border-slate-200 bg-white overflow-hidden shadow-2xs">
                                                <button
                                                    type="button"
                                                    onclick="openLightbox('${escapeHtml(item.photo_url)}', '${escapeHtml(item.owner_name)}')"
                                                    class="relative group w-full block cursor-pointer"
                                                    title="Klik untuk memperbesar foto"
                                                >
                                                    <img src="${escapeHtml(item.photo_url)}" alt="${escapeHtml(item.owner_name)}" class="w-full h-44 object-cover">
                                                    <span class="absolute bottom-2 right-2 px-2 py-1 rounded-md bg-slate-900/75 text-white text-[10px] font-semibold group-hover:bg-slate-900 transition">
                                                        Perbesar Foto
                                                    </span>
                                                </button>
                                                <div class="px-3 py-2 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-2 text-[11px]">
                                                    <button type="button" onclick="triggerPhotoUpload(${item.id})" class="font-semibold text-blue-600 hover:text-blue-800 cursor-pointer">
                                                        Ganti Foto
                                                    </button>
                                                    <button type="button" onclick="deletePhoto(${item.id})" class="font-semibold text-rose-600 hover:text-rose-800 cursor-pointer">
                                                        Hapus Foto
                                                    </button>
                                                </div>
                                            </div>
                                        ` : `
                                            <div class="rounded-xl border border-dashed border-slate-300 bg-gradient-to-br from-slate-50 to-blue-50/50 p-4 text-center space-y-2.5">
                                                <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center mx-auto">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                                    </svg>
                                                </div>
                                                <div>
                                                    <div class="text-xs font-bold text-slate-800">Belum Ada Foto Reklame</div>
                                                    <div class="text-[11px] text-slate-500 mt-0.5 font-mono">${escapeHtml(item.coordinate_text)}</div>
                                                </div>
                                                <div class="flex flex-col gap-1.5 pt-1">
                                                    <a
                                                        href="${escapeHtml(item.street_view_url)}"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-2xs transition"
                                                    >
                                                        <span>Lihat Street View 360° ↗</span>
                                                    </a>
                                                    <button
                                                        type="button"
                                                        onclick="triggerPhotoUpload(${item.id})"
                                                        class="w-full inline-flex items-center justify-center gap-1 px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold cursor-pointer transition"
                                                    >
                                                        + Upload Foto Reklame
                                                    </button>
                                                </div>
                                            </div>
                                        `}
                                    </div>

                                    <!-- Table & Action Buttons -->
                                    <div class="md:col-span-8 space-y-3">
                                        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-2xs">
                                            <table class="w-full text-sm text-left">
                                                <thead class="bg-slate-50 text-slate-700 border-b border-slate-200">
                                                    <tr>
                                                        <th class="px-4 py-3 font-bold">Ukuran Reklame</th>
                                                        <th class="px-4 py-3 font-bold">Titik Koordinat</th>
                                                        <th class="px-4 py-3 font-bold">Jarak</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr class="text-slate-900">
                                                        <td class="px-4 py-3 font-semibold">${escapeHtml(item.size)}</td>
                                                        <td class="px-4 py-3 font-mono text-xs">${escapeHtml(item.coordinate_text)}</td>
                                                        <td class="px-4 py-3 font-bold text-emerald-700">${escapeHtml(item.distance_label)}</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>

                                        ${item.address ? `
                                            <p class="text-sm text-slate-600 flex items-center gap-2">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                </svg>
                                                <span>${escapeHtml(item.address)}</span>
                                            </p>
                                        ` : ''}

                                        <div class="flex flex-wrap items-center justify-between gap-2.5 pt-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <button
                                                    type="button"
                                                    onclick="focusMarker(${item.id})"
                                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold cursor-pointer transition"
                                                >
                                                    Lihat di Peta
                                                </button>
                                                <button
                                                    type="button"
                                                    onclick="copyCoordinate('${escapeHtml(item.coordinate_text)}', this)"
                                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-sm font-semibold cursor-pointer transition"
                                                >
                                                    Salin Koordinat
                                                </button>
                                                <a
                                                    href="${escapeHtml(item.street_view_url)}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-blue-200 bg-blue-50 hover:bg-blue-100 text-blue-700 text-sm font-semibold transition"
                                                >
                                                    Buka Street View 360° ↗
                                                </a>
                                                <a
                                                    href="${escapeHtml(item.google_maps_url)}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-sm font-semibold transition"
                                                >
                                                    Buka Google Maps ↗
                                                </a>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                ${item.source === 'sheet' ? `
                                                    <span class="inline-flex items-center px-3 py-1.5 rounded-xl bg-slate-100 text-slate-600 border border-slate-200 text-xs font-semibold">
                                                        Sumber: Google Sheet
                                                    </span>
                                                ` : ''}
                                                <button
                                                    type="button"
                                                    onclick="deleteReklame(${item.id}, '${escapeHtml(item.owner_name)}', '${escapeHtml(item.external_key || '')}', '${escapeHtml(item.source)}')"
                                                    class="px-3.5 py-2 rounded-xl text-rose-600 hover:bg-rose-50 border border-rose-200 text-sm font-semibold cursor-pointer transition"
                                                >
                                                    Hapus Data Reklame
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        ` : ''}
                    </div>
                `;
            }).join('');
        }

        function renderAll(animate = true, preserveZoom = false) {
            const locName = currentData.location_name || '-';
            document.getElementById('activeLocationLabel').textContent = locName;
            document.getElementById('detailLocationName').textContent = locName;
            document.getElementById('activeCoordLabel').textContent = `(${currentData.center.lat.toFixed(5)}, ${currentData.center.lng.toFixed(5)})`;
            if (typeof currentData.total_database_count === 'number') {
                document.getElementById('totalDbCount').textContent = currentData.total_database_count;
            }
            if (currentData.last_synced_at) {
                document.getElementById('lastSyncedLabel').textContent = currentData.last_synced_at;
            }
            renderResults();
            renderMap(animate, preserveZoom);
        }

        window.toggleAccordion = function (id) {
            expandedId = expandedId === id ? null : id;
            renderResults();
            renderTargetLine();
            if (expandedId !== null && markerById[expandedId]) {
                markerById[expandedId].openPopup();
            }
        };

        window.focusMarker = function (id) {
            const marker = markerById[id];
            if (!marker) {
                return;
            }
            expandedId = id;
            renderResults();
            renderTargetLine();
            document.getElementById('map').scrollIntoView({ behavior: 'smooth', block: 'center' });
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

        window.deleteReklame = async function (id, name, resi = '', source = 'manual') {
            const label = resi ? `No. Resi: ${resi}` : 'Input Manual';
            const extraNote = source === 'sheet'
                ? '\n\nCatatan: Data di file Google Spreadsheet tidak ikut terhapus, dan titik ini tidak akan muncul lagi saat sinkronisasi.'
                : '';

            if (!confirm(`Yakin ingin menghapus data reklame "${name}" (${label})?${extraNote}`)) {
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
                await performSearchByCoords(currentData.center.lat, currentData.center.lng, currentData.location_name || '', { skipHistory: true });
            } else {
                const payload = await response.json().catch(() => ({}));
                alert(payload.message || 'Gagal menghapus data reklame.');
            }
        };

        const SEARCH_HISTORY_KEY = 'reklame_search_history_v1';

        function loadSearchHistory() {
            try {
                const raw = localStorage.getItem(SEARCH_HISTORY_KEY);
                const parsed = raw ? JSON.parse(raw) : [];
                return Array.isArray(parsed) ? parsed : [];
            } catch (e) {
                return [];
            }
        }

        function saveSearchHistoryItem(entry) {
            if (!entry || !entry.label) {
                return;
            }
            try {
                const existing = loadSearchHistory().filter((item) => {
                    return !(Math.abs(item.lat - entry.lat) < 0.00001 && Math.abs(item.lng - entry.lng) < 0.00001);
                });
                const updated = [entry, ...existing].slice(0, 5);
                localStorage.setItem(SEARCH_HISTORY_KEY, JSON.stringify(updated));
                renderSearchHistory();
            } catch (e) {
                // Ignore storage quota errors
            }
        }

        function removeSearchHistoryAt(idx) {
            try {
                const items = loadSearchHistory();
                items.splice(idx, 1);
                localStorage.setItem(SEARCH_HISTORY_KEY, JSON.stringify(items));
                renderSearchHistory();
            } catch (e) {
                // Ignore
            }
        }

        function renderSearchHistory() {
            const bar = document.getElementById('searchHistoryBar');
            const container = document.getElementById('searchHistoryItems');
            const items = loadSearchHistory();

            if (items.length === 0) {
                bar.classList.add('hidden');
                container.innerHTML = '';
                return;
            }

            bar.classList.remove('hidden');
            container.innerHTML = items.map((item, idx) => `
                <span class="inline-flex items-center gap-1 pl-2.5 pr-1 py-0.5 rounded-full bg-slate-100 hover:bg-slate-200/80 text-slate-700 border border-slate-200 text-[11px] font-medium transition">
                    <button
                        type="button"
                        onclick="selectHistoryItem(${idx})"
                        class="truncate max-w-[180px] cursor-pointer text-left"
                        title="${escapeHtml(item.label)}"
                    >
                        ${escapeHtml(item.label)}
                    </button>
                    <button
                        type="button"
                        onclick="removeHistoryItem(${idx})"
                        class="w-4 h-4 rounded-full hover:bg-slate-300/70 text-slate-400 hover:text-slate-700 flex items-center justify-center cursor-pointer"
                        title="Hapus dari riwayat"
                    >
                        ×
                    </button>
                </span>
            `).join('');
        }

        window.selectHistoryItem = function (idx) {
            const items = loadSearchHistory();
            const item = items[idx];
            if (!item) {
                return;
            }
            stopRadarLive();
            document.getElementById('searchQueryInput').value = item.label;
            performSearchByCoords(item.lat, item.lng, item.label);
        };

        window.removeHistoryItem = function (idx) {
            removeSearchHistoryAt(idx);
        };

        document.getElementById('clearHistoryBtn').addEventListener('click', function () {
            try {
                localStorage.removeItem(SEARCH_HISTORY_KEY);
                renderSearchHistory();
            } catch (e) {
                // Ignore
            }
        });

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
                saveSearchHistoryItem({
                    label: queryText,
                    lat: payload.center.lat,
                    lng: payload.center.lng,
                });
                renderAll(true);
            } catch (err) {
                errorEl.textContent = 'Terjadi kesalahan jaringan saat mencari data.';
                errorEl.classList.remove('hidden');
            } finally {
                searchBtn.disabled = false;
                searchBtn.classList.remove('opacity-70');
            }
        }

        async function performSearchByCoords(lat, lng, locationName, options = {}) {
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
                if (!options.skipHistory && !options.preserveZoom) {
                    saveSearchHistoryItem({
                        label: locationName || `${lat.toFixed(5)}, ${lng.toFixed(5)}`,
                        lat: payload.center.lat,
                        lng: payload.center.lng,
                    });
                }
                renderAll(true, Boolean(options.preserveZoom));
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
                        stopRadarLive();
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
            stopRadarLive();
            performSearch(document.getElementById('searchQueryInput').value);
        });

        document.querySelectorAll('.quick-chip').forEach((chip) => {
            chip.addEventListener('click', function () {
                stopRadarLive();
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
            if (currentCircle) {
                map.fitBounds(currentCircle.getBounds().pad(0.35), { animate: true });
            }
        });

        document.getElementById('toggleRadarAnimBtn').addEventListener('click', function () {
            radarAnimEnabled = !radarAnimEnabled;
            const mapEl = document.getElementById('map');
            const btn = document.getElementById('toggleRadarAnimBtn');
            const dot = document.getElementById('radarAnimDot');
            const text = document.getElementById('radarAnimText');

            if (radarAnimEnabled) {
                mapEl.classList.remove('radar-anim-off');
                btn.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-300 text-xs font-bold transition cursor-pointer';
                dot.className = 'w-2.5 h-2.5 rounded-full bg-blue-600';
                text.textContent = 'Efek Radar: Aktif';
            } else {
                mapEl.classList.add('radar-anim-off');
                btn.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-xs font-bold transition cursor-pointer';
                dot.className = 'w-2.5 h-2.5 rounded-full bg-slate-400';
                text.textContent = 'Efek Radar: Mati';
            }
        });

        function metersBetweenCoords(lat1, lng1, lat2, lng2) {
            const toRad = (deg) => (deg * Math.PI) / 180;
            const dLat = toRad(lat2 - lat1);
            const dLng = toRad(lng2 - lng1);
            const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
            return 6371000 * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
        }

        function stopRadarLive() {
            if (radarWatchId !== null && navigator.geolocation) {
                navigator.geolocation.clearWatch(radarWatchId);
                radarWatchId = null;
            }
            lastLiveCoords = null;
            const btn = document.getElementById('radarLiveBtn');
            const dot = document.getElementById('radarLiveDot');
            const text = document.getElementById('radarLiveText');
            btn.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-blue-50 text-slate-800 border border-slate-300 text-xs font-bold transition cursor-pointer';
            dot.className = 'w-2.5 h-2.5 rounded-full bg-slate-400';
            text.textContent = 'Ikuti Lokasi Saya';
        }

        document.getElementById('radarLiveBtn').addEventListener('click', function () {
            const errorEl = document.getElementById('searchError');
            errorEl.classList.add('hidden');

            if (radarWatchId !== null) {
                stopRadarLive();
                return;
            }

            if (!navigator.geolocation) {
                errorEl.textContent = 'Browser tidak mendukung fitur GPS.';
                errorEl.classList.remove('hidden');
                return;
            }

            const btn = document.getElementById('radarLiveBtn');
            const dot = document.getElementById('radarLiveDot');
            const text = document.getElementById('radarLiveText');
            btn.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white border border-blue-700 text-xs font-bold transition cursor-pointer shadow-sm';
            dot.className = 'w-2.5 h-2.5 rounded-full bg-white animate-ping';
            text.textContent = 'Mengikuti GPS: Aktif';

            lastLiveFetchAt = 0;
            lastLiveCoords = null;

            radarWatchId = navigator.geolocation.watchPosition(
                function (pos) {
                    const lat = pos.coords.latitude;
                    const lng = pos.coords.longitude;
                    const now = Date.now();
                    const isFirstFix = lastLiveCoords === null;
                    const movedMeters = isFirstFix ? 999 : metersBetweenCoords(lastLiveCoords.lat, lastLiveCoords.lng, lat, lng);

                    if (!isFirstFix && movedMeters < 5 && (now - lastLiveFetchAt) < 4000) {
                        return;
                    }

                    lastLiveCoords = { lat, lng };
                    lastLiveFetchAt = now;
                    const coordText = `${lat.toFixed(5)}, ${lng.toFixed(5)}`;
                    document.getElementById('searchQueryInput').value = `Radar Live (${coordText})`;
                    performSearchByCoords(lat, lng, 'Radar Live (GPS)', { preserveZoom: !isFirstFix });
                },
                function () {
                    stopRadarLive();
                    errorEl.textContent = 'Izin lokasi ditolak atau GPS tidak tersedia untuk Radar Live.';
                    errorEl.classList.remove('hidden');
                },
                { enableHighAccuracy: true, maximumAge: 3000, timeout: 10000 }
            );
        });

        document.getElementById('showOutsideToggle').addEventListener('change', function () {
            renderMap(false);
        });

        document.getElementById('gpsBtn').addEventListener('click', function () {
            stopRadarLive();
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
            toggleSidebar(false);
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

            const formData = new FormData(form);

            const response = await fetch(storeUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: formData,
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

        let pendingPhotoReklameId = null;
        const inlinePhotoInput = document.getElementById('inlinePhotoInput');

        window.triggerPhotoUpload = function (id) {
            pendingPhotoReklameId = id;
            inlinePhotoInput.value = '';
            inlinePhotoInput.click();
        };

        inlinePhotoInput.addEventListener('change', async function () {
            if (!pendingPhotoReklameId || !inlinePhotoInput.files || !inlinePhotoInput.files[0]) {
                return;
            }

            const formData = new FormData();
            formData.append('photo', inlinePhotoInput.files[0]);

            const response = await fetch(`/reklames/${pendingPhotoReklameId}/photo`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: formData,
            });

            if (response.ok) {
                const keepId = pendingPhotoReklameId;
                await performSearchByCoords(currentData.center.lat, currentData.center.lng, currentData.location_name || '');
                expandedId = keepId;
                renderResults();
            } else {
                const payload = await response.json().catch(() => ({}));
                alert(payload.message || 'Gagal mengunggah foto (maks 5MB, format gambar).');
            }
        });

        window.deletePhoto = async function (id) {
            if (!confirm('Hapus foto reklame ini?')) {
                return;
            }

            const response = await fetch(`/reklames/${id}/photo`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
            });

            if (response.ok) {
                await performSearchByCoords(currentData.center.lat, currentData.center.lng, currentData.location_name || '');
                expandedId = id;
                renderResults();
            }
        };

        const photoLightboxModal = document.getElementById('photoLightboxModal');
        window.openLightbox = function (url, title) {
            document.getElementById('lightboxImage').src = url;
            document.getElementById('lightboxTitle').textContent = `Foto Reklame — ${title}`;
            photoLightboxModal.classList.remove('hidden');
            photoLightboxModal.classList.add('flex');
        };
        document.getElementById('closeLightboxBtn').addEventListener('click', function () {
            photoLightboxModal.classList.add('hidden');
            photoLightboxModal.classList.remove('flex');
        });
        photoLightboxModal.addEventListener('click', function (e) {
            if (e.target === photoLightboxModal) {
                photoLightboxModal.classList.add('hidden');
                photoLightboxModal.classList.remove('flex');
            }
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

        document.getElementById('syncSheetBtn').addEventListener('click', async function () {
            toggleSidebar(false);
            const btn = document.getElementById('syncSheetBtn');
            const icon = document.getElementById('syncSheetIcon');
            const textEl = document.getElementById('syncSheetText');
            const errorEl = document.getElementById('searchError');

            btn.disabled = true;
            btn.classList.add('opacity-75');
            icon.classList.add('animate-spin');
            textEl.textContent = 'Menyinkronkan...';
            errorEl.classList.add('hidden');

            try {
                const response = await fetch(syncUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                });
                const payload = await response.json();

                if (!response.ok) {
                    errorEl.textContent = payload.message || 'Gagal sinkronisasi Google Sheet.';
                    errorEl.classList.remove('hidden');
                    return;
                }

                document.getElementById('totalDbCount').textContent = payload.total_database_count;
                document.getElementById('lastSyncedLabel').textContent = payload.synced_at;

                await performSearchByCoords(
                    currentData.center.lat,
                    currentData.center.lng,
                    currentData.location_name || '',
                    { skipHistory: true }
                );
            } catch (e) {
                errorEl.textContent = 'Gagal terhubung saat menyinkronkan Google Sheet.';
                errorEl.classList.remove('hidden');
            } finally {
                btn.disabled = false;
                btn.classList.remove('opacity-75');
                icon.classList.remove('animate-spin');
                textEl.textContent = 'Perbarui Data Sheet';
            }
        });

        // --- Import Google Sheet / CSV / XLSX Modal ---
        const importModal = document.getElementById('importModal');
        const openImportModalBtn = document.getElementById('openImportModalBtn');
        const closeImportModalBtn = document.getElementById('closeImportModalBtn');
        const cancelImportStep1Btn = document.getElementById('cancelImportStep1Btn');
        const cancelImportStep2Btn = document.getElementById('cancelImportStep2Btn');
        const tabImportUrlBtn = document.getElementById('tabImportUrlBtn');
        const tabImportFileBtn = document.getElementById('tabImportFileBtn');
        const importUrlPanel = document.getElementById('importUrlPanel');
        const importFilePanel = document.getElementById('importFilePanel');
        const importSheetUrlInput = document.getElementById('importSheetUrlInput');
        const importFileInput = document.getElementById('importFileInput');
        const importStep1 = document.getElementById('importStep1');
        const importStep2 = document.getElementById('importStep2');
        const importStep1Error = document.getElementById('importStep1Error');
        const importStep2Error = document.getElementById('importStep2Error');
        const previewImportBtn = document.getElementById('previewImportBtn');
        const backToImportStep1Btn = document.getElementById('backToImportStep1Btn');
        const confirmImportBtn = document.getElementById('confirmImportBtn');
        let importSourceMode = 'url';
        let activeImportToken = '';

        function setImportSourceMode(mode) {
            importSourceMode = mode;
            if (mode === 'url') {
                tabImportUrlBtn.className = 'py-2.5 px-4 rounded-lg text-sm font-bold bg-white text-blue-700 shadow-xs cursor-pointer transition';
                tabImportFileBtn.className = 'py-2.5 px-4 rounded-lg text-sm font-bold text-slate-600 hover:text-slate-900 cursor-pointer transition';
                importUrlPanel.classList.remove('hidden');
                importFilePanel.classList.add('hidden');
            } else {
                tabImportFileBtn.className = 'py-2.5 px-4 rounded-lg text-sm font-bold bg-white text-blue-700 shadow-xs cursor-pointer transition';
                tabImportUrlBtn.className = 'py-2.5 px-4 rounded-lg text-sm font-bold text-slate-600 hover:text-slate-900 cursor-pointer transition';
                importFilePanel.classList.remove('hidden');
                importUrlPanel.classList.add('hidden');
            }
        }

        function resetImportModal() {
            activeImportToken = '';
            importStep1Error.classList.add('hidden');
            importStep2Error.classList.add('hidden');
            importStep1.classList.remove('hidden');
            importStep2.classList.add('hidden');
            setImportSourceMode('url');
        }

        function closeImportModal() {
            importModal.classList.add('hidden');
            importModal.classList.remove('flex');
        }

        function populateImportSelect(selectId, headers, selectedIndex, required) {
            const select = document.getElementById(selectId);
            select.innerHTML = '';
            if (!required) {
                const emptyOpt = document.createElement('option');
                emptyOpt.value = '';
                emptyOpt.textContent = '-- Tidak Dipakai --';
                select.appendChild(emptyOpt);
            }
            headers.forEach(function (h) {
                const opt = document.createElement('option');
                opt.value = String(h.index);
                opt.textContent = h.name || ('Kolom ' + (h.index + 1));
                select.appendChild(opt);
            });
            if (selectedIndex !== null && selectedIndex !== undefined) {
                select.value = String(selectedIndex);
            }
        }

        function syncCoordModeFields() {
            const mode = document.querySelector('input[name="importCoordMode"]:checked')?.value || 'single';
            const singleWrap = document.getElementById('mapSingleCoordWrap');
            const latWrap = document.getElementById('mapSplitLatWrap');
            const lngWrap = document.getElementById('mapSplitLngWrap');
            if (mode === 'split') {
                singleWrap.classList.add('hidden');
                latWrap.classList.remove('hidden');
                lngWrap.classList.remove('hidden');
            } else {
                singleWrap.classList.remove('hidden');
                latWrap.classList.add('hidden');
                lngWrap.classList.add('hidden');
            }
        }

        document.querySelectorAll('input[name="importCoordMode"]').forEach(function (radio) {
            radio.addEventListener('change', syncCoordModeFields);
        });

        openImportModalBtn?.addEventListener('click', function () {
            resetImportModal();
            importModal.classList.remove('hidden');
            importModal.classList.add('flex');
        });
        closeImportModalBtn?.addEventListener('click', closeImportModal);
        cancelImportStep1Btn?.addEventListener('click', closeImportModal);
        cancelImportStep2Btn?.addEventListener('click', closeImportModal);
        tabImportUrlBtn?.addEventListener('click', function () { setImportSourceMode('url'); });
        tabImportFileBtn?.addEventListener('click', function () { setImportSourceMode('file'); });
        backToImportStep1Btn?.addEventListener('click', function () {
            importStep2.classList.add('hidden');
            importStep1.classList.remove('hidden');
        });

        previewImportBtn?.addEventListener('click', async function () {
            importStep1Error.classList.add('hidden');
            const formData = new FormData();
            if (importSourceMode === 'url') {
                const urlVal = importSheetUrlInput.value.trim();
                if (!urlVal) {
                    importStep1Error.textContent = 'Masukkan link Google Sheet terlebih dahulu.';
                    importStep1Error.classList.remove('hidden');
                    return;
                }
                formData.append('sheet_url', urlVal);
            } else {
                const file = importFileInput.files[0];
                if (!file) {
                    importStep1Error.textContent = 'Pilih file .csv atau .xlsx terlebih dahulu.';
                    importStep1Error.classList.remove('hidden');
                    return;
                }
                formData.append('file', file);
            }

            previewImportBtn.disabled = true;
            previewImportBtn.textContent = 'Memuat data...';

            try {
                const response = await fetch(@json(route('reklames.import.preview')), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: formData,
                });
                const payload = await response.json();
                if (!response.ok) {
                    importStep1Error.textContent = payload.message || 'Gagal membaca sumber data.';
                    importStep1Error.classList.remove('hidden');
                    return;
                }

                activeImportToken = payload.import_token;
                document.getElementById('importTotalRowsBadge').textContent = payload.total_rows;
                const auto = payload.auto_mapping || {};
                const headers = payload.headers || [];

                populateImportSelect('mapOwnerCol', headers, auto.owner_col, true);
                populateImportSelect('mapSizeCol', headers, auto.size_col, false);
                populateImportSelect('mapCoordCol', headers, auto.coord_col, false);
                populateImportSelect('mapLatCol', headers, auto.lat_col, false);
                populateImportSelect('mapLngCol', headers, auto.lng_col, false);
                populateImportSelect('mapAddressCol', headers, auto.address_col, false);
                populateImportSelect('mapResiCol', headers, auto.resi_col, false);
                populateImportSelect('mapStatusCol', headers, auto.status_col, false);
                document.getElementById('mapStatusFilter').value = '';

                const defaultCoordMode = (auto.lat_col !== null && auto.lat_col !== undefined && auto.lng_col !== null && auto.lng_col !== undefined && (auto.coord_col === null || auto.coord_col === undefined))
                    ? 'split'
                    : 'single';
                const coordRadio = document.querySelector('input[name="importCoordMode"][value="' + defaultCoordMode + '"]');
                if (coordRadio) {
                    coordRadio.checked = true;
                }
                syncCoordModeFields();

                const thead = document.querySelector('#importPreviewTable thead');
                const tbody = document.querySelector('#importPreviewTable tbody');
                thead.innerHTML = '';
                tbody.innerHTML = '';
                const headTr = document.createElement('tr');
                headers.forEach(function (h) {
                    const th = document.createElement('th');
                    th.className = 'px-3 py-2 whitespace-nowrap';
                    th.textContent = h.name || ('Kolom ' + (h.index + 1));
                    headTr.appendChild(th);
                });
                thead.appendChild(headTr);

                (payload.sample_rows || []).forEach(function (row) {
                    const tr = document.createElement('tr');
                    headers.forEach(function (h) {
                        const td = document.createElement('td');
                        td.className = 'px-3 py-2 whitespace-nowrap max-w-[180px] truncate';
                        td.textContent = row[h.index] ?? '';
                        tr.appendChild(td);
                    });
                    tbody.appendChild(tr);
                });

                importStep1.classList.add('hidden');
                importStep2.classList.remove('hidden');
            } catch (e) {
                importStep1Error.textContent = 'Terjadi kesalahan jaringan saat membaca data.';
                importStep1Error.classList.remove('hidden');
            } finally {
                previewImportBtn.disabled = false;
                previewImportBtn.textContent = 'Muat & Cek Kolom';
            }
        });

        confirmImportBtn?.addEventListener('click', async function () {
            importStep2Error.classList.add('hidden');
            const coordMode = document.querySelector('input[name="importCoordMode"]:checked')?.value || 'single';

            const body = {
                import_token: activeImportToken,
                owner_col: document.getElementById('mapOwnerCol').value,
                size_col: document.getElementById('mapSizeCol').value || null,
                coord_mode: coordMode,
                coord_col: coordMode === 'single' ? (document.getElementById('mapCoordCol').value || null) : null,
                lat_col: coordMode === 'split' ? (document.getElementById('mapLatCol').value || null) : null,
                lng_col: coordMode === 'split' ? (document.getElementById('mapLngCol').value || null) : null,
                address_col: document.getElementById('mapAddressCol').value || null,
                resi_col: document.getElementById('mapResiCol').value || null,
                status_col: document.getElementById('mapStatusCol').value || null,
                status_filter: document.getElementById('mapStatusFilter').value.trim() || null,
            };

            confirmImportBtn.disabled = true;
            confirmImportBtn.textContent = 'Mengimpor...';

            try {
                const response = await fetch(@json(route('reklames.import.store')), {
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
                    importStep2Error.textContent = payload.message || 'Gagal mengimpor data.';
                    importStep2Error.classList.remove('hidden');
                    return;
                }

                document.getElementById('totalDbCount').textContent = payload.total_database_count;
                closeImportModal();
                alert(payload.message);

                await performSearchByCoords(
                    currentData.center.lat,
                    currentData.center.lng,
                    currentData.location_name || '',
                    { skipHistory: true }
                );
            } catch (e) {
                importStep2Error.textContent = 'Terjadi kesalahan jaringan saat menyimpan data import.';
                importStep2Error.classList.remove('hidden');
            } finally {
                confirmImportBtn.disabled = false;
                confirmImportBtn.textContent = 'Simpan & Import Data';
            }
        });

        document.addEventListener('DOMContentLoaded', function () {
            renderSearchHistory();
            initMap();

            const urlParams = new URLSearchParams(window.location.search);
            const sidebarAction = urlParams.get('action');
            if (sidebarAction) {
                urlParams.delete('action');
                const cleanUrl = window.location.pathname + (urlParams.toString() ? '?' + urlParams.toString() : '');
                window.history.replaceState({}, '', cleanUrl);

                if (sidebarAction === 'add') {
                    document.getElementById('openAddModalBtn')?.click();
                } else if (sidebarAction === 'import') {
                    document.getElementById('openImportModalBtn')?.click();
                } else if (sidebarAction === 'sync') {
                    document.getElementById('syncSheetBtn')?.click();
                }
            }
        });
    </script>
</body>
</html>
