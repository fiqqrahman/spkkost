<!DOCTYPE html>
<html lang="id">
<?php
$campuses          = $campuses ?? [];
$results           = $results ?? [];
$mapLocations      = $mapLocations ?? [];
$currentPage       = $currentPage ?? 1;
$pageCount         = $pageCount ?? 1;
$totalResults      = $totalResults ?? count($results);
$selectedCampusId  = $selectedCampusId ?? 0;
$currentCampus     = $currentCampus ?? null;
$selectedLifestyle = $selectedLifestyle ?? $lifestyle ?? 'default';
?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Rekomendasi Kost Palangka Raya</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <style>
        * {
            font-family: 'Lexend', sans-serif !important;
        }

        .custom-campus-marker,
        .custom-kost-marker {
            background: none;
            border: none;
        }

        .leaflet-tooltip.kost-name-tooltip {
            max-width: 180px;
            overflow: hidden;
            border: 1px solid #c7d2fe;
            border-radius: 7px;
            background: rgba(255, 255, 255, .96);
            color: #312e81;
            padding: 3px 7px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, .18);
            font-size: 10px;
            font-weight: 700;
            line-height: 1.3;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .leaflet-tooltip-top.kost-name-tooltip::before {
            border-top-color: #c7d2fe;
        }
    </style>
</head>

