<?php
$pageTitle = 'Role & Cakupan Verifikator — Super Admin APTIKOM';
require dirname(__DIR__) . '/layouts/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
  <div class="flex flex-col lg:flex-row gap-6">
    <?php require dirname(__DIR__) . '/layouts/sidebar.php'; ?>

    <div class="flex-1 min-w-0 space-y-6">
      <!-- Role & Account Status Management -->
      <section class="bg-white border border-slate-200 rounded-lg p-6 space-y-4">
        <div>
          <h1 class="text-lg font-semibold text-slate-900">Manajemen Role &amp; Status Akun Pengguna</h1>
          <p class="text-xs text-slate-500 mt-0.5">Hanya Super Admin yang dapat mengubah hak akses role atau mengaktifkan/menangguhkan akun.</p>
        </div>

        <div class="overflow-x-auto">
          <table class="min-w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
              <tr><th class="py-2 px-3">Email Akun</th><th class="py-2 px-3">Anggota Terkait</th><th class="py-2 px-3">Role</th><th class="py-2 px-3">Status Akun</th><th class="py-2 px-3 text-right">Simpan</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php foreach ($accounts as $acc): ?>
                <?php $formId = 'role-form-' . (int)$acc['id']; ?>
                <tr>
                  <td class="py-2.5 px-3 font-mono-code font-medium text-slate-900"><?= Security::e($acc['email']) ?></td>
                  <td class="py-2.5 px-3 text-slate-600"><?= Security::e($acc['full_name'] ?: 'Akun Non-Anggota') ?></td>
                  <td class="py-2.5 px-3">
                    <label for="role_<?= (int)$acc['id'] ?>" class="sr-only">Role</label>
                    <select id="role_<?= (int)$acc['id'] ?>" name="role_code" form="<?= $formId ?>" class="rounded border border-slate-300 bg-white px-2 py-1 text-xs font-mono-code">
                      <?php foreach ($catalogs['roles'] as $r): ?>
                        <option value="<?= Security::e($r['code']) ?>" <?= $acc['role_code'] === $r['code'] ? 'selected' : '' ?>>
                          <?= Security::e($r['code']) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </td>
                  <td class="py-2.5 px-3">
                    <label for="acc_st_<?= (int)$acc['id'] ?>" class="sr-only">Status akun</label>
                    <select id="acc_st_<?= (int)$acc['id'] ?>" name="account_status" form="<?= $formId ?>" class="rounded border border-slate-300 bg-white px-2 py-1 text-xs">
                      <?php foreach (['ACTIVE', 'PENDING', 'SUSPENDED', 'LOCKED'] as $st): ?>
                        <option value="<?= $st ?>" <?= $acc['account_status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                      <?php endforeach; ?>
                    </select>
                  </td>
                  <td class="py-2.5 px-3 text-right">
                    <form id="<?= $formId ?>" method="post" action="<?= Security::e(Response::url('/admin/roles/update')) ?>" class="inline">
                      <?= Security::csrfField() ?>
                      <input type="hidden" name="user_account_id" value="<?= (int)$acc['id'] ?>">
                      <button type="submit" class="btn-tactile px-2.5 py-1 rounded bg-slate-900 text-white text-xs font-medium hover:bg-slate-800">Simpan</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Verifier & Campus Operator Scopes -->
      <section class="bg-white border border-slate-200 rounded-lg p-6 space-y-4">
        <div>
          <h2 class="text-base font-semibold text-slate-900">Cakupan Wilayah / Kampus (<code class="font-mono-code">verifier_scopes</code>)</h2>
          <p class="text-xs text-slate-500 mt-0.5">Menentukan provinsi, kota/kabupaten, atau kampus mana yang boleh dikelola Verifikator dan Operator Kampus.</p>
        </div>

        <form method="post" action="<?= Security::e(Response::url('/admin/scopes/add')) ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 bg-slate-50 p-4 rounded-md border border-slate-200">
          <?= Security::csrfField() ?>
          <div>
            <label for="sc_user" class="block text-xs font-medium text-slate-700 mb-1">Akun Verifikator / Operator</label>
            <select id="sc_user" name="user_account_id" required class="w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
              <?php foreach ($accounts as $acc): ?>
                <?php if (in_array($acc['role_code'], ['VERIFIER', 'CAMPUS_OPERATOR'], true)): ?>
                  <option value="<?= (int)$acc['id'] ?>"><?= Security::e($acc['email'] . ' (' . $acc['role_code'] . ')') ?></option>
                <?php endif; ?>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="scope_type_select" class="block text-xs font-medium text-slate-700 mb-1">Tipe Cakupan</label>
            <select id="scope_type_select" name="scope_type" class="w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
              <option value="CAMPUS">CAMPUS (Perguruan Tinggi)</option>
              <option value="CITY">CITY (Kabupaten/Kota)</option>
              <option value="PROVINCE">PROVINCE (Provinsi)</option>
            </select>
          </div>

          <div data-scope-panel="CAMPUS">
            <label for="sc_campus" class="block text-xs font-medium text-slate-700 mb-1">Pilih Kampus</label>
            <select id="sc_campus" name="campus_id" class="w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
              <?php foreach ($catalogs['campuses'] as $c): ?>
                <option value="<?= (int)$c['id'] ?>"><?= Security::e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div data-scope-panel="CITY" class="hidden">
            <label for="sc_city" class="block text-xs font-medium text-slate-700 mb-1">Pilih Wilayah</label>
            <select id="sc_city" name="city_id" class="w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
              <?php foreach ($catalogs['cities'] as $ct): ?>
                <option value="<?= (int)$ct['id'] ?>"><?= Security::e($ct['city_type'] . ' ' . $ct['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div data-scope-panel="PROVINCE" class="hidden">
            <label for="sc_prov" class="block text-xs font-medium text-slate-700 mb-1">Nama Provinsi</label>
            <input id="sc_prov" name="province_name" type="text" value="Jawa Tengah" class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">
          </div>

          <div class="flex items-end">
            <button type="submit" class="btn-tactile w-full py-1.5 px-3 rounded bg-brand-600 text-white text-xs font-semibold hover:bg-brand-700">
              + Tambah Cakupan
            </button>
          </div>
        </form>

        <div class="overflow-x-auto">
          <table class="min-w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
              <tr><th class="py-2 px-3">Akun</th><th class="py-2 px-3">Tipe</th><th class="py-2 px-3">Target</th><th class="py-2 px-3">Status</th><th class="py-2 px-3 text-right">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php foreach ($scopes as $sc): ?>
                <tr>
                  <td class="py-2 px-3 font-mono-code"><?= Security::e($sc['email']) ?> (<?= Security::e($sc['role_code']) ?>)</td>
                  <td class="py-2 px-3 font-mono-code"><?= Security::e($sc['scope_type']) ?></td>
                  <td class="py-2 px-3">
                    <?php
                      if ($sc['scope_type'] === 'CAMPUS') echo Security::e($sc['campus_name']);
                      elseif ($sc['scope_type'] === 'CITY') echo Security::e($sc['city_type'] . ' ' . $sc['city_name']);
                      else echo Security::e($sc['province_name']);
                    ?>
                  </td>
                  <td class="py-2 px-3"><?= statusBadgeHtml((int)$sc['is_active'] ? 'ACTIVE' : 'INACTIVE') ?></td>
                  <td class="py-2 px-3 text-right">
                    <form method="post" action="<?= Security::e(Response::url('/admin/scopes/toggle')) ?>" class="inline">
                      <?= Security::csrfField() ?>
                      <input type="hidden" name="scope_id" value="<?= (int)$sc['id'] ?>">
                      <input type="hidden" name="is_active" value="<?= (int)$sc['is_active'] ? 0 : 1 ?>">
                      <button type="submit" class="btn-tactile px-2.5 py-1 rounded border border-slate-300 text-xs hover:bg-slate-50">
                        <?= (int)$sc['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                      </button>
                    </form>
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
