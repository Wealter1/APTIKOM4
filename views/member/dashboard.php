<?php
$pageTitle = 'Dashboard Anggota — Smart Member Directory APTIKOM';
require dirname(__DIR__) . '/layouts/header.php';

$primaryAff = null;
foreach ($affiliations as $a) {
    if ((int)$a['is_primary'] === 1) {
        $primaryAff = $a;
        break;
    }
}
$pendingCount = count(array_filter($requests, static fn($r) => $r['status'] === 'PENDING'));
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
  <div class="flex flex-col lg:flex-row gap-6">
    <?php require dirname(__DIR__) . '/layouts/sidebar.php'; ?>

    <div class="flex-1 min-w-0 space-y-6">
      <div class="bg-white border border-slate-200 rounded-lg p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <div class="text-xs font-mono-code text-slate-500"><?= Security::e($member['member_number']) ?></div>
          <h1 class="text-xl font-semibold text-slate-900 mt-0.5"><?= Security::e(formatMemberDisplayName($member)) ?></h1>
          <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
            <span class="text-slate-500">Status Keanggotaan:</span> <?= statusBadgeHtml($member['membership_status']) ?>
            <span class="text-slate-300">|</span>
            <span class="text-slate-500">Status Akun:</span> <?= statusBadgeHtml($viewer['account_status']) ?>
          </div>
        </div>
        <div class="flex flex-wrap gap-2">
          <a href="<?= Security::e(Response::url('/members/' . (int)$member['id'])) ?>" class="btn-tactile px-3.5 py-2 rounded-md border border-slate-300 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50">
            Lihat Profil Publik
          </a>
          <a href="<?= Security::e(Response::url('/member/profile')) ?>" class="btn-tactile px-3.5 py-2 rounded-md bg-brand-600 text-white text-sm font-medium hover:bg-brand-700">
            Edit Profil
          </a>
        </div>
      </div>

      <!-- KPI Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white border border-slate-200 rounded-lg p-4">
          <div class="text-xs text-slate-500">Afiliasi Terdaftar</div>
          <div class="text-2xl font-semibold text-slate-900 mt-1 tabular-nums"><?= count($affiliations) ?></div>
          <a href="<?= Security::e(Response::url('/member/affiliations')) ?>" class="text-xs font-medium text-brand-600 hover:underline mt-2 inline-block">Kelola Afiliasi &rarr;</a>
        </div>
        <div class="bg-white border border-slate-200 rounded-lg p-4">
          <div class="text-xs text-slate-500">Bidang Keahlian</div>
          <div class="text-2xl font-semibold text-slate-900 mt-1 tabular-nums"><?= count($expertise) ?></div>
          <span class="text-xs text-slate-400 mt-2 inline-block">Kompetensi profesional</span>
        </div>
        <div class="bg-white border border-slate-200 rounded-lg p-4">
          <div class="text-xs text-slate-500">Minat Penelitian &amp; PkM</div>
          <div class="text-2xl font-semibold text-slate-900 mt-1 tabular-nums"><?= count($research) + count($pkm) ?></div>
          <span class="text-xs text-slate-400 mt-2 inline-block"><?= count($research) ?> Riset · <?= count($pkm) ?> PkM</span>
        </div>
        <div class="bg-white border border-slate-200 rounded-lg p-4">
          <div class="text-xs text-slate-500">Pengajuan Pending</div>
          <div class="text-2xl font-semibold text-slate-900 mt-1 tabular-nums"><?= $pendingCount ?></div>
          <a href="<?= Security::e(Response::url('/member/requests')) ?>" class="text-xs font-medium text-brand-600 hover:underline mt-2 inline-block">Pantau Status &rarr;</a>
        </div>
      </div>

      <!-- Primary Affiliation Summary -->
      <section class="bg-white border border-slate-200 rounded-lg p-6 space-y-3">
        <div class="flex items-center justify-between gap-2">
          <h2 class="text-base font-semibold text-slate-900">Afiliasi Utama Saat Ini</h2>
          <a href="<?= Security::e(Response::url('/member/affiliations')) ?>" class="text-xs font-medium text-brand-600 hover:underline">Atur Afiliasi</a>
        </div>
        <?php if ($primaryAff): ?>
          <div class="rounded-md bg-slate-50 border border-slate-200 p-4 text-sm space-y-1">
            <div class="font-semibold text-slate-900">
              <?= Security::e($primaryAff['campus_name']) ?>
              <span class="ml-2"><?= statusBadgeHtml($primaryAff['verification_status']) ?></span>
            </div>
            <div class="text-slate-700">
              <?= Security::e($primaryAff['degree_level'] . ' ' . $primaryAff['study_program_name']) ?>
              · <?= Security::e($primaryAff['academic_position_name']) ?>
              <?= !empty($primaryAff['structural_position_name']) ? '· ' . Security::e($primaryAff['structural_position_name']) : '' ?>
            </div>
            <div class="text-xs text-slate-500 tabular-nums">
              Berlaku <?= Security::e($primaryAff['valid_from']) ?> s.d. <?= Security::e($primaryAff['valid_until'] ?: 'Tidak terbatas') ?>
            </div>
          </div>
        <?php else: ?>
          <div class="rounded-md border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            Anda belum memiliki afiliasi utama yang terverifikasi. Ajukan afiliasi kampus dan unggah dokumen bukti SK melalui menu <strong>Afiliasi &amp; Jabatan</strong>.
          </div>
        <?php endif; ?>
      </section>

      <!-- Recent Requests -->
      <section class="bg-white border border-slate-200 rounded-lg p-6 space-y-3">
        <div class="flex items-center justify-between">
          <h2 class="text-base font-semibold text-slate-900">Riwayat Pengajuan Terakhir</h2>
          <a href="<?= Security::e(Response::url('/member/requests')) ?>" class="text-xs font-medium text-brand-600 hover:underline">Semua Pengajuan</a>
        </div>
        <?php if (empty($requests)): ?>
          <p class="text-sm text-slate-500">Belum ada pengajuan perubahan profil atau afiliasi.</p>
        <?php else: ?>
          <div class="overflow-x-auto">
            <table class="min-w-full text-sm text-left">
              <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                  <th class="py-2 pr-4">ID</th>
                  <th class="py-2 pr-4">Jenis Pengajuan</th>
                  <th class="py-2 pr-4">Status</th>
                  <th class="py-2 pr-4">Tanggal</th>
                  <th class="py-2">Catatan Reviewer</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <?php foreach (array_slice($requests, 0, 5) as $rq): ?>
                  <tr>
                    <td class="py-2.5 pr-4 font-mono-code text-xs">#<?= (int)$rq['id'] ?></td>
                    <td class="py-2.5 pr-4 font-medium text-slate-800"><?= Security::e($rq['request_type']) ?></td>
                    <td class="py-2.5 pr-4"><?= statusBadgeHtml($rq['status']) ?></td>
                    <td class="py-2.5 pr-4 text-xs text-slate-500 tabular-nums"><?= Security::e($rq['created_at']) ?></td>
                    <td class="py-2.5 text-xs text-slate-600"><?= Security::e($rq['review_note'] ?: '—') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </div>
</div>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
