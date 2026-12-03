<?php
require __DIR__ . '/_boot.php'; $u = a_require(); $pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    a_csrf_check();
    $name = trim((string)($_POST['full_name'] ?? '')); $cur = (string)($_POST['current'] ?? ''); $new = (string)($_POST['new'] ?? ''); $new2 = (string)($_POST['new2'] ?? '');
    $err = [];
    if (mb_strlen($name) > 100) $err[] = 'Họ tên tối đa 100 ký tự.';
    if ($new !== '') {
        $h = $pdo->prepare('SELECT password_hash FROM admin_users WHERE id=?'); $h->execute([$u['id']]);
        if (!password_verify($cur, (string)$h->fetchColumn())) $err[] = 'Mật khẩu hiện tại chưa đúng.';
        if (mb_strlen($new) < 8) $err[] = 'Mật khẩu mới cần tối thiểu 8 ký tự.';
        if ($new !== $new2) $err[] = 'Hai lần nhập mật khẩu mới chưa khớp.';
    }
    if ($err) { foreach ($err as $x) a_flash('err', $x); }
    else {
        $pdo->prepare('UPDATE admin_users SET full_name=? WHERE id=?')->execute([$name, $u['id']]);
        if ($new !== '') { $pdo->prepare('UPDATE admin_users SET password_hash=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $u['id']]); session_regenerate_id(true); a_log('account.password', 'admin_users', $u['username']); }
        a_flash('ok', 'Đã lưu thay đổi tài khoản.');
    }
    header('Location: account.php'); exit;
}
a_head('Tài khoản của tôi', ''); ?>
<form method="post" class="card narrow">
  <?= a_csrf_field() ?>
  <label class="fld"><span>Tên đăng nhập</span><input value="<?= e($u['username']) ?>" disabled></label>
  <label class="fld"><span>Họ và tên</span><input name="full_name" value="<?= e($u['full_name']) ?>" maxlength="100"></label>
  <h2 class="sub">Đổi mật khẩu</h2>
  <p class="hint">Để trống nếu không muốn đổi.</p>
  <label class="fld"><span>Mật khẩu hiện tại</span><input type="password" name="current" autocomplete="current-password"></label>
  <label class="fld"><span>Mật khẩu mới (tối thiểu 8 ký tự)</span><input type="password" name="new" minlength="8" autocomplete="new-password"></label>
  <label class="fld"><span>Nhập lại mật khẩu mới</span><input type="password" name="new2" minlength="8" autocomplete="new-password"></label>
  <button class="btn primary">Lưu thay đổi</button>
</form>
<?php a_foot();
