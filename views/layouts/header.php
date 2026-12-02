<?php
/**
 * Shared Header Layout & View Presentation Helpers
 */

declare(strict_types=1);

if (!function_exists('formatMemberDisplayName')) {
    function formatMemberDisplayName(array $m): string
    {
        $front = trim((string)($m['front_title'] ?? ''));
        $name  = trim((string)($m['full_name'] ?? ''));
        $back  = trim((string)($m['back_title'] ?? ''));
        $left  = trim($front !== '' ? "{$front} {$name}" : $name);
        return $back !== '' ? "{$left}, {$back}" : $left;
    }
}

if (!function_exists('statusBadgeHtml')) {
    function statusBadgeHtml(string $status): string
    {
        $s = strtoupper(trim($status));
        $classes = match ($s) {
            'VERIFIED', 'ACTIVE', 'APPROVED', 'SENT' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'PENDING', 'PENDING_VERIFICATION'        => 'bg-amber-50 text-amber-800 border-amber-200',
            'SELF_DECLARED'                          => 'bg-sky-50 text-sky-700 border-sky-200',
            'REJECTED', 'EXPIRED', 'FAILED', 'SUSPENDED', 'LOCKED', 'INACTIVE'
                                                     => 'bg-rose-50 text-rose-700 border-rose-200',
            default                                  => 'bg-slate-100 text-slate-700 border-slate-200',
        };
        return '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium border ' . $classes . '">' . Security::e($s) . '</span>';
    }
}

