<?php
require 'config.php'; $pdo = db();
if (current_user()) go('index.php');
$err = ''; $v = ['name' => '', 'email' => '', 'phone' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $v = ['name' => trim($_POST['name'] ?? ''), 'email' => strtolower(trim($_POST['email'] ?? '')), 'phone' => preg_replace('/\D/', '', $_POST['phone'] ?? '')];
    $pw = (string)($_POST['password'] ?? '');
    if (mb_strlen($v['name']) < 2) $err = 'Vui lòng nhập họ tên.';
    elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err = 'Email không hợp lệ.';
    elseif (!preg_match('/^\d{9,11}$/', $v['phone'])) $err = 'Số điện thoại không hợp lệ.';
    elseif (!valid_password($pw)) $err = 'Mật khẩu tối thiểu 8 ký tự, gồm cả chữ và số.';
    elseif ($pw !== (string)($_POST['password2'] ?? '')) $err = 'Mật khẩu nhập lại không khớp.';
    else try {
        $pdo->prepare('INSERT INTO users (name,email,phone,password_hash) VALUES (?,?,?,?)')
            ->execute([mb_substr($v['name'], 0, 100), $v['email'], $v['phone'], password_hash($pw, PASSWORD_DEFAULT)]);
        login_user((int)$pdo->lastInsertId());
        flash('Đăng ký thành công. Chào mừng bạn đến với ' . SITE_NAME . '!'); go('index.php');
    } catch (PDOException $ex) {
        $err = $ex->getCode() === '23000' ? 'Email này đã được đăng ký.' : 'Không thể đăng ký, vui lòng thử lại.';
    }
}
header_html('Đăng ký', ''); ?>
<div class="wrap"><form method="post" class="form auth">
  <h1>Tạo tài khoản</h1><p class="sub">Miễn phí. Tin đăng sẽ được quản trị viên duyệt trước khi hiển thị.</p>
  <?php if ($err): ?><p class="err" role="alert"><?= e($err) ?></p><?php endif ?>
  <?= csrf_field() ?>
  <label>Họ và tên<input name="name" required maxlength="100" value="<?= e($v['name']) ?>"></label>
  <label>Email<input name="email" type="email" required autocomplete="username" value="<?= e($v['email']) ?>"></label>
  <label>Số điện thoại<input name="phone" required inputmode="tel" value="<?= e($v['phone']) ?>"></label>
  <div class="two">
    <label>Mật khẩu<input name="password" type="password" required minlength="8" autocomplete="new-password"></label>
    <label>Nhập lại<input name="password2" type="password" required minlength="8" autocomplete="new-password"></label>
  </div>
  <button class="btn-primary wide">Đăng ký</button>
  <p class="alt">Đã có tài khoản? <a href="dang-nhap.php">Đăng nhập</a></p>
</form></div>
<?php footer_html();
