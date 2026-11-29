<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Usaha Owner</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        * { font-family: 'Lexend', sans-serif; }
        input:not([type="checkbox"]), select { width: 100%; border: 1px solid #cbd5e1; border-radius: .625rem; background: #f8fafc; padding: .65rem .8rem; font-size: .875rem; outline: none; transition: .15s; }
        input:focus, select:focus { border-color: #6366f1; background: #fff; box-shadow: 0 0 0 3px #e0e7ff; }
        button { cursor: pointer; transition: .15s; }
    </style>
</head>
<body class="flex min-h-screen flex-col bg-slate-50 text-slate-800 antialiased">
    <?= view('partials/dashboard_header') ?>
    <main class="mx-auto w-full max-w-7xl flex-1 space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <section class="relative overflow-hidden rounded-2xl border border-indigo-950 bg-gradient-to-r from-indigo-900 via-indigo-800 to-slate-900 p-6 text-white shadow-sm sm:p-8">
            <div class="relative z-10 max-w-3xl">
                <span class="inline-flex rounded-full border border-indigo-300/30 bg-indigo-400/15 px-3 py-1 text-xs font-semibold text-indigo-100">Verifikasi usaha</span>
                <h1 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">Verifikasi Usaha Kost</h1>
                <p class="mt-2 text-sm leading-relaxed text-indigo-100/90">Asosiasi memeriksa NIB dan kewenangan pengelolaan. Dokumen hanya dapat diakses petugas berwenang.</p>
            </div>
        </section>

        <section class="mx-auto max-w-4xl rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            <div class="mb-5 border-b border-slate-100 pb-4">
                <h2 class="text-base font-bold tracking-tight text-slate-900">Data usaha dan dokumen pendukung</h2>
                <p class="mt-1 text-sm text-slate-500">Isi informasi sesuai dokumen resmi agar proses pemeriksaan berjalan lancar.</p>
            </div>

            <?php if (session()->getFlashdata('success')): ?><div class="mt-5 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800"><?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
            <?php if (session()->getFlashdata('error')): ?><div class="mt-5 rounded-lg bg-rose-50 p-3 text-sm text-rose-800"><?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>

            <?php if ($verification): ?>
                <div class="mt-5 rounded-xl border border-indigo-100 bg-indigo-50 p-4 text-sm">
                    <span class="font-medium text-slate-600">Status pengajuan</span><div class="mt-1 text-base font-bold text-indigo-900"><?= esc(strtoupper(str_replace('_', ' ', $verification['status']))) ?></div>
                    <?php if (!empty($verification['decision_note'])): ?><p class="mt-2">Catatan pemeriksa: <?= esc($verification['decision_note']) ?></p><?php endif; ?>
                </div>
                <?php if ($documents): ?>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <?php foreach ($documents as $document): ?>
                            <a target="_blank" rel="noopener" class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-800 hover:bg-indigo-100" href="<?= base_url('/owner/files/verification/' . (int)$document['id'] . '/preview') ?>">Lihat <?= esc($document['document_type']) ?></a>
                            <a class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50" href="<?= base_url('/owner/files/verification/' . (int)$document['id']) ?>">Download <?= esc($document['document_type']) ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if (($verification['status'] ?? '') !== 'approved'): ?>
                <form method="post" action="<?= base_url('/owner/verification/submit') ?>" enctype="multipart/form-data" class="mt-6 space-y-4">
                    <?= csrf_field() ?>
                    <div>
                        <label for="association_id" class="mb-1 block text-sm font-semibold">Asosiasi pemeriksa</label>
                        <select id="association_id" name="association_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            <option value="">Pilih asosiasi</option>
                            <?php foreach ($associations as $association): ?>
                                <option value="<?= (int)$association['id'] ?>" <?= old('association_id', $verification['association_id'] ?? '') == $association['id'] ? 'selected' : '' ?>><?= esc($association['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="business_name" class="mb-1 block text-sm font-semibold">Nama pelaku usaha sesuai NIB</label>
                        <input id="business_name" name="business_name" required maxlength="180" value="<?= esc(old('business_name', $verification['business_name'] ?? '')) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="nib" class="mb-1 block text-sm font-semibold">Nomor Induk Berusaha (13 angka)</label>
                            <input id="nib" name="nib" required inputmode="numeric" pattern="[0-9]{13}" maxlength="13" value="<?= esc(old('nib', $verification['nib'] ?? '')) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label for="kbli" class="mb-1 block text-sm font-semibold">KBLI kegiatan kost</label>
                            <input id="kbli" name="kbli" required inputmode="numeric" pattern="[0-9]{5}" maxlength="5" value="<?= esc(old('kbli', $verification['kbli'] ?? '55909')) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            <small class="text-slate-500">Contoh KBLI 2025 rumah kost: 55909. Pemeriksa akan mencocokkan kegiatan yang didaftarkan.</small>
                        </div>
                    </div>
                    <div>
                        <label for="operator_type" class="mb-1 block text-sm font-semibold">Hubungan dengan properti</label>
                        <select id="operator_type" name="operator_type" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            <option value="owner" <?= old('operator_type', $verification['operator_type'] ?? '') === 'owner' ? 'selected' : '' ?>>Pemilik</option>
                            <option value="manager" <?= old('operator_type', $verification['operator_type'] ?? '') === 'manager' ? 'selected' : '' ?>>Pengelola / kuasa pemilik</option>
                        </select>
                    </div>
                    <div>
                        <label for="nib_document" class="mb-1 block text-sm font-semibold">Dokumen NIB (PDF atau gambar, maks 4 MB)</label>
                        <input id="nib_document" type="file" name="nib_document" accept="application/pdf,image/jpeg,image/png,image/webp" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label for="authorization_document" class="mb-1 block text-sm font-semibold">Surat kuasa / perjanjian pengelolaan (wajib untuk pengelola)</label>
                        <input id="authorization_document" type="file" name="authorization_document" accept="application/pdf,image/jpeg,image/png,image/webp" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <label class="flex items-start gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="consent" value="1" required class="mt-1">
                        <span>Saya menyetujui penggunaan dokumen ini untuk pemeriksaan asosiasi. Dokumen tidak ditampilkan kepada tenant/publik dan dikelola sesuai kebijakan retensi data.</span>
                    </label>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Kirim pengajuan verifikasi</button>
                </form>
            <?php else: ?>
                <div class="mt-6 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">Usaha telah diverifikasi. Hubungi asosiasi untuk memperbarui dokumen atau data usaha.</div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
