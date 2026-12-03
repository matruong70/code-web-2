<?php
require 'config.php'; $pdo = db();
if (current_user()) go('index.php');
$err = ''; $email = '';
$next = safe_next($_GET['next'] ?? $_POST['next'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim($_POST['email'] ?? '')); $pw = (string)($_POST['password'] ?? '');
    $st = $pdo->prepare('SELECT * FROM users WHERE email=?'); $st->execute([$email]); $u = $st->fetch();
    if ($u && $u['locked_until'] && strtotime($u['locked_until']) > time()) {
        $err = 'Tài khoản tạm khóa do đăng nhập sai nhiều lần. Thử lại sau ' . max(1, (int)ceil((strtotime($u['locked_until']) - time()) / 60)) . ' phút.';
    } elseif (!$u || !password_verify($pw, $u['password_hash'])) {
        if ($u) {   // đếm số lần sai, khóa 15 phút khi sai 5 lần
            $f = (int)$u['failed_logins'] + 1;
            $pdo->prepare('UPDATE users SET failed_logins=?, locked_until=? WHERE id=?')
                ->execute([$f >= 5 ? 0 : $f, $f >= 5 ? date('Y-m-d H:i:s', time() + 900) : null, $u['id']]);
        }
        $err = 'Email hoặc mật khẩu không đúng.';
    } elseif ((int)$u['status'] !== 1) {
        $err = 'Tài khoản đã bị khóa bởi quản trị viên.';
    } else {
        login_user((int)$u['id']);
        if ($u['role'] === 'admin') { $_SESSION['uid'] = $u['id']; log_action('Đăng nhập quản trị', $u['email']); }
        header('Location: ' . ($next !== 'index.php' ? $next : ($u['role'] === 'admin' ? 'admin/index.php' : 'index.php'))); exit;
    }
}
header_html('Đăng nhập', ''); ?>
<div class="wrap"><form method="post" class="form auth">
  <h1>Đăng nhập</h1><p class="sub">Đăng nhập để đăng tin và quản lý tin của bạn.</p>
  <?php if ($err): ?><p class="err" role="alert"><?= e($err) ?></p><?php endif ?>
  <?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
  <label>Email<input name="email" type="email" required autocomplete="username" value="<?= e($email) ?>"></label>
  <label>Mật khẩu<input name="password" type="password" required autocomplete="current-password"></label>
  <button class="btn-primary wide">Đăng nhập</button>
  <p class="alt">Chưa có tài khoản? <a href="dang-ky.php">Đăng ký ngay</a></p>
</form></div>
<?php footer_html();
