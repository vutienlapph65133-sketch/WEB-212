<?php
/**
 * app/Views/client/cinema/layouts/header.php
 * Layout Header DARK MODE cho giao diện khách hàng MovieGo.
 */
$pageTitle = $pageTitle ?? 'MovieGo - Hệ Thống Rạp Chiếu Phim Hiện Đại';
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$__u = function_exists('currentUser') ? currentUser() : ($_SESSION['user'] ?? null);

// Xác định route hiện tại để highlight đúng mục menu đang chọn
$__reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$__scriptBase = '';
if (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'index.php') {
  $__scriptBase = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
}
if ($__scriptBase !== '' && strpos($__reqPath, $__scriptBase) === 0) {
  $__reqPath = substr($__reqPath, strlen($__scriptBase)) ?: '/';
}
$__reqPath = rtrim($__reqPath, '/') ?: '/';

$__activeNav = match ($__reqPath) {
  '/', '/cinema'       => 'home',
  '/cinema/promotions' => 'promotions',
  '/cinema/ticket'     => 'ticket',
  '/cinema/support'    => 'support',
  '/cinema/points'     => 'points',
  '/cinema/profile'    => 'profile',
  default              => '',
};

$__navClass = function (string $key) use ($__activeNav): string {
  return $__activeNav === $key
    ? 'text-amber-400 hover:text-amber-300 transition-colors'
    : 'text-gray-300 hover:text-amber-400 transition-colors';
};

$__mobileNavClass = function (string $key) use ($__activeNav): string {
  return $__activeNav === $key
    ? 'block px-3 py-2 rounded-lg text-sm font-semibold text-amber-400 bg-amber-500/10 transition-colors'
    : 'block px-3 py-2 rounded-lg text-sm font-medium text-gray-300 hover:bg-gray-800 hover:text-amber-400 transition-colors';
};
?>
<!DOCTYPE html>
<html lang="vi" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $h($pageTitle) ?></title>
  
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          colors: {
            brand: {
              DEFAULT: '#f59e0b',
              light: '#fbbf24',
              dark: '#d97706',
            }
          }
        }
      }
    }
  </script>
  
  <script src="https://cdn.jsdelivr.net/npm/lucide@0.469.0/dist/umd/lucide.min.js"></script>
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
    }
  </style>
