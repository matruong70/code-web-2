<?php
require_once __DIR__ . '/auth.php';
// Kết nối PDO dùng chung. Prepared statements thật (EMULATE_PREPARES = false).
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $f = is_file(__DIR__ . '/db-config.local.php') ? '/db-config.local.php' : '/db-config.php';
        $c = require __DIR__ . $f;
        $pdo = new PDO('mysql:host=' . $c['host'] . ';port=' . ($c['port'] ?? 3306) . ';dbname=' . $c['name'] . ';charset=utf8mb4', $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}
function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
// Chỉ coi là có ảnh khi file thật sự tồn tại trong thư mục uploads/
function img_ok($p): bool { return is_string($p) && preg_match('#^uploads/[A-Za-z0-9._-]+$#', $p) && is_file(__DIR__ . '/' . $p); }

const SITE_NAME = 'Nông Sản Tuyên Quang';
// ---- Thông tin hiển thị ở chân trang (SỬA lại cho đúng thông tin thật của bạn) ----
const SITE_PHONE   = '0349 110 733';
const SITE_ZALO    = '0349110733';   // số Zalo (cũng là số điện thoại liên hệ)
const SITE_EMAIL   = 'lienhe@nongsantuyenquang.example';
const SITE_ADDRESS = 'Tuyên Quang, Việt Nam';
const SITE_HOURS   = 'Thứ 2 - Chủ nhật: 7:00 - 20:00';
// ---- Chuyên mục bài viết / báo cáo ----
const TOPICS = ['bao-cao' => 'Báo cáo sản phẩm', 'thi-truong' => 'Thị trường', 'ky-thuat' => 'Kỹ thuật & bảo quản', 'kinh-nghiem' => 'Kinh nghiệm bán hàng', 'van-hoa' => 'Văn hóa & đặc sản'];

// Danh mục hiển thị trên website (bật/tắt trong trang Quản trị → Danh mục).
function visible_cats(PDO $pdo): array {
    return $pdo->query('SELECT id,slug,name FROM categories WHERE is_active=1 ORDER BY id')->fetchAll();
}

/* ------------------------------------------------------------------
 * DỮ LIỆU MẪU cho thanh giá & widget. Khi có nguồn thật (API / bảng
 * `prices`), chỉ cần thay 2 hàm này, giao diện giữ nguyên.
 * ------------------------------------------------------------------ */