$pageTitle = $pageTitle ?? 'Smart Member Directory APTIKOM';
$currentPath = '/' . trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$base = Response::baseUrl();
if ($base !== '' && str_starts_with($currentPath, $base)) {
    $currentPath = '/' . trim(substr($currentPath, strlen($base)), '/');
}
$flashes = Flash::consumeAll();
?>
<!doctype html>
<html lang="id" data-base-url="<?= Security::e($base) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#ffffff">
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='6' fill='%230f62fe'/%3E%3Ctext x='16' y='22' font-family='sans-serif' font-size='18' font-weight='bold' fill='white' text-anchor='middle'%3EA%3C/text%3E%3C/svg%3E">
  <title><?= Security::e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            brand: {
              50: '#edf5ff',
              100: '#d0e2ff',
              600: '#0f62fe',
              700: '#0043ce'
            }
          }
        }
      }
    };
  </script>
  <link rel="stylesheet" href="<?= Security::e(Response::url('/assets/css/app.css')) ?>">
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-900 antialiased">
  <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

  <header class="bg-white border-b border-slate-200 sticky top-0 z-40">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
      <div class="flex items-center gap-3 min-w-0">
        <a href="<?= Security::e(Response::url('/')) ?>" class="flex items-center gap-2.5 group">
          <span class="w-8 h-8 rounded-md bg-brand-600 text-white font-bold text-sm flex items-center justify-center shrink-0" aria-hidden="true">A</span>
          <div class="min-w-0">
            <div class="text-sm font-semibold tracking-tight text-slate-900 truncate">APTIKOM Directory</div>
            <div class="text-[11px] text-slate-500 truncate hidden sm:block">Direktori Anggota &amp; Kepakaran Terverifikasi</div>
          </div>
        </a>
      </div>

      <nav class="hidden md:flex items-center gap-1" aria-label="Navigasi utama">
        <a href="<?= Security::e(Response::url('/')) ?>"
           class="px-3 py-1.5 rounded-md text-sm font-medium <?= $currentPath === '/' ? 'bg-brand-50 text-brand-700' : 'text-slate-700 hover:bg-slate-100' ?>">
          Direktori Publik
        </a>

        <?php if (!empty($viewer)): ?>
          <?php if ($viewer['member_id'] !== null): ?>
            <a href="<?= Security::e(Response::url('/member/dashboard')) ?>"
               class="px-3 py-1.5 rounded-md text-sm font-medium <?= str_starts_with($currentPath, '/member') ? 'bg-brand-50 text-brand-700' : 'text-slate-700 hover:bg-slate-100' ?>">
              Portal Anggota
            </a>
          <?php endif; ?>

          <?php if (in_array($viewer['role_code'], ['VERIFIER', 'APTIKOM_ADMIN', 'SUPER_ADMIN'], true)): ?>
            <a href="<?= Security::e(Response::url('/verifier/queue')) ?>"
               class="px-3 py-1.5 rounded-md text-sm font-medium <?= str_starts_with($currentPath, '/verifier') ? 'bg-brand-50 text-brand-700' : 'text-slate-700 hover:bg-slate-100' ?>">
              Verifikasi
            </a>
          <?php endif; ?>

          <?php if (in_array($viewer['role_code'], ['CAMPUS_OPERATOR', 'APTIKOM_ADMIN', 'SUPER_ADMIN'], true)): ?>
            <a href="<?= Security::e(Response::url('/admin/members')) ?>"
               class="px-3 py-1.5 rounded-md text-sm font-medium <?= str_starts_with($currentPath, '/admin') ? 'bg-brand-50 text-brand-700' : 'text-slate-700 hover:bg-slate-100' ?>">
              Administrasi
            </a>
          <?php endif; ?>
        <?php endif; ?>
      </nav>

      <div class="flex items-center gap-2 shrink-0">
        <?php if (!empty($viewer)): ?>
          <div class="hidden sm:flex items-center gap-2 text-right mr-1">
            <div>
              <div class="text-xs font-medium text-slate-900 truncate max-w-[180px]"><?= Security::e($viewer['email']) ?></div>
              <div class="text-[11px] font-mono-code text-slate-500"><?= Security::e($viewer['role_code']) ?></div>
            </div>
          </div>
          <form method="post" action="<?= Security::e(Response::url('/logout')) ?>">
            <?= Security::csrfField() ?>
            <button type="submit" class="btn-tactile px-3 py-1.5 text-sm font-medium rounded-md border border-slate-300 bg-white text-slate-700 hover:bg-slate-100">
              Keluar
            </button>
          </form>
        <?php else: ?>
          <a href="<?= Security::e(Response::url('/activate')) ?>" class="btn-tactile hidden sm:inline-flex px-3 py-1.5 text-sm font-medium rounded-md text-slate-700 hover:bg-slate-100">
            Aktivasi Akun
          </a>
          <a href="<?= Security::e(Response::url('/login')) ?>" class="btn-tactile px-3.5 py-1.5 text-sm font-medium rounded-md bg-brand-600 text-white hover:bg-brand-700">
            Masuk
          </a>
        <?php endif; ?>

        <button type="button"
                class="md:hidden btn-tactile p-2 rounded-md border border-slate-200 text-slate-700 hover:bg-slate-100"
                data-toggle-target="mobile-nav"
                aria-expanded="false"
                aria-label="Buka menu navigasi">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
          </svg>
        </button>
      </div>
    </div>

    <!-- Mobile Navigation -->
    <div id="mobile-nav" class="hidden md:hidden border-t border-slate-200 bg-white px-4 py-3 space-y-1">
      <a href="<?= Security::e(Response::url('/')) ?>" class="block px-3 py-2 rounded-md text-sm font-medium text-slate-700 hover:bg-slate-100">Direktori Publik</a>
      <?php if (!empty($viewer)): ?>
        <?php if ($viewer['member_id'] !== null): ?>
          <a href="<?= Security::e(Response::url('/member/dashboard')) ?>" class="block px-3 py-2 rounded-md text-sm font-medium text-slate-700 hover:bg-slate-100">Portal Anggota</a>
          <a href="<?= Security::e(Response::url('/member/affiliations')) ?>" class="block px-3 py-2 rounded-md text-sm font-medium text-slate-700 hover:bg-slate-100">Afiliasi Kampus</a>
        <?php endif; ?>
        <?php if (in_array($viewer['role_code'], ['VERIFIER', 'APTIKOM_ADMIN', 'SUPER_ADMIN'], true)): ?>
          <a href="<?= Security::e(Response::url('/verifier/queue')) ?>" class="block px-3 py-2 rounded-md text-sm font-medium text-slate-700 hover:bg-slate-100">Antrean Verifikasi</a>
        <?php endif; ?>
        <?php if (in_array($viewer['role_code'], ['CAMPUS_OPERATOR', 'APTIKOM_ADMIN', 'SUPER_ADMIN'], true)): ?>
          <a href="<?= Security::e(Response::url('/admin/members')) ?>" class="block px-3 py-2 rounded-md text-sm font-medium text-slate-700 hover:bg-slate-100">Kelola Anggota</a>
        <?php endif; ?>
      <?php else: ?>
        <a href="<?= Security::e(Response::url('/activate')) ?>" class="block px-3 py-2 rounded-md text-sm font-medium text-slate-700 hover:bg-slate-100">Aktivasi Akun</a>
      <?php endif; ?>
    </div>
  </header>

  <?php if ($flashes): ?>
    <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 mt-4 space-y-2" aria-live="polite">
      <?php foreach ($flashes as $fl): ?>
        <?php
          $boxClass = match ($fl['type']) {
              'success' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
              'error'   => 'bg-rose-50 border-rose-200 text-rose-900',
              default   => 'bg-sky-50 border-sky-200 text-sky-900',
          };
        ?>
        <div class="rounded-md border px-4 py-3 text-sm font-medium <?= $boxClass ?>" role="status">
          <?= Security::e($fl['message']) ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <main id="main-content" class="flex-1 w-full">
