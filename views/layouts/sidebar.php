<?php
/**
 * Role-Aware Portal Sidebar Navigation
 */

declare(strict_types=1);

$role = $viewer['role_code'] ?? '';
$hasMember = !empty($viewer['member_id']);
$navLink = static function (string $path, string $label) use ($currentPath): string {
    $active = ($currentPath === $path || ($path !== '/' && str_starts_with($currentPath, $path)));
    $cls = $active
        ? 'bg-brand-50 text-brand-700 border-brand-600 font-semibold'
        : 'text-slate-700 hover:bg-slate-100 border-transparent';
    return '<a href="' . Security::e(Response::url($path)) . '" class="block px-3 py-2 text-sm rounded-md border-l-2 ' . $cls . '">' . Security::e($label) . '</a>';
};
?>
<aside class="w-full lg:w-64 shrink-0" aria-label="Menu portal">
  <div class="bg-white border border-slate-200 rounded-lg p-3 space-y-4">
    <?php if ($hasMember): ?>
      <div>
        <div class="px-3 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Portal Anggota</div>
        <div class="space-y-0.5">
          <?= $navLink('/member/dashboard', 'Ringkasan Profil') ?>
          <?= $navLink('/member/profile', 'Edit Profil & Kompetensi') ?>
          <?= $navLink('/member/affiliations', 'Afiliasi & Jabatan') ?>
          <?= $navLink('/member/requests', 'Status Pengajuan') ?>
        </div>
      </div>
    <?php endif; ?>

    <?php if (in_array($role, ['VERIFIER', 'APTIKOM_ADMIN', 'SUPER_ADMIN'], true)): ?>
      <div>
        <div class="px-3 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Verifikator</div>
        <div class="space-y-0.5">
          <?= $navLink('/verifier/queue', 'Antrean Verifikasi') ?>
        </div>
      </div>
    <?php endif; ?>

    <?php if (in_array($role, ['CAMPUS_OPERATOR', 'APTIKOM_ADMIN', 'SUPER_ADMIN'], true)): ?>
      <div>
        <div class="px-3 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Administrasi</div>
        <div class="space-y-0.5">
          <?= $navLink('/admin/members', 'Anggota & Undangan') ?>
          <?php if (in_array($role, ['APTIKOM_ADMIN', 'SUPER_ADMIN'], true)): ?>
            <?= $navLink('/admin/master-data', 'Data Master Katalog') ?>
            <?= $navLink('/admin/anomalies', 'Monitoring Kualitas Data') ?>
            <?= $navLink('/admin/audit-logs', 'Log Audit') ?>
          <?php endif; ?>
          <?php if ($role === 'SUPER_ADMIN'): ?>
            <?= $navLink('/admin/roles', 'Role & Verifier Scope') ?>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</aside>