function market_prices(): array {
    // [tên, giá, đơn vị, % thay đổi]
    return [
        ['Hồ tiêu',           128000, 'đ/kg', 0.0],
        ['Cà phê Đắk Lắk',     71000, 'đ/kg', 0.0],
        ['Cà phê Đắk Nông',    71300, 'đ/kg', 0.0],
        ['Cam sành',           30000, 'đ/kg', 0.0],
        ['Chè búp tươi',       12000, 'đ/kg', 0.0],
        ['Gạo nếp nương',      38000, 'đ/kg', 0.0],
    ];
}
function weather_now(): array {
    return ['place' => 'Tuyên Quang', 'temp' => 22, 'text' => 'Có mây', 'humidity' => 72, 'feels' => 22, 'wind' => 7,
        'days' => [['Hôm nay',24,17],['T6',25,16],['T7',26,16],['CN',26,16],['T2',23,16]]];
}
// Logo thương hiệu (SVG nội tuyến, $u để id không trùng khi xuất hiện nhiều lần trên một trang)
function logo_mark(int $s = 40, string $u = 'h'): string {
    return '<svg width="'.$s.'" height="'.$s.'" viewBox="0 0 64 64" role="img" aria-label="Nông Sản Tuyên Quang"><defs><linearGradient id="lg'.$u.'" x1="8" y1="2" x2="56" y2="62" gradientUnits="userSpaceOnUse"><stop offset="0" stop-color="#43a047"/><stop offset="1" stop-color="#14532d"/></linearGradient><clipPath id="cp'.$u.'"><circle cx="32" cy="32" r="20.2"/></clipPath><path id="dm'.$u.'" d="M32 3.4l2.5 2.9-2.5 2.9-2.5-2.9z"/><circle id="dt'.$u.'" cx="32" cy="6.3" r="0.95"/></defs><circle cx="32" cy="32" r="32" fill="url(#lg'.$u.')"/><circle cx="32" cy="32" r="30.8" fill="none" stroke="#fbc02d" stroke-width=".9"/><g fill="#fbc02d"><use href="#dm'.$u.'" transform="rotate(0 32 32)"/><use href="#dm'.$u.'" transform="rotate(30 32 32)"/><use href="#dm'.$u.'" transform="rotate(60 32 32)"/><use href="#dm'.$u.'" transform="rotate(90 32 32)"/><use href="#dm'.$u.'" transform="rotate(120 32 32)"/><use href="#dm'.$u.'" transform="rotate(150 32 32)"/><use href="#dm'.$u.'" transform="rotate(180 32 32)"/><use href="#dm'.$u.'" transform="rotate(210 32 32)"/><use href="#dm'.$u.'" transform="rotate(240 32 32)"/><use href="#dm'.$u.'" transform="rotate(270 32 32)"/><use href="#dm'.$u.'" transform="rotate(300 32 32)"/><use href="#dm'.$u.'" transform="rotate(330 32 32)"/></g><g fill="#ef5350"><use href="#dt'.$u.'" transform="rotate(15 32 32)"/><use href="#dt'.$u.'" transform="rotate(45 32 32)"/><use href="#dt'.$u.'" transform="rotate(75 32 32)"/><use href="#dt'.$u.'" transform="rotate(105 32 32)"/><use href="#dt'.$u.'" transform="rotate(135 32 32)"/><use href="#dt'.$u.'" transform="rotate(165 32 32)"/><use href="#dt'.$u.'" transform="rotate(195 32 32)"/><use href="#dt'.$u.'" transform="rotate(225 32 32)"/><use href="#dt'.$u.'" transform="rotate(255 32 32)"/><use href="#dt'.$u.'" transform="rotate(285 32 32)"/><use href="#dt'.$u.'" transform="rotate(315 32 32)"/><use href="#dt'.$u.'" transform="rotate(345 32 32)"/></g><circle cx="32" cy="32" r="23" fill="none" stroke="#fff" stroke-opacity=".55" stroke-width=".8"/><circle cx="32" cy="32" r="21.2" fill="#fff8e1"/><g clip-path="url(#cp'.$u.')"><g fill="#fbc02d"><path d="M32 12.2l1.7 4.6h-3.4z" transform="rotate(0 32 25.5)"/><path d="M32 12.2l1.7 4.6h-3.4z" transform="rotate(30 32 25.5)"/><path d="M32 12.2l1.7 4.6h-3.4z" transform="rotate(60 32 25.5)"/><path d="M32 12.2l1.7 4.6h-3.4z" transform="rotate(90 32 25.5)"/><path d="M32 12.2l1.7 4.6h-3.4z" transform="rotate(120 32 25.5)"/><path d="M32 12.2l1.7 4.6h-3.4z" transform="rotate(150 32 25.5)"/><path d="M32 12.2l1.7 4.6h-3.4z" transform="rotate(180 32 25.5)"/><path d="M32 12.2l1.7 4.6h-3.4z" transform="rotate(210 32 25.5)"/><path d="M32 12.2l1.7 4.6h-3.4z" transform="rotate(240 32 25.5)"/><path d="M32 12.2l1.7 4.6h-3.4z" transform="rotate(270 32 25.5)"/><path d="M32 12.2l1.7 4.6h-3.4z" transform="rotate(300 32 25.5)"/><path d="M32 12.2l1.7 4.6h-3.4z" transform="rotate(330 32 25.5)"/></g><circle cx="32" cy="25.5" r="7.4" fill="#fb8c00"/><path d="M27.6 22.2a5.6 5.6 0 0 1 3.6-2.6" stroke="#fff" stroke-opacity=".55" stroke-width="1.4" fill="none" stroke-linecap="round"/><path d="M32 18.4c0-2.6 1.9-4.4 5-4.4 0 2.6-1.9 4.4-5 4.4z" fill="#7cb342"/><g transform="translate(0,-4.5)"><path d="M8 47l9-9 5 5 8-9 6 7 5-5 12 11v10H8z" fill="#81c784"/><path d="M8 50l7-6 6 5 8-7 7 7 6-5 13 9v8H8z" fill="#2e7d32"/><path d="M8 51.2q6-2.6 12 0t12 0 12 0 12 0V60H8z" fill="#0288d1"/><path d="M8 54.4q6-2.2 12 0t12 0 12 0 12 0" stroke="#b3e5fc" stroke-width="1" fill="none"/></g></g><circle cx="32" cy="32" r="21.2" fill="none" stroke="#fbc02d" stroke-width="1"/></svg>';
}
// Địa chỉ tuyệt đối của website (dùng cho ảnh/link khi chia sẻ lên Facebook, Zalo...)
function site_origin(): string {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}
function site_url(string $path = ''): string {
    $d = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return site_origin() . $d . '/' . ltrim($path, '/');
}
function vnd(int $n): string { return number_format($n, 0, ',', '.'); }

