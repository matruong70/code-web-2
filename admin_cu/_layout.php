<?php
$GLOBALS['BASE'] = '../';
require_once __DIR__ . '/../config.php';
require_admin();
function admin_header(string $title, string $active): void {
    $pending = (int)db()->query('SELECT COUNT(*) FROM posts WHERE status=0')->fetchColumn();
    $me = current_user(); $unread = (int)db()->query('SELECT COUNT(*) FROM contacts WHERE is_read=0')->fetchColumn();
    $nav = ['index' => ['index.php', 'Tổng quan'], 'tin' => ['tin-dang.php', 'Duyệt tin đăng'], 'user' => ['nguoi-dung.php', 'Người dùng'], 'cat' => ['danh-muc.php', 'Danh mục'], 'hd' => ['hoi-dap.php', 'Hỏi đáp'], 'lh' => ['lien-he.php', 'Liên hệ'], 'log' => ['nhat-ky.php', 'Nhật ký']]; ?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> | Quản trị</title>

<?php $fv = '?v=' . (int)@filemtime(__DIR__ . '/../favicon.svg'); ?><link rel="icon" type="image/svg+xml" href="../favicon.svg<?= $fv ?>"><link rel="icon" type="image/png" sizes="32x32" href="../favicon-32.png<?= $fv ?>"><link rel="shortcut icon" href="../favicon.ico<?= $fv ?>"><link rel="apple-touch-icon" href="../apple-touch-icon.png<?= $fv ?>"><link rel="stylesheet" href="admin.css?v=<?= filemtime(__DIR__."/admin.css") ?>"></head><body>
<aside class="sb"><div class="brand"><span class="bl"><?= logo_mark(34, 'a') ?><span><?= e(SITE_NAME) ?><small>Quản trị</small></span></span></div>
  <nav><?php foreach ($nav as $k => [$href, $label]): ?>
    <a href="<?= $href ?>" class="<?= $k === $active ? 'on' : '' ?>"><?= $label ?><?php if ($k === 'tin' && $pending): ?><span class="pill"><?= $pending ?></span><?php endif ?><?php if ($k === 'lh' && $unread): ?><span class="pill"><?= $unread ?></span><?php endif ?></a>
  <?php endforeach ?></nav>
  <div class="sb-foot"><a href="../index.php" target="_blank">↗ Xem website</a>
    <div class="me"><?= e($me['name']) ?><br><small><?= e($me['email']) ?></small></div>
    <form method="post" action="../dang-xuat.php"><?= csrf_field() ?><button class="out">Đăng xuất</button></form></div></aside>
<main class="mn"><h1><?= e($title) ?></h1><?= flash_html() ?>
<?php }
function admin_footer(): void { echo '</main></body></html>'; }
function keep_fields(array $keys): string {   // giữ bộ lọc khi gửi form thao tác
    $h = ''; foreach ($keys as $k) if (isset($_GET[$k]) && $_GET[$k] !== '') $h .= '<input type="hidden" name="'.e($k).'" value="'.e($_GET[$k]).'">'; return $h;
}
