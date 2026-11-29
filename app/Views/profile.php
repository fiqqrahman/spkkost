<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Akun</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>* { font-family: 'Lexend', sans-serif; }</style>
</head>
<body class="flex min-h-screen flex-col bg-slate-50 text-slate-800 antialiased">
    <?= view('partials/dashboard_header') ?>
    <main class="mx-auto w-full max-w-7xl flex-1 space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <section class="relative overflow-hidden rounded-2xl border border-indigo-950 bg-gradient-to-r from-indigo-900 via-indigo-800 to-slate-900 p-6 text-white shadow-sm sm:p-8">
            <div class="relative z-10 max-w-2xl">
                <span class="inline-flex rounded-full border border-indigo-300/30 bg-indigo-400/15 px-3 py-1 text-xs font-semibold text-indigo-100">Pengaturan akun</span>
                <h1 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">Profil Akun</h1>
                <p class="mt-2 text-sm leading-relaxed text-indigo-100/90">Perbarui nama, email, dan password. Hak akses akun tidak dapat diubah dari halaman ini.</p>
            </div>
        </section>

        <section class="mx-auto max-w-3xl rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">

            <?php if (session()->getFlashdata('success')): ?>
                <div class="mt-5 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800"><?= esc(session()->getFlashdata('success')) ?></div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('error')): ?>
                <div class="mt-5 rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <?php if ($forcePasswordChange): ?>
                <div class="mt-5 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">Demi keamanan, ganti password awal sebelum membuka dashboard.</div>
            <?php endif; ?>

            <form method="post" action="<?= base_url('/account/profile') ?>" class="mt-6 space-y-4">
                <?= csrf_field() ?>
                <div>
                    <label for="username" class="mb-1 block text-sm font-semibold">Nama akun</label>
                    <input id="username" name="username" required minlength="3" maxlength="100" value="<?= esc(old('username', $user['username'] ?? '')) ?>" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm outline-none transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100">
                </div>
                <div>
                    <label for="email" class="mb-1 block text-sm font-semibold">Email</label>
                    <input id="email" type="email" name="email" required maxlength="150" value="<?= esc(old('email', $user['email'] ?? '')) ?>" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm outline-none transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100">
                </div>
                <div>
                    <label for="current_password" class="mb-1 block text-sm font-semibold">Password saat ini</label>
                    <input id="current_password" type="password" name="current_password" required autocomplete="current-password" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm outline-none transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100">
                </div>
                <div>
                    <label for="new_password" class="mb-1 block text-sm font-semibold">Password baru <span class="font-normal text-slate-500">(kosongkan jika tidak diganti)</span></label>
                    <input id="new_password" type="password" name="new_password" minlength="8" maxlength="72" autocomplete="new-password" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm outline-none transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100">
                </div>
                <div>
                    <label for="confirm_password" class="mb-1 block text-sm font-semibold">Ulangi password baru</label>
                    <input id="confirm_password" type="password" name="confirm_password" autocomplete="new-password" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm outline-none transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100">
                </div>
                <div class="flex flex-wrap gap-3 pt-2">
                    <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:ring-4 focus:ring-indigo-100">Simpan perubahan</button>
                    <?php if (! $forcePasswordChange): ?>
                        <?php $role = session()->get('role'); $dashboard = match ($role) { 'tenant' => '/tenant/dashboard', 'owner' => '/owner/dashboard', 'association_admin' => '/association/dashboard', 'superadmin' => '/superadmin/dashboard', default => '/' }; ?>
                        <a href="<?= base_url($dashboard) ?>" class="rounded-lg border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Kembali ke dashboard</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
