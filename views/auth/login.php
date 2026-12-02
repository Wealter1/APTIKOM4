<?php
$pageTitle = 'Masuk — Smart Member Directory APTIKOM';
require dirname(__DIR__) . '/layouts/header.php';
?>

<div class="max-w-md mx-auto px-4 py-12 space-y-6">
  <div class="bg-white border border-slate-200 rounded-lg p-6 sm:p-8 space-y-6">
    <div>
      <h1 class="text-xl font-semibold text-slate-900">Masuk ke Portal APTIKOM</h1>
      <p class="mt-1 text-sm text-slate-600">Gunakan akun terdaftar untuk mengelola profil, melakukan verifikasi, atau administrasi direktori.</p>
    </div>

    <form method="post" action="<?= Security::e(Response::url('/login')) ?>" class="space-y-4" data-loading="Memeriksa kredensial…">
      <?= Security::csrfField() ?>
      <div>
        <label for="email" class="block text-xs font-medium text-slate-700 mb-1">Email</label>
        <input id="email" name="email" type="email" required autocomplete="email" spellcheck="false"
               placeholder="nama@aptikom.example…"
               class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-brand-600">
      </div>
      <div>
        <label for="password" class="block text-xs font-medium text-slate-700 mb-1">Kata Sandi</label>
        <input id="password" name="password" type="password" required autocomplete="current-password"
               placeholder="Masukkan kata sandi…"
               class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-brand-600">
      </div>
      <button type="submit" class="btn-tactile w-full py-2.5 px-4 rounded-md bg-brand-600 text-white text-sm font-semibold hover:bg-brand-700">
        Masuk ke Sistem
      </button>
    </form>

    <div class="pt-4 border-t border-slate-100 text-sm text-center text-slate-600">
      Baru menerima undangan keanggotaan?
      <a href="<?= Security::e(Response::url('/activate')) ?>" class="font-semibold text-brand-600 hover:underline">Aktivasi Akun</a>
    </div>
  </div>

  <!-- Local Demo Credentials Reference -->
  <div class="bg-white border border-slate-200 rounded-lg p-4 text-xs text-slate-600 space-y-2">
    <div class="font-semibold text-slate-800">Akun Demo Lokal (Password: <code class="font-mono-code">Password123!</code>)</div>
    <div class="space-y-1 font-mono-code">
      <div>SUPER_ADMIN: superadmin@aptikom.example</div>
      <div>APTIKOM_ADMIN: admin@aptikom.example</div>
      <div>VERIFIER: verifikator@aptikom.example</div>
      <div>CAMPUS_OPERATOR: operator.ucs@aptikom.example</div>
      <div>MEMBER: anggota@aptikom.example</div>
    </div>
  </div>
</div>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