</head>
<body class="bg-gray-950 text-white min-h-screen flex flex-col antialiased selection:bg-amber-500 selection:text-gray-950">

  <!-- Navbar Sticky Glassmorphism -->
  <header class="sticky top-0 z-50 bg-gray-950/90 backdrop-blur-md border-b border-gray-800">
    <div class="max-w-7xl mx-auto flex items-center justify-between gap-4 px-4 sm:px-6 lg:px-8 h-16">
      <!-- Logo -->
      <a href="/cinema" class="flex items-center gap-2 text-lg lg:text-xl font-extrabold tracking-wide shrink-0 whitespace-nowrap">
        <i data-lucide="film" class="w-6 h-6 lg:w-7 lg:h-7 text-amber-400"></i>
        <span class="bg-gradient-to-r from-amber-400 via-amber-300 to-yellow-500 bg-clip-text text-transparent">
          MovieGo
        </span>
      </a>

      <!-- Desktop Nav -->
      <nav class="hidden lg:flex items-center gap-4 xl:gap-6 text-xs xl:text-sm font-medium whitespace-nowrap">
        <a href="/cinema" data-nav="home" class="<?= $__navClass('home') ?>">Trang chủ</a>
        <a href="/cinema#now-showing" data-nav="now-showing" class="<?= $__navClass('now-showing') ?>">Phim đang chiếu</a>
        <a href="/cinema#coming-soon" data-nav="coming-soon" class="<?= $__navClass('coming-soon') ?>">Phim sắp chiếu</a>
        <a href="/cinema/promotions" data-nav="promotions" class="<?= $__navClass('promotions') ?>">Khuyến mãi</a>
        <a href="/cinema/ticket" data-nav="ticket" class="<?= $__navClass('ticket') ?>">Tra cứu vé</a>
        <a href="/cinema/support" data-nav="support" class="<?= $__navClass('support') ?>">Hỗ trợ</a>
        <?php if ($__u): ?>
          <a href="/cinema/points" data-nav="points" class="<?= $__navClass('points') ?>">Điểm thưởng</a>
        <?php endif; ?>
      </nav>

      <!-- Right actions -->
      <div class="flex items-center gap-2 shrink-0 whitespace-nowrap">
        <!-- Chuyển sang Admin (chỉ hiện cho admin) -->
        <?php if (function_exists('isAdmin') && isAdmin()): ?>
        <a href="/admin/cinema" class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-gray-900 border border-gray-700 hover:border-amber-500/50 text-xs font-medium text-gray-300 hover:text-amber-400 transition-all shadow-sm whitespace-nowrap">
          <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse shrink-0"></span>
          <span>Trang Quản Trị</span>
        </a>
        <?php endif; ?>

        <!-- Tài khoản: đăng nhập / đăng ký hoặc tên + điểm thưởng + đăng xuất -->
        <?php if ($__u): ?>
          <a href="/cinema/points" class="hidden sm:inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-amber-500/10 border border-amber-500/30 hover:border-amber-400 text-amber-400 text-xs font-bold transition-colors whitespace-nowrap" title="Xem điểm thưởng & lịch sử giao dịch (1 điểm = 1.000₫)">
            <span>⭐</span>
            <span><?= number_format((int)($__u['points_balance'] ?? 0), 0, ',', '.') ?> điểm</span>
          </a>
          <a href="/cinema/profile" class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl border transition-colors whitespace-nowrap <?= $__activeNav === 'profile' ? 'bg-amber-500/15 border-amber-500/50 text-amber-400' : 'border-gray-800 bg-gray-900/70 text-gray-200 hover:border-amber-500/40 hover:text-amber-400' ?>" title="Hồ sơ cá nhân (<?= $h($__u['email']) ?>)">
            <i data-lucide="user" class="w-3.5 h-3.5 text-amber-400 shrink-0"></i>
            <span class="text-xs font-semibold max-w-[110px] truncate"><?= $h($__u['full_name']) ?></span>
          </a>
          <form method="post" action="/logout" class="inline">
            <input type="hidden" name="csrf" value="<?= $h(function_exists('csrf_token') ? csrf_token() : '') ?>">
            <button type="submit" class="px-2.5 py-1.5 rounded-xl border border-gray-700 hover:border-amber-500/50 text-xs font-medium text-gray-300 hover:text-amber-400 transition-colors whitespace-nowrap">Đăng xuất</button>
          </form>
        <?php else: ?>
          <a href="/login" class="px-3 py-1.5 rounded-xl text-xs font-semibold text-gray-300 hover:text-amber-400 transition-colors whitespace-nowrap">Đăng nhập</a>
          <a href="/register" class="hidden sm:inline-flex px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-gray-950 text-xs font-bold transition-colors whitespace-nowrap">Đăng ký</a>
        <?php endif; ?>

        <!-- Mobile hamburger -->
        <button type="button" id="mobile-menu-btn" aria-label="Menu" class="lg:hidden p-2 rounded-lg hover:bg-gray-800 text-gray-300">
          <i data-lucide="menu" class="w-6 h-6"></i>
        </button>
      </div>
    </div>

    <!-- Mobile Dropdown Menu -->
    <div id="mobile-menu" class="hidden lg:hidden border-t border-gray-800 bg-gray-950/95 backdrop-blur px-4 py-4 space-y-2">
      <a href="/cinema" data-mobile-nav="home" class="<?= $__mobileNavClass('home') ?>">Trang chủ</a>
      <a href="/cinema#now-showing" data-mobile-nav="now-showing" class="<?= $__mobileNavClass('now-showing') ?>">Phim đang chiếu</a>
      <a href="/cinema#coming-soon" data-mobile-nav="coming-soon" class="<?= $__mobileNavClass('coming-soon') ?>">Phim sắp chiếu</a>
      <a href="/cinema/promotions" data-mobile-nav="promotions" class="<?= $__mobileNavClass('promotions') ?>">Khuyến mãi</a>
      <a href="/cinema/ticket" data-mobile-nav="ticket" class="<?= $__mobileNavClass('ticket') ?>">Tra cứu vé</a>
      <a href="/cinema/support" data-mobile-nav="support" class="<?= $__mobileNavClass('support') ?>">Hỗ trợ khách hàng</a>
      <?php if ($__u): ?>
        <a href="/cinema/profile" class="<?= $__mobileNavClass('profile') ?>">Hồ sơ cá nhân (<?= $h($__u['full_name']) ?>)</a>
        <a href="/cinema/points" class="flex items-center justify-between px-3 py-2 rounded-lg text-xs font-bold text-amber-400 bg-amber-500/10 <?= $__activeNav === 'points' ? 'border border-amber-500/40' : '' ?>">
          <span>⭐ Điểm thưởng của bạn</span>
          <span><?= number_format((int)($__u['points_balance'] ?? 0), 0, ',', '.') ?> điểm</span>
        </a>
      <?php else: ?>
        <a href="/login" class="block px-3 py-2 rounded-lg text-sm font-medium text-gray-300 hover:bg-gray-800">Đăng nhập</a>
        <a href="/register" class="block px-3 py-2 rounded-lg text-sm font-medium text-gray-300 hover:bg-gray-800">Đăng ký</a>
      <?php endif; ?>
      <?php if (function_exists('isAdmin') && isAdmin()): ?>
      <a href="/admin/cinema" class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-semibold text-amber-400 border border-amber-500/30 bg-amber-500/10 mt-2">
        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
        Vào Trang Quản Trị (Light Mode)
      </a>
      <?php endif; ?>
    </div>
  </header>

  <script>
    document.getElementById('mobile-menu-btn')?.addEventListener('click', function() {
      const menu = document.getElementById('mobile-menu');
      menu.classList.toggle('hidden');
    });

    (function syncHeaderNavActive() {
      const serverActive = <?= json_encode($__activeNav) ?>;
      if (serverActive !== 'home') return;

      const desktopActive   = 'text-amber-400 hover:text-amber-300 transition-colors';
      const desktopInactive = 'text-gray-300 hover:text-amber-400 transition-colors';
      const mobileActive    = 'block px-3 py-2 rounded-lg text-sm font-semibold text-amber-400 bg-amber-500/10 transition-colors';
      const mobileInactive  = 'block px-3 py-2 rounded-lg text-sm font-medium text-gray-300 hover:bg-gray-800 hover:text-amber-400 transition-colors';

      function applyHashActive() {
        let key = 'home';
        if (window.location.hash === '#now-showing') key = 'now-showing';
        else if (window.location.hash === '#coming-soon') key = 'coming-soon';

        document.querySelectorAll('[data-nav]').forEach(el => {
          el.className = el.dataset.nav === key ? desktopActive : desktopInactive;
        });
        document.querySelectorAll('[data-mobile-nav]').forEach(el => {
          el.className = el.dataset.mobileNav === key ? mobileActive : mobileInactive;
        });
        document.getElementById('mobile-menu')?.classList.add('hidden');
      }

      applyHashActive();
      window.addEventListener('hashchange', applyHashActive);
    })();
  </script>

  <!-- Main Content Wrapper -->
  <main class="flex-1">