/* ---------------- Icon SVG (nét mảnh, thay cho emoji) ---------------- */
function icon(string $n, int $s = 20): string {
    static $p = [
        'home'   => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
        'store'  => '<path d="M4 9l1-5h14l1 5"/><path d="M4 9a2.5 2.5 0 005 0 2.5 2.5 0 006 0 2.5 2.5 0 005 0"/><path d="M5 12v8h14v-8"/>',
        'chat'   => '<path d="M21 12a8 8 0 01-11.5 7.2L4 20l1-4.3A8 8 0 1121 12z"/>',
        'dots'   => '<circle cx="5" cy="12" r="1.4"/><circle cx="12" cy="12" r="1.4"/><circle cx="19" cy="12" r="1.4"/>',
        'plus'   => '<path d="M12 5v14M5 12h14"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
        'layers' => '<path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/>',
        'sprout' => '<path d="M12 21v-9"/><path d="M12 12c0-4-3-6-7-6 0 4 3 6 7 6z"/><path d="M12 14c0-3 2-5 6-5 0 3-2 5-6 5z"/>',
        'fish'   => '<path d="M3 12c3-5 9-6 13-3l5-3v12l-5-3c-4 3-10 2-13-3z"/><circle cx="8" cy="11" r=".6"/>',
        'veg'    => '<path d="M5 19c0-9 5-14 15-14 0 10-5 15-15 14z"/><path d="M5 19l8-8"/>',
        'apple'  => '<path d="M12 7c-3-2-7 0-7 5 0 4 3 8 6 8 .8 0 1-.4 1-.4s.2.4 1 .4c3 0 6-4 6-8 0-5-4-7-7-5z"/><path d="M12 7c0-2 1-3 3-4"/>',
        'wheat'  => '<path d="M12 21V8"/><path d="M12 8c-2 0-3-1.5-3-3.5 2 0 3 1.5 3 3.5zM12 8c2 0 3-1.5 3-3.5-2 0-3 1.5-3 3.5z"/><path d="M12 14c-2.5 0-4-1.5-4-4 2.5 0 4 1.5 4 4zM12 14c2.5 0 4-1.5 4-4-2.5 0-4 1.5-4 4z"/>',
        'paw'    => '<circle cx="7" cy="10" r="1.8"/><circle cx="17" cy="10" r="1.8"/><circle cx="10" cy="6" r="1.8"/><circle cx="14" cy="6" r="1.8"/><path d="M12 12c-3 0-5 3-5 5 0 2 2 2 5 2s5 0 5-2c0-2-2-5-5-5z"/>',
        'trend'  => '<path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
        'pin'    => '<path d="M12 21s7-6 7-11a7 7 0 10-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
        'cloud'  => '<path d="M7 18a4 4 0 010-8 5 5 0 019.6-1A4.5 4.5 0 0117 18z"/>',
        'wind'   => '<path d="M3 8h11a3 3 0 10-3-3"/><path d="M3 12h16a3 3 0 11-3 3"/>',
        'drop'   => '<path d="M12 3s6 6.5 6 11a6 6 0 01-12 0c0-4.5 6-11 6-11z"/>',
        'phone'  => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/>',
        'filter' => '<path d="M4 6h16M7 12h10M10 18h4"/>',
        'news'   => '<path d="M5 4h11a2 2 0 012 2v13a1 1 0 001 1H7a2 2 0 01-2-2z"/><path d="M18 8h2v11a1 1 0 01-1 1"/><path d="M8 8h7M8 12h7M8 16h4"/>',
        'mail'   => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
        'scale'  => '<path d="M12 3v18M6 21h12"/><path d="M5 7h14"/><path d="M5 7l-3 7a3 3 0 006 0zM19 7l-3 7a3 3 0 006 0z"/>',
        'zalo'   => '<path d="M21 12a8 8 0 01-11.5 7.2L4 20l1-4.3A8 8 0 1121 12z"/><path d="M8.5 9.5h5l-5 5h5.5"/>',
        'heart'  => '<path d="M12 20s-8-5-8-11a4.5 4.5 0 018-2.8A4.5 4.5 0 0120 9c0 6-8 11-8 11z"/>',
        'compass'=> '<circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5z"/>',
        'arrow'  => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'map'    => '<path d="M9 4L3 6.5v13.5l6-2.5 6 2.5 6-2.5V4l-6 2.5z"/><path d="M9 4v13.5M15 6.5V20"/>',
        'copy'   => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 012-2h9"/>',
        'share'  => '<circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="M8.2 10.8l7.6-3.6M8.2 13.2l7.6 3.6"/>',
        'check'  => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
    ];
    return '<svg class="i" width="'.$s.'" height="'.$s.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($p[$n] ?? $p['sprout']).'</svg>';
}
function cat_icon(string $slug, int $s = 20): string {
    return icon([
        'rau-cu-qua' => 'veg', 'trai-cay' => 'apple',
        'lua-gao' => 'wheat', 'dac-san' => 'store',
    ][$slug] ?? 'sprout', $s);
}

