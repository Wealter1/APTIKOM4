<?php
$pageTitle = 'Status Pengajuan Perubahan — Smart Member Directory APTIKOM';
require dirname(__DIR__) . '/layouts/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
  <div class="flex flex-col lg:flex-row gap-6">
    <?php require dirname(__DIR__) . '/layouts/sidebar.php'; ?>

    <div class="flex-1 min-w-0">
      <section class="bg-white border border-slate-200 rounded-lg p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h1 class="text-lg font-semibold text-slate-900">Riwayat &amp; Status Pengajuan Perubahan</h1>
            <p class="text-xs text-slate-500 mt-0.5">Semua usulan perubahan sensitif berada pada tahap antrean hingga disetujui Verifikator.</p>
          </div>
          <a href="<?= Security::e(Response::url('/member/affiliations')) ?>" class="btn-tactile px-3.5 py-1.5 rounded-md bg-brand-600 text-white text-xs font-semibold hover:bg-brand-700">
            + Ajukan Perubahan Afiliasi
          </a>
        </div>

        <?php if (empty($requests)): ?>
          <p class="text-sm text-slate-500 py-4">Belum ada riwayat pengajuan.</p>
        <?php else: ?>
          <div class="space-y-3">
            <?php foreach ($requests as $r): ?>
              <article class="border border-slate-200 rounded-md p-4 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <div class="flex items-center gap-2">
                    <span class="font-mono-code text-xs text-slate-500">#<?= (int)$r['id'] ?></span>
                    <span class="text-sm font-semibold text-slate-900"><?= Security::e($r['request_type']) ?></span>
                    <?= statusBadgeHtml($r['status']) ?>
                  </div>
                  <div class="text-xs text-slate-500 tabular-nums">
                    Diajukan: <?= Security::e($r['created_at']) ?> (<?= (int)$r['age_hours'] ?> jam lalu)
                  </div>
                </div>

                <?php if (!empty($r['campus_name'])): ?>
                  <div class="text-xs text-slate-600">Kampus terkait: <strong><?= Security::e($r['campus_name']) ?></strong></div>
                <?php endif; ?>

                <div class="bg-slate-50 rounded p-2.5 text-xs font-mono-code text-slate-700 overflow-x-auto">
                  <?= Security::e((string)$r['change_payload']) ?>
                </div>

                <?php if (!empty($r['review_note'])): ?>
                  <div class="rounded border px-3 py-2 text-xs <?= $r['status'] === 'REJECTED' ? 'bg-rose-50 border-rose-200 text-rose-900' : 'bg-emerald-50 border-emerald-200 text-emerald-900' ?>">
                    <strong>Catatan Reviewer (<?= Security::e($r['reviewed_by_email'] ?? 'Verifikator') ?>):</strong>
                    <?= Security::e($r['review_note']) ?>
                  </div>
                <?php endif; ?>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </div>
</div>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
