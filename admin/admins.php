<?php
require __DIR__ . '/_boot.php'; $u = a_require('admin'); $pdo = db();
// Số quản trị viên cấp cao còn hoạt động, không tính $exclude
function a_other_admins(PDO $pdo, int $exclude): int {
    $s = $pdo->prepare("SELECT COUNT(*) FROM admin_users WHERE role='admin' AND is_active=1 AND id<>?"); $s->execute([$exclude]); return (int)$s->fetchColumn();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    a_csrf_check();
    $op = (string)($_POST['op'] ?? ''); $id = (int)($_POST['id'] ?? 0); $self = $id === (int)$u['id'];
    try {
        if ($op === 'create') {
            $un = trim((string)($_POST['username'] ?? '')); $fn = trim((string)($_POST['full_name'] ?? '')); $pw = (string)($_POST['password'] ?? ''); $role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'editor';
            if (!preg_match('/^[a-z0-9._-]{3,30}$/', $un)) throw new RuntimeException('Tên đăng nhập gồm 3-30 ký tự: chữ thường không dấu, số, dấu chấm, gạch ngang hoặc gạch dưới.');
            if (mb_strlen($pw) < 8) throw new RuntimeException('Mật khẩu cần tối thiểu 8 ký tự.');
            if (mb_strlen($fn) > 100) throw new RuntimeException('Họ tên tối đa 100 ký tự.');
            $c = $pdo->prepare('SELECT COUNT(*) FROM admin_users WHERE username=?'); $c->execute([$un]);
            if ($c->fetchColumn()) throw new RuntimeException('Tên đăng nhập “' . $un . '” đã tồn tại.');
            $pdo->prepare('INSERT INTO admin_users(username,full_name,password_hash,role) VALUES(?,?,?,?)')->execute([$un, $fn, password_hash($pw, PASSWORD_DEFAULT), $role]);
            a_log('admin.create', 'admin_users', $un . ' (' . $role . ')'); a_flash('ok', 'Đã tạo tài khoản “' . $un . '”.');
        } elseif ($op === 'toggle') {
            if ($self) throw new RuntimeException('Bạn không thể tự vô hiệu hóa tài khoản của mình.');
            $t = $pdo->prepare('SELECT role,is_active FROM admin_users WHERE id=?'); $t->execute([$id]); $t = $t->fetch();
            if (!$t) throw new RuntimeException('Không tìm thấy tài khoản.');
            if ($t['role'] === 'admin' && (int)$t['is_active'] === 1 && a_other_admins($pdo, $id) < 1) throw new RuntimeException('Phải còn ít nhất một quản trị viên cấp cao đang hoạt động.');
            $pdo->prepare('UPDATE admin_users SET is_active=1-is_active, failed_attempts=0, locked_until=NULL WHERE id=?')->execute([$id]);
            a_log('admin.toggle', 'admin_users', '#' . $id); a_flash('ok', 'Đã cập nhật trạng thái tài khoản.');
        } elseif ($op === 'role') {
            $role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'editor';
            if ($self) throw new RuntimeException('Bạn không thể tự đổi vai trò của mình.');
            $t = $pdo->prepare('SELECT role FROM admin_users WHERE id=?'); $t->execute([$id]);
            if ($t->fetchColumn() === 'admin' && $role !== 'admin' && a_other_admins($pdo, $id) < 1) throw new RuntimeException('Phải còn ít nhất một quản trị viên cấp cao đang hoạt động.');
            $pdo->prepare('UPDATE admin_users SET role=? WHERE id=?')->execute([$role, $id]);
            a_log('admin.role', 'admin_users', '#' . $id . ' → ' . $role); a_flash('ok', 'Đã đổi vai trò.');
        } elseif ($op === 'reset') {
            $pw = (string)($_POST['password'] ?? '');
            if (mb_strlen($pw) < 8) throw new RuntimeException('Mật khẩu mới cần tối thiểu 8 ký tự.');
            $pdo->prepare('UPDATE admin_users SET password_hash=?, failed_attempts=0, locked_until=NULL WHERE id=?')->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
            a_log('admin.reset', 'admin_users', '#' . $id); a_flash('ok', 'Đã đặt lại mật khẩu.');
        } elseif ($op === 'delete') {
            if ($self) throw new RuntimeException('Bạn không thể tự xóa tài khoản của mình.');
            $t = $pdo->prepare('SELECT role,is_active FROM admin_users WHERE id=?'); $t->execute([$id]); $t = $t->fetch();
            if ($t && $t['role'] === 'admin' && (int)$t['is_active'] === 1 && a_other_admins($pdo, $id) < 1) throw new RuntimeException('Phải còn ít nhất một quản trị viên cấp cao đang hoạt động.');
            $pdo->prepare('DELETE FROM admin_users WHERE id=?')->execute([$id]);
            a_log('admin.delete', 'admin_users', '#' . $id); a_flash('ok', 'Đã xóa tài khoản.');
        }
    } catch (RuntimeException $ex) { a_flash('err', $ex->getMessage()); }
    catch (Throwable $ex) { error_log($ex); a_flash('err', 'Không thực hiện được: ' . $ex->getMessage()); }
    header('Location: admins.php'); exit;
}
$rows = $pdo->query('SELECT id,username,full_name,role,is_active,last_login,created_at FROM admin_users ORDER BY id')->fetchAll();
a_head('Quản trị viên', 'admins'); ?>
<div class="cols2 wide-left">
<section class="card flush"><div class="tw"><table class="data">
  <thead><tr><th>Tài khoản</th><th>Vai trò</th><th>Lần đăng nhập cuối</th><th>Trạng thái</th><th class="r">Thao tác</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $id = (int)$r['id']; $self = $id === (int)$u['id']; ?>
  <tr>
    <td><b><?= e($r['username']) ?></b><?= $self ? ' <span class="badge ok">Bạn</span>' : '' ?><small class="blk"><?= e($r['full_name']) ?></small></td>
    <td><?php if ($self): ?><?= $r['role'] === 'admin' ? 'Quản trị viên' : 'Biên tập viên' ?><?php else: ?>
      <form method="post" class="inl"><?= a_csrf_field() ?><input type="hidden" name="op" value="role"><input type="hidden" name="id" value="<?= $id ?>">
        <select name="role" aria-label="Vai trò"><option value="editor" <?= $r['role'] === 'editor' ? 'selected' : '' ?>>Biên tập viên</option><option value="admin" <?= $r['role'] === 'admin' ? 'selected' : '' ?>>Quản trị viên</option></select><button class="btn sm ghost">Lưu</button></form><?php endif ?></td>
    <td class="nowrap"><?= $r['last_login'] ? e(date('d/m/Y H:i', strtotime($r['last_login']))) : '—' ?></td>
    <td><span class="badge <?= (int)$r['is_active'] ? 'ok' : 'muted' ?>"><?= (int)$r['is_active'] ? 'Hoạt động' : 'Đã khóa' ?></span></td>
    <td class="r">
      <form method="post" class="inl end"><?= a_csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
        <input type="password" name="password" placeholder="Mật khẩu mới" minlength="8" autocomplete="new-password" aria-label="Mật khẩu mới cho <?= e($r['username']) ?>">
        <button class="btn sm ghost" name="op" value="reset">Đặt lại</button>
        <?php if (!$self): ?><button class="btn sm ghost" name="op" value="toggle" formnovalidate><?= (int)$r['is_active'] ? 'Khóa' : 'Mở khóa' ?></button>
        <button class="btn sm danger icon" name="op" value="delete" formnovalidate data-confirm="Xóa tài khoản “<?= e($r['username']) ?>”?" title="Xóa"><?= a_i('trash', 15) ?></button><?php endif ?>
      </form>
    </td>
  </tr>
  <?php endforeach ?>
  </tbody>
</table></div></section>
<section class="card">
  <h2 class="sub">Thêm tài khoản</h2>
  <form method="post"><?= a_csrf_field() ?><input type="hidden" name="op" value="create">
    <label class="fld"><span>Tên đăng nhập *</span><input name="username" required maxlength="30" autocomplete="off"></label>
    <label class="fld"><span>Họ và tên</span><input name="full_name" maxlength="100"></label>
    <label class="fld"><span>Mật khẩu (tối thiểu 8 ký tự) *</span><input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
    <label class="fld"><span>Vai trò</span><select name="role"><option value="editor">Biên tập viên</option><option value="admin">Quản trị viên</option></select></label>
    <button class="btn primary">Tạo tài khoản</button>
  </form>
  <p class="hint"><b>Biên tập viên</b>: thêm/sửa sản phẩm, bài viết, duyệt nội dung. <b>Quản trị viên</b>: thêm quyền xóa, quản lý danh mục, tài khoản và xem nhật ký.</p>
</section>
</div>
<?php a_foot();