/* ---------------- Khung trang ---------------- */
function header_html(string $title, string $active = 'home'): void {
    $q = trim($_GET['q'] ?? '');
    $nav = ['home' => ['index.php', 'Trang chủ', 'home'], 'cho' => ['index.php#tin-rao', 'Chợ', 'store'], 'tt' => ['thi-truong.php', 'Thị trường', 'trend'], 'bv' => ['tin-tuc.php', 'Bài viết', 'news'], 'hd' => ['hoi-dap.php', 'Hỏi đáp', 'chat'], 'khac' => ['khac.php', 'Khác', 'dots']];
    $ticker = '';
    foreach (market_prices() as [$n, $p, $u, $c]) $ticker .= '<span class="tk"><b>'.e($n).'</b> '.vnd($p).$u.'</span>';
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> | <?= e(SITE_NAME) ?></title>
<?php $fv = '?v=' . (int)@filemtime(__DIR__ . '/favicon.svg'); $ov = '?v=' . (int)@filemtime(__DIR__ . '/og-image.png');
      $desc = 'Chợ rao vặt và kết nối nông sản của bà con Tuyên Quang: cam sành, chè Shan tuyết, rau củ quả, lúa gạo, đặc sản sấy khô.'; ?>
<meta name="theme-color" content="#2e7d32">
<meta name="description" content="<?= e($desc) ?>">
<link rel="icon" type="image/svg+xml" href="favicon.svg<?= $fv ?>">
<link rel="icon" type="image/png" sizes="32x32" href="favicon-32.png<?= $fv ?>">
<link rel="icon" type="image/png" sizes="192x192" href="favicon-192.png<?= $fv ?>">
<link rel="shortcut icon" href="favicon.ico<?= $fv ?>">
<link rel="apple-touch-icon" href="apple-touch-icon.png<?= $fv ?>">
<meta property="og:type" content="website"><meta property="og:locale" content="vi_VN">
<meta property="og:site_name" content="<?= e(SITE_NAME) ?>">
<meta property="og:title" content="<?= e($title) ?> | <?= e(SITE_NAME) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= e(site_origin() . ($_SERVER['REQUEST_URI'] ?? '/')) ?>">
<meta property="og:image" content="<?= e(site_url('og-image.png') . $ov) ?>"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">

<link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__."/style.css") ?>"></head><body>

