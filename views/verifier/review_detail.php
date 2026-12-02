<?php
$pageTitle = 'Tinjau Pengajuan #' . (int)$req['id'] . ' — Verifikator APTIKOM';
require dirname(__DIR__) . '/layouts/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
  <div class="flex flex-col lg:flex-row gap-6">
    <?php require dirname(__DIR__) . '/layouts/sidebar.php'; ?>

    <div class="flex-1 min-w-0 space-y-6">
      <div class="flex items-center justify-between gap-4">
        <a href="<?= Security::e(Response::url('/verifier/queue')) ?>" class="text-sm font-medium text-slate-600 hover:text-brand-600">
          &larr; Kembali ke Antrean Verifikasi
        </a>
        <?= statusBadgeHtml($req['status']) ?>
      </div>

      <!-- Header Metadata -->
      <section class="bg-white border border-slate-200 rounded-lg p-6 space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h1 class="text-lg font-semibold text-slate-900">
            Pengajuan <span class="font-mono-code">#<?= (int)$req['id'] ?></span> — <?= Security::e($req['request_type']) ?>
          </h1>
          <span class="text-xs text-slate-500 tabular-nums">Diajukan: <?= Security::e($req['created_at']) ?></span>
        </div>
        <div class="text-sm text-slate-700">
          Anggota: <strong><?= Security::e(formatMemberDisplayName($req)) ?></strong>
          (<span class="font-mono-code"><?= Security::e($req['member_number']) ?></span>)
          <?php if (!empty($req['campus_name'])): ?>
            · Kampus: <strong><?= Security::e($req['campus_name']) ?></strong>
          <?php endif; ?>
        </div>
      </section>

      <!-- Side-by-Side Comparison -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <section class="bg-white border border-slate-200 rounded-lg p-5 space-y-3">
          <h2 class="text-sm font-semibold text-slate-700 uppercase tracking-wider">Data Resmi Saat Ini (Lama)</h2>
          <?php if (empty($oldData)): ?>
            <p class="text-sm text-slate-500 italic">Pengajuan baru (belum ada data sebelumnya).</p>
          <?php else: ?>
            <dl class="divide-y divide-slate-100 text-xs">
              <?php foreach ($oldData as $k => $v): ?>
                <div class="py-2 flex justify-between gap-3">
                  <dt class="font-mono-code text-slate-500"><?= Security::e((string)$k) ?></dt>
                  <dd class="font-medium text-slate-900 text-right break-all"><?= Security::e(is_scalar($v) || $v === null ? (string)($v ?? '—') : json_encode($v)) ?></dd>
                </div>
              <?php endforeach; ?>
            </dl>
          <?php endif; ?>
        </section>

        <section class="bg-white border-2 border-brand-600/30 rounded-lg p-5 space-y-3">
          <h2 class="text-sm font-semibold text-brand-700 uppercase tracking-wider">Usulan Perubahan Baru</h2>
          <dl class="divide-y divide-slate-100 text-xs">
            <?php foreach ($newData as $k => $v): ?>
              <div class="py-2 flex justify-between gap-3">
                <dt class="font-mono-code text-slate-500"><?= Security::e((string)$k) ?></dt>
                <dd class="font-semibold text-slate-900 text-right break-all"><?= Security::e(is_scalar($v) || $v === null ? (string)($v ?? '—') : json_encode($v)) ?></dd>
              </div>
            <?php endforeach; ?>
          </dl>
        </section>
      </div>

      <!-- Attachments -->
      <section class="bg-white border border-slate-200 rounded-lg p-5 space-y-3">
        <h2 class="text-sm font-semibold text-slate-900">Dokumen Bukti Pendukung (Penyimpanan Privat)</h2>
        <?php if (empty($req['attachments'])): ?>
          <p class="text-xs text-slate-500">Tidak ada lampiran dokumen pada pengajuan ini.</p>
        <?php else: ?>
          <ul class="space-y-2">
            <?php foreach ($req['attachments'] as $att): ?>
              <li class="flex flex-wrap items-center justify-between gap-3 rounded border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs">
                <div>
                  <div class="font-medium text-slate-900"><?= Security::e($att['original_filename']) ?></div>
                  <div class="text-slate-500 font-mono-code">
                    <?= Security::e($att['mime_type']) ?> · <?= number_format((int)$att['file_size'] / 1024, 1) ?> KB
                  </div>
                </div>
                <a href="<?= Security::e(Response::url('/files/sk/' . (int)$att['id'])) ?>" target="_blank" rel="noopener noreferrer"
                   class="btn-tactile px-3 py-1.5 rounded bg-white border border-slate-300 font-medium text-brand-700 hover:border-brand-600">
                  Buka / Pratinjau Dokumen &nearr;
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>

      <!-- Transactional Decision Panel -->
      <?php if ($req['status'] === 'PENDING'): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <form method="post" action="<?= Security::e(Response::url('/verifier/approve/' . (int)$req['id'])) ?>"
                class="bg-white border border-emerald-200 rounded-lg p-5 space-y-3"
                data-confirm="Setujui pengajuan ini? Perubahan akan diterapkan ke data resmi dalam satu transaksi atomik."
                data-loading="Memproses persetujuan…">
            <?= Security::csrfField() ?>
            <h3 class="text-sm font-semibold text-emerald-900">Setujui Pengajuan</h3>
            <div>
              <label for="approve_note" class="block text-xs font-medium text-slate-700 mb-1">Catatan Verifikator (Opsional)</label>
              <textarea id="approve_note" name="review_note" rows="2" placeholder="Dokumen SK valid dan sesuai…"
                        class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <button type="submit" class="btn-tactile w-full py-2 px-4 rounded-md bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
              Setujui &amp; Terapkan ke Data Resmi
            </button>
          </form>

          <form method="post" action="<?= Security::e(Response::url('/verifier/reject/' . (int)$req['id'])) ?>"
                class="bg-white border border-rose-200 rounded-lg p-5 space-y-3"
                data-confirm="Tolak pengajuan ini? Data resmi anggota tetap tidak berubah."
                data-loading="Menolak pengajuan…">
            <?= Security::csrfField() ?>
            <h3 class="text-sm font-semibold text-rose-900">Tolak Pengajuan</h3>
            <div>
              <label for="reject_note" class="block text-xs font-medium text-slate-700 mb-1">Alasan Penolakan (Wajib Diisi)</label>
              <textarea id="reject_note" name="review_note" rows="2" required placeholder="Jelaskan bagian yang perlu diperbaiki anggota…"
                        class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <button type="submit" class="btn-tactile w-full py-2 px-4 rounded-md bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700">
              Tolak Pengajuan
            </button>
          </form>
        </div>
      <?php else: ?>
        <section class="bg-slate-100 border border-slate-200 rounded-lg p-5 text-sm text-slate-700">
          Pengajuan ini sudah diputuskan <strong><?= Security::e($req['status']) ?></strong> pada
          <span class="tabular-nums"><?= Security::e($req['reviewed_at'] ?? '-') ?></span> oleh
          <strong><?= Security::e($req['reviewed_by_email'] ?? '-') ?></strong>.
          Catatan: <?= Security::e($req['review_note'] ?: '—') ?>
        </section>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
