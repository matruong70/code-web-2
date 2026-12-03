<?php
require __DIR__ . '/_boot.php';
$pdo = db();
if (!a_table('admin_users') || (int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn() === 0) { header('Location: setup.php'); exit; }
if (a_user()) { header('Location: index.php'); exit; }

$err = ''; $un = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    a_csrf_check();
    $un = trim((string)($_POST['username'] ?? '')); $pw = (string)($_POST['password'] ?? '');
    $st = $pdo->prepare('SELECT *, (locked_until IS NOT NULL AND locked_until > NOW()) AS is_locked, GREATEST(1, TIMESTAMPDIFF(MINUTE, NOW(), locked_until) + 1) AS mins FROM admin_users WHERE username=?');
    $st->execute([$un]); $r = $st->fetch();
    if ($r && (int)$r['is_locked'] === 1) {
        $err = 'Tài khoản tạm khóa do nhập sai nhiều lần. Hãy thử lại sau khoảng ' . (int)$r['mins'] . ' phút.';
    } else {
        $hash = $r['password_hash'] ?? password_hash('dummy-password', PASSWORD_DEFAULT); // so sánh giả để thời gian phản hồi không lộ tên đăng nhập có tồn tại hay không
        $ok = password_verify($pw, $hash) && $r && (int)$r['is_active'] === 1;
        if ($ok) {
            a_install_schema();   // idempotent: bổ sung bảng còn thiếu khi nâng cấp
            session_regenerate_id(true);
            $_SESSION['a_id'] = (int)$r['id'];
            $pdo->prepare('UPDATE admin_users SET failed_attempts=0, locked_until=NULL, last_login=NOW() WHERE id=?')->execute([$r['id']]);
            if (password_needs_rehash($r['password_hash'], PASSWORD_DEFAULT)) $pdo->prepare('UPDATE admin_users SET password_hash=? WHERE id=?')->execute([password_hash($pw, PASSWORD_DEFAULT), $r['id']]);
            a_user(true); a_log('login', 'admin_users', $r['username']);
            header('Location: index.php'); exit;
        }
        if ($r) {
            if ((int)$r['failed_attempts'] + 1 >= 5) $pdo->prepare('UPDATE admin_users SET failed_attempts=0, locked_until=DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE id=?')->execute([$r['id']]);
            else $pdo->prepare('UPDATE admin_users SET failed_attempts=failed_attempts+1 WHERE id=?')->execute([$r['id']]);
        }
        usleep(300000);
        $err = ($r && (int)$r['is_active'] !== 1 && password_verify($pw, $r['password_hash'])) ? 'Tài khoản đã bị vô hiệu hóa.' : 'Sai tên đăng nhập hoặc mật khẩu.';
    }
}
?><!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Đăng nhập quản trị · <?= e(SITE_NAME) ?></title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="admin.css?v=<?= (int)@filemtime(__DIR__ . '/admin.css') ?>"></head>
<body class="plain"><main class="auth">
  <div class="auth-brand"><?= logo_mark(64, 'lg') ?><h1>Khu quản trị</h1><p><?= e(SITE_NAME) ?></p></div>
  <form method="post" class="card auth-card" autocomplete="on">
    <?= a_csrf_field() ?>
    <?php if ($err): ?><div class="flash err" role="alert"><?= e($err) ?></div><?php endif ?>
    <label class="fld"><span>Tên đăng nhập</span><input name="username" value="<?= e($un) ?>" required autofocus autocomplete="username"></label>
    <label class="fld"><span>Mật khẩu</span><input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn primary wide">Đăng nhập</button>
    <p class="hint">Sai mật khẩu 5 lần liên tiếp sẽ khóa tài khoản 15 phút.</p>
  </form>
  <p class="auth-foot"><a href="../index.php">← Về website</a></p>
</main></body></html>
