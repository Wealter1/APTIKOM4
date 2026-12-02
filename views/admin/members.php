<?php
$pageTitle = 'Kelola Anggota & Undangan — Smart Member Directory APTIKOM';
require dirname(__DIR__) . '/layouts/header.php';
$items = $members['items'] ?? [];
$isGlobalAdmin = in_array($viewer['role_code'], ['SUPER_ADMIN', 'APTIKOM_ADMIN'], true);
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
  <div class="flex flex-col lg:flex-row gap-6">
    <?php require dirname(__DIR__) . '/layouts/sidebar.php'; ?>

    <div class="flex-1 min-w-0 space-y-6">
      <!-- Invite New Member Form -->
      <section class="bg-white border border-slate-200 rounded-lg p-6 space-y-4">
        <div>
          <h1 class="text-lg font-semibold text-slate-900">Undang &amp; Daftarkan Anggota Baru</h1>
          <p class="text-xs text-slate-500 mt-0.5">Sistem membuat akun berstatus <code class="font-mono-code">PENDING</code> dan menerbitkan token aktivasi sekali pakai (48 jam).</p>
        </div>

        <form method="post" action="<?= Security::e(Response::url('/admin/members/invite')) ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3" data-loading="Membuat undangan…">
          <?= Security::csrfField() ?>
          <div>
            <label for="inv_number" class="block text-xs font-medium text-slate-700 mb-1">Nomor Anggota</label>
            <input id="inv_number" name="member_number" type="text" required placeholder="APT-JTG-2026-0006…"
                   class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm font-mono-code">
          </div>
          <div>
            <label for="inv_name" class="block text-xs font-medium text-slate-700 mb-1">Nama Lengkap</label>
            <input id="inv_name" name="full_name" type="text" required placeholder="Nama tanpa gelar…"
                   class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
          </div>
          <div>
            <label for="inv_email" class="block text-xs font-medium text-slate-700 mb-1">Email Undangan</label>
            <input id="inv_email" name="email" type="email" required spellcheck="false" placeholder="nama@kampus.ac.id…"
                   class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
          </div>
          <div>
            <label for="inv_nidn" class="block text-xs font-medium text-slate-700 mb-1">NIDN / NUPTK</label>
            <input id="inv_nidn" name="nidn_nuptk" type="text" placeholder="Opsional…"
                   class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm font-mono-code">
          </div>
          <div>
            <label for="inv_front" class="block text-xs font-medium text-slate-700 mb-1">Gelar Depan</label>
            <input id="inv_front" name="front_title" type="text" placeholder="Dr.…"
                   class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
          </div>
          <div>
            <label for="inv_back" class="block text-xs font-medium text-slate-700 mb-1">Gelar Belakang</label>
            <input id="inv_back" name="back_title" type="text" placeholder="M.Kom.…"
                   class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
          </div>
          <div>
            <label for="inv_status" class="block text-xs font-medium text-slate-700 mb-1">Status Keanggotaan Awal</label>
            <select id="inv_status" name="membership_status" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
              <option value="PENDING">PENDING</option>
              <option value="ACTIVE">ACTIVE</option>
            </select>
          </div>
          <div class="flex items-end">
            <button type="submit" class="btn-tactile w-full py-2 px-4 rounded-md bg-brand-600 text-white text-sm font-semibold hover:bg-brand-700">
              Buat Undangan Token
            </button>
          </div>
        </form>
      </section>

      <!-- Member List & Filter -->
      <section class="bg-white border border-slate-200 rounded-lg p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <h2 class="text-base font-semibold text-slate-900">Daftar Anggota (<?= (int)($members['pagination']['total'] ?? 0) ?>)</h2>
          <form method="get" action="<?= Security::e(Response::url('/admin/members')) ?>" class="flex flex-wrap gap-2">
            <label for="adm_q" class="sr-only">Cari anggota</label>
            <input id="adm_q" name="q" type="search" value="<?= Security::e($filters['q'] ?? '') ?>" placeholder="Cari nama / nomor / email…"
                   class="rounded-md border border-slate-300 px-3 py-1.5 text-sm">
            <label for="adm_st" class="sr-only">Filter status keanggotaan</label>
            <select id="adm_st" name="membership_status" class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-sm">
              <option value="">Semua Status…</option>
              <?php foreach (['ACTIVE', 'PENDING', 'SUSPENDED', 'INACTIVE'] as $st): ?>
                <option value="<?= $st ?>" <?= ($filters['membership_status'] ?? '') === $st ? 'selected' : '' ?>><?= $st ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn-tactile px-3 py-1.5 rounded-md bg-slate-900 text-white text-xs font-medium hover:bg-slate-800">Cari</button>
          </form>
        </div>

        <div class="overflow-x-auto">
          <table class="min-w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
              <tr>
                <th class="py-2.5 px-3">Nomor &amp; Nama</th>
                <th class="py-2.5 px-3">Email</th>
                <th class="py-2.5 px-3">Keanggotaan</th>
                <th class="py-2.5 px-3">Akun Login</th>
                <th class="py-2.5 px-3 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php foreach ($items as $m): ?>
                <tr>
                  <td class="py-3 px-3">
                    <div class="font-medium text-slate-900"><?= Security::e(formatMemberDisplayName($m)) ?></div>
                    <div class="font-mono-code text-xs text-slate-500"><?= Security::e($m['member_number']) ?></div>
                  </td>
                  <td class="py-3 px-3 font-mono-code text-xs text-slate-600"><?= Security::e($m['email']) ?></td>
                  <td class="py-3 px-3"><?= statusBadgeHtml($m['membership_status']) ?></td>
                  <td class="py-3 px-3">
                    <?= statusBadgeHtml($m['account_status'] ?? 'PENDING') ?>
                    <span class="text-[11px] font-mono-code text-slate-500 ml-1"><?= Security::e($m['role_code'] ?? '-') ?></span>
                  </td>
                  <td class="py-3 px-3 text-right space-y-1.5">
                    <div class="flex flex-wrap justify-end gap-2">
                      <?php if (($m['account_status'] ?? '') === 'PENDING' && !empty($m['user_account_id'])): ?>
                        <form method="post" action="<?= Security::e(Response::url('/admin/members/reissue-token')) ?>">
                          <?= Security::csrfField() ?>
                          <input type="hidden" name="user_account_id" value="<?= (int)$m['user_account_id'] ?>">
                          <button type="submit" class="btn-tactile px-2.5 py-1 rounded border border-brand-600 text-brand-700 text-xs font-medium hover:bg-brand-50">
                            Terbitkan Token Baru
                          </button>
                        </form>
                      <?php endif; ?>

                      <?php if ($isGlobalAdmin): ?>
                        <form method="post" action="<?= Security::e(Response::url('/admin/members/status')) ?>" class="inline-flex items-center gap-1">
                          <?= Security::csrfField() ?>
                          <input type="hidden" name="member_id" value="<?= (int)$m['id'] ?>">
                          <label for="ms_<?= (int)$m['id'] ?>" class="sr-only">Status keanggotaan</label>
                          <select id="ms_<?= (int)$m['id'] ?>" name="membership_status" class="rounded border border-slate-300 bg-white px-2 py-1 text-xs">
                            <?php foreach (['ACTIVE', 'PENDING', 'SUSPENDED', 'INACTIVE'] as $opt): ?>
                              <option value="<?= $opt ?>" <?= $m['membership_status'] === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                            <?php endforeach; ?>
                          </select>
                          <button type="submit" class="btn-tactile px-2 py-1 rounded bg-slate-800 text-white text-xs hover:bg-slate-700">Simpan</button>
                        </form>
                      <?php endif; ?>
                    </div>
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
