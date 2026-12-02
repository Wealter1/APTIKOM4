<?php
$pageTitle = 'Edit Profil & Kompetensi — Smart Member Directory APTIKOM';
require dirname(__DIR__) . '/layouts/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
  <div class="flex flex-col lg:flex-row gap-6">
    <?php require dirname(__DIR__) . '/layouts/sidebar.php'; ?>

    <div class="flex-1 min-w-0 space-y-6">
      <!-- 1. Non-Sensitive Profile & Privacy -->
      <section class="bg-white border border-slate-200 rounded-lg p-6 space-y-4">
        <div>
          <h1 class="text-lg font-semibold text-slate-900">Profil Publik, Foto, &amp; Pengaturan Privasi</h1>
          <p class="text-xs text-slate-500 mt-0.5">Perubahan biografi, tautan akademik, foto profil, dan kontrol visibilitas disimpan langsung dan dicatat ke log audit.</p>
        </div>

        <form method="post" action="<?= Security::e(Response::url('/member/profile')) ?>" enctype="multipart/form-data" class="space-y-4" data-loading="Menyimpan profil…">
          <?= Security::csrfField() ?>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label for="phone" class="block text-xs font-medium text-slate-700 mb-1">Nomor Telepon / WhatsApp</label>
              <input id="phone" name="phone" type="tel" autocomplete="tel"
                     value="<?= Security::e($member['phone'] ?? '') ?>"
                     placeholder="081234567890…"
                     class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label for="photo" class="block text-xs font-medium text-slate-700 mb-1">Foto Profil (JPG/PNG/WebP, maks 2&nbsp;MB)</label>
              <input id="photo" name="photo" type="file" accept=".jpg,.jpeg,.png,.webp"
                     class="w-full text-sm text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border file:border-slate-300 file:bg-slate-50 file:text-xs file:font-medium">
            </div>
          </div>

          <div>
            <label for="bio" class="block text-xs font-medium text-slate-700 mb-1">Biografi Singkat</label>
            <textarea id="bio" name="bio" rows="3" placeholder="Ringkasan kepakaran, bidang ajar, dan kolaborasi…"
                      class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"><?= Security::e($member['bio'] ?? '') ?></textarea>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label for="orcid_url" class="block text-xs font-medium text-slate-700 mb-1">Tautan ORCID</label>
              <input id="orcid_url" name="orcid_url" type="url" autocomplete="off"
                     value="<?= Security::e($member['orcid_url'] ?? '') ?>"
                     placeholder="https://orcid.org/0000-0000-0000-0000…"
                     class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label for="linkedin_url" class="block text-xs font-medium text-slate-700 mb-1">Tautan LinkedIn</label>
              <input id="linkedin_url" name="linkedin_url" type="url" autocomplete="off"
                     value="<?= Security::e($member['linkedin_url'] ?? '') ?>"
                     placeholder="https://www.linkedin.com/in/…"
                     class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label for="google_scholar_url" class="block text-xs font-medium text-slate-700 mb-1">Tautan Google Scholar</label>
              <input id="google_scholar_url" name="google_scholar_url" type="url" autocomplete="off"
                     value="<?= Security::e($member['google_scholar_url'] ?? '') ?>"
                     placeholder="https://scholar.google.com/citations?user=…"
                     class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label for="website_url" class="block text-xs font-medium text-slate-700 mb-1">Situs Web Pribadi</label>
              <input id="website_url" name="website_url" type="url" autocomplete="off"
                     value="<?= Security::e($member['website_url'] ?? '') ?>"
                     placeholder="https://…"
                     class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-slate-100">
            <div>
              <label for="profile_visibility" class="block text-xs font-medium text-slate-700 mb-1">Visibilitas Profil</label>
              <select id="profile_visibility" name="profile_visibility" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                <?php foreach (['PUBLIC' => 'Publik', 'MEMBERS_ONLY' => 'Khusus Anggota Login', 'PRIVATE' => 'Privat'] as $val => $lbl): ?>
                  <option value="<?= $val ?>" <?= $member['profile_visibility'] === $val ? 'selected' : '' ?>><?= $lbl ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="email_visibility" class="block text-xs font-medium text-slate-700 mb-1">Visibilitas Email</label>
              <select id="email_visibility" name="email_visibility" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                <?php foreach (['PRIVATE' => 'Privat (Default)', 'MEMBERS_ONLY' => 'Khusus Anggota Login', 'PUBLIC' => 'Publik'] as $val => $lbl): ?>
                  <option value="<?= $val ?>" <?= $member['email_visibility'] === $val ? 'selected' : '' ?>><?= $lbl ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="phone_visibility" class="block text-xs font-medium text-slate-700 mb-1">Visibilitas Telepon</label>
              <select id="phone_visibility" name="phone_visibility" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                <?php foreach (['PRIVATE' => 'Privat (Default)', 'MEMBERS_ONLY' => 'Khusus Anggota Login', 'PUBLIC' => 'Publik'] as $val => $lbl): ?>
                  <option value="<?= $val ?>" <?= $member['phone_visibility'] === $val ? 'selected' : '' ?>><?= $lbl ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <button type="submit" class="btn-tactile px-4 py-2 rounded-md bg-brand-600 text-white text-sm font-semibold hover:bg-brand-700">
            Simpan Profil &amp; Privasi
          </button>
        </form>
      </section>

      <!-- 2. Competencies (Expertise vs Research vs PkM) -->
      <section class="bg-white border border-slate-200 rounded-lg p-6 space-y-5">
        <div>
          <h2 class="text-base font-semibold text-slate-900">Bidang Keahlian &amp; Minat Penelitian / PkM</h2>
          <p class="text-xs text-slate-500 mt-0.5">Keahlian profesional dipisahkan dari minat penelitian dan minat pengabdian kepada masyarakat (PkM). Item yang ditambahkan sendiri ditandai <code class="font-mono-code">SELF_DECLARED</code>.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
          <!-- Expertise -->
          <div class="border border-slate-200 rounded-md p-4 space-y-3">
            <h3 class="text-sm font-semibold text-slate-900">Bidang Keahlian</h3>
            <form method="post" action="<?= Security::e(Response::url('/member/expertise/add')) ?>" class="flex gap-2">
              <?= Security::csrfField() ?>
              <label for="add_expertise_id" class="sr-only">Pilih bidang keahlian</label>
              <select id="add_expertise_id" name="expertise_id" required class="flex-1 min-w-0 rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                <option value="">Tambah keahlian…</option>
                <?php foreach ($catalogs['expertise_areas'] as $ex): ?>
                  <option value="<?= (int)$ex['id'] ?>"><?= Security::e($ex['name']) ?></option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn-tactile px-3 py-1.5 rounded-md bg-slate-900 text-white text-xs font-medium hover:bg-slate-800">Tambah</button>
            </form>
            <ul class="space-y-2">
              <?php foreach ($expertise as $item): ?>
                <li class="flex items-center justify-between gap-2 text-xs bg-slate-50 rounded px-2.5 py-1.5">
                  <div class="min-w-0">
                    <div class="font-medium text-slate-800 truncate"><?= Security::e($item['name']) ?></div>
                    <div class="mt-0.5"><?= statusBadgeHtml($item['declaration_status']) ?></div>
                  </div>
                  <form method="post" action="<?= Security::e(Response::url('/member/expertise/remove')) ?>">
                    <?= Security::csrfField() ?>
                    <input type="hidden" name="member_expertise_id" value="<?= (int)$item['id'] ?>">
                    <button type="submit" class="text-rose-600 hover:underline text-xs" aria-label="Hapus <?= Security::e($item['name']) ?>">Hapus</button>
                  </form>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>

          <!-- Research -->
          <div class="border border-slate-200 rounded-md p-4 space-y-3">
            <h3 class="text-sm font-semibold text-slate-900">Minat Penelitian</h3>
            <form method="post" action="<?= Security::e(Response::url('/member/interests/add')) ?>" class="flex gap-2">
              <?= Security::csrfField() ?>
              <label for="add_research_id" class="sr-only">Pilih topik penelitian</label>
              <select id="add_research_id" name="research_interest_id" required class="flex-1 min-w-0 rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                <option value="">Tambah topik riset…</option>
                <?php foreach ($catalogs['research_topics'] as $rt): ?>
                  <option value="<?= (int)$rt['id'] ?>"><?= Security::e($rt['name']) ?></option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn-tactile px-3 py-1.5 rounded-md bg-slate-900 text-white text-xs font-medium hover:bg-slate-800">Tambah</button>
            </form>
            <ul class="space-y-2">
              <?php foreach ($research as $item): ?>
                <li class="flex items-center justify-between gap-2 text-xs bg-slate-50 rounded px-2.5 py-1.5">
                  <div class="min-w-0">
                    <div class="font-medium text-slate-800 truncate"><?= Security::e($item['name']) ?></div>
                    <div class="mt-0.5"><?= statusBadgeHtml($item['declaration_status']) ?></div>
                  </div>
                  <form method="post" action="<?= Security::e(Response::url('/member/interests/remove')) ?>">
                    <?= Security::csrfField() ?>
                    <input type="hidden" name="member_interest_id" value="<?= (int)$item['id'] ?>">
                    <button type="submit" class="text-rose-600 hover:underline text-xs" aria-label="Hapus <?= Security::e($item['name']) ?>">Hapus</button>
                  </form>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>

          <!-- PkM -->
          <div class="border border-slate-200 rounded-md p-4 space-y-3">
            <h3 class="text-sm font-semibold text-slate-900">Minat Pengabdian (PkM)</h3>
            <form method="post" action="<?= Security::e(Response::url('/member/interests/add')) ?>" class="flex gap-2">
              <?= Security::csrfField() ?>
              <label for="add_pkm_id" class="sr-only">Pilih topik PkM</label>
              <select id="add_pkm_id" name="research_interest_id" required class="flex-1 min-w-0 rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                <option value="">Tambah topik PkM…</option>
                <?php foreach ($catalogs['pkm_topics'] as $pt): ?>
                  <option value="<?= (int)$pt['id'] ?>"><?= Security::e($pt['name']) ?></option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn-tactile px-3 py-1.5 rounded-md bg-slate-900 text-white text-xs font-medium hover:bg-slate-800">Tambah</button>
            </form>
            <ul class="space-y-2">
              <?php foreach ($pkm as $item): ?>
                <li class="flex items-center justify-between gap-2 text-xs bg-slate-50 rounded px-2.5 py-1.5">
                  <div class="min-w-0">
                    <div class="font-medium text-slate-800 truncate"><?= Security::e($item['name']) ?></div>
                    <div class="mt-0.5"><?= statusBadgeHtml($item['declaration_status']) ?></div>
                  </div>
                  <form method="post" action="<?= Security::e(Response::url('/member/interests/remove')) ?>">
                    <?= Security::csrfField() ?>
                    <input type="hidden" name="member_interest_id" value="<?= (int)$item['id'] ?>">
                    <button type="submit" class="text-rose-600 hover:underline text-xs" aria-label="Hapus <?= Security::e($item['name']) ?>">Hapus</button>
                  </form>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        </div>
      </section>

      <!-- 3. Sensitive Identity Request & 4. Login Email Re-auth -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="bg-white border border-slate-200 rounded-lg p-6 space-y-4">
          <div>
            <h2 class="text-base font-semibold text-slate-900">Ajukan Perubahan Identitas &amp; Gelar</h2>
            <p class="text-xs text-slate-500 mt-0.5">Perubahan nama resmi, gelar akademik, atau NIDN/NUPTK masuk ke antrean Verifikator sebelum mengubah data resmi.</p>
          </div>
          <form method="post" action="<?= Security::e(Response::url('/member/profile/sensitive')) ?>" enctype="multipart/form-data" class="space-y-3" data-loading="Mengirim pengajuan…">
            <?= Security::csrfField() ?>
            <div class="grid grid-cols-2 gap-3">
              <div>
                <label for="front_title" class="block text-xs font-medium text-slate-700 mb-1">Gelar Depan</label>
                <input id="front_title" name="front_title" type="text" value="<?= Security::e($member['front_title'] ?? '') ?>" placeholder="Dr. / Prof.…"
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
              </div>
              <div>
                <label for="back_title" class="block text-xs font-medium text-slate-700 mb-1">Gelar Belakang</label>
                <input id="back_title" name="back_title" type="text" value="<?= Security::e($member['back_title'] ?? '') ?>" placeholder="M.Kom.…"
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
              </div>
            </div>
            <div>
              <label for="full_name" class="block text-xs font-medium text-slate-700 mb-1">Nama Lengkap Resmi</label>
              <input id="full_name" name="full_name" type="text" value="<?= Security::e($member['full_name']) ?>"
                     class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label for="nidn_nuptk" class="block text-xs font-medium text-slate-700 mb-1">NIDN / NUPTK</label>
              <input id="nidn_nuptk" name="nidn_nuptk" type="text" value="<?= Security::e($member['nidn_nuptk'] ?? '') ?>"
                     class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm font-mono-code">
            </div>
            <div>
              <label for="id_evidence" class="block text-xs font-medium text-slate-700 mb-1">Dokumen Pendukung (Opsional, PDF/JPG/PNG)</label>
              <input id="id_evidence" name="evidence" type="file" accept=".pdf,.jpg,.jpeg,.png"
                     class="w-full text-xs text-slate-600">
            </div>
            <button type="submit" class="btn-tactile px-4 py-2 rounded-md bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
              Ajukan Verifikasi Identitas
            </button>
          </form>
        </section>

        <section class="bg-white border border-slate-200 rounded-lg p-6 space-y-4">
          <div>
            <h2 class="text-base font-semibold text-slate-900">Ubah Email Login</h2>
            <p class="text-xs text-slate-500 mt-0.5">Memerlukan autentikasi ulang dengan kata sandi saat ini untuk keamanan akun.</p>
          </div>
          <form method="post" action="<?= Security::e(Response::url('/member/email')) ?>" class="space-y-3" data-loading="Memperbarui email…">
            <?= Security::csrfField() ?>
            <div>
              <label for="new_email" class="block text-xs font-medium text-slate-700 mb-1">Email Login Baru</label>
              <input id="new_email" name="new_email" type="email" required spellcheck="false" autocomplete="email"
                     placeholder="emailbaru@aptikom.example…"
                     class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label for="current_password" class="block text-xs font-medium text-slate-700 mb-1">Kata Sandi Saat Ini</label>
              <input id="current_password" name="current_password" type="password" required autocomplete="current-password"
                     placeholder="Konfirmasi kata sandi…"
                     class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="btn-tactile px-4 py-2 rounded-md border border-slate-300 bg-white text-slate-800 text-sm font-medium hover:bg-slate-50">
              Perbarui Email Login
            </button>
          </form>
        </section>
      </div>
    </div>
  </div>
</div>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