<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col antialiased">

    <header class="bg-white border-b border-slate-200 sticky top-0 z-30 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-indigo-600 flex items-center justify-center text-white font-bold text-base shadow-sm">
                    P
                </div>
                <div>
                    <span class="font-bold text-slate-900 tracking-tight text-base block leading-none">Pencari Kost</span>
                    <span class="text-[10px] text-slate-500 font-medium tracking-wider">Kota Palangka Raya</span>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <?php if (session()->get('is_logged_in')): ?>
                    <div class="hidden sm:flex items-center gap-2 bg-slate-100 border border-slate-200 px-3 py-1.5 rounded-lg text-xs">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span class="text-slate-700 font-semibold"><?= esc(session()->get('username')) ?></span>
                        <span class="text-slate-400 font-normal">(<?= esc(session()->get('role')) ?>)</span>
                    </div>
                    <?php $roleDashboard = match (session()->get('role')) { 'tenant' => ['/tenant/dashboard', 'Dashboard Saya'], 'owner' => ['/owner/dashboard', 'Dashboard Pemilik'], 'association_admin' => ['/association/dashboard', 'Dashboard Asosiasi'], 'superadmin' => ['/superadmin/dashboard', 'Dashboard Superadmin'], default => ['/', 'Beranda'] }; ?>
                    <a href="<?= base_url($roleDashboard[0]) ?>" class="text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 px-3.5 py-2 rounded-lg transition"><?= esc($roleDashboard[1]) ?></a>
                    <a href="<?= base_url('/account/profile') ?>" class="text-xs font-semibold text-slate-700 underline">Profil akun</a>
                    <form method="POST" action="<?= base_url('/logout') ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 px-3.5 py-2 rounded-lg transition">
                            Keluar
                        </button>
                    </form>
                <?php else: ?>
                    <a href="<?= base_url('/login') ?>" class="text-xs font-semibold text-slate-700 hover:text-indigo-600 bg-slate-100 hover:bg-slate-200/70 border border-slate-200 px-4 py-2 rounded-lg transition">
                        Masuk / Daftar
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main class="flex-1 w-full max-w-[88rem] mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">

        <?php if (session()->getFlashdata('success')): ?>
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm p-4 rounded-xl font-medium flex items-center gap-2">
                <span>✓</span> <?= session()->getFlashdata('success') ?>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="bg-rose-50 border border-rose-200 text-rose-800 text-sm p-4 rounded-xl font-medium flex items-center gap-2">
                <span>⚠</span> <?= session()->getFlashdata('error') ?>
            </div>
        <?php endif; ?>

        <section class="relative bg-gradient-to-r from-indigo-900 via-indigo-800 to-slate-900 text-white rounded-2xl p-8 sm:p-10 shadow-sm overflow-hidden border border-indigo-950">
            <div class="absolute right-0 top-0 bottom-0 w-1/3 bg-indigo-500/10 pointer-events-none transform skew-x-12"></div>
            <div class="relative z-10 max-w-2xl space-y-3">
                <span class="inline-flex items-center gap-1.5 bg-indigo-500/20 text-indigo-200 border border-indigo-400/30 text-xs font-semibold px-3 py-1 rounded-full">
                    Sistem Pendukung Keputusan
                </span>
                <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight leading-tight">
                    Rekomendasi Kost Mahasiswa
                </h1>
                <p class="text-indigo-100/90 text-sm sm:text-base leading-relaxed font-normal">
                    Temukan pilihan kost ideal di Palangka Raya yang sesuai budget dan dekat dengan kampus kita.
                </p>
            </div>
        </section>

        <section class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5">
            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900 tracking-tight flex items-center gap-2">
                        Lokasi dan Kriteria
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">Atur lokasi kampus sasaran dan preset pembobotan kriteria di bawah ini</p>
                </div>
            </div>

            <form method="GET" action="<?= base_url('/') ?>" class="bg-slate-50 border border-slate-200 p-4 rounded-xl grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                <div class="md:col-span-5">
                    <label for="campus_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Patokan Kampus</label>
                    <select name="campus_id" id="campus_id" class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2 text-slate-800 text-sm focus:outline-none focus:border-indigo-600 focus:ring-1 focus:ring-indigo-600 transition">
                        <?php foreach ($campuses as $campus): ?>
                            <option value="<?= $campus['id'] ?>" <?= $campus['id'] == $selectedCampusId ? 'selected' : '' ?>>
                                <?= esc($campus['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="md:col-span-4">
                    <label for="lifestyle" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Kriteria</label>
                    <select name="lifestyle" id="lifestyle" class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2 text-slate-800 text-sm focus:outline-none focus:border-indigo-600 focus:ring-1 focus:ring-indigo-600 transition">
                        <option value="default" <?= $selectedLifestyle === 'default' ? 'selected' : '' ?>>Standar Berimbang Sistem</option>
                        <option value="mendang_mending" <?= $selectedLifestyle === 'mendang_mending' ? 'selected' : '' ?>>Terjangkau dan Terdekat</option>
                        <option value="anak_sultan" <?= $selectedLifestyle === 'anak_sultan' ? 'selected' : '' ?>>Anak Sultan</option>
                    </select>
                </div>

                <div class="md:col-span-3">
                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-5 py-2 rounded-lg text-sm transition shadow-xs cursor-pointer">
                        Terapkan Filter
                    </button>
                </div>
            </form>

            <div class="relative -mx-2 sm:-mx-3">
                <div id="map" class="h-[28rem] rounded-xl border border-slate-200 shadow-inner z-10 sm:h-[32rem] lg:h-[34rem] xl:h-[36rem]"></div>
            </div>
        </section>

        <section class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
            <div class="px-6 py-4 bg-slate-50/50 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900 tracking-tight">Peringkat Hasil Pencarian</h2>
                    <p class="text-xs text-slate-500">Urutan kelayakan kost teratas</p>
                    <p class="mt-1 text-[11px] text-slate-500">Kamar terpakai dihitung dari booking aktif yang sudah disetujui; pengajuan baru yang masih menunggu belum dihitung.</p>
                    <p class="mt-1 text-[11px] text-amber-700">Label “Belum diverifikasi asosiasi” menandai listing lama yang data usahanya belum diperiksa asosiasi.</p>
                </div>
                <span class="text-xs font-semibold bg-white border border-slate-200 px-3 py-1 rounded-full text-slate-600">
                    Total: <?= (int)$totalResults ?> Ditemukan
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[720px]">
                    <thead>
                        <tr class="bg-slate-100/70 text-slate-600 uppercase text-[11px] tracking-wider font-semibold border-b border-slate-200">
                            <th class="px-6 py-3.5 text-center w-20">Peringkat</th>
                            <th class="px-6 py-3.5">Informasi Kost & Fasilitas</th>
                            <th class="px-6 py-3.5 text-right w-40">Sewa / Bulan</th>
                            <th class="px-6 py-3.5 text-center w-36">Jarak Kampus</th>
                            <th class="px-6 py-3.5 text-center w-28 bg-indigo-50/40 text-indigo-900 font-bold border-l border-slate-200">Skor</th>
                            <th class="px-6 py-3.5 text-center w-36">Aksi Pemesanan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 text-sm">
                        <?php if (!empty($results)): ?>
                            <?php $rank = (($currentPage - 1) * 12) + 1;
                            foreach ($results as $row): ?>
                                <tr class="hover:bg-slate-50 transition duration-150">
                                    <td class="px-6 py-4 text-center font-bold">
                                        <?php if ($rank === 1): ?>
                                            <span class="inline-flex items-center bg-amber-100 text-amber-800 border border-amber-300 px-2.5 py-0.5 rounded text-[11px] font-bold">#1 Top</span>
                                        <?php else: ?>
                                            <span class="text-slate-500 text-sm">#<?= $rank ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-slate-900 text-base">
                                                <?= esc($row['name']) ?>
                                            </span>
                                            <?= ($row['is_full'] == 1) ?
                                                '<span class="bg-rose-100 text-rose-700 border border-rose-200 px-2 py-0.5 rounded text-[10px] font-semibold">Penuh</span>' :
                                                '<span class="bg-emerald-100 text-emerald-800 border border-emerald-200 px-2 py-0.5 rounded text-[10px] font-semibold">Tersedia</span>' ?>
                                            <?php if (($row['owner_verification_status'] ?? '') === 'approved'): ?>
                                                <span title="Data usaha pemilik sudah diperiksa asosiasi." class="bg-indigo-50 text-indigo-700 border border-indigo-200 px-2 py-0.5 rounded text-[10px] font-semibold">Terverifikasi asosiasi</span>
                                            <?php else: ?>
                                                <span title="Listing lama ini masih ditampilkan, tetapi data usaha pemilik belum diperiksa asosiasi." class="bg-amber-50 text-amber-800 border border-amber-200 px-2 py-0.5 rounded text-[10px] font-semibold">Belum diverifikasi asosiasi</span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="mt-1.5 text-xs font-medium text-slate-600">
                                            Kamar terpakai: <?= (int)($row['occupied_rooms'] ?? 0) ?> / <?= (int)($row['total_rooms'] ?? 1) ?>
                                            <span class="mx-1 text-slate-300">·</span>
                                            Tersisa: <span class="font-bold <?= (int)($row['available_rooms'] ?? 0) > 0 ? 'text-emerald-700' : 'text-rose-700' ?>"><?= (int)($row['available_rooms'] ?? 0) ?> kamar</span>
                                        </p>
                                        <div class="flex flex-wrap gap-1.5 mt-2">
                                            <?php if (!empty($row['features'])): ?>
                                                <?php foreach ($row['features'] as $feature): ?>
                                                    <span class="bg-slate-100 text-slate-600 border border-slate-200 text-[10px] px-2 py-0.5 rounded font-medium"><?= esc($feature) ?></span>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <span class="text-slate-400 text-xs italic">Tanpa data fasilitas</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-right font-semibold text-slate-900">
                                        Rp <?= number_format($row['price'], 0, ',', '.') ?>
                                    </td>
                                    <td class="px-6 py-4 text-center font-medium text-slate-600">
                                        <?= $row['distance'] ?> Km
                                    </td>
                                    <td class="px-6 py-4 text-center font-bold bg-indigo-50/20 text-indigo-700 text-base border-l border-slate-200">
                                        <?= $row['final_score'] ?>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <?php if ($row['is_full'] == 1): ?>
                                            <button disabled class="bg-slate-200 text-slate-500 text-xs font-semibold px-3 py-1.5 rounded-lg cursor-not-allowed">
                                                Kamar Penuh
                                            </button>
                                        <?php else: ?>
                                            <button type="button" data-booking-kost-id="<?= (int)$row['id'] ?>"
                                                class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold px-3.5 py-1.5 rounded-lg transition shadow-xs cursor-pointer">
                                                Ajukan Sewa
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php $rank++;
                            endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-slate-400 italic">Data kost tidak ditemukan.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($pageCount > 1): ?>
                <nav class="flex items-center justify-between gap-4 border-t border-slate-200 px-6 py-4" aria-label="Halaman rekomendasi">
                    <?php if ($currentPage > 1): ?>
                        <a class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50" href="<?= current_url() . '?' . http_build_query(array_merge($_GET, ['page' => $currentPage - 1])) ?>">Sebelumnya</a>
                    <?php else: ?><span></span><?php endif; ?>
                    <span class="text-sm text-slate-500">Halaman <?= (int)$currentPage ?> dari <?= (int)$pageCount ?></span>
                    <?php if ($currentPage < $pageCount): ?>
                        <a class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50" href="<?= current_url() . '?' . http_build_query(array_merge($_GET, ['page' => $currentPage + 1])) ?>">Berikutnya</a>
                    <?php else: ?><span></span><?php endif; ?>
                </nav>
            <?php endif; ?>
        </section>
    </main>

    <!-- Modal Booking Sewa -->
    <div id="bookingModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl border border-slate-200 max-w-lg w-full p-6 shadow-xl space-y-4 my-8">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900 tracking-tight flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-indigo-600"></span>
                        Formulir Pengajuan Sewa Unit
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5" id="modal-kost-title">Nama Kost Target</p>
                </div>
                <button type="button" onclick="closeBookingModal()" class="text-slate-400 hover:text-slate-600 text-lg font-bold px-2 py-1 cursor-pointer">&times;</button>
            </div>
            <form action="<?= base_url('/booking/submit') ?>" method="POST" enctype="multipart/form-data" class="space-y-4">
                <?= csrf_field() ?>
                <!-- Pastikan ID berikut sinkron dengan JavaScript -->
                <input type="hidden" id="booking_kost_id" name="kost_id" value="" required>

                <div>
                    <label for="occupant_count" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Jumlah Penghuni (Orang)</label>
                    <input type="number" id="occupant_count" name="occupant_count" value="1" min="1" max="5" required
                        class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3.5 py-2 text-slate-800 text-sm focus:outline-none focus:border-indigo-600 focus:bg-white transition">
                </div>
                <div>
                    <label for="campus_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Asal Perguruan Tinggi / Instansi</label>
                    <input type="text" id="campus_name" name="campus_name" required placeholder="Contoh: Universitas Palangka Raya (UPR)"
                        class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3.5 py-2 text-slate-800 text-sm focus:outline-none focus:border-indigo-600 focus:bg-white transition">
                </div>
                <div>
                    <label for="identity_doc" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Unggah Identitas Diri (KTP / KTM)</label>
                    <input type="file" name="identity_doc" id="identity_doc" accept="image/*,.pdf" required
                        class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-1.5 text-slate-700 text-xs focus:outline-none transition">
                    <p class="text-[10px] text-slate-400 mt-1">* Format diizinkan: JPG, PNG, WEBP, atau PDF (Maks 2MB).</p>
                </div>
                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" onclick="closeBookingModal()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-800 bg-slate-100 rounded-lg transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg transition shadow-xs cursor-pointer">
                        Kirim Pengajuan Booking
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="photoPreviewModal" class="fixed inset-0 z-[70] hidden items-center justify-center bg-slate-950/90 p-4" role="dialog" aria-modal="true" aria-label="Preview foto kost" onclick="if (event.target === this) closePhotoPreview()">
        <button type="button" onclick="closePhotoPreview()" class="absolute top-4 right-4 z-10 rounded-full bg-white/10 px-4 py-2 text-3xl leading-none text-white hover:bg-white/20" aria-label="Tutup preview">&times;</button>
        <figure class="flex max-h-full max-w-full flex-col items-center gap-3">
            <img id="photoPreviewImage" src="" alt="" class="max-h-[82vh] max-w-[94vw] rounded-xl object-contain shadow-2xl">
            <div class="flex flex-wrap items-center justify-center gap-3">
                <figcaption id="photoPreviewCaption" class="text-center text-sm font-medium text-white"></figcaption>
                <a id="photoPreviewDownload" href="#" download class="rounded-lg border border-white/20 bg-white px-4 py-2 text-xs font-semibold text-indigo-800 shadow-sm transition hover:bg-indigo-50">Download foto</a>
            </div>
        </figure>
    </div>

    <footer class="bg-white border-t border-slate-200 py-6 mt-12">
        <div class="max-w-7xl mx-auto px-4 text-center text-xs text-slate-500">
            &copy; <?= date('Y') ?> SPK Rekomendasi Kost Palangka Raya. All rights reserved.
        </div>
    </footer>

    <script>
        const campusInfo = <?= json_encode($currentCampus, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
        const kostLocations = <?= json_encode($mapLocations, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

        document.querySelectorAll('[data-booking-kost-id]').forEach(function(button) {
            button.addEventListener('click', function() {
                const kost = kostLocations.find(item => String(item.id) === button.dataset.bookingKostId);
                if (kost) openBookingModal(kost);
            });
        });

        function closePhotoPreview() {
            const modal = document.getElementById('photoPreviewModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.getElementById('photoPreviewImage').src = '';
            document.body.classList.remove('overflow-hidden');
        }

        function openPhotoPreview(src, caption) {
            const modal = document.getElementById('photoPreviewModal');
            const image = document.getElementById('photoPreviewImage');
            image.src = src;
            image.alt = caption;
            document.getElementById('photoPreviewCaption').textContent = caption;
            const downloadLink = document.getElementById('photoPreviewDownload');
            downloadLink.href = src;
            downloadLink.download = decodeURIComponent(new URL(src, window.location.href).pathname.split('/').pop() || 'foto-kost');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
            modal.querySelector('button').focus();
        }

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape' && !document.getElementById('photoPreviewModal').classList.contains('hidden')) {
                closePhotoPreview();
            }
        });

        if (campusInfo && campusInfo.latitude && campusInfo.longitude) {
            // Inisialisasi Peta berdasarkan Koordinat Kampus
            const map = L.map('map').setView([parseFloat(campusInfo.latitude), parseFloat(campusInfo.longitude)], 14);

            L.tileLayer('https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
            }).addTo(map);

            // Icon Marker Kampus
            const campusCustomIcon = L.divIcon({
                html: `<div class="flex items-center justify-center w-8 h-8 bg-rose-600 rounded-full shadow border-2 border-white text-white transform -translate-x-1/2 -translate-y-1/2"><svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg></div>`,
                className: 'custom-campus-marker',
                iconSize: [32, 32],
                iconAnchor: [16, 16]
            });

            const campusPopup = document.createElement('div');
            campusPopup.className = 'text-slate-900 p-1';
            const campusName = document.createElement('b');
            campusName.className = 'text-xs block uppercase text-rose-600';
            campusName.textContent = campusInfo.name || 'Kampus';
            campusPopup.appendChild(campusName);

            L.marker([parseFloat(campusInfo.latitude), parseFloat(campusInfo.longitude)], {
                    icon: campusCustomIcon
                })
                .addTo(map)
                .bindPopup(campusPopup)
                .openPopup();

            // Plotting Marker Kost
            if (Array.isArray(kostLocations) && kostLocations.length > 0) {
                const baseUrlUploads = '<?= base_url('uploads/kosts/') ?>';

                kostLocations.forEach(function(kost, index) {
                    const lat = parseFloat(kost.latitude);
                    const lng = parseFloat(kost.longitude);

                    if (!isNaN(lat) && !isNaN(lng)) {
                        const kostCustomIcon = L.divIcon({
                            html: `<div class="flex items-center justify-center w-7 h-7 bg-indigo-600 rounded-full shadow border-2 border-white text-white transform -translate-x-1/2 -translate-y-1/2 hover:scale-110 transition cursor-pointer"><svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg></div>`,
                            className: 'custom-kost-marker',
                            iconSize: [28, 28],
                            iconAnchor: [14, 14]
                        });

                        const marker = L.marker([lat, lng], {
                            icon: kostCustomIcon
                        }).addTo(map);

                        const nameLabel = document.createElement('span');
                        nameLabel.textContent = kost.name || 'Kost';
                        marker.bindTooltip(nameLabel, {
                            permanent: true,
                            direction: 'top',
                            offset: [0, -12],
                            opacity: 1,
                            className: 'kost-name-tooltip'
                        });

                        // Handling Parsing Gambar Safe-Fail
                        let photoList = [];
                        if (kost.images) {
                            if (Array.isArray(kost.images)) {
                                photoList = kost.images;
                            } else if (typeof kost.images === 'string') {
                                try {
                                    photoList = JSON.parse(kost.images);
                                } catch (e) {
                                    photoList = kost.images.split(',').map(s => s.trim());
                                }
                            }
                        }

                        const popupContent = document.createElement('div');
                        popupContent.className = 'space-y-2 text-slate-800 text-xs';
                        popupContent.style.minWidth = '230px';
                        popupContent.style.maxWidth = '280px';

                        const safePhotoNames = Array.isArray(photoList) ? photoList.filter(function(img) {
                            return typeof img === 'string' && /^[A-Za-z0-9_-]+\.(?:jpe?g|png|webp)$/i.test(img);
                        }).slice(0, 5) : [];

                        if (safePhotoNames.length > 0) {
                            const gallery = document.createElement('div');
                            gallery.className = 'grid grid-cols-2 gap-1.5';
                            safePhotoNames.forEach(function(img, photoIndex) {
                                const photoUrl = new URL(encodeURIComponent(img), baseUrlUploads).toString();
                                const photoButton = document.createElement('button');
                                photoButton.type = 'button';
                                photoButton.className = 'block cursor-zoom-in overflow-hidden rounded border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500';
                                photoButton.setAttribute('aria-label', 'Perbesar foto ' + (photoIndex + 1) + ' ' + (kost.name || 'kost'));
                                const thumbnail = document.createElement('img');
                                thumbnail.src = photoUrl;
                                thumbnail.alt = 'Foto ' + (photoIndex + 1) + ' ' + (kost.name || 'kost');
                                thumbnail.loading = 'lazy';
                                thumbnail.className = 'h-16 w-full object-cover';
                                photoButton.appendChild(thumbnail);
                                photoButton.addEventListener('click', function() {
                                    openPhotoPreview(photoUrl, (kost.name || 'Foto kost') + ' · ' + (photoIndex + 1) + '/' + safePhotoNames.length);
                                });
                                gallery.appendChild(photoButton);
                            });
                            popupContent.appendChild(gallery);
                        }

                        const header = document.createElement('div');
                        header.className = 'flex items-start justify-between gap-2 border-b border-slate-200 pb-2';
                        const title = document.createElement('b');
                        title.className = 'text-sm font-bold leading-snug text-indigo-800';
                        title.textContent = kost.name || 'Kost';
                        const rank = document.createElement('span');
                        rank.className = 'shrink-0 rounded-full bg-amber-50 px-2 py-1 text-[10px] font-bold text-amber-800';
                        rank.textContent = '#' + (index + 1);
                        header.append(title, rank);
                        popupContent.appendChild(header);

                        const verification = document.createElement('div');
                        verification.className = kost.owner_verification_status === 'approved'
                            ? 'inline-flex rounded-full bg-indigo-50 px-2 py-1 text-[10px] font-semibold text-indigo-700'
                            : 'inline-flex rounded-full bg-amber-50 px-2 py-1 text-[10px] font-semibold text-amber-800';
                        verification.textContent = kost.owner_verification_status === 'approved'
                            ? 'Usaha diverifikasi asosiasi'
                            : 'Listing lama · belum diverifikasi asosiasi';
                        popupContent.appendChild(verification);

                        const metrics = document.createElement('div');
                        metrics.className = 'grid grid-cols-2 gap-1.5';
                        const totalRooms = Number(kost.total_rooms || 1);
                        const occupiedRooms = Number(kost.occupied_rooms || 0);
                        const availableRooms = Number(kost.available_rooms || 0);
                        const distance = Number(kost.distance || 0);
                        const metricItems = [
                            ['Sewa / bulan', 'Rp ' + Number(kost.price || 0).toLocaleString('id-ID')],
                            ['Kamar tersisa', availableRooms + ' dari ' + totalRooms, occupiedRooms + ' booking aktif'],
                            ['Jarak kampus', distance.toFixed(2) + ' km'],
                            ['Skor rekomendasi', String(kost.final_score ?? '-')]
                        ];
                        metricItems.forEach(function(item) {
                            const box = document.createElement('div');
                            box.className = 'rounded-lg bg-slate-50 p-2';
                            const label = document.createElement('span');
                            label.className = 'block text-[9px] font-semibold uppercase tracking-wide text-slate-500';
                            label.textContent = item[0];
                            const value = document.createElement('strong');
                            value.className = 'mt-0.5 block text-[11px] text-slate-800';
                            value.textContent = item[1];
                            box.append(label, value);
                            if (item[2]) {
                                const note = document.createElement('span');
                                note.className = 'mt-0.5 block text-[9px] text-slate-500';
                                note.textContent = item[2];
                                box.appendChild(note);
                            }
                            metrics.appendChild(box);
                        });
                        popupContent.appendChild(metrics);

                        const features = Array.isArray(kost.feature_names) ? kost.feature_names.slice(0, 5) : [];
                        if (features.length > 0) {
                            const featureList = document.createElement('div');
                            featureList.className = 'flex flex-wrap gap-1';
                            features.forEach(function(featureName) {
                                const badge = document.createElement('span');
                                badge.className = 'rounded border border-slate-200 bg-white px-1.5 py-1 text-[9px] text-slate-600';
                                badge.textContent = featureName;
                                featureList.appendChild(badge);
                            });
                            popupContent.appendChild(featureList);
                        }

                        const bookingButton = document.createElement('button');
                        bookingButton.type = 'button';
                        bookingButton.className = kost.is_full === 1
                            ? 'w-full cursor-not-allowed rounded-lg bg-slate-200 px-3 py-2 text-xs font-semibold text-slate-500'
                            : 'w-full rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700';
                        bookingButton.textContent = kost.is_full === 1 ? 'Kamar penuh' : 'Ajukan sewa kost ini';
                        bookingButton.disabled = kost.is_full === 1;
                        bookingButton.addEventListener('click', function() {
                            openBookingModal(kost);
                        });
                        popupContent.appendChild(bookingButton);

                        marker.bindPopup(popupContent);
                    }
                });
            }
        }

        function openBookingModal(kost) {
            const inputKostId = document.getElementById('booking_kost_id');
            const titleElement = document.getElementById('modal-kost-title');

            if (inputKostId && kost) {
                inputKostId.value = kost.id || '';
                titleElement.innerText = 'Mengajukan sewa untuk unit: ' + (kost.name || '');
                document.getElementById('bookingModal').classList.remove('hidden');
            }
        }

        function closeBookingModal() {
            document.getElementById('bookingModal').classList.add('hidden');
        }
    </script>
</body>

</html>
