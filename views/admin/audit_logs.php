<?php
$pageTitle = 'Log Audit Sistem — Smart Member Directory APTIKOM';
require dirname(__DIR__) . '/layouts/header.php';
$items = $logs['items'] ?? [];
$pagination = $logs['pagination'] ?? ['page' => 1, 'total_pages' => 1, 'has_prev' => false, 'has_next' => false];
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
  <div class="flex flex-col lg:flex-row gap-6">
    <?php require dirname(__DIR__) . '/layouts/sidebar.php'; ?>

    <div class="flex-1 min-w-0 space-y-5">
      <div class="bg-white border border-slate-200 rounded-lg p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <h1 class="text-lg font-semibold text-slate-900">Jejak Audit Sistem (Append-Only)</h1>
          <p class="text-xs text-slate-500 mt-0.5">Rekam jejak seluruh perubahan sensitif, persetujuan verifikator, dan mutasi otorisasi.</p>
        </div>
        <form method="get" action="<?= Security::e(Response::url('/admin/audit-logs')) ?>" class="flex flex-wrap gap-2">
          <label for="f_action" class="sr-only">Filter action</label>
          <input id="f_action" name="action" type="search" value="<?= Security::e($filters['action'] ?? '') ?>" placeholder="Filter aksi (APPROVED…)…"
                 class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-mono-code">
          <button type="submit" class="btn-tactile px-3 py-1.5 rounded-md bg-slate-900 text-white text-xs font-medium hover:bg-slate-800">Filter</button>
        </form>
      </div>

      <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
          <table class="min-w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
              <tr>
                <th class="py-2.5 px-3">Waktu</th>
                <th class="py-2.5 px-3">Aktor</th>
                <th class="py-2.5 px-3">Aksi &amp; Entitas</th>
                <th class="py-2.5 px-3">Anggota</th>
                <th class="py-2.5 px-3">Snapshot Perubahan</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php foreach ($items as $log): ?>
                <tr class="align-top">
                  <td class="py-2.5 px-3 font-mono-code text-slate-500 whitespace-nowrap tabular-nums"><?= Security::e($log['created_at']) ?></td>
                  <td class="py-2.5 px-3">
                    <div class="font-medium text-slate-900"><?= Security::e($log['actor_email'] ?: 'System') ?></div>
                    <div class="font-mono-code text-[11px] text-slate-500"><?= Security::e($log['actor_role'] ?: '-') ?> · <?= Security::e($log['ip_address'] ?? '') ?></div>
                  </td>
                  <td class="py-2.5 px-3">
                    <div class="font-mono-code font-semibold text-brand-700"><?= Security::e($log['action']) ?></div>
                    <div class="text-slate-500"><?= Security::e($log['entity_type']) ?> #<?= Security::e((string)($log['entity_id'] ?? '-')) ?></div>
                  </td>
                  <td class="py-2.5 px-3 text-slate-700">
                    <?= Security::e($log['member_name'] ?: '—') ?>
                    <?php if (!empty($log['member_number'])): ?>
                      <div class="font-mono-code text-[11px] text-slate-500"><?= Security::e($log['member_number']) ?></div>
                    <?php endif; ?>
                  </td>
                  <td class="py-2.5 px-3 font-mono-code text-[11px] text-slate-600 max-w-md break-all">
                    <?php if (!empty($log['before_data'])): ?>
                      <div><span class="text-rose-700">Before:</span> <?= Security::e((string)$log['before_data']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($log['after_data'])): ?>
                      <div><span class="text-emerald-700">After:</span> <?= Security::e((string)$log['after_data']) ?></div>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </div>
</div>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
