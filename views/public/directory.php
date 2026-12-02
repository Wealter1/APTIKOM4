<?php
$pageTitle = 'Direktori Anggota — Smart Member Directory APTIKOM';
require dirname(__DIR__) . '/layouts/header.php';

$items = $result['items'] ?? [];
$pagination = $result['pagination'] ?? ['total' => 0, 'page' => 1, 'total_pages' => 1, 'has_prev' => false, 'has_next' => false];

$buildPageUrl = static function (int $targetPage) use ($filters): string {
    $q = array_filter([
        'q'                      => $filters['q'] ?? '',
        'city_id'                => $filters['city_id'] ?? '',
        'campus_id'              => $filters['campus_id'] ?? '',
        'study_program_id'       => $filters['study_program_id'] ?? '',
        'academic_position_id'   => $filters['academic_position_id'] ?? '',
        'structural_position_id' => $filters['structural_position_id'] ?? '',
        'expertise_id'           => $filters['expertise_id'] ?? '',
        'research_interest_id'   => $filters['research_interest_id'] ?? '',
        'pkm_interest_id'        => $filters['pkm_interest_id'] ?? '',
        'include_children'       => !empty($filters['include_children']) ? '1' : '',
        'page'                   => $targetPage,
    ], static fn($v) => $v !== '' && $v !== null);
    return Response::url('/?' . http_build_query($q));
};
?>

<section class="bg-white border-b border-slate-200">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col md:flex-row md:items-end justify-between gap-4">
    <div class="max-w-2xl">
      <p class="text-xs font-mono-code uppercase tracking-wider text-brand-600 font-semibold mb-1.5">Direktori Kolaborator Akademik</p>
      <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight text-slate-900 text-balance">
        Temukan Pakar, Dosen, &amp; Peneliti APTIKOM
      </h1>
      <p class="mt-2 text-sm sm:text-base text-slate-600">
        Telusuri anggota terverifikasi berdasarkan wilayah, kampus, program studi, jabatan, keahlian, serta fokus penelitian dan pengabdian kepada masyarakat.
      </p>
    </div>
    <div class="flex items-center gap-3 shrink-0">
      <div class="px-4 py-2.5 rounded-lg bg-slate-50 border border-slate-200 text-right">
        <div class="text-xs text-slate-500">Hasil Ditemukan</div>
        <div class="text-xl font-semibold text-slate-900 tabular-nums"><?= (int)$pagination['total'] ?> Anggota</div>
      </div>
      <button type="button"
              class="lg:hidden btn-tactile px-3.5 py-2.5 rounded-md border border-slate-300 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50"
              data-toggle-target="directory-filters"
              aria-expanded="false">
        Filter
      </button>
    </div>
  </div>
