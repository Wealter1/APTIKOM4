<?php
$pageTitle = 'Aktivasi Akun — Smart Member Directory APTIKOM';
require dirname(__DIR__) . '/layouts/header.php';
?>

<div class="max-w-lg mx-auto px-4 py-12">
  <div class="bg-white border border-slate-200 rounded-lg p-6 sm:p-8 space-y-5">
    <div>
      <h1 class="text-xl font-semibold text-slate-900">Aktivasi Akun Anggota</h1>
      <p class="mt-1 text-sm text-slate-600">
        Masukkan token undangan sekali pakai, verifikasi alamat email Anda, dan buat kata sandi baru.
      </p>
    </div>

    <?php if ($token !== '' && $tokenInfo === null): ?>
      <div class="rounded-md border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900 space-y-1">
        <div class="font-semibold">Token aktivasi tidak valid atau telah kedaluwarsa</div>
        <p>Silakan hubungi Admin APTIKOM atau Operator Kampus Anda untuk menerbitkan ulang undangan aktivasi baru.</p>
      </div>
    <?php elseif ($tokenInfo !== null): ?>
      <div class="rounded-md border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
        Undangan valid untuk <strong><?= Security::e($tokenInfo['full_name'] ?: $tokenInfo['email']) ?></strong>
        (<span class="font-mono-code"><?= Security::e($tokenInfo['member_number'] ?? '-') ?></span>).
      </div>
    <?php endif; ?>

    <form method="post" action="<?= Security::e(Response::url('/activate')) ?>" class="space-y-4" data-loading="Mengaktifkan akun…">
      <?= Security::csrfField() ?>
      <div>
        <label for="token" class="block text-xs font-medium text-slate-700 mb-1">Token Aktivasi</label>
        <input id="token" name="token" type="text" required autocomplete="off" spellcheck="false"
               value="<?= Security::e($token) ?>"
               placeholder="Contoh: DEMO_ACTIVATE_TOKEN_2026…"
               class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm font-mono-code">
      </div>
      <div>
        <label for="email" class="block text-xs font-medium text-slate-700 mb-1">Konfirmasi Email Terdaftar</label>
        <input id="email" name="email" type="email" required autocomplete="email" spellcheck="false"
               value="<?= Security::e($tokenInfo['email'] ?? '') ?>"
               placeholder="calon.anggota@aptikom.example…"
               class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
      </div>
      <div>
        <label for="password" class="block text-xs font-medium text-slate-700 mb-1">Kata Sandi Baru</label>
        <input id="password" name="password" type="password" required autocomplete="new-password" minlength="8"
               placeholder="Minimal 8 karakter (huruf dan angka)…"
               class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
      </div>
      <div>
        <label for="password_confirm" class="block text-xs font-medium text-slate-700 mb-1">Ulangi Kata Sandi Baru</label>
        <input id="password_confirm" name="password_confirm" type="password" required autocomplete="new-password" minlength="8"
               placeholder="Ketik ulang kata sandi baru…"
               class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
      </div>
      <button type="submit" class="btn-tactile w-full py-2.5 px-4 rounded-md bg-brand-600 text-white text-sm font-semibold hover:bg-brand-700">
        Aktivasi Akun Sekarang
      </button>
    </form>

    <div class="pt-3 border-t border-slate-100 text-xs text-slate-500">
      Catatan: Aktivasi akun mengaktifkan kredensial login Anda; status keanggotaan &amp; afiliasi kampus tetap memerlukan verifikasi resmi.
    </div>
  </div>
</div>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
