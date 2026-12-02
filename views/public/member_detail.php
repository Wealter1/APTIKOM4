<?php
$displayName = trim(($member['front_title'] ? $member['front_title'] . ' ' : '') . $member['full_name'])
    . (!empty($member['back_title']) ? ', ' . $member['back_title'] : '');
$pageTitle = $displayName . ' — Smart Member Directory APTIKOM';
require dirname(__DIR__) . '/layouts/header.php';
$initials = strtoupper(mb_substr(trim((string)$member['full_name']), 0, 2));
?>

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
  <div class="flex items-center justify-between gap-4">
    <a href="<?= Security::e(Response::url('/')) ?>" class="text-sm font-medium text-slate-600 hover:text-brand-600">
      &larr; Kembali ke Direktori Publik
    </a>
    <?php if (!empty($isOwner)): ?>
      <a href="<?= Security::e(Response::url('/member/profile')) ?>" class="btn-tactile px-3.5 py-1.5 rounded-md bg-brand-600 text-white text-sm font-medium hover:bg-brand-700">
        Edit Profil Saya
      </a>
    <?php endif; ?>
  </div>

  <!-- Header Profil -->
  <section class="bg-white border border-slate-200 rounded-lg p-6">
    <div class="flex flex-col sm:flex-row sm:items-center gap-5">
      <?php if (!empty($member['photo_path'])): ?>
        <img src="<?= Security::e(Response::url('/' . ltrim((string)$member['photo_path'], '/'))) ?>"
             alt="<?= Security::e($displayName) ?>"
             width="80" height="80"
             class="w-20 h-20 rounded-full object-cover border border-slate-200 shrink-0">
      <?php else: ?>
        <div class="w-20 h-20 rounded-full bg-brand-50 text-brand-700 border border-brand-100 flex items-center justify-center font-semibold text-xl shrink-0" aria-hidden="true">
          <?= Security::e($initials) ?>
        </div>
      <?php endif; ?>

      <div class="flex-1 min-w-0 space-y-2">
        <div class="flex flex-wrap items-center gap-2">
          <span class="font-mono-code text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200">
            <?= Security::e($member['member_number']) ?>
          </span>
          <?= statusBadgeHtml($member['membership_status']) ?>
          <span class="text-xs text-slate-500">Visibilitas: <?= Security::e($member['profile_visibility']) ?></span>
        </div>
        <h1 class="text-2xl font-semibold text-slate-900 tracking-tight break-words"><?= Security::e($displayName) ?></h1>

        <div class="flex flex-wrap gap-x-5 gap-y-1.5 text-sm text-slate-600">
          <div>
            <span class="font-medium text-slate-700">Email:</span>
            <?php if (!empty($member['can_view_email']) && !empty($member['email'])): ?>
              <a href="mailto:<?= Security::e($member['email']) ?>" class="font-mono-code text-brand-600 hover:underline"><?= Security::e($member['email']) ?></a>
            <?php else: ?>
              <span class="italic text-slate-400">Disembunyikan (<?= Security::e($member['email_visibility']) ?>)</span>
            <?php endif; ?>
          </div>
          <div>
            <span class="font-medium text-slate-700">Telepon:</span>
            <?php if (!empty($member['can_view_phone']) && !empty($member['phone'])): ?>
              <span class="font-mono-code"><?= Security::e($member['phone']) ?></span>
            <?php else: ?>
              <span class="italic text-slate-400">Disembunyikan (<?= Security::e($member['phone_visibility']) ?>)</span>
            <?php endif; ?>
          </div>
        </div>

        <div class="flex flex-wrap gap-2 pt-1">
          <?php if (!empty($member['orcid_url'])): ?>
            <a href="<?= Security::e($member['orcid_url']) ?>" target="_blank" rel="noopener noreferrer"
               class="text-xs px-2.5 py-1 rounded border border-slate-200 bg-slate-50 text-slate-700 hover:border-brand-600">ORCID &nearr;</a>
          <?php endif; ?>
          <?php if (!empty($member['linkedin_url'])): ?>
            <a href="<?= Security::e($member['linkedin_url']) ?>" target="_blank" rel="noopener noreferrer"
               class="text-xs px-2.5 py-1 rounded border border-slate-200 bg-slate-50 text-slate-700 hover:border-brand-600">LinkedIn &nearr;</a>
          <?php endif; ?>
          <?php if (!empty($member['google_scholar_url'])): ?>
            <a href="<?= Security::e($member['google_scholar_url']) ?>" target="_blank" rel="noopener noreferrer"
               class="text-xs px-2.5 py-1 rounded border border-slate-200 bg-slate-50 text-slate-700 hover:border-brand-600">Google Scholar &nearr;</a>
          <?php endif; ?>
          <?php if (!empty($member['website_url'])): ?>
            <a href="<?= Security::e($member['website_url']) ?>" target="_blank" rel="noopener noreferrer"
               class="text-xs px-2.5 py-1 rounded border border-slate-200 bg-slate-50 text-slate-700 hover:border-brand-600">Situs Pribadi &nearr;</a>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <?php if (!empty($member['bio'])): ?>
      <div class="mt-5 pt-5 border-t border-slate-100">
        <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Biografi Singkat</h2>
        <p class="text-sm text-slate-700 leading-relaxed max-w-3xl"><?= nl2br(Security::e($member['bio'])) ?></p>
      </div>
    <?php endif; ?>
  </section>

  <!-- Afiliasi Resmi -->
  <section class="bg-white border border-slate-200 rounded-lg p-6 space-y-4">
    <h2 class="text-base font-semibold text-slate-900">Afiliasi Perguruan Tinggi &amp; Jabatan</h2>
    <?php if (empty($affiliations)): ?>
      <p class="text-sm text-slate-500">Belum ada afiliasi terverifikasi yang sedang berlaku.</p>
    <?php else: ?>
      <div class="space-y-3">
        <?php foreach ($affiliations as $aff): ?>
          <div class="rounded-md border p-4 <?= (int)$aff['is_primary'] === 1 ? 'border-brand-600/40 bg-brand-50/30' : 'border-slate-200 bg-slate-50/50' ?>">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="font-semibold text-slate-900 text-sm">
                <?= Security::e($aff['campus_name']) ?>
                <?php if (!empty($aff['campus_acronym'])): ?>
                  <span class="text-slate-500 font-normal">(<?= Security::e($aff['campus_acronym']) ?>)</span>
                <?php endif; ?>
              </div>
              <div class="flex items-center gap-1.5">
                <?php if ((int)$aff['is_primary'] === 1): ?>
                  <span class="px-2 py-0.5 rounded text-xs font-semibold bg-brand-600 text-white">Afiliasi Utama</span>
                <?php endif; ?>
                <?= statusBadgeHtml($aff['verification_status']) ?>
              </div>
            </div>
            <div class="mt-1.5 text-sm text-slate-700">
              <?= Security::e($aff['degree_level'] . ' — ' . $aff['study_program_name']) ?>
              <span class="mx-1.5 text-slate-400">·</span>
              <span><?= Security::e($aff['academic_position_name']) ?></span>
              <?php if (!empty($aff['structural_position_name'])): ?>
                <span class="mx-1.5 text-slate-400">·</span>
                <span><?= Security::e($aff['structural_position_name']) ?></span>
              <?php endif; ?>
            </div>
            <div class="mt-1 text-xs text-slate-500 flex flex-wrap gap-x-4">
              <span><?= Security::e($aff['city_type'] . ' ' . $aff['city_name'] . ', ' . $aff['province_name']) ?></span>
              <span class="tabular-nums">Masa berlaku: <?= Security::e($aff['valid_from']) ?> s.d. <?= Security::e($aff['valid_until'] ?: 'Tidak terbatas') ?></span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- Pemisahan Kompetensi: Keahlian vs Penelitian vs PkM -->
  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <section class="bg-white border border-slate-200 rounded-lg p-5 space-y-3">
      <h2 class="text-sm font-semibold text-slate-900">Bidang Keahlian</h2>
      <?php if (empty($expertise)): ?>
        <p class="text-xs text-slate-500">Belum dicantumkan.</p>
      <?php else: ?>
        <ul class="space-y-2">
          <?php foreach ($expertise as $ex): ?>
            <li class="flex items-center justify-between gap-2 text-xs">
              <span class="text-slate-800 font-medium"><?= Security::e($ex['name']) ?></span>
              <?= statusBadgeHtml($ex['declaration_status']) ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <section class="bg-white border border-slate-200 rounded-lg p-5 space-y-3">
      <h2 class="text-sm font-semibold text-slate-900">Minat Penelitian</h2>
      <?php if (empty($researchInterests)): ?>
        <p class="text-xs text-slate-500">Belum dicantumkan.</p>
      <?php else: ?>
        <ul class="space-y-2">
          <?php foreach ($researchInterests as $ri): ?>
            <li class="flex items-center justify-between gap-2 text-xs">
              <span class="text-slate-800 font-medium"><?= Security::e($ri['name']) ?></span>
              <?= statusBadgeHtml($ri['declaration_status']) ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <section class="bg-white border border-slate-200 rounded-lg p-5 space-y-3">
      <h2 class="text-sm font-semibold text-slate-900">Minat Pengabdian (PkM)</h2>
      <?php if (empty($pkmInterests)): ?>
        <p class="text-xs text-slate-500">Belum dicantumkan.</p>
      <?php else: ?>
        <ul class="space-y-2">
          <?php foreach ($pkmInterests as $pk): ?>
            <li class="flex items-center justify-between gap-2 text-xs">
              <span class="text-slate-800 font-medium"><?= Security::e($pk['name']) ?></span>
              <?= statusBadgeHtml($pk['declaration_status']) ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </div>
</div>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