</section>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
  <div class="flex flex-col lg:flex-row gap-6 items-start">
    <!-- Filter Sidebar -->
    <aside id="directory-filters" class="hidden lg:block w-full lg:w-80 shrink-0">
      <form method="get" action="<?= Security::e(Response::url('/')) ?>" class="bg-white border border-slate-200 rounded-lg p-4 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
          <h2 class="text-sm font-semibold text-slate-900">Filter Pencarian</h2>
          <a href="<?= Security::e(Response::url('/')) ?>" class="text-xs font-medium text-brand-600 hover:underline">Atur Ulang</a>
        </div>

        <div>
          <label for="q" class="block text-xs font-medium text-slate-700 mb-1">Nama atau Nomor Anggota</label>
          <input id="q" name="q" type="search" autocomplete="off"
                 value="<?= Security::e($filters['q'] ?? '') ?>"
                 placeholder="Contoh: Budi Santoso…"
                 class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-brand-600">
        </div>

        <div>
          <label for="city_id" class="block text-xs font-medium text-slate-700 mb-1">Wilayah (Kabupaten / Kota)</label>
          <select id="city_id" name="city_id" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua Wilayah…</option>
            <?php foreach ($catalogs['cities'] as $city): ?>
              <option value="<?= (int)$city['id'] ?>" <?= (int)($filters['city_id'] ?? 0) === (int)$city['id'] ? 'selected' : '' ?>>
                <?= Security::e($city['city_type'] . ' ' . $city['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label for="dir_campus_id" class="block text-xs font-medium text-slate-700 mb-1">Perguruan Tinggi (Kampus)</label>
          <select id="dir_campus_id" name="campus_id" data-program-target="#dir_program_id"
                  class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua Kampus…</option>
            <?php foreach ($catalogs['campuses'] as $c): ?>
              <option value="<?= (int)$c['id'] ?>" <?= (int)($filters['campus_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>>
                <?= Security::e($c['name']) ?> (<?= Security::e($c['acronym'] ?: $c['institution_code']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label for="dir_program_id" class="block text-xs font-medium text-slate-700 mb-1">Program Studi</label>
          <select id="dir_program_id" name="study_program_id" data-empty-label="Semua Program Studi…"
                  class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua Program Studi…</option>
            <?php foreach ($filteredPrograms as $sp): ?>
              <option value="<?= (int)$sp['id'] ?>" <?= (int)($filters['study_program_id'] ?? 0) === (int)$sp['id'] ? 'selected' : '' ?>>
                <?= Security::e($sp['degree_level'] . ' — ' . $sp['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-3">
          <div>
            <label for="academic_position_id" class="block text-xs font-medium text-slate-700 mb-1">Jabatan Akademik</label>
            <select id="academic_position_id" name="academic_position_id" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
              <option value="">Semua Jabatan Akademik…</option>
              <?php foreach ($catalogs['academic_positions'] as $ap): ?>
                <option value="<?= (int)$ap['id'] ?>" <?= (int)($filters['academic_position_id'] ?? 0) === (int)$ap['id'] ? 'selected' : '' ?>>
                  <?= Security::e($ap['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="structural_position_id" class="block text-xs font-medium text-slate-700 mb-1">Jabatan Struktural</label>
            <select id="structural_position_id" name="structural_position_id" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
              <option value="">Semua Jabatan Struktural…</option>
              <?php foreach ($catalogs['structural_positions'] as $stp): ?>
                <option value="<?= (int)$stp['id'] ?>" <?= (int)($filters['structural_position_id'] ?? 0) === (int)$stp['id'] ? 'selected' : '' ?>>
                  <?= Security::e($stp['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <hr class="border-slate-100">

        <div>
          <label for="expertise_id" class="block text-xs font-medium text-slate-700 mb-1">Bidang Keahlian Profesional</label>
          <select id="expertise_id" name="expertise_id" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua Keahlian…</option>
            <?php foreach ($catalogs['expertise_areas'] as $ex): ?>
              <option value="<?= (int)$ex['id'] ?>" <?= (int)($filters['expertise_id'] ?? 0) === (int)$ex['id'] ? 'selected' : '' ?>>
                <?= Security::e($ex['name']) ?><?= !empty($ex['parent_name']) ? ' (' . Security::e($ex['parent_name']) . ')' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label for="research_interest_id" class="block text-xs font-medium text-slate-700 mb-1">Topik Minat Penelitian</label>
          <select id="research_interest_id" name="research_interest_id" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua Topik Penelitian…</option>
            <?php foreach ($catalogs['research_topics'] as $rt): ?>
              <option value="<?= (int)$rt['id'] ?>" <?= (int)($filters['research_interest_id'] ?? 0) === (int)$rt['id'] ? 'selected' : '' ?>>
                <?= Security::e($rt['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label for="pkm_interest_id" class="block text-xs font-medium text-slate-700 mb-1">Topik Minat PkM</label>
          <select id="pkm_interest_id" name="pkm_interest_id" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua Topik PkM…</option>
            <?php foreach ($catalogs['pkm_topics'] as $pt): ?>
              <option value="<?= (int)$pt['id'] ?>" <?= (int)($filters['pkm_interest_id'] ?? 0) === (int)$pt['id'] ? 'selected' : '' ?>>
                <?= Security::e($pt['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <label class="flex items-start gap-2 text-xs text-slate-600 cursor-pointer pt-1">
          <input type="checkbox" name="include_children" value="1"
                 <?= !empty($filters['include_children']) ? 'checked' : '' ?>
                 class="mt-0.5 rounded border-slate-300 text-brand-600">
          <span>Sertakan sub-topik turunan (<span class="font-mono-code">PARENT_CODE</span>)</span>
        </label>

        <button type="submit" class="btn-tactile w-full py-2 px-4 rounded-md bg-brand-600 text-white text-sm font-semibold hover:bg-brand-700">
          Terapkan Filter
        </button>
      </form>
    </aside>

    <!-- Directory Results Grid -->
    <div class="flex-1 min-w-0 w-full">
      <?php if (empty($items)): ?>
        <div class="bg-white border border-slate-200 rounded-lg p-10 text-center">
          <h2 class="text-base font-semibold text-slate-900">Tidak ada anggota yang cocok dengan kombinasi filter</h2>
          <p class="mt-2 text-sm text-slate-600 max-w-md mx-auto">
            Coba longgarkan salah satu filter (misalnya pilih semua program studi atau aktifkan opsi sub-topik turunan) untuk menemukan lebih banyak kolaborator.
          </p>
          <a href="<?= Security::e(Response::url('/')) ?>" class="btn-tactile inline-flex mt-4 px-4 py-2 rounded-md border border-slate-300 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50">
            Tampilkan Semua Anggota
          </a>
        </div>
      <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <?php foreach ($items as $member): ?>
            <?php
              $displayName = formatMemberDisplayName($member);
              $aff = $member['primary_affiliation'] ?? null;
              $initials = strtoupper(mb_substr(trim((string)$member['full_name']), 0, 2));
            ?>
            <article class="card-interactive bg-white border border-slate-200 rounded-lg p-5 flex flex-col justify-between gap-4">
              <div class="space-y-3">
                <div class="flex items-start gap-3.5">
                  <?php if (!empty($member['photo_path'])): ?>
                    <img src="<?= Security::e(Response::url('/' . ltrim((string)$member['photo_path'], '/'))) ?>"
                         alt="<?= Security::e($displayName) ?>"
                         width="48" height="48" loading="lazy"
                         class="w-12 h-12 rounded-full object-cover border border-slate-200 shrink-0">
                  <?php else: ?>
                    <div class="w-12 h-12 rounded-full bg-brand-50 text-brand-700 border border-brand-100 flex items-center justify-center font-semibold text-sm shrink-0" aria-hidden="true">
                      <?= Security::e($initials) ?>
                    </div>
                  <?php endif; ?>

                  <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-2">
                      <span class="font-mono-code text-[11px] text-slate-500"><?= Security::e($member['member_number']) ?></span>
                      <?php if ((int)($member['affiliation_count'] ?? 0) > 1): ?>
                        <span class="text-[11px] font-medium text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded tabular-nums">
                          <?= (int)$member['affiliation_count'] ?> afiliasi
                        </span>
                      <?php endif; ?>
                    </div>
                    <h2 class="text-base font-semibold text-slate-900 leading-snug mt-0.5 break-words">
                      <a href="<?= Security::e(Response::url('/members/' . (int)$member['id'])) ?>" class="hover:text-brand-600">
                        <?= Security::e($displayName) ?>
                      </a>
                    </h2>
                  </div>
                </div>

                <?php if ($aff): ?>
                  <div class="bg-slate-50 border border-slate-200/80 rounded-md p-3 text-xs space-y-1">
                    <div class="font-semibold text-slate-900">
                      <?= Security::e($aff['campus_name']) ?>
                      <?php if (!empty($aff['campus_acronym'])): ?>
                        <span class="text-slate-500 font-normal">(<?= Security::e($aff['campus_acronym']) ?>)</span>
                      <?php endif; ?>
                    </div>
                    <div class="text-slate-700">
                      <?= Security::e($aff['degree_level'] . ' ' . $aff['study_program_name']) ?>
                      <span class="text-slate-400">·</span>
                      <span><?= Security::e($aff['academic_position_name']) ?></span>
                      <?php if (!empty($aff['structural_position_name'])): ?>
                        <span class="text-slate-400">·</span>
                        <span><?= Security::e($aff['structural_position_name']) ?></span>
                      <?php endif; ?>
                    </div>
                    <div class="text-slate-500">
                      <?= Security::e($aff['city_type'] . ' ' . $aff['city_name']) ?>
                    </div>
                  </div>
                <?php else: ?>
                  <div class="bg-slate-50 border border-dashed border-slate-200 rounded-md p-3 text-xs text-slate-500">
                    Belum memiliki afiliasi terverifikasi aktif.
                  </div>
                <?php endif; ?>

                <?php if (!empty($member['expertise']) || !empty($member['interests'])): ?>
                  <div class="flex flex-wrap gap-1.5">
                    <?php foreach (array_slice($member['expertise'], 0, 3) as $exp): ?>
                      <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-brand-50 text-brand-700 border border-brand-100">
                        <?= Security::e($exp['name']) ?>
                      </span>
                    <?php endforeach; ?>
                    <?php foreach (array_slice($member['interests'], 0, 2) as $int): ?>
                      <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-slate-100 text-slate-700 border border-slate-200">
                        <?= Security::e(($int['interest_type'] === 'PKM' ? 'PkM: ' : 'Riset: ') . $int['name']) ?>
                      </span>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>

              <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2 text-xs">
                <div class="text-slate-500 truncate min-w-0">
                  <?php if (!empty($member['can_view_email']) && !empty($member['email'])): ?>
                    <span class="font-mono-code"><?= Security::e($member['email']) ?></span>
                  <?php else: ?>
                    <span>Kontak terlindungi privasi</span>
                  <?php endif; ?>
                </div>
                <a href="<?= Security::e(Response::url('/members/' . (int)$member['id'])) ?>"
                   class="btn-tactile shrink-0 font-semibold text-brand-600 hover:text-brand-700">
                  Detail Profil &rarr;
                </a>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <?php if ($pagination['total_pages'] > 1): ?>
          <nav class="mt-6 flex items-center justify-between bg-white border border-slate-200 rounded-lg px-4 py-3 text-sm" aria-label="Paginasi direktori">
            <div class="text-slate-600 tabular-nums">
              Halaman <?= (int)$pagination['page'] ?> dari <?= (int)$pagination['total_pages'] ?>
            </div>
            <div class="flex items-center gap-2">
              <?php if ($pagination['has_prev']): ?>
                <a href="<?= Security::e($buildPageUrl($pagination['page'] - 1)) ?>"
                   class="btn-tactile px-3 py-1.5 rounded-md border border-slate-300 bg-white text-slate-700 hover:bg-slate-50">
                  &larr; Sebelumnya
                </a>
              <?php endif; ?>
              <?php if ($pagination['has_next']): ?>
                <a href="<?= Security::e($buildPageUrl($pagination['page'] + 1)) ?>"
                   class="btn-tactile px-3 py-1.5 rounded-md border border-slate-300 bg-white text-slate-700 hover:bg-slate-50">
                  Berikutnya &rarr;
                </a>
              <?php endif; ?>
            </div>
          </nav>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
