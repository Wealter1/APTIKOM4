<?php
$pageTitle = 'Afiliasi Kampus & Jabatan — Smart Member Directory APTIKOM';
require dirname(__DIR__) . '/layouts/header.php';
$today = date('Y-m-d');
$verifiedAffs = array_filter($affiliations, static fn($a) => $a['verification_status'] === 'VERIFIED');
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
  <div class="flex flex-col lg:flex-row gap-6">
    <?php require dirname(__DIR__) . '/layouts/sidebar.php'; ?>

    <div class="flex-1 min-w-0 space-y-6">
      <!-- Daftar Afiliasi -->
      <section class="bg-white border border-slate-200 rounded-lg p-6 space-y-4">
        <div>
          <h1 class="text-lg font-semibold text-slate-900">Afiliasi Perguruan Tinggi Saya</h1>
          <p class="text-xs text-slate-500 mt-0.5">Anda dapat memiliki lebih dari satu afiliasi kampus. Hanya afiliasi berstatus <code class="font-mono-code">VERIFIED</code> dan masih berlaku yang dapat dijadikan Afiliasi Utama.</p>
        </div>

        <?php if (empty($affiliations)): ?>
          <p class="text-sm text-slate-500">Belum ada afiliasi terdaftar. Gunakan formulir pengajuan di bawah untuk menambahkan afiliasi kampus.</p>
        <?php else: ?>
          <div class="space-y-3">
            <?php foreach ($affiliations as $aff): ?>
              <?php
                $isValidDate = ($aff['valid_from'] <= $today) && ($aff['valid_until'] === null || $aff['valid_until'] >= $today);
                $canMakePrimary = ($aff['verification_status'] === 'VERIFIED' && $isValidDate && (int)$aff['is_primary'] !== 1);
              ?>
              <div class="rounded-md border p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 <?= (int)$aff['is_primary'] === 1 ? 'border-brand-600/40 bg-brand-50/30' : 'border-slate-200' ?>">
                <div class="space-y-1">
                  <div class="flex flex-wrap items-center gap-2">
                    <span class="font-semibold text-sm text-slate-900"><?= Security::e($aff['campus_name']) ?></span>
                    <?php if ((int)$aff['is_primary'] === 1): ?>
                      <span class="px-2 py-0.5 rounded text-xs font-semibold bg-brand-600 text-white">Afiliasi Utama</span>
                    <?php endif; ?>
                    <?= statusBadgeHtml($aff['verification_status']) ?>
                  </div>
                  <div class="text-sm text-slate-700">
                    <?= Security::e($aff['degree_level'] . ' — ' . $aff['study_program_name']) ?>
                    · <?= Security::e($aff['academic_position_name']) ?>
                    <?= !empty($aff['structural_position_name']) ? '· ' . Security::e($aff['structural_position_name']) : '' ?>
                  </div>
                  <div class="text-xs text-slate-500 tabular-nums">
                    <?= Security::e($aff['city_type'] . ' ' . $aff['city_name']) ?> · Masa berlaku: <?= Security::e($aff['valid_from']) ?> s.d. <?= Security::e($aff['valid_until'] ?: 'Tidak terbatas') ?>
                  </div>
                </div>

                <div class="shrink-0">
                  <?php if ($canMakePrimary): ?>
                    <form method="post" action="<?= Security::e(Response::url('/member/affiliations/set-primary')) ?>" data-confirm="Jadikan afiliasi ini sebagai Afiliasi Utama Anda?">
                      <?= Security::csrfField() ?>
                      <input type="hidden" name="affiliation_id" value="<?= (int)$aff['id'] ?>">
                      <button type="submit" class="btn-tactile px-3.5 py-1.5 rounded-md bg-brand-600 text-white text-xs font-semibold hover:bg-brand-700">
                        Jadikan Afiliasi Utama
                      </button>
                    </form>
                  <?php elseif ((int)$aff['is_primary'] === 1): ?>
                    <span class="text-xs font-medium text-brand-700">Aktif sebagai Utama</span>
                  <?php else: ?>
                    <span class="text-xs text-slate-400">Belum memenuhi syarat Utama</span>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

      <!-- Forms: Add Affiliation & Position Update -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="bg-white border border-slate-200 rounded-lg p-6 space-y-4">
          <div>
            <h2 class="text-base font-semibold text-slate-900">Ajukan Afiliasi Kampus Baru</h2>
            <p class="text-xs text-slate-500 mt-0.5">Daftar program studi otomatis tersaring sesuai kampus yang dipilih. Wajib unggah dokumen bukti SK/surat tugas.</p>
          </div>

          <form method="post" action="<?= Security::e(Response::url('/member/affiliations/create')) ?>" enctype="multipart/form-data" class="space-y-3" data-loading="Mengirim pengajuan…">
            <?= Security::csrfField() ?>
            <div>
              <label for="aff_campus_id" class="block text-xs font-medium text-slate-700 mb-1">Perguruan Tinggi (Kampus)</label>
              <select id="aff_campus_id" name="campus_id" required data-program-target="#aff_program_id"
                      class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">Pilih Kampus…</option>
                <?php foreach ($catalogs['campuses'] as $c): ?>
                  <option value="<?= (int)$c['id'] ?>"><?= Security::e($c['name']) ?> (<?= Security::e($c['acronym'] ?: $c['institution_code']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="aff_program_id" class="block text-xs font-medium text-slate-700 mb-1">Program Studi</label>
              <select id="aff_program_id" name="study_program_id" required data-empty-label="Pilih Program Studi…"
                      class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">Pilih kampus terlebih dahulu…</option>
              </select>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label for="aff_acad_id" class="block text-xs font-medium text-slate-700 mb-1">Jabatan Akademik</label>
                <select id="aff_acad_id" name="academic_position_id" required class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                  <?php foreach ($catalogs['academic_positions'] as $ap): ?>
                    <option value="<?= (int)$ap['id'] ?>"><?= Security::e($ap['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <label for="aff_struct_id" class="block text-xs font-medium text-slate-700 mb-1">Jabatan Struktural</label>
                <select id="aff_struct_id" name="structural_position_id" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                  <option value="">(Opsional)…</option>
                  <?php foreach ($catalogs['structural_positions'] as $sp): ?>
                    <option value="<?= (int)$sp['id'] ?>"><?= Security::e($sp['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label for="valid_from" class="block text-xs font-medium text-slate-700 mb-1">Berlaku Mulai</label>
                <input id="valid_from" name="valid_from" type="date" required value="<?= Security::e($today) ?>"
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm tabular-nums">
              </div>
              <div>
                <label for="valid_until" class="block text-xs font-medium text-slate-700 mb-1">Berlaku Hingga (Opsional)</label>
                <input id="valid_until" name="valid_until" type="date"
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm tabular-nums">
              </div>
            </div>
            <div>
              <label for="aff_evidence" class="block text-xs font-medium text-slate-700 mb-1">Bukti SK / Surat Tugas (PDF/JPG/PNG, maks 5&nbsp;MB)</label>
              <input id="aff_evidence" name="evidence" type="file" required accept=".pdf,.jpg,.jpeg,.png"
                     class="w-full text-xs text-slate-600">
            </div>
            <div>
              <label for="aff_notes" class="block text-xs font-medium text-slate-700 mb-1">Catatan Tambahan</label>
              <input id="aff_notes" name="notes" type="text" placeholder="Nomor SK atau keterangan penugasan…"
                     class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
            </div>
            <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
              <input type="checkbox" name="make_primary" value="1" class="rounded border-slate-300 text-brand-600">
              <span>Tetapkan sebagai Afiliasi Utama setelah disetujui Verifikator</span>
            </label>
            <button type="submit" class="btn-tactile w-full py-2 px-4 rounded-md bg-brand-600 text-white text-sm font-semibold hover:bg-brand-700">
              Ajukan Afiliasi Baru
            </button>
          </form>
        </section>

        <!-- Position Update Form -->
        <section class="bg-white border border-slate-200 rounded-lg p-6 space-y-4">
          <div>
            <h2 class="text-base font-semibold text-slate-900">Ajukan Pembaruan Jabatan</h2>
            <p class="text-xs text-slate-500 mt-0.5">Perbarui jabatan akademik atau struktural pada afiliasi Anda yang sudah terverifikasi.</p>
          </div>

          <?php if (empty($verifiedAffs)): ?>
            <p class="text-sm text-slate-500">Anda belum memiliki afiliasi terverifikasi yang dapat diperbarui jabatannya.</p>
          <?php else: ?>
            <form method="post" action="<?= Security::e(Response::url('/member/affiliations/position-update')) ?>" enctype="multipart/form-data" class="space-y-3" data-loading="Mengirim pembaruan…">
              <?= Security::csrfField() ?>
              <div>
                <label for="upd_aff_id" class="block text-xs font-medium text-slate-700 mb-1">Pilih Afiliasi Terverifikasi</label>
                <select id="upd_aff_id" name="affiliation_id" required class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                  <?php foreach ($verifiedAffs as $va): ?>
                    <option value="<?= (int)$va['id'] ?>">
                      <?= Security::e($va['campus_name'] . ' — ' . $va['degree_level'] . ' ' . $va['study_program_name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label for="upd_acad_id" class="block text-xs font-medium text-slate-700 mb-1">Jabatan Akademik Usulan</label>
                  <select id="upd_acad_id" name="academic_position_id" required class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                    <?php foreach ($catalogs['academic_positions'] as $ap): ?>
                      <option value="<?= (int)$ap['id'] ?>"><?= Security::e($ap['name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div>
                  <label for="upd_struct_id" class="block text-xs font-medium text-slate-700 mb-1">Jabatan Struktural Usulan</label>
                  <select id="upd_struct_id" name="structural_position_id" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">(Tidak berubah / Kosongkan)…</option>
                    <?php foreach ($catalogs['structural_positions'] as $sp): ?>
                      <option value="<?= (int)$sp['id'] ?>"><?= Security::e($sp['name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label for="upd_valid_from" class="block text-xs font-medium text-slate-700 mb-1">Tanggal Berlaku SK</label>
                  <input id="upd_valid_from" name="valid_from" type="date" required value="<?= Security::e($today) ?>"
                         class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm tabular-nums">
                </div>
                <div>
                  <label for="upd_valid_until" class="block text-xs font-medium text-slate-700 mb-1">Berlaku Hingga</label>
                  <input id="upd_valid_until" name="valid_until" type="date"
                         class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm tabular-nums">
                </div>
              </div>
              <div>
                <label for="upd_evidence" class="block text-xs font-medium text-slate-700 mb-1">Lampiran SK Kenaikan Jabatan (PDF/JPG/PNG)</label>
                <input id="upd_evidence" name="evidence" type="file" accept=".pdf,.jpg,.jpeg,.png"
                       class="w-full text-xs text-slate-600">
              </div>
              <div>
                <label for="upd_notes" class="block text-xs font-medium text-slate-700 mb-1">Keterangan</label>
                <input id="upd_notes" name="notes" type="text" placeholder="Nomor SK atau alasan pembaruan…"
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
              </div>
              <button type="submit" class="btn-tactile w-full py-2 px-4 rounded-md bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800">
                Ajukan Pembaruan Jabatan
              </button>
            </form>
          <?php endif; ?>
        </section>
      </div>
    </div>
  </div>
</div>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
