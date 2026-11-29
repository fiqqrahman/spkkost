<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isSuperadmin ? 'Superadmin' : 'Verifikasi Asosiasi' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        * { font-family: 'Lexend', sans-serif; }
        input:not([type="checkbox"]), textarea, select { width: 100%; border: 1px solid #cbd5e1; border-radius: .625rem; background: #f8fafc; padding: .65rem .8rem; font-size: .875rem; outline: none; transition: .15s; }
        input:focus, textarea:focus, select:focus { border-color: #6366f1; background: #fff; box-shadow: 0 0 0 3px #e0e7ff; }
        button { cursor: pointer; transition: .15s; }
    </style>
</head>
<body class="flex min-h-screen flex-col bg-slate-50 text-slate-800 antialiased">
    <?= view('partials/dashboard_header') ?>
    <main class="mx-auto w-full max-w-7xl flex-1 space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <section class="relative overflow-hidden rounded-2xl border border-indigo-950 bg-gradient-to-r from-indigo-900 via-indigo-800 to-slate-900 p-6 text-white shadow-sm sm:p-8">
            <div class="relative z-10 max-w-3xl">
                <span class="inline-flex rounded-full border border-indigo-300/30 bg-indigo-400/15 px-3 py-1 text-xs font-semibold text-indigo-100"><?= $isSuperadmin ? 'Administrasi platform' : 'Pemeriksaan usaha' ?></span>
                <h1 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl"><?= $isSuperadmin ? 'Dashboard Superadmin' : 'Antrean Verifikasi Asosiasi' ?></h1>
                <p class="mt-2 text-sm leading-relaxed text-indigo-100/90">Pemeriksaan owner dan dokumen usaha kost.</p>
            </div>
        </section>
        <?php if (session()->getFlashdata('success')): ?><div class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800"><?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?><div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800"><?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>

        <?php if ($isSuperadmin): ?>
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-5 border-b border-slate-100 pb-4"><h2 class="text-base font-bold tracking-tight text-slate-900">Tambah asosiasi dan verifikator</h2>
                <p class="mb-4 mt-1 text-sm text-slate-600">Buat akun pribadi untuk petugas asosiasi. Password awal wajib diganti saat login pertama.</p>
                </div>
                <form method="post" action="<?= base_url('/superadmin/association/create') ?>" class="grid gap-3 sm:grid-cols-2">
                    <?= csrf_field() ?>
                    <input name="association_name" required maxlength="150" placeholder="Nama asosiasi" class="rounded-lg border border-slate-300 px-3 py-2">
                    <input name="admin_username" required minlength="3" maxlength="100" placeholder="Nama akun verifikator" class="rounded-lg border border-slate-300 px-3 py-2">
                    <input name="admin_email" type="email" required placeholder="Email verifikator" class="rounded-lg border border-slate-300 px-3 py-2">
                    <input name="admin_password" type="password" minlength="12" required placeholder="Password awal (min. 12 karakter)" class="rounded-lg border border-slate-300 px-3 py-2">
                    <button class="rounded-lg bg-indigo-600 px-4 py-2 font-semibold text-white sm:col-span-2">Buat akun asosiasi</button>
                </form>
                <?php if ($associations): ?><div class="mt-4 border-t pt-4"><h3 class="mb-2 font-semibold">Asosiasi terdaftar</h3><ul class="space-y-2 text-sm text-slate-600"><?php foreach ($associations as $association): ?><li><?= esc($association['name']) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
                <?php if ($verifiers): ?><div class="mt-4 border-t pt-4"><h3 class="mb-2 font-semibold">Akun verifikator aktif</h3><div class="space-y-2"><?php foreach ($verifiers as $verifier): ?><div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-slate-50 p-3 text-sm"><span><?= esc($verifier['username']) ?> · <?= esc($verifier['email']) ?> · <?= esc($verifier['association_name']) ?></span><form method="post" action="<?= base_url('/superadmin/association/verifier/' . (int)$verifier['id'] . '/revoke') ?>" onsubmit="return confirm('Cabut hak akses verifikator ini?')"><?= csrf_field() ?><button class="font-semibold text-rose-700 underline">Cabut akses</button></form></div><?php endforeach; ?></div></div><?php endif; ?>
            </section>
        <?php endif; ?>

        <section class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3"><div><h2 class="text-lg font-bold tracking-tight text-slate-900">Pengajuan menunggu tindakan</h2><p class="mt-1 text-sm text-slate-500">Periksa identitas usaha, dokumen, dan kewenangan pengelola.</p></div><span class="rounded-full border border-indigo-100 bg-indigo-50 px-3 py-1 text-xs font-bold text-indigo-800"><?= count($verifications) ?> pengajuan</span></div>
            <?php if (! $verifications): ?><div class="rounded-xl bg-white p-8 text-center text-sm text-slate-500">Belum ada pengajuan yang perlu diperiksa.</div><?php endif; ?>
            <?php foreach ($verifications as $verification): ?>
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <h3 class="text-lg font-bold"><?= esc($verification['business_name']) ?></h3>
                            <p class="text-sm text-slate-600">Owner: <?= esc($verification['owner_name']) ?> · <?= esc($verification['owner_email']) ?></p>
                            <p class="mt-3 text-sm"><b>NIB:</b> <?= esc($verification['nib']) ?> · <b>KBLI:</b> <?= esc($verification['kbli']) ?></p>
                            <p class="text-sm"><b>Hubungan:</b> <?= esc($verification['operator_type']) ?> · <b>Asosiasi:</b> <?= esc($verification['association_name'] ?? 'Belum ditetapkan') ?></p>
                            <p class="text-xs text-slate-500">Diajukan: <?= esc($verification['submitted_at'] ?? '-') ?></p>
                        </div>
                        <div>
                            <h4 class="mb-2 text-sm font-semibold">Dokumen privat</h4>
                            <div class="flex flex-wrap gap-2">
                                <?php foreach ($documentsByVerification[(int)$verification['id']] ?? [] as $document): ?>
                                    <?php $documentBaseUrl = $isSuperadmin ? '/superadmin/files/' : '/association/files/'; ?>
                                    <div class="flex flex-wrap gap-2">
                                        <a target="_blank" rel="noopener" class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-800 hover:bg-indigo-100" href="<?= base_url($documentBaseUrl . (int)$document['id'] . '/preview') ?>">Lihat <?= esc($document['document_type']) ?></a>
                                        <a class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50" href="<?= base_url($documentBaseUrl . (int)$document['id']) ?>">Download <?= esc($document['document_type']) ?></a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <form method="post" action="<?= base_url(($isSuperadmin ? '/superadmin/review/' : '/association/review/') . (int)$verification['id']) ?>" class="mt-5 grid gap-3 border-t pt-4 sm:grid-cols-[1fr_auto_auto_auto]">
                        <?= csrf_field() ?>
                        <input name="note" maxlength="2000" placeholder="Catatan; wajib untuk minta perbaikan atau menolak" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <button name="action" value="approve" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Setujui</button>
                        <button name="action" value="request_info" class="rounded-lg bg-amber-500 px-4 py-2 text-sm font-semibold text-white">Minta perbaikan</button>
                        <button name="action" value="reject" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white">Tolak</button>
                    </form>
                </article>
            <?php endforeach; ?>
        </section>

        <section class="space-y-4 border-t border-slate-200 pt-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold tracking-tight text-slate-900">Riwayat pengajuan disetujui</h2>
                    <p class="mt-1 text-sm text-slate-500">Dokumen tetap tersedia untuk ditinjau kembali.</p>
                </div>
                <span class="rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-800"><?= (int)$approvedTotal ?> disetujui</span>
            </div>

            <?php if (! $approvedVerifications): ?>
                <div class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">Belum ada pengajuan yang disetujui.</div>
            <?php endif; ?>

            <?php foreach ($approvedVerifications as $approved): ?>
                <?php $documentBaseUrl = $isSuperadmin ? '/superadmin/files/' : '/association/files/'; ?>
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-bold text-slate-900"><?= esc($approved['business_name']) ?></h3>
                                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-emerald-800">Disetujui</span>
                            </div>
                            <p class="mt-1 text-sm text-slate-600">Owner: <?= esc($approved['owner_name']) ?> · <?= esc($approved['owner_email']) ?></p>
                            <p class="mt-2 text-xs text-slate-500">NIB <?= esc($approved['nib']) ?> · KBLI <?= esc($approved['kbli']) ?> · <?= esc($approved['association_name'] ?? 'Asosiasi tidak tersedia') ?></p>
                            <p class="mt-1 text-xs text-slate-500">Disetujui: <?= esc($approved['reviewed_at'] ?? '-') ?></p>
                            <?php if (!empty($approved['decision_note'])): ?><p class="mt-2 rounded-lg bg-slate-50 p-3 text-sm text-slate-600">Catatan: <?= esc($approved['decision_note']) ?></p><?php endif; ?>
                        </div>
                        <div class="min-w-56">
                            <h4 class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-600">Dokumen terverifikasi</h4>
                            <div class="flex flex-wrap gap-2">
                                <?php foreach ($approvedDocumentsByVerification[(int)$approved['id']] ?? [] as $document): ?>
                                    <a target="_blank" rel="noopener" class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-800 hover:bg-indigo-100" href="<?= base_url($documentBaseUrl . (int)$document['id'] . '/preview') ?>">Lihat <?= esc($document['document_type']) ?></a>
                                    <a class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50" href="<?= base_url($documentBaseUrl . (int)$document['id']) ?>">Download <?= esc($document['document_type']) ?></a>
                                <?php endforeach; ?>
                                <?php if (empty($approvedDocumentsByVerification[(int)$approved['id']])): ?><span class="text-xs text-slate-400">Tidak ada dokumen tersimpan.</span><?php endif; ?>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>

            <?php if ($approvedPageCount > 1): ?>
                <?php $historyBaseUrl = base_url($isSuperadmin ? '/superadmin/dashboard' : '/association/dashboard'); ?>
                <nav class="flex flex-wrap items-center justify-center gap-2 pt-2" aria-label="Halaman riwayat verifikasi">
                    <?php for ($historyPage = 1; $historyPage <= $approvedPageCount; $historyPage++): ?>
                        <a href="<?= $historyBaseUrl . '?history_page=' . $historyPage ?>" class="rounded-lg border px-3 py-2 text-xs font-semibold <?= $historyPage === $approvedPage ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' ?>" <?= $historyPage === $approvedPage ? 'aria-current="page"' : '' ?>><?= $historyPage ?></a>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