<div class="ticker" aria-label="Giá nông sản hôm nay">
  <div class="tk-label"><?= icon('trend', 16) ?> GIÁ HÔM NAY</div>
  <div class="tk-view"><div class="tk-track"><?= $ticker . $ticker ?></div></div>
</div>

<header class="top"><div class="wrap bar">
  <a class="logo" href="index.php" aria-label="<?= e(SITE_NAME) ?>">
    <?= logo_mark(46, 'h') ?>
    <span><strong>Nông Sản</strong><em>Tuyên Quang</em></span>
  </a>
  <form class="search" action="index.php#tin-rao" role="search">
    <?= icon('search', 18) ?>
    <input name="q" placeholder="Tìm kiếm tri thức, nông sản…" value="<?= e($q) ?>" aria-label="Từ khóa tìm kiếm">
  </form>
  <nav class="menu" aria-label="Menu chính">
    <?php foreach ($nav as $k => [$href, $label, $ic]): ?>
      <a href="<?= $href ?>" class="<?= $k === $active ? 'on' : '' ?>"><?= icon($ic, 24) ?><span><?= $label ?></span></a>
    <?php endforeach ?>
  </nav>
  <?= user_menu() ?>
</div>
<div class="subnav"><div class="wrap"><a href="ve-chung-toi.php">Về chúng tôi</a><i></i><a href="chinh-sach-bao-mat.php">Chính sách bảo mật</a><i></i><a href="dieu-khoan.php">Điều khoản dịch vụ</a><i></i><a href="lien-he.php">Liên hệ</a></div></div>
</header>
<div class="wrap"><?= flash_html() ?></div>
<?php }

function sidebar_left(array $cats, string $slug): void { ?>
<aside class="side side-l">
  <section class="panel">
    <h2 class="ph"><span class="pi"><?= icon('filter', 18) ?></span>Danh mục</h2>
    <nav class="cat-list" aria-label="Danh mục">
      <a href="index.php#tin-rao" class="<?= $slug === '' ? 'on' : '' ?>"><?= icon('layers') ?>Tất cả</a>
      <?php foreach ($cats as $c): ?>
      <a href="?cat=<?= e($c['slug']) ?>#tin-rao" class="<?= $c['slug'] === $slug ? 'on' : '' ?>"><?= cat_icon($c['slug']) ?><?= e($c['name']) ?></a>
      <?php endforeach ?>
    </nav>
  </section>
  <section class="panel">
    <h2 class="ph"><span class="pi blue"><?= icon('compass', 18) ?></span>Công cụ khám phá</h2>
    <nav class="cat-list">
      <a href="dang-tin.php"><?= icon('plus') ?>Đăng tin bán nông sản</a>
      <a href="index.php#tin-rao"><?= icon('store') ?>Chợ nông sản</a>
      <a href="tin-tuc.php"><?= icon('news') ?>Bài viết &amp; báo cáo</a>
      <a href="ban-do-nong-vu.php"><?= icon('map') ?>Bản đồ nông vụ</a>
    </nav>
  </section>
</aside>
<?php }

function sidebar_right(): void { $w = weather_now(); ?>
<aside class="side side-r">
  <section class="panel weather">
    <h2 class="ph"><span class="pi"><?= icon('pin', 18) ?></span>Thời tiết <?= e($w['place']) ?></h2>
    <div class="w-main">
      <div><div class="temp"><?= $w['temp'] ?>°C</div><div class="w-text"><?= e($w['text']) ?></div></div>
      <div class="w-ico"><?= icon('cloud', 44) ?></div>
    </div>
    <div class="chips">
      <span><?= icon('drop', 14) ?><?= $w['humidity'] ?>%</span>
      <span>Cảm giác <?= $w['feels'] ?>°C</span>
      <span><?= icon('wind', 14) ?><?= $w['wind'] ?> km/h</span>
    </div>
    <div class="days"><?php foreach ($w['days'] as [$d, $hi, $lo]): ?>
      <div><small><?= e($d) ?></small><?= icon('cloud', 20) ?><b><?= $hi ?>°</b><small><?= $lo ?>°</small></div>
    <?php endforeach ?></div>
  </section>
  <section class="panel prices">
    <h2 class="ph"><span class="pi orange"><?= icon('trend', 18) ?></span>Giá nông sản 24h<span class="live">● Live</span></h2>
    <ul><?php foreach (market_prices() as [$n, $p, $u, $c]): ?>
      <li><div><b><?= e($n) ?></b><small><?= e($u) ?></small></div><div class="pr"><b><?= vnd($p) ?> đ</b><small><?= $c > 0 ? '▲' : ($c < 0 ? '▼' : '—') ?> <?= number_format(abs($c), 1) ?>%</small></div></li>
    <?php endforeach ?></ul>
  </section>
</aside>
<?php }

