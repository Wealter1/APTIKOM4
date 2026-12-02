<?php
$pageTitle = 'Master Data Katalog — Smart Member Directory APTIKOM';
require dirname(__DIR__) . '/layouts/header.php';

$renderToggle = static function (string $table, int $id, int $isActive): string {
    $next = $isActive ? 0 : 1;
    $btnLabel = $isActive ? 'Nonaktifkan' : 'Aktifkan';
    $btnCls = $isActive
        ? 'border-rose-200 text-rose-700 hover:bg-rose-50'
        : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50';

    return '<form method="post" action="' . Security::e(Response::url('/admin/master-data/toggle')) . '" class="inline">'
        . Security::csrfField()
        . '<input type="hidden" name="table" value="' . Security::e($table) . '">'
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<input type="hidden" name="is_active" value="' . $next . '">'
        . '<button type="submit" class="btn-tactile px-2.5 py-1 rounded border text-xs font-medium ' . $btnCls . '">' . $btnLabel . '</button>'
        . '</form>';
};
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
  <div class="flex flex-col lg:flex-row gap-6">
    <?php require dirname(__DIR__) . '/layouts/sidebar.php'; ?>

    <div class="flex-1 min-w-0 space-y-6">
      <div class="bg-white border border-slate-200 rounded-lg p-6 space-y-3">
        <h1 class="text-lg font-semibold text-slate-900">Pengelolaan Data Master &amp; Taksonomi</h1>
        <p class="text-xs text-slate-500">Sesuai aturan integritas BR-09, seluruh referensi master tidak dihapus secara fisik melainkan dikelola dengan status aktif/nonaktif (<code class="font-mono-code">is_active</code>).</p>
        <div class="flex flex-wrap gap-1.5 text-xs pt-1">
          <a href="#sec-campuses" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-800">Kampus (<?= count($catalogs['campuses']) ?>)</a>
          <a href="#sec-programs" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-800">Prodi (<?= count($catalogs['study_programs']) ?>)</a>
          <a href="#sec-cities" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-800">Wilayah (<?= count($catalogs['cities']) ?>)</a>
          <a href="#sec-positions" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-800">Jabatan (<?= count($catalogs['academic_positions']) + count($catalogs['structural_positions']) ?>)</a>
          <a href="#sec-expertise" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-800">Keahlian (<?= count($catalogs['expertise_areas']) ?>)</a>
          <a href="#sec-research" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-800">Penelitian &amp; PkM (<?= count($catalogs['research_topics']) + count($catalogs['pkm_topics']) ?>)</a>
        </div>
      </div>

      <!-- Kampus -->
      <section id="sec-campuses" class="bg-white border border-slate-200 rounded-lg p-6 space-y-4">
        <h2 class="text-base font-semibold text-slate-900">Master Perguruan Tinggi (Kampus)</h2>
        <form method="post" action="<?= Security::e(Response::url('/admin/master-data/create')) ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
          <?= Security::csrfField() ?>
          <input type="hidden" name="entity" value="campuses">
          <input name="institution_code" type="text" required placeholder="Kode (UNIV-...)…" class="rounded border border-slate-300 px-2.5 py-1.5 text-xs font-mono-code">
          <input name="name" type="text" required placeholder="Nama Kampus…" class="rounded border border-slate-300 px-2.5 py-1.5 text-xs">
          <input name="acronym" type="text" placeholder="Akronim…" class="rounded border border-slate-300 px-2.5 py-1.5 text-xs">
          <select name="city_id" required class="rounded border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
            <option value="">Pilih Wilayah…</option>
            <?php foreach ($catalogs['cities'] as $ct): ?>
              <option value="<?= (int)$ct['id'] ?>"><?= Security::e($ct['city_type'] . ' ' . $ct['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn-tactile px-3 py-1.5 rounded bg-brand-600 text-white text-xs font-semibold hover:bg-brand-700">+ Tambah Kampus</button>
        </form>
        <div class="overflow-x-auto">
          <table class="min-w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
              <tr><th class="py-2 px-3">Kode</th><th class="py-2 px-3">Nama Kampus</th><th class="py-2 px-3">Wilayah</th><th class="py-2 px-3">Status</th><th class="py-2 px-3 text-right">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php foreach ($catalogs['campuses'] as $c): ?>
                <tr>
                  <td class="py-2 px-3 font-mono-code"><?= Security::e($c['institution_code']) ?></td>
                  <td class="py-2 px-3 font-medium text-slate-900"><?= Security::e($c['name']) ?> (<?= Security::e($c['acronym'] ?: '-') ?>)</td>
                  <td class="py-2 px-3 text-slate-600"><?= Security::e($c['city_type'] . ' ' . $c['city_name']) ?></td>
                  <td class="py-2 px-3"><?= statusBadgeHtml((int)$c['is_active'] ? 'ACTIVE' : 'INACTIVE') ?></td>
                  <td class="py-2 px-3 text-right"><?= $renderToggle('campuses', (int)$c['id'], (int)$c['is_active']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Program Studi -->
      <section id="sec-programs" class="bg-white border border-slate-200 rounded-lg p-6 space-y-4">
        <h2 class="text-base font-semibold text-slate-900">Master Program Studi</h2>
        <form method="post" action="<?= Security::e(Response::url('/admin/master-data/create')) ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
          <?= Security::csrfField() ?>
          <input type="hidden" name="entity" value="study_programs">
          <select name="campus_id" required class="rounded border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
            <option value="">Pilih Kampus…</option>
            <?php foreach ($catalogs['campuses'] as $c): ?>
              <option value="<?= (int)$c['id'] ?>"><?= Security::e($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <input name="program_code" type="text" required placeholder="Kode Prodi…" class="rounded border border-slate-300 px-2.5 py-1.5 text-xs font-mono-code">
          <select name="degree_level" class="rounded border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
            <?php foreach (['D3', 'D4', 'S1', 'S2', 'S3'] as $deg): ?>
              <option value="<?= $deg ?>"><?= $deg ?></option>
            <?php endforeach; ?>
          </select>
          <input name="name" type="text" required placeholder="Nama Program Studi…" class="rounded border border-slate-300 px-2.5 py-1.5 text-xs">
          <button type="submit" class="btn-tactile px-3 py-1.5 rounded bg-brand-600 text-white text-xs font-semibold hover:bg-brand-700">+ Tambah Prodi</button>
        </form>
        <div class="overflow-x-auto max-h-80">
          <table class="min-w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
              <tr><th class="py-2 px-3">Kode</th><th class="py-2 px-3">Kampus</th><th class="py-2 px-3">Program Studi</th><th class="py-2 px-3">Status</th><th class="py-2 px-3 text-right">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php foreach ($catalogs['study_programs'] as $sp): ?>
                <tr>
                  <td class="py-2 px-3 font-mono-code"><?= Security::e($sp['program_code']) ?></td>
                  <td class="py-2 px-3 text-slate-600"><?= Security::e($sp['campus_name']) ?></td>
                  <td class="py-2 px-3 font-medium text-slate-900"><?= Security::e($sp['degree_level'] . ' — ' . $sp['name']) ?></td>
                  <td class="py-2 px-3"><?= statusBadgeHtml((int)$sp['is_active'] ? 'ACTIVE' : 'INACTIVE') ?></td>
                  <td class="py-2 px-3 text-right"><?= $renderToggle('study_programs', (int)$sp['id'], (int)$sp['is_active']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Wilayah & Jabatan -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section id="sec-cities" class="bg-white border border-slate-200 rounded-lg p-6 space-y-3">
          <h2 class="text-base font-semibold text-slate-900">Master Wilayah (Kabupaten/Kota)</h2>
          <form method="post" action="<?= Security::e(Response::url('/admin/master-data/create')) ?>" class="grid grid-cols-1 sm:grid-cols-4 gap-2">
            <?= Security::csrfField() ?>
            <input type="hidden" name="entity" value="cities">
            <input name="province_name" type="text" required value="Jawa Tengah" class="rounded border border-slate-300 px-2.5 py-1.5 text-xs">
            <select name="city_type" class="rounded border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
              <option value="KOTA">KOTA</option>
              <option value="KABUPATEN">KABUPATEN</option>
            </select>
            <input name="name" type="text" required placeholder="Nama Wilayah…" class="rounded border border-slate-300 px-2.5 py-1.5 text-xs">
            <button type="submit" class="btn-tactile px-3 py-1.5 rounded bg-brand-600 text-white text-xs font-semibold hover:bg-brand-700">+ Tambah</button>
          </form>
          <div class="max-h-64 overflow-y-auto divide-y divide-slate-100 text-xs">
            <?php foreach ($catalogs['cities'] as $ct): ?>
              <div class="py-2 flex items-center justify-between gap-2">
                <span><?= Security::e($ct['city_type'] . ' ' . $ct['name'] . ' (' . $ct['province_name'] . ')') ?></span>
                <?= $renderToggle('cities', (int)$ct['id'], (int)$ct['is_active']) ?>
              </div>
            <?php endforeach; ?>
          </div>
        </section>

        <section id="sec-positions" class="bg-white border border-slate-200 rounded-lg p-6 space-y-3">
          <h2 class="text-base font-semibold text-slate-900">Jabatan Akademik &amp; Struktural</h2>
          <form method="post" action="<?= Security::e(Response::url('/admin/master-data/create')) ?>" class="grid grid-cols-1 sm:grid-cols-4 gap-2">
            <?= Security::csrfField() ?>
            <select name="entity" class="rounded border border-slate-300 bg-white px-2 py-1.5 text-xs">
              <option value="academic_positions">Akademik</option>
              <option value="structural_positions">Struktural</option>
            </select>
            <input name="code" type="text" required placeholder="KODE…" class="rounded border border-slate-300 px-2.5 py-1.5 text-xs font-mono-code">
            <input name="name" type="text" required placeholder="Nama Jabatan…" class="rounded border border-slate-300 px-2.5 py-1.5 text-xs">
            <button type="submit" class="btn-tactile px-3 py-1.5 rounded bg-brand-600 text-white text-xs font-semibold hover:bg-brand-700">+ Tambah</button>
          </form>
          <div class="max-h-64 overflow-y-auto divide-y divide-slate-100 text-xs">
            <?php foreach ($catalogs['academic_positions'] as $ap): ?>
              <div class="py-2 flex items-center justify-between gap-2">
                <span><strong>[Akademik]</strong> <?= Security::e($ap['name']) ?></span>
                <?= $renderToggle('academic_positions', (int)$ap['id'], (int)$ap['is_active']) ?>
              </div>
            <?php endforeach; ?>
            <?php foreach ($catalogs['structural_positions'] as $sp): ?>
              <div class="py-2 flex items-center justify-between gap-2">
                <span><strong>[Struktural]</strong> <?= Security::e($sp['name']) ?></span>
                <?= $renderToggle('structural_positions', (int)$sp['id'], (int)$sp['is_active']) ?>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
      </div>

      <!-- Keahlian & Minat -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section id="sec-expertise" class="bg-white border border-slate-200 rounded-lg p-6 space-y-3">
          <h2 class="text-base font-semibold text-slate-900">Katalog Bidang Keahlian</h2>
          <form method="post" action="<?= Security::e(Response::url('/admin/master-data/create')) ?>" class="grid grid-cols-1 sm:grid-cols-4 gap-2">
            <?= Security::csrfField() ?>
            <input type="hidden" name="entity" value="expertise_areas">
            <input name="code" type="text" required placeholder="KODE…" class="rounded border border-slate-300 px-2.5 py-1.5 text-xs font-mono-code">
            <input name="name" type="text" required placeholder="Nama Keahlian…" class="rounded border border-slate-300 px-2.5 py-1.5 text-xs">
            <select name="parent_id" class="rounded border border-slate-300 bg-white px-2 py-1.5 text-xs">
              <option value="">Induk (Opsional)…</option>
              <?php foreach ($catalogs['expertise_areas'] as $ex): ?>
                <option value="<?= (int)$ex['id'] ?>"><?= Security::e($ex['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn-tactile px-3 py-1.5 rounded bg-brand-600 text-white text-xs font-semibold hover:bg-brand-700">+ Tambah</button>
          </form>
          <div class="max-h-72 overflow-y-auto divide-y divide-slate-100 text-xs">
            <?php foreach ($catalogs['expertise_areas'] as $ex): ?>
              <div class="py-2 flex items-center justify-between gap-2">
                <div>
                  <span class="font-medium text-slate-900"><?= Security::e($ex['name']) ?></span>
                  <?php if (!empty($ex['parent_name'])): ?>
                    <span class="text-slate-400">(&rarr; <?= Security::e($ex['parent_name']) ?>)</span>
                  <?php endif; ?>
                </div>
                <?= $renderToggle('expertise_areas', (int)$ex['id'], (int)$ex['is_active']) ?>
              </div>
            <?php endforeach; ?>
          </div>
        </section>

        <section id="sec-research" class="bg-white border border-slate-200 rounded-lg p-6 space-y-3">
          <h2 class="text-base font-semibold text-slate-900">Katalog Topik Penelitian &amp; PkM</h2>
          <form method="post" action="<?= Security::e(Response::url('/admin/master-data/create')) ?>" class="grid grid-cols-1 sm:grid-cols-4 gap-2">
            <?= Security::csrfField() ?>
            <select name="entity" class="rounded border border-slate-300 bg-white px-2 py-1.5 text-xs">
              <option value="research_topics">Topik Penelitian</option>
              <option value="pkm_topics">Topik PkM</option>
            </select>
            <input name="code" type="text" required placeholder="KODE…" class="rounded border border-slate-300 px-2.5 py-1.5 text-xs font-mono-code">
            <input name="name" type="text" required placeholder="Nama Topik…" class="rounded border border-slate-300 px-2.5 py-1.5 text-xs">
            <button type="submit" class="btn-tactile px-3 py-1.5 rounded bg-brand-600 text-white text-xs font-semibold hover:bg-brand-700">+ Tambah</button>
          </form>
          <div class="max-h-72 overflow-y-auto divide-y divide-slate-100 text-xs">
            <?php foreach ($catalogs['research_topics'] as $rt): ?>
              <div class="py-2 flex items-center justify-between gap-2">
                <span><strong>[Riset]</strong> <?= Security::e($rt['name']) ?></span>
                <?= $renderToggle('research_interests', (int)$rt['id'], (int)$rt['is_active']) ?>
              </div>
            <?php endforeach; ?>
            <?php foreach ($catalogs['pkm_topics'] as $pt): ?>
              <div class="py-2 flex items-center justify-between gap-2">
                <span><strong>[PkM]</strong> <?= Security::e($pt['name']) ?></span>
                <?= $renderToggle('research_interests', (int)$pt['id'], (int)$pt['is_active']) ?>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
      </div>
    </div>
  </div>
</div>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
