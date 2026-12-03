<?php
// Cài đặt lần đầu: tạo bảng và tài khoản quản trị đầu tiên. Tự khóa sau khi đã có quản trị viên.
require __DIR__ . '/_boot.php';
$pdo = db();
if (a_table('admin_users') && (int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn() > 0) { header('Location: login.php'); exit; }

$err = []; $v = ['username' => '', 'full_name' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    a_csrf_check();
    $v['username'] = trim((string)($_POST['username'] ?? '')); $v['full_name'] = trim((string)($_POST['full_name'] ?? ''));
    $pw = (string)($_POST['password'] ?? ''); $pw2 = (string)($_POST['password2'] ?? '');
    if (!preg_match('/^[a-z0-9._-]{3,30}$/', $v['username'])) $err[] = 'Tên đăng nhập gồm 3-30 ký tự: chữ thường không dấu, số, dấu chấm, gạch ngang hoặc gạch dưới.';
    if (mb_strlen($v['full_name']) > 100) $err[] = 'Họ tên tối đa 100 ký tự.';
    if (mb_strlen($pw) < 8) $err[] = 'Mật khẩu cần tối thiểu 8 ký tự.';
    if ($pw !== $pw2) $err[] = 'Hai lần nhập mật khẩu chưa khớp.';
    if (!$err) {
        try {
            a_install_schema();
            $pdo->prepare("INSERT INTO admin_users(username,full_name,password_hash,role) VALUES(?,?,?, 'admin')")->execute([$v['username'], $v['full_name'], password_hash($pw, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            $_SESSION['a_id'] = (int)$pdo->lastInsertId();
            a_user(true); a_log('setup', 'admin_users', 'Tạo quản trị viên đầu tiên: ' . $v['username']);
            a_flash('ok', 'Đã cài đặt xong. Bạn nên xóa file admin/setup.php sau khi hoàn tất.');
            header('Location: index.php'); exit;
        } catch (Throwable $ex) { error_log($ex); $err[] = 'Không thể tạo bảng hoặc tài khoản: ' . $ex->getMessage(); }
    }
}
?><!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Cài đặt khu quản trị · <?= e(SITE_NAME) ?></title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="admin.css?v=<?= (int)@filemtime(__DIR__ . '/admin.css') ?>"></head>
<body class="plain"><main class="auth">
  <div class="auth-brand"><?= logo_mark(64, 'st') ?><h1>Cài đặt khu quản trị</h1><p>Tạo tài khoản quản trị viên đầu tiên</p></div>
  <form method="post" class="card auth-card">
    <?= a_csrf_field() ?>
    <?php if ($err): ?><div class="flash err" role="alert"><?php foreach ($err as $x) echo '<div>' . e($x) . '</div>'; ?></div><?php endif ?>
    <label class="fld"><span>Tên đăng nhập</span><input name="username" value="<?= e($v['username']) ?>" required autofocus autocomplete="username"></label>
    <label class="fld"><span>Họ và tên</span><input name="full_name" value="<?= e($v['full_name']) ?>" autocomplete="name"></label>
    <label class="fld"><span>Mật khẩu (tối thiểu 8 ký tự)</span><input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
    <label class="fld"><span>Nhập lại mật khẩu</span><input type="password" name="password2" required minlength="8" autocomplete="new-password"></label>
    <button class="btn primary wide">Tạo tài khoản và vào quản trị</button>
    <p class="hint">Bước này cũng tạo các bảng admin_users, admin_activity, reviews, post_images nếu chưa có.</p>
  </form>
</main></body></html>