function footer_html(): void { $tel = preg_replace('/\D/', '', SITE_PHONE); ?>
<footer class="foot" id="lien-he">
  <div class="wrap foot-intro">
    <span><?= icon('compass', 18) ?>Cam sành</span><span><?= icon('sprout', 18) ?>Chè Shan tuyết</span><span><?= icon('wheat', 18) ?>Gạo nếp nương vùng cao</span><span><?= icon('veg', 18) ?>Măng, nấm, lạp xưởng gác bếp</span>
  </div>
  <div class="wrap cols">
    <div class="fcol-brand">
      <a class="logo foot-logo" href="index.php"><?= logo_mark(56, 'f') ?><span><strong>Nông Sản</strong><em>Tuyên Quang</em></span></a>
      <p>Chợ nông sản trực tuyến của bà con Tuyên Quang: nơi rao bán và tìm mua cam sành, rau củ quả, lúa gạo, đặc sản sấy khô và đồ ăn truyền thống của núi rừng Việt Bắc.</p>
      <p class="fslogan">Kết nối nhà vườn với người mua - tươi ngon từ gốc đến tay.</p>
      <div class="fcontact">
        <a class="fbtn" href="tel:<?= e($tel) ?>"><?= icon('phone', 16) ?><?= e(SITE_PHONE) ?></a>
        <a class="fbtn alt" href="https://zalo.me/<?= e(SITE_ZALO) ?>" target="_blank" rel="noopener"><?= icon('chat', 16) ?>Zalo <?= e(SITE_PHONE) ?></a>
      </div>
    </div>
    <div><h3>Sản phẩm</h3><ul>
      <li><a href="index.php?cat=rau-cu-qua#tin-rao">Rau củ quả</a></li><li><a href="index.php?cat=trai-cay#tin-rao">Trái cây</a></li>
      <li><a href="index.php?cat=lua-gao#tin-rao">Lúa gạo - Ngũ cốc</a></li><li><a href="index.php?cat=dac-san#tin-rao">Đặc sản &amp; Thực phẩm khô</a></li>
      <li><a href="dang-tin.php">Đăng tin bán nông sản</a></li></ul></div>
    <div><h3>Bài viết</h3><ul>
      <?php foreach (TOPICS as $k => $v): ?><li><a href="tin-tuc.php?cm=<?= e($k) ?>"><?= e($v) ?></a></li><?php endforeach ?>
      <li><a href="hoi-dap.php">Hỏi đáp cộng đồng</a></li></ul></div>
    <div><h3>Thông tin</h3><ul>
      <li><a href="ve-chung-toi.php">Về chúng tôi</a></li><li><a href="chinh-sach-bao-mat.php">Chính sách bảo mật</a></li>
      <li><a href="dieu-khoan.php">Điều khoản dịch vụ</a></li><li><a href="thi-truong.php">Giá thị trường</a></li><li><a href="ban-do-nong-vu.php">Bản đồ nông vụ</a></li><li><a href="lien-he.php">Gửi liên hệ</a></li></ul></div>
    <div><h3>Liên hệ</h3>
      <p class="fline"><?= icon('pin', 16) ?><span><?= e(SITE_ADDRESS) ?></span></p>
      <p class="fline"><?= icon('phone', 16) ?><span><a href="tel:<?= e($tel) ?>"><?= e(SITE_PHONE) ?></a> (gọi / Zalo)</span></p>
      <p class="fline"><?= icon('mail', 16) ?><span><a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a></span></p>
      <p class="fline"><?= icon('clock', 16) ?><span><?= e(SITE_HOURS) ?></span></p></div>
  </div>
  <div class="copy"><div class="wrap copy-in"><span>© <?= date('Y') ?> <?= e(SITE_NAME) ?>. Bảo lưu mọi quyền.</span><span>Giá và thông tin sản phẩm do người bán đăng tải; vui lòng xác nhận trực tiếp khi giao dịch.</span></div></div>
</footer>
<div class="float-contact" aria-label="Liên hệ nhanh">
  <a class="fc-zalo" href="https://zalo.me/<?= e(SITE_ZALO) ?>" target="_blank" rel="noopener" aria-label="Nhắn Zalo <?= e(SITE_PHONE) ?>"><?= icon('chat', 22) ?><span>Zalo</span></a>
  <a class="fc-call" href="tel:<?= e($tel) ?>" aria-label="Gọi <?= e(SITE_PHONE) ?>"><?= icon('phone', 22) ?><span>Gọi ngay</span></a>
</div>
<script src="scrollnav.js?v=<?= (int)@filemtime(__DIR__ . '/scrollnav.js') ?>" defer></script>
<script src="feedscroll.js?v=<?= (int)@filemtime(__DIR__ . '/feedscroll.js') ?>" defer></script>
<script>
(function(){
  var hd=document.querySelector('header.top');
  function setHH(){ if(hd) document.documentElement.style.setProperty('--hh', hd.offsetHeight+'px'); }
  setHH(); window.addEventListener('resize', setHH); window.addEventListener('load', setHH);
  // Bấm "Chợ" / danh mục: cuộn thẳng tới tiêu đề "Tin và sản phẩm", không dừng ở khối bài viết phía trên
  function goProducts(){
    if(!document.getElementById('tin-rao')) return false;
    var t=null, hs=document.querySelectorAll('h1,h2');
    for(var i=0;i<hs.length;i++){ if(/tin và sản phẩm|sản phẩm mới/i.test(hs[i].textContent)||hs[i].closest('.head')){ t=hs[i]; break; } }
    if(!t) t=document.querySelector('.grid .card, .cards .card, .card') || document.getElementById('tin-rao');
    var off=(hd&&getComputedStyle(hd).position!=='static'?hd.offsetHeight:0)+16;
    var feed=document.querySelector('[data-feed]');
    if(feed && getComputedStyle(feed).overflowY==='auto'){   // danh sách có thanh cuộn riêng: đưa khung vào tầm nhìn rồi cuộn trong khung
      var wr=feed.parentNode; window.scrollTo({top:wr.getBoundingClientRect().top+window.pageYOffset-off+4,behavior:'smooth'});
      feed.scrollTo({top:Math.max(0,t.getBoundingClientRect().top-feed.getBoundingClientRect().top+feed.scrollTop-6),behavior:'smooth'});
      return true;
    }
    window.scrollTo({top:t.getBoundingClientRect().top+window.pageYOffset-off,behavior:'smooth'});
    return true;
  }
  if(location.hash==='#tin-rao'){ window.addEventListener('load', function(){ setTimeout(goProducts,80); }); }
  document.addEventListener('click', function(e){
    var a=e.target.closest?e.target.closest('a[href*="#tin-rao"]'):null; if(!a) return;
    if(a.pathname===location.pathname && a.search===location.search && document.getElementById('tin-rao')){ e.preventDefault(); history.replaceState(null,'','#tin-rao'); goProducts(); }
  });
})();
</script>
</body></html>
<?php }

// Đếm lại số trả lời hiển thị của một câu hỏi (và bỏ "trả lời hay nhất" nếu câu đó đã bị xóa/ẩn)
function recount_answers(PDO $pdo, int $qid): void {
    $pdo->prepare('UPDATE questions SET answers_count=(SELECT COUNT(*) FROM answers WHERE question_id=? AND status=1) WHERE id=?')->execute([$qid, $qid]);
    $pdo->prepare('UPDATE questions SET best_answer_id=NULL WHERE id=? AND best_answer_id IS NOT NULL AND best_answer_id NOT IN (SELECT id FROM answers WHERE question_id=? AND status=1)')->execute([$qid, $qid]);
}
