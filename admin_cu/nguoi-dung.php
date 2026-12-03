<?php
require __DIR__ . '/_layout.php'; $pdo = db(); $me = current_user(); $keep = ['role', 'q'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['act'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    $st = $pdo->prepare('SELECT id,email,role FROM users WHERE id=?'); $st->execute([$id]); $t = $st->fetch();
    $admins = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin' AND status=1")->fetchColumn();
    if (!$t) flash('Không tìm thấy người dùng.', 'bad');
    elseif ($t['id'] == $me['id'] && in_array($act, ['lock', 'make_user', 'delete'], true)) flash('Bạn không thể tự khóa, hạ quyền hoặc xóa chính mình.', 'bad');
    elseif ($t['role'] === 'admin' && $admins <= 1 && in_array($act, ['lock', 'make_user', 'delete'], true)) flash('Phải còn ít nhất một quản trị viên hoạt động.', 'bad');
    else {
        switch ($act) {
            case 'lock': $pdo->prepare('UPDATE users SET status=0 WHERE id=?')->execute([$id]); log_action('Khóa tài khoản', $t['email']); flash('Đã khóa ' . $t['email']); break;
            case 'unlock': $pdo->prepare('UPDATE users SET status=1, failed_logins=0, locked_until=NULL WHERE id=?')->execute([$id]); log_action('Mở khóa tài khoản', $t['email']); flash('Đã mở khóa ' . $t['email']); break;
            case 'make_admin': $pdo->prepare("UPDATE users SET role='admin' WHERE id=?")->execute([$id]); log_action('Cấp quyền admin', $t['email']); flash('Đã cấp quyền quản trị.'); break;
            case 'make_user': $pdo->prepare("UPDATE users SET role='user' WHERE id=?")->execute([$id]); log_action('Hạ quyền admin', $t['email']); flash('Đã chuyển về người dùng thường.'); break;
            case 'delete': $pdo->prepare('DELETE FROM posts WHERE user_id=?')->execute([$id]); $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]); log_action('Xóa tài khoản', $t['email'] . ' (kèm tin đăng)'); flash('Đã xóa tài khoản và các tin của họ.'); break;
            default: flash('Thao tác không hợp lệ.', 'bad');
        }
    }
    go('admin/nguoi-dung.php?' . http_build_query(array_filter(array_intersect_key($_POST, array_flip($keep)), 'strlen')));
}
$role = $_GET['role'] ?? ''; $q = trim($_GET['q'] ?? ''); $last = (int)($_GET['last'] ?? 0); $where = []; $args = [];
if (in_array($role, ['user', 'admin'], true)) { $where[] = 'u.role=?'; $args[] = $role; }
if ($q !== '') { $where[] = '(u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%"); }
if ($last) { $where[] = 'u.id<?'; $args[] = $last; }
$st = $pdo->prepare('SELECT u.id,u.name,u.email,u.phone,u.role,u.status,u.locked_until,u.last_login,u.created_at,COALESCE(pc.c,0) posts FROM users u LEFT JOIN (SELECT user_id, COUNT(*) c FROM posts GROUP BY user_id) pc ON pc.user_id=u.id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY u.id DESC LIMIT 21');
$st->execute($args); $rows = $st->fetchAll(); $more = count($rows) > 20; $rows = array_slice($rows, 0, 20);
admin_header('Người dùng', 'user'); ?>
<form class="filter"><input name="q" value="<?= e($q) ?>" placeholder="Tìm tên, email, SĐT...">
  <select name="role"><option value="">Mọi vai trò</option><option value="user" <?= $role === 'user' ? 'selected' : '' ?>>Người dùng</option><option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Quản trị viên</option></select><button class="btn">Lọc</button></form>
<div class="tbl"><table><tr><th>Người dùng</th><th>Vai trò</th><th>Tin</th><th>Đăng nhập gần nhất</th><th>Trạng thái</th><th class="r">Thao tác</th></tr>
<?php foreach ($rows as $r): $self = $r['id'] == $me['id']; $tmp = $r['locked_until'] && strtotime($r['locked_until']) > time(); ?><tr>
  <td><b><?= e($r['name']) ?></b><?= $self ? ' <em>(bạn)</em>' : '' ?><br><small><?= e($r['email']) ?> · <?= e($r['phone']) ?></small></td>
  <td><span class="bd <?= $r['role'] === 'admin' ? 'ok' : 'warn' ?>"><?= $r['role'] === 'admin' ? 'Admin' : 'Người dùng' ?></span></td>
  <td><?= (int)$r['posts'] ?></td><td><small><?= $r['last_login'] ? date('d/m/Y H:i', strtotime($r['last_login'])) : '—' ?></small></td>
  <td><?= (int)$r['status'] ? '<span class="bd ok">Hoạt động</span>' : '<span class="bd bad">Bị khóa</span>' ?><?= $tmp ? '<br><small>Tạm khóa đăng nhập</small>' : '' ?></td>
  <td class="r act"><?php if (!$self): $f = fn($a, $l, $c = '', $cf = '') => '<form method="post"' . ($cf ? ' onsubmit="return confirm(\'' . $cf . '\')"' : '') . '>' . csrf_field() . keep_fields($GLOBALS['keep']) . '<input type="hidden" name="id" value="' . $r['id'] . '"><button class="btn sm ' . $c . '" name="act" value="' . $a . '">' . $l . '</button></form>';
      echo (int)$r['status'] ? $f('lock', 'Khóa', 'ghost') : $f('unlock', 'Mở khóa');
      if ($tmp) echo $f('unlock', 'Gỡ tạm khóa', 'ghost');
      echo $r['role'] === 'admin' ? $f('make_user', 'Hạ quyền', 'ghost', 'Hạ quyền quản trị của người này?') : $f('make_admin', 'Cấp admin', 'ghost', 'Cấp quyền quản trị cho người này?');
      echo $f('delete', 'Xóa', 'red', 'Xóa tài khoản và toàn bộ tin của họ?'); else: echo '<small>—</small>'; endif ?></td></tr><?php endforeach ?></table></div>
<?php if ($more): ?><p><a class="btn" href="?<?= e(http_build_query(array_filter(['role' => $role, 'q' => $q, 'last' => end($rows)['id']]))) ?>">Trang sau »</a></p><?php endif ?>
<?php admin_footer();
