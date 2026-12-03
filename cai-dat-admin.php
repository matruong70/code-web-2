<?php
// Tạo tài khoản quản trị đầu tiên. Tự khóa khi đã có admin. SAU KHI DÙNG HÃY XÓA FILE NÀY.
require 'config.php'; $pdo = db(); $err = '';
$has = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn() > 0;
if (!$has && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $n = trim($_POST['name'] ?? ''); $em = strtolower(trim($_POST['email'] ?? '')); $pw = (string)($_POST['password'] ?? '');
    if ($n === '' || !filter_var($em, FILTER_VALIDATE_EMAIL)) $err = 'Nhập họ tên và email hợp lệ.';
    elseif (!valid_password($pw)) $err = 'Mật khẩu tối thiểu 8 ký tự, gồm cả chữ và số.';
    else try {
        $pdo->prepare("INSERT INTO users (name,email,phone,password_hash,role) VALUES (?,?,?,?, 'admin')")
            ->execute([mb_substr($n, 0, 100), $em, '0000000000', password_hash($pw, PASSWORD_DEFAULT)]);
        flash('Đã tạo quản trị viên. Hãy XÓA file cai-dat-admin.php rồi đăng nhập.'); go('dang-nhap.php');
    } catch (PDOException $ex) { $err = 'Email đã tồn tại.'; }
}
header_html('Cài đặt quản trị', ''); ?>
<div class="wrap"><form method="post" class="form auth">
  <h1>Tạo quản trị viên</h1>
  <?php if ($has): ?><p class="sub">Đã có quản trị viên. Hãy xóa file <b>cai-dat-admin.php</b> khỏi máy chủ.</p>
  <?php else: ?>
  <p class="sub">Chỉ dùng được một lần, khi chưa có admin.</p>
  <?php if ($err): ?><p class="err"><?= e($err) ?></p><?php endif ?>
  <?= csrf_field() ?>
  <label>Họ tên<input name="name" required></label>
  <label>Email<input name="email" type="email" required></label>
  <label>Mật khẩu<input name="password" type="password" required minlength="8"></label>
  <button class="btn-primary wide">Tạo admin</button><?php endif ?>
</form></div>
<?php footer_html();
