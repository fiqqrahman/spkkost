<?php
$accountRole = session()->get('role');
$dashboardLink = match ($accountRole) {
    'tenant' => ['/tenant/dashboard', 'Dashboard penyewa'],
    'owner' => ['/owner/dashboard', 'Dashboard owner'],
    'association_admin' => ['/association/dashboard', 'Dashboard asosiasi'],
    'superadmin' => ['/superadmin/dashboard', 'Dashboard superadmin'],
    default => ['/', 'Dashboard'],
};
?>
<header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 shadow-sm backdrop-blur">
    <div class="mx-auto flex min-h-16 max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
        <a href="<?= base_url('/') ?>" class="flex items-center gap-3 no-underline">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-lg font-extrabold text-white shadow-sm">P</span>
            <span>
                <span class="block text-sm font-bold leading-tight tracking-tight text-slate-900">SPK Kost</span>
                <span class="block text-[10px] font-medium tracking-wide text-slate-500">Palangka Raya</span>
            </span>
        </a>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <span class="hidden rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs text-slate-600 sm:inline-flex sm:items-center sm:gap-2">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                <span class="font-semibold text-slate-800"><?= esc(session()->get('username')) ?></span>
                <span class="text-slate-400">· <?= esc($accountRole) ?></span>
            </span>
            <a href="<?= base_url('/') ?>" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-800">Beranda utama</a>
            <a href="<?= base_url($dashboardLink[0]) ?>" class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-800 transition hover:bg-indigo-100"><?= esc($dashboardLink[1]) ?></a>
            <a href="<?= base_url('/account/profile') ?>" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">Profil</a>
            <form method="post" action="<?= base_url('/logout') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-100">Keluar</button>
            </form>
        </div>
    </div>
</header>
