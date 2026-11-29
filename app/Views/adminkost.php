<!DOCTYPE html>
<?php
$myKosts          = $myKosts ?? [];
$incomingBookings = $incomingBookings ?? [];
$ownerVerification = $ownerVerification ?? null;
$ownerVerified = ($ownerVerification['status'] ?? null) === 'approved';
?>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Manajemen Pemilik Kost</title>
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
    </style>
</head>

<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col antialiased">

    <?= view('partials/dashboard_header') ?>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        <?php if (session()->getFlashdata('success')): ?>
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm p-4 rounded-xl font-medium flex items-center gap-2">
                <span>✓</span> <?= esc(session()->getFlashdata('success')) ?>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="bg-rose-50 border border-rose-200 text-rose-800 text-sm p-4 rounded-xl font-medium flex items-center gap-2">
                <span>⚠</span> <?= esc(session()->getFlashdata('error')) ?>
            </div>
        <?php endif; ?>

        <?php if (!$ownerVerified): ?>
            <section class="rounded-xl border border-amber-300 bg-amber-50 p-5 text-amber-950">
                <h2 class="font-bold">Verifikasi usaha kost diperlukan</h2>
                <p class="mt-1 text-sm">Lengkapi pengajuan verifikasi agar bisa mendaftarkan kost baru.</p>
                <a href="<?= base_url('/owner/verification') ?>" class="mt-3 inline-flex rounded-lg bg-amber-700 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-800">Buka Verifikasi Owner</a>
            </section>
        <?php elseif ($ownerVerification): ?>
            <div class="rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-sm font-semibold text-emerald-900">Usaha kost Anda sudah diverifikasi asosiasi.</div>
        <?php endif; ?>

        <section class="relative bg-gradient-to-r from-indigo-900 via-indigo-800 to-slate-900 text-white rounded-2xl p-8 sm:p-10 shadow-sm overflow-hidden border border-indigo-950">
            <div class="absolute right-0 top-0 bottom-0 w-1/3 bg-indigo-500/10 pointer-events-none transform skew-x-12"></div>
            <div class="relative z-10 max-w-2xl space-y-3">
                <span class="inline-flex items-center gap-1.5 bg-indigo-500/20 text-indigo-200 border border-indigo-400/30 text-xs font-semibold px-3 py-1 rounded-full">
                    Property Owner Center
                </span>
                <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight leading-tight">
                    Dashboard Pemilik Kost
                </h1>
                <p class="text-indigo-100/90 text-sm sm:text-base leading-relaxed font-normal">
                    Registrasikan properti, tinjau berkas pemesanan dari penyewa, serta verifikasi bukti transfer transaksi.
                </p>
            </div>
        </section>

        <?php if ($ownerVerified): ?>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <section class="lg:col-span-5 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4 flex flex-col justify-between h-full">
                <div>
                    <div class="border-b border-slate-100 pb-3 mb-4">
                        <h2 class="text-base font-bold text-slate-900 tracking-tight flex items-center gap-2">
                            Form Pendaftaran Kost
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">Isi rincian informasi dan spesifikasi properti</p>
                    </div>

                    <form id="saveForm" method="POST" action="<?= base_url('/owner/save') ?>" enctype="multipart/form-data" class="space-y-4">
                        <?= csrf_field() ?>
                        <div>
                            <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Nama Kost</label>
                            <input type="text" id="name" name="name" required maxlength="150" value="<?= esc(old('name', '')) ?>" placeholder="Contoh: Kost Kahayan Permai"
                                class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3.5 py-2 text-slate-800 text-sm focus:outline-none focus:border-indigo-600 focus:bg-white transition">
                        </div>

                        <div>
                            <label for="price" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Harga Sewa Bulanan (Rp)</label>
                            <input type="number" id="price" name="price" required value="<?= esc(old('price', '')) ?>" placeholder="Contoh: 850000" min="0"
                                class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3.5 py-2 text-slate-800 text-sm focus:outline-none focus:border-indigo-600 focus:bg-white transition">
                        </div>

                        <div>
                            <label for="total_rooms" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Jumlah Kamar Kost</label>
                            <input type="number" id="total_rooms" name="total_rooms" required min="1" max="500" step="1" value="<?= esc(old('total_rooms', '')) ?>" placeholder="Contoh: 10"
                                class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3.5 py-2 text-slate-800 text-sm focus:outline-none focus:border-indigo-600 focus:bg-white transition">
                            <p class="mt-1 text-[11px] text-slate-500">Masukkan jumlah seluruh kamar yang disewakan (maksimal 500).</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Fasilitas Kost</label>
                            <div class="space-y-2 bg-slate-50 p-3 rounded-lg border border-slate-200 text-xs">
                                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                                    <input type="checkbox" name="features[]" value="1" class="rounded text-indigo-600 border-slate-300 focus:ring-indigo-500">
                                    <span>Parkir Motor Berkanopi</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                                    <input type="checkbox" name="features[]" value="2" class="rounded text-indigo-600 border-slate-300 focus:ring-indigo-500">
                                    <span>Lahan Parkir Mobil Luas</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                                    <input type="checkbox" name="features[]" value="3" class="rounded text-indigo-600 border-slate-300 focus:ring-indigo-500">
                                    <span>Pagar Pengaman</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                                    <input type="checkbox" name="features[]" value="4" class="rounded text-indigo-600 border-slate-300 focus:ring-indigo-500">
                                    <span>Kamera CCTV Aktif 24 Jam</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                                    <input type="checkbox" name="features[]" value="5" class="rounded text-indigo-600 border-slate-300 focus:ring-indigo-500">
                                    <span>Satpam / Penjaga Kost</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <label for="images" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Upload Foto Kost (Maks 5 Foto)</label>
                            <input type="file" name="images[]" id="images" accept="image/*" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-1.5 text-slate-700 text-xs focus:outline-none transition" multiple required>
                        </div>

                        <input type="hidden" id="latitude" name="latitude" required value="<?= esc(old('latitude', '')) ?>">
                        <input type="hidden" id="longitude" name="longitude" required value="<?= esc(old('longitude', '')) ?>">
                    </form>
                </div>

                <button type="submit" form="saveForm" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-5 py-2.5 rounded-lg text-sm transition shadow-xs cursor-pointer mt-4">
                    Simpan & Daftarkan Kost
                </button>
            </section>

            <section class="lg:col-span-7 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between h-full space-y-4">
                <div class="border-b border-slate-100 pb-3">
                    <h2 class="text-base font-bold text-slate-900 tracking-tight flex items-center gap-2">
                        Titik Koordinat Alamat Kost
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">Cari lokasi properti di peta, lalu <b>Klik Kiri</b> tepat di atas bangunan untuk mengunci koordinat.</p>
                </div>

                <div id="map-picker" class="flex-1 min-h-[320px] w-full rounded-xl border border-slate-200 shadow-inner z-10"></div>

                <div class="grid grid-cols-2 gap-4 text-xs">
                    <div class="bg-slate-50 p-3 rounded-lg border border-slate-200">
                        <span class="text-slate-500 block text-[10px] uppercase font-semibold mb-0.5">Latitude Terkunci</span>
                        <span id="display-lat" class="text-slate-800 font-bold">Belum Dipilih</span>
                    </div>
                    <div class="bg-slate-50 p-3 rounded-lg border border-slate-200">
                        <span class="text-slate-500 block text-[10px] uppercase font-semibold mb-0.5">Longitude Terkunci</span>
                        <span id="display-lng" class="text-slate-800 font-bold">Belum Dipilih</span>
                    </div>
                </div>
            </section>
        </div>
        <?php endif; ?>

        <section class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
            <div class="px-6 py-4 bg-slate-50/50 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900 tracking-tight">Properti Kost yang Telah Didaftarkan</h2>
                    <p class="text-xs text-slate-500">Kelola status ketersediaan dan informasi kost</p>
                </div>
                <span class="text-xs font-semibold bg-white border border-slate-200 px-3 py-1 rounded-full text-slate-600">
                    Total: <?= count($myKosts) ?> Properti
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[720px]">
                    <thead>
                        <tr class="bg-slate-100/70 text-slate-600 uppercase text-[11px] tracking-wider font-semibold border-b border-slate-200">
                            <th class="px-6 py-3.5">Nama Properti & Fasilitas</th>
                            <th class="px-6 py-3.5 text-right w-44">Harga Sewa / Bulan</th>
                            <th class="px-6 py-3.5 text-center w-40">Status Hunian</th>
                            <th class="px-6 py-3.5 text-center w-64">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 text-sm">
                        <?php if (!empty($myKosts)): ?>
                            <?php foreach ($myKosts as $kost): ?>
                                <tr class="hover:bg-slate-50 transition duration-150">
                                    <td class="px-6 py-4">
                                        <div class="font-bold text-slate-900 text-base mb-1.5"><?= esc($kost['name']) ?></div>
                                        <div class="flex flex-wrap gap-1">
                                            <?php if (!empty($kost['feature_names'])): ?>
                                                <?php foreach ($kost['feature_names'] as $featureName): ?>
                                                    <span class="inline-flex items-center bg-indigo-50 text-indigo-700 border border-indigo-100 text-[10px] font-medium px-2 py-0.5 rounded">
                                                        <?= esc($featureName) ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <span class="text-slate-400 text-[11px] italic">Belum ada fasilitas dipilih</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-right font-semibold text-slate-900">
                                        Rp <?= number_format($kost['price'], 0, ',', '.') ?>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <?php if (isset($kost['is_full']) && $kost['is_full'] == 1): ?>
                                            <span class="bg-rose-100 text-rose-700 border border-rose-200 px-2.5 py-0.5 rounded text-[10px] font-semibold">Sudah Penuh</span>
                                        <?php else: ?>
                                            <span class="bg-emerald-100 text-emerald-800 border border-emerald-200 px-2.5 py-0.5 rounded text-[10px] font-semibold">Tersedia</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap space-x-1.5">
                                        <button type="button"
                                            onclick='openEditModal(<?= esc(json_encode($kost, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT), 'attr') ?>)'
                                            class="inline-block text-xs font-semibold px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white transition shadow-xs cursor-pointer">
                                            Edit
                                        </button>
                                        <form method="POST" action="<?= base_url('/owner/toggle-status/' . $kost['id']) ?>" class="inline-block">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="inline-block text-xs font-semibold px-3 py-1.5 rounded-lg transition shadow-xs <?= (isset($kost['is_full']) && $kost['is_full'] == 1) ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-amber-500 hover:bg-amber-600 text-white' ?>">
                                                <?= (isset($kost['is_full']) && $kost['is_full'] == 1) ? 'Buka Kamar' : 'Set Jadi Penuh' ?>
                                            </button>
                                        </form>
                                        <form method="POST" action="<?= base_url('/owner/delete/' . $kost['id']) ?>" class="inline-block" onsubmit="return confirm('Tindakan ini akan menghapus properti kost secara permanen. Apakah anda yakin ingin melanjutkan?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="inline-block text-xs font-semibold px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white transition shadow-xs">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="px-6 py-12 text-center text-slate-400 italic">
                                    Belum ada data properti yang didaftarkan. Silakan isi form di atas.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php if ($ownerPager !== null && $ownerPager->getPageCount('kostPage') > 1): ?>
            <div class="px-6 py-4"><?= $ownerPager->links('kostPage') ?></div>
        <?php endif; ?>

        <section class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
            <div class="px-6 py-4 bg-slate-50/50 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900 tracking-tight">Pengajuan Sewa & Pembayaran</h2>
                    <p class="text-xs text-slate-500">Tinjau calon penyewa dan konfirmasi transaksi masuk</p>
                </div>
                <span class="text-xs font-semibold bg-white border border-slate-200 px-3 py-1 rounded-full text-slate-600">
                    Total: <?= count($incomingBookings) ?> Pengajuan
                </span>
            </div>

            <div class="p-6 space-y-6">
                <?php if (!empty($incomingBookings)): ?>
                    <?php foreach ($incomingBookings as $b): ?>
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-5 space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-200 pb-3">
                                <div>
                                    <h3 class="text-base font-bold text-slate-900"><?= esc($b['tenant_name']) ?> <span class="text-xs font-normal text-slate-500">(<?= esc($b['tenant_email']) ?>)</span></h3>
                                    <p class="text-xs text-slate-500">
                                        Nama Kost: <b class="text-slate-800"><?= esc($b['kost_name']) ?></b> |
                                        Instansi: <span class="text-slate-700"><?= esc($b['campus_name']) ?></span> (<?= $b['occupant_count'] ?> Orang)
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <a href="<?= base_url('owner/files/booking/' . (int)$b['id'] . '/identity/preview') ?>" target="_blank" rel="noopener" class="text-xs font-semibold text-indigo-600 bg-indigo-50 border border-indigo-200 px-3 py-1.5 rounded-lg hover:bg-indigo-100 transition">
                                        Lihat
                                    </a>
                                    <a href="<?= base_url('owner/files/booking/' . (int)$b['id'] . '/identity') ?>" class="text-xs font-semibold text-slate-700 bg-white border border-slate-300 px-3 py-1.5 rounded-lg hover:bg-slate-100 transition">
                                        Download
                                    </a>

                                    <?php if ($b['status'] === 'pending'): ?>
                                        <form method="POST" action="<?= base_url('/owner/booking/handle/' . $b['id'] . '/approve') ?>" class="inline-block">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 px-3 py-1.5 rounded-lg transition">Setujui</button>
                                        </form>
                                        <button type="button" onclick="openRejectModal(<?= $b['id'] ?>)" class="text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 px-3 py-1.5 rounded-lg transition cursor-pointer">
                                            Tolak
                                        </button>
                                    <?php elseif ($b['status'] === 'approved'): ?>
                                        <span class="bg-emerald-100 text-emerald-800 border border-emerald-300 px-3 py-1 rounded-full text-xs font-bold">Disetujui / Aktif</span>
                                    <?php elseif ($b['status'] === 'termination_requested'): ?>
                                        <form method="POST" action="<?= base_url('/owner/booking/termination/' . $b['id'] . '/approve') ?>" class="inline-block" onsubmit="return confirm('Apakah Anda yakin ingin menyetujui pengajuan berhenti sewa ini?')">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="text-xs font-semibold text-white bg-purple-600 hover:bg-purple-700 px-3 py-1.5 rounded-lg transition">Setujui Berhenti</button>
                                        </form>
                                        <form method="POST" action="<?= base_url('/owner/booking/termination/' . $b['id'] . '/reject') ?>" class="inline-block">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="text-xs font-semibold text-white bg-slate-600 hover:bg-slate-700 px-3 py-1.5 rounded-lg transition">Tolak Berhenti</button>
                                        </form>
                                    <?php elseif ($b['status'] === 'terminated'): ?>
                                        <span class="bg-slate-200 text-slate-700 border border-slate-300 px-3 py-1 rounded-full text-xs font-bold">Sewa Selesai</span>
                                    <?php else: ?>
                                        <span class="bg-rose-100 text-rose-800 border border-rose-300 px-3 py-1 rounded-full text-xs font-bold">Ditolak</span>
                                    <?php endif; ?>
                                </div>

                                <?php if (!empty($b['termination_reason'])): ?>
                                    <div class="mt-2 bg-purple-50 border border-purple-200 text-purple-900 text-xs p-3 rounded-lg">
                                        <b>Alasan Pengajuan Berhenti Sewa:</b> <?= esc($b['termination_reason']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="pt-1">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Bukti Bayar Masuk:</h4>
                                <?php if (!empty($b['payments'])): ?>
                                    <div class="overflow-x-auto">
                                        <table class="w-full text-left text-xs bg-white border border-slate-200 rounded-lg overflow-hidden">
                                            <thead class="bg-slate-100 text-slate-600 font-semibold border-b border-slate-200">
                                                <tr>
                                                    <th class="px-4 py-2">Tanggal Upload</th>
                                                    <th class="px-4 py-2 text-right">Nominal</th>
                                                    <th class="px-4 py-2 text-center">Struk Transfer</th>
                                                    <th class="px-4 py-2 text-center">Status Transaksi</th>
                                                    <th class="px-4 py-2 text-center">Aksi Verifikasi</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100">
                                                <?php foreach ($b['payments'] as $p): ?>
                                                    <tr>
                                                        <td class="px-4 py-2 text-slate-600"><?= esc($p['payment_date']) ?></td>
                                                        <td class="px-4 py-2 text-right font-bold text-slate-800">Rp <?= number_format($p['amount'], 0, ',', '.') ?></td>
                                                        <td class="px-4 py-2 text-center">
                                                            <?php if (!empty($p['proof_image'])): ?>
                                                                <div class="flex flex-wrap items-center justify-center gap-2">
                                                                    <a href="<?= base_url('owner/files/payment/' . (int)$p['id'] . '/preview') ?>" target="_blank" rel="noopener" class="rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1.5 font-semibold text-indigo-700 hover:bg-indigo-100">Lihat</a>
                                                                    <a href="<?= base_url('owner/files/payment/' . (int)$p['id']) ?>" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-semibold text-slate-700 hover:bg-slate-50">Download</a>
                                                                </div>
                                                            <?php else: ?>
                                                                <span class="text-slate-400">Belum ada berkas</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td class="px-4 py-2 text-center">
                                                            <?php if ($p['status'] === 'pending'): ?>
                                                                <span class="bg-amber-100 text-amber-700 px-2 py-0.5 rounded text-[10px] font-bold">Perlu Verifikasi</span>
                                                            <?php elseif ($p['status'] === 'verified'): ?>
                                                                <span class="bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded text-[10px] font-bold">Verified / Sah</span>
                                                            <?php else: ?>
                                                                <span class="bg-rose-100 text-rose-700 px-2 py-0.5 rounded text-[10px] font-bold">Ditolak</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td class="px-4 py-2 text-center space-x-1">
                                                            <?php if ($p['status'] === 'pending'): ?>
                                                                <form method="POST" action="<?= base_url('/owner/payment/handle/' . $p['id'] . '/verify') ?>" class="inline-block">
                                                                    <?= csrf_field() ?>
                                                                    <button type="submit" class="bg-emerald-600 text-white px-2.5 py-1 rounded text-[10px] font-semibold hover:bg-emerald-700 transition">Sahkan</button>
                                                                </form>
                                                                <form method="POST" action="<?= base_url('/owner/payment/handle/' . $p['id'] . '/reject') ?>" class="inline-block">
                                                                    <?= csrf_field() ?>
                                                                    <button type="submit" class="bg-rose-600 text-white px-2.5 py-1 rounded text-[10px] font-semibold hover:bg-rose-700 transition">Tolak</button>
                                                                </form>
                                                            <?php else: ?>
                                                                <span class="text-slate-400 font-italic text-[10px]">Selesai</span>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="text-xs text-slate-400 italic">Belum ada struk pembayaran yang dikirimkan oleh penyewa ini.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-12 text-slate-400 italic">
                        Belum ada pengajuan sewa masuk dari penyewa.
                    </div>
                <?php endif; ?>
            </div>
            <?php if (($bookingPager ?? null) !== null && $bookingPager->getPageCount('bookingPage') > 1): ?>
                <div class="border-t border-slate-200 p-4"><?= $bookingPager->links('bookingPage') ?></div>
            <?php endif; ?>
        </section>
    </main>

    <div id="editModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl border border-slate-200 max-w-2xl w-full p-6 shadow-xl space-y-4 my-8">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900 tracking-tight flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-indigo-600"></span>
                        Edit Informasi Properti Kost
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">Perbarui rincian, fasilitas, dan titik koordinat kost anda</p>
                </div>
                <button type="button" onclick="closeEditModal()" class="text-slate-400 hover:text-slate-600 text-lg font-bold px-2 py-1 cursor-pointer">&times;</button>
            </div>

            <section id="editPhotoGallery" class="hidden rounded-xl border border-slate-200 bg-slate-50 p-4">
                <div class="mb-3"><h3 class="text-sm font-bold text-slate-900">Foto kost tersimpan</h3><p class="mt-1 text-xs text-slate-500">Pilih foto untuk melihat ukuran penuh atau mengunduhnya.</p></div>
                <div id="editPhotoGrid" class="grid grid-cols-2 gap-3 sm:grid-cols-3"></div>
            </section>

            <form id="editForm" method="POST" enctype="multipart/form-data" class="space-y-4">
                <?= csrf_field() ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="edit_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Nama Kost</label>
                        <input type="text" id="edit_name" name="name" required class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3.5 py-2 text-slate-800 text-sm focus:outline-none focus:border-indigo-600 focus:bg-white transition">
                    </div>
                    <div>
                        <label for="edit_price" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Harga Sewa Bulanan (Rp)</label>
                        <input type="number" id="edit_price" name="price" required min="0" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3.5 py-2 text-slate-800 text-sm focus:outline-none focus:border-indigo-600 focus:bg-white transition">
                    </div>
                    <div>
                        <label for="edit_total_rooms" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Jumlah Kamar Kost</label>
                        <input type="number" id="edit_total_rooms" name="total_rooms" required min="1" max="500" step="1" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3.5 py-2 text-slate-800 text-sm focus:outline-none focus:border-indigo-600 focus:bg-white transition">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Fasilitas Properti</label>
                    <div class="space-y-2 bg-slate-50 p-3 rounded-lg border border-slate-200 text-xs">
                        <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                            <input type="checkbox" name="features[]" value="1" class="edit-feature-cb rounded text-indigo-600 border-slate-300 focus:ring-indigo-500">
                            <span>Parkir Motor Berkanopi</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                            <input type="checkbox" name="features[]" value="2" class="edit-feature-cb rounded text-indigo-600 border-slate-300 focus:ring-indigo-500">
                            <span>Lahan Parkir Mobil Luas</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                            <input type="checkbox" name="features[]" value="3" class="edit-feature-cb rounded text-indigo-600 border-slate-300 focus:ring-indigo-500">
                            <span>Pagar Pengaman</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                            <input type="checkbox" name="features[]" value="4" class="edit-feature-cb rounded text-indigo-600 border-slate-300 focus:ring-indigo-500">
                            <span>Kamera CCTV Aktif 24 Jam</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                            <input type="checkbox" name="features[]" value="5" class="edit-feature-cb rounded text-indigo-600 border-slate-300 focus:ring-indigo-500">
                            <span>Satpam / Penjaga Kost</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label for="edit_images" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Ganti Foto Kost (Opsional - Maks 5 Foto)</label>
                    <input type="file" name="images[]" id="edit_images" accept="image/*" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-1.5 text-slate-700 text-xs focus:outline-none transition" multiple>
                    <p class="text-[10px] text-slate-400 mt-1">* Biarkan kosong jika tidak ingin mengganti foto yang sudah ada.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Ubah Titik Lokasi Peta</label>
                    <div id="map-picker-edit" class="h-52 rounded-xl border border-slate-200 shadow-inner z-10"></div>
                </div>

                <input type="hidden" id="edit_latitude" name="latitude" required>
                <input type="hidden" id="edit_longitude" name="longitude" required>

                <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" onclick="closeEditModal()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-800 bg-slate-100 rounded-lg transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg transition shadow-xs cursor-pointer">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="kostPhotoPreview" class="fixed inset-0 z-[70] hidden items-center justify-center bg-slate-950/90 p-4" role="dialog" aria-modal="true" aria-label="Preview foto kost" onclick="if (event.target === this) closeOwnerPhotoPreview()">
        <button type="button" onclick="closeOwnerPhotoPreview()" class="absolute right-4 top-4 z-10 rounded-full bg-white/10 px-4 py-2 text-3xl leading-none text-white hover:bg-white/20" aria-label="Tutup preview">&times;</button>
        <figure class="flex max-h-full max-w-full flex-col items-center gap-3">
            <img id="ownerPhotoPreviewImage" src="" alt="" class="max-h-[82vh] max-w-[94vw] rounded-xl object-contain shadow-2xl">
            <div class="flex flex-wrap items-center justify-center gap-3">
                <figcaption id="ownerPhotoPreviewCaption" class="text-center text-sm font-medium text-white"></figcaption>
                <a id="ownerPhotoPreviewDownload" href="#" download class="rounded-lg bg-white px-4 py-2 text-xs font-semibold text-indigo-800 shadow-sm hover:bg-indigo-50">Download foto</a>
            </div>
        </figure>
    </div>

    <div id="rejectModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl border border-slate-200 max-w-md w-full p-6 shadow-xl space-y-4 my-8">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-base font-bold text-slate-900 tracking-tight">Tolak Pengajuan Sewa</h2>
                <button type="button" onclick="closeRejectModal()" class="text-slate-400 hover:text-slate-600 text-lg font-bold px-2 py-1 cursor-pointer">&times;</button>
            </div>

            <form id="rejectForm" method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <div>
                    <label for="rejection_note" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Alasan Penolakan</label>
                    <textarea id="rejection_note" name="rejection_note" required rows="3" placeholder="Contoh: Kamar sudah terisi offline atau identitas kurang jelas."
                        class="w-full bg-slate-50 border border-slate-300 rounded-lg p-3 text-slate-800 text-sm focus:outline-none focus:border-indigo-600 focus:bg-white transition"></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-100">
                    <button type="button" onclick="closeRejectModal()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-800 bg-slate-100 rounded-lg transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-lg transition shadow-xs cursor-pointer">
                        Konfirmasi Tolak
                    </button>
                </div>
            </form>
        </div>
    </div>

    <footer class="bg-white border-t border-slate-200 py-6 mt-12">
        <div class="max-w-7xl mx-auto px-4 text-center text-xs text-slate-500">
            &copy; <?= date('Y') ?> SPK Rekomendasi Kost Palangka Raya. All rights reserved.
        </div>
    </footer>

    <script>
        const initialLat = -2.22623400;
        const initialLng = 113.92423100;
        const kostUploadBaseUrl = '<?= base_url('uploads/kosts/') ?>';
        const map = L.map('map-picker').setView([initialLat, initialLng], 14);

        L.tileLayer('https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        }).addTo(map);

        setTimeout(() => {
            map.invalidateSize();
        }, 300);

        let currentMarker = null;
        const previousLatitude = <?= json_encode(old('latitude', '')) ?>;
        const previousLongitude = <?= json_encode(old('longitude', '')) ?>;
        if (previousLatitude !== '' && previousLongitude !== '') {
            const restoredLat = parseFloat(previousLatitude);
            const restoredLng = parseFloat(previousLongitude);
            if (Number.isFinite(restoredLat) && Number.isFinite(restoredLng) && Math.abs(restoredLat) <= 90 && Math.abs(restoredLng) <= 180) {
                currentMarker = L.marker([restoredLat, restoredLng]).addTo(map);
                map.setView([restoredLat, restoredLng], 16);
                document.getElementById('display-lat').textContent = restoredLat.toFixed(8);
                document.getElementById('display-lng').textContent = restoredLng.toFixed(8);
                document.getElementById('display-lat').className = 'text-indigo-600 font-bold';
                document.getElementById('display-lng').className = 'text-indigo-600 font-bold';
            }
        }
        map.on('click', function(e) {
            const lat = e.latlng.lat;
            const lng = e.latlng.lng;
            if (currentMarker) {
                currentMarker.setLatLng(e.latlng);
            } else {
                currentMarker = L.marker(e.latlng).addTo(map);
                currentMarker.bindPopup('<b class="text-slate-900 text-xs">Lokasi Target Kost</b>').openPopup();
            }
            document.getElementById('latitude').value = lat.toFixed(8);
            document.getElementById('longitude').value = lng.toFixed(8);
            document.getElementById('display-lat').innerText = lat.toFixed(8);
            document.getElementById('display-lng').innerText = lng.toFixed(8);
            document.getElementById('display-lat').className = "text-indigo-600 font-bold";
            document.getElementById('display-lng').className = "text-indigo-600 font-bold";
        });

        let editMap = null;
        let editMarker = null;

        function renderEditPhotoGallery(kost) {
            const gallery = document.getElementById('editPhotoGrid');
            const wrapper = document.getElementById('editPhotoGallery');
            gallery.replaceChildren();
            let photos = kost.image || [];
            if (typeof photos === 'string') {
                try { photos = JSON.parse(photos); } catch (e) { photos = photos.split(',').map(name => name.trim()); }
            }
            if (!Array.isArray(photos)) photos = [];
            photos = photos.filter(name => typeof name === 'string' && /^[A-Za-z0-9_-]+\.(?:jpe?g|png|webp)$/i.test(name)).slice(0, 5);
            wrapper.classList.toggle('hidden', photos.length === 0);

            photos.forEach((fileName, index) => {
                const photoUrl = new URL(encodeURIComponent(fileName), kostUploadBaseUrl).toString();
                const card = document.createElement('div');
                card.className = 'overflow-hidden rounded-lg border border-slate-200 bg-white';
                const previewButton = document.createElement('button');
                previewButton.type = 'button';
                previewButton.className = 'block w-full cursor-zoom-in';
                previewButton.setAttribute('aria-label', 'Lihat foto kost ' + (index + 1));
                const thumbnail = document.createElement('img');
                thumbnail.src = photoUrl;
                thumbnail.alt = 'Foto kost ' + (index + 1);
                thumbnail.loading = 'lazy';
                thumbnail.className = 'h-28 w-full object-cover';
                previewButton.appendChild(thumbnail);
                previewButton.addEventListener('click', () => openOwnerPhotoPreview(photoUrl, 'Foto kost ' + (index + 1)));
                const download = document.createElement('a');
                download.href = photoUrl;
                download.download = fileName;
                download.textContent = 'Download foto';
                download.className = 'block border-t border-slate-100 px-3 py-2 text-center text-xs font-semibold text-indigo-700 hover:bg-indigo-50';
                card.append(previewButton, download);
                gallery.appendChild(card);
            });
        }

        function openOwnerPhotoPreview(src, caption) {
            const modal = document.getElementById('kostPhotoPreview');
            document.getElementById('ownerPhotoPreviewImage').src = src;
            document.getElementById('ownerPhotoPreviewImage').alt = caption;
            document.getElementById('ownerPhotoPreviewCaption').textContent = caption;
            const download = document.getElementById('ownerPhotoPreviewDownload');
            download.href = src;
            download.download = decodeURIComponent(new URL(src, window.location.href).pathname.split('/').pop() || 'foto-kost');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
        }

        function closeOwnerPhotoPreview() {
            const modal = document.getElementById('kostPhotoPreview');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.getElementById('ownerPhotoPreviewImage').src = '';
            document.body.classList.remove('overflow-hidden');
        }

        function openEditModal(kost) {
            // 1. Isikan data properti ke input form
            document.getElementById('editForm').action = '<?= base_url('/owner/update/') ?>' + kost.id;
            document.getElementById('edit_name').value = kost.name;
            document.getElementById('edit_price').value = kost.price;
            document.getElementById('edit_total_rooms').value = kost.total_rooms || 1;
            document.getElementById('edit_latitude').value = kost.latitude;
            document.getElementById('edit_longitude').value = kost.longitude;
            renderEditPhotoGallery(kost);

            // 2. Centang checkbox fasilitas
            const selectedFeatures = kost.selected_features || [];
            document.querySelectorAll('.edit-feature-cb').forEach(cb => {
                cb.checked = selectedFeatures.includes(parseInt(cb.value));
            });

            // 3. Tampilkan modal terlebih dahulu agar DOM berelemen aktif
            document.getElementById('editModal').classList.remove('hidden');

            const lat = parseFloat(kost.latitude) || initialLat;
            const lng = parseFloat(kost.longitude) || initialLng;

            // 4. Gunakan requestAnimationFrame / setTimeout 300ms agar CSS transition selesai
            setTimeout(() => {
                if (editMap !== null) {
                    editMap.remove(); // Hancurkan instance peta lama agar tidak crash/stuck
                    editMap = null;
                }

                // Inisialisasi ulang Leaflet Map pada kontainer modal
                editMap = L.map('map-picker-edit').setView([lat, lng], 15);

                L.tileLayer('https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
                }).addTo(editMap);

                // Tambahkan marker titik lokasi awal
                editMarker = L.marker([lat, lng]).addTo(editMap);
                editMarker.bindPopup('<b class="text-slate-900 text-xs">Lokasi Kost Saat Ini</b>').openPopup();

                // Pemicu Klik untuk Mengubah Titik Koordinat Baru
                editMap.on('click', function(e) {
                    const newLat = e.latlng.lat;
                    const newLng = e.latlng.lng;

                    editMarker.setLatLng(e.latlng);
                    document.getElementById('edit_latitude').value = newLat.toFixed(8);
                    document.getElementById('edit_longitude').value = newLng.toFixed(8);
                });

                // Paksa Leaflet untuk mengeset ulang ukuran tile peta berdasarkan layar modal
                editMap.invalidateSize();
            }, 300);
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
            if (editMap !== null) {
                editMap.remove();
                editMap = null;
            }
        }

        function openRejectModal(bookingId) {
            document.getElementById('rejectForm').action = '<?= base_url('/owner/booking/handle/') ?>' + bookingId + '/reject';
            document.getElementById('rejectModal').classList.remove('hidden');
        }

        function closeRejectModal() {
            document.getElementById('rejectModal').classList.add('hidden');
        }
    </script>
</body>

</html>
