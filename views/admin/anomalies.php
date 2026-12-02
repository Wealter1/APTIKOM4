<?php
$pageTitle = 'Monitoring Kualitas Data & Anomali — Admin APTIKOM';
require dirname(__DIR__) . '/layouts/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
  <div class="flex flex-col lg:flex-row gap-6">
    <?php require dirname(__DIR__) . '/layouts/sidebar.php'; ?>

    <div class="flex-1 min-w-0 space-y-6">
      <div class="bg-white border border-slate-200 rounded-lg p-6">
        <h1 class="text-lg font-semibold text-slate-900">Dashboard Pemantauan Kualitas Data &amp; Anomali</h1>
        <p class="text-xs text-slate-500 mt-0.5">Deteksi otomatis anggota aktif tanpa afiliasi utama valid, masa berlaku mendekati kedaluwarsa, antrean verifikasi lama, kompetensi belum terverifikasi, dugaan duplikasi, serta log notifikasi gagal.</p>
      </div>

      <!-- Summary Counters -->
      <div class="grid grid-cols-2 lg:grid-cols-3 gap-4">
        <div class="bg-white border border-slate-200 rounded-lg p-4">
          <div class="text-xs text-slate-500">Aktif Tanpa Afiliasi Utama Valid</div>
          <div class="text-2xl font-semibold text-rose-700 mt-1 tabular-nums"><?= count($summary['no_valid_primary']) ?></div>
        </div>
        <div class="bg-white border border-slate-200 rounded-lg p-4">
          <div class="text-xs text-slate-500">Afiliasi Mendekati Kedaluwarsa</div>
          <div class="text-2xl font-semibold text-amber-700 mt-1 tabular-nums"><?= count($summary['expiring_affiliations']) ?></div>
        </div>
        <div class="bg-white border border-slate-200 rounded-lg p-4">
          <div class="text-xs text-slate-500">Antrean Aging (&ge; 3 Hari)</div>
          <div class="text-2xl font-semibold text-amber-700 mt-1 tabular-nums"><?= count($summary['aging_pending_requests']) ?></div>
        </div>
        <div class="bg-white border border-slate-200 rounded-lg p-4">
          <div class="text-xs text-slate-500">Kompetensi Belum Terverifikasi</div>
          <div class="text-2xl font-semibold text-slate-900 mt-1 tabular-nums"><?= count($summary['unverified_competencies']) ?></div>
        </div>
        <div class="bg-white border border-slate-200 rounded-lg p-4">
          <div class="text-xs text-slate-500">Dugaan Duplikasi Nama Anggota</div>
          <div class="text-2xl font-semibold text-slate-900 mt-1 tabular-nums"><?= count($summary['suspected_duplicates']) ?></div>
        </div>
        <div class="bg-white border border-slate-200 rounded-lg p-4">
          <div class="text-xs text-slate-500">Notifikasi Email Gagal</div>
          <div class="text-2xl font-semibold text-rose-700 mt-1 tabular-nums"><?= count($summary['failed_notifications']) ?></div>
        </div>
      </div>

      <!-- 1 & 2 -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="bg-white border border-slate-200 rounded-lg p-5 space-y-3">
          <h2 class="text-sm font-semibold text-slate-900">1. Anggota Aktif Tanpa Afiliasi Utama Valid</h2>
          <?php if (empty($summary['no_valid_primary'])): ?>
            <p class="text-xs text-slate-500">Tidak ditemukan anomali.</p>
          <?php else: ?>
            <ul class="divide-y divide-slate-100 text-xs">
              <?php foreach ($summary['no_valid_primary'] as $row): ?>
                <li class="py-2 flex items-center justify-between gap-2">
                  <div>
                    <div class="font-medium text-slate-900"><?= Security::e($row['full_name']) ?></div>
                    <div class="font-mono-code text-slate-500"><?= Security::e($row['member_number']) ?></div>
                  </div>
                  <a href="<?= Security::e(Response::url('/members/' . (int)$row['id'])) ?>" class="text-brand-600 hover:underline">Lihat Profil</a>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </section>

        <section class="bg-white border border-slate-200 rounded-lg p-5 space-y-3">
          <h2 class="text-sm font-semibold text-slate-900">2. Afiliasi Mendekati / Lewat Kedaluwarsa (&le; 30 Hari)</h2>
          <?php if (empty($summary['expiring_affiliations'])): ?>
            <p class="text-xs text-slate-500">Tidak ada afiliasi mendekati kedaluwarsa.</p>
          <?php else: ?>
            <ul class="divide-y divide-slate-100 text-xs">
              <?php foreach ($summary['expiring_affiliations'] as $row): ?>
                <li class="py-2 flex items-center justify-between gap-2">
                  <div>
                    <div class="font-medium text-slate-900"><?= Security::e($row['full_name']) ?> (<?= Security::e($row['campus_name']) ?>)</div>
                    <div class="text-slate-500"><?= Security::e($row['degree_level'] . ' ' . $row['study_program_name']) ?></div>
                  </div>
                  <span class="font-mono-code px-2 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 tabular-nums">
                    <?= (int)$row['days_remaining'] ?> hari (<?= Security::e($row['valid_until']) ?>)
                  </span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </section>
      </div>

      <!-- 3 & 4 -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="bg-white border border-slate-200 rounded-lg p-5 space-y-3">
          <h2 class="text-sm font-semibold text-slate-900">3. Antrean Verifikasi Lama (&ge; 72 Jam)</h2>
          <?php if (empty($summary['aging_pending_requests'])): ?>
            <p class="text-xs text-slate-500">Seluruh pengajuan berada dalam SLA waktu tunggu.</p>
          <?php else: ?>
            <ul class="divide-y divide-slate-100 text-xs">
              <?php foreach ($summary['aging_pending_requests'] as $row): ?>
                <li class="py-2 flex items-center justify-between gap-2">
                  <div>
                    <div class="font-medium text-slate-900">#<?= (int)$row['id'] ?> — <?= Security::e($row['full_name']) ?></div>
                    <div class="text-slate-500"><?= Security::e($row['request_type']) ?> · <?= (int)$row['age_hours'] ?> jam</div>
                  </div>
                  <a href="<?= Security::e(Response::url('/verifier/review/' . (int)$row['id'])) ?>" class="text-brand-600 font-medium hover:underline">Tinjau</a>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </section>

        <section class="bg-white border border-slate-200 rounded-lg p-5 space-y-3">
          <h2 class="text-sm font-semibold text-slate-900">4. Keahlian &amp; Minat Belum Terverifikasi</h2>
          <?php if (empty($summary['unverified_competencies'])): ?>
            <p class="text-xs text-slate-500">Semua kompetensi sudah terverifikasi.</p>
          <?php else: ?>
            <ul class="divide-y divide-slate-100 text-xs max-h-60 overflow-y-auto">
              <?php foreach ($summary['unverified_competencies'] as $row): ?>
                <li class="py-2 flex items-center justify-between gap-2">
                  <div>
                    <span class="font-medium text-slate-900"><?= Security::e($row['full_name']) ?></span>
                    <span class="text-slate-500"> — [<?= Security::e($row['category']) ?>] <?= Security::e($row['label']) ?></span>
                  </div>
                  <?= statusBadgeHtml($row['declaration_status']) ?>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </section>
      </div>

      <!-- 5 & 6 -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="bg-white border border-slate-200 rounded-lg p-5 space-y-3">
          <h2 class="text-sm font-semibold text-slate-900">5. Dugaan Duplikasi Identitas</h2>
          <?php if (empty($summary['suspected_duplicates'])): ?>
            <p class="text-xs text-slate-500">Tidak ditemukan duplikasi nama anggota.</p>
          <?php else: ?>
            <ul class="divide-y divide-slate-100 text-xs">
              <?php foreach ($summary['suspected_duplicates'] as $dup): ?>
                <li class="py-2">
                  <strong><?= Security::e($dup['normalized_name']) ?></strong> (<?= (int)$dup['cnt'] ?>):
                  <span class="text-slate-600"><?= Security::e($dup['candidates']) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </section>

        <section class="bg-white border border-slate-200 rounded-lg p-5 space-y-3">
          <h2 class="text-sm font-semibold text-slate-900">6. Log Notifikasi Gagal (Retry Queue)</h2>
          <?php if (empty($summary['failed_notifications'])): ?>
            <p class="text-xs text-slate-500">Tidak ada notifikasi gagal.</p>
          <?php else: ?>
            <ul class="divide-y divide-slate-100 text-xs">
              <?php foreach ($summary['failed_notifications'] as $nf): ?>
                <li class="py-2.5 flex items-center justify-between gap-3">
                  <div class="min-w-0">
                    <div class="font-medium text-slate-900 truncate"><?= Security::e($nf['recipient_email']) ?> — <?= Security::e($nf['subject']) ?></div>
                    <div class="text-rose-700 truncate"><?= Security::e($nf['last_error'] ?: 'Error pengiriman') ?></div>
                  </div>
                  <form method="post" action="<?= Security::e(Response::url('/admin/notifications/retry')) ?>">
                    <?= Security::csrfField() ?>
                    <input type="hidden" name="notification_id" value="<?= (int)$nf['id'] ?>">
                    <button type="submit" class="btn-tactile px-2.5 py-1 rounded bg-brand-600 text-white text-xs font-medium hover:bg-brand-700 shrink-0">
                      Kirim Ulang
                    </button>
                  </form>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </section>
      </div>
    </div>
  </div>
</div>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
