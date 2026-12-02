<?php
$pageTitle = 'Antrean Verifikasi — Smart Member Directory APTIKOM';
require dirname(__DIR__) . '/layouts/header.php';
$items = $queue['items'] ?? [];
$pagination = $queue['pagination'] ?? ['page' => 1, 'total_pages' => 1, 'has_prev' => false, 'has_next' => false];
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
  <div class="flex flex-col lg:flex-row gap-6">
    <?php require dirname(__DIR__) . '/layouts/sidebar.php'; ?>

    <div class="flex-1 min-w-0 space-y-5">
      <div class="bg-white border border-slate-200 rounded-lg p-6 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div>
            <h1 class="text-lg font-semibold text-slate-900">Antrean Verifikasi Perubahan Profil</h1>
            <p class="text-xs text-slate-500 mt-0.5">Menampilkan pengajuan sesuai cakupan wilayah atau perguruan tinggi yang ditugaskan.</p>
          </div>
          <div class="flex flex-wrap gap-1.5">
            <?php foreach (['PENDING' => 'Menunggu', 'APPROVED' => 'Disetujui', 'REJECTED' => 'Ditolak', 'ALL' => 'Semua'] as $st => $lbl): ?>
              <a href="<?= Security::e(Response::url('/verifier/queue?status=' . $st)) ?>"
                 class="px-3 py-1.5 rounded-md text-xs font-medium border <?= $status === $st ? 'bg-brand-600 text-white border-brand-600' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' ?>">
                <?= $lbl ?>
              </a>
            <?php endforeach; ?>
          </div>
        </div>

        <?php if ($viewer['role_code'] === 'VERIFIER'): ?>
          <div class="text-xs text-slate-600 bg-slate-50 border border-slate-200 rounded px-3 py-2">
            <strong>Scope Tugas Anda:</strong>
            <?php if (empty($scopes)): ?>
              <span class="text-rose-600">Belum ada cakupan wilayah/kampus yang ditugaskan.</span>
            <?php else: ?>
              <?php
                $scopeTexts = [];
                foreach ($scopes as $sc) {
                    if ($sc['scope_type'] === 'CAMPUS') $scopeTexts[] = 'Kampus: ' . $sc['campus_name'];
                    elseif ($sc['scope_type'] === 'CITY') $scopeTexts[] = $sc['city_type'] . ' ' . $sc['city_name'];
                    else $scopeTexts[] = 'Provinsi: ' . $sc['province_name'];
                }
              ?>
              <?= Security::e(implode(' · ', $scopeTexts)) ?>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>

      <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        <?php if (empty($items)): ?>
          <div class="p-8 text-center text-sm text-slate-500">Tidak ada pengajuan pada status <strong><?= Security::e($status) ?></strong>.</div>
        <?php else: ?>
          <div class="overflow-x-auto">
            <table class="min-w-full text-sm text-left">
              <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                  <th class="py-3 px-4">ID</th>
                  <th class="py-3 px-4">Anggota</th>
                  <th class="py-3 px-4">Jenis Pengajuan</th>
                  <th class="py-3 px-4">Kampus / Wilayah</th>
                  <th class="py-3 px-4">Umur Antrean</th>
                  <th class="py-3 px-4">Status</th>
                  <th class="py-3 px-4 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <?php foreach ($items as $row): ?>
                  <?php $isAged = ($row['status'] === 'PENDING' && (int)$row['age_hours'] >= 72); ?>
                  <tr class="hover:bg-slate-50/70">
                    <td class="py-3 px-4 font-mono-code text-xs">#<?= (int)$row['id'] ?></td>
                    <td class="py-3 px-4">
                      <div class="font-medium text-slate-900"><?= Security::e(formatMemberDisplayName($row)) ?></div>
                      <div class="font-mono-code text-xs text-slate-500"><?= Security::e($row['member_number']) ?></div>
                    </td>
                    <td class="py-3 px-4">
                      <div class="text-xs font-semibold text-slate-800"><?= Security::e($row['request_type']) ?></div>
                      <?php if ((int)$row['attachment_count'] > 0): ?>
                        <span class="text-[11px] text-brand-700"><?= (int)$row['attachment_count'] ?> lampiran SK</span>
                      <?php endif; ?>
                    </td>
                    <td class="py-3 px-4 text-xs text-slate-700">
                      <div><?= Security::e($row['campus_name'] ?: '—') ?></div>
                      <?php if (!empty($row['city_name'])): ?>
                        <div class="text-slate-500"><?= Security::e($row['city_type'] . ' ' . $row['city_name']) ?></div>
                      <?php endif; ?>
                    </td>
                    <td class="py-3 px-4 text-xs tabular-nums">
                      <span class="<?= $isAged ? 'text-rose-700 font-semibold' : 'text-slate-600' ?>">
                        <?= (int)$row['age_hours'] ?> jam <?= $isAged ? '(Aging)' : '' ?>
                      </span>
                    </td>
                    <td class="py-3 px-4"><?= statusBadgeHtml($row['status']) ?></td>
                    <td class="py-3 px-4 text-right">
                      <a href="<?= Security::e(Response::url('/verifier/review/' . (int)$row['id'])) ?>"
                         class="btn-tactile inline-flex px-3 py-1.5 rounded-md bg-brand-600 text-white text-xs font-semibold hover:bg-brand-700">
                        Tinjau &rarr;
                      </a>
                    </td>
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
