<?php
require __DIR__ . '/_layout.php'; $pdo = db();
$keep = ['s', 'cat', 'q'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['act'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    $ids = array_values(array_filter(array_map('intval', (array)($_POST['ids'] ?? []))));
    if ($act === 'approve' && $id) { $pdo->prepare('UPDATE posts SET status=1, reject_reason=NULL WHERE id=?')->execute([$id]); log_action('Duyệt tin', "#$id"); flash("Đã duyệt tin #$id."); }
    elseif ($act === 'reject' && $id) {
        $r = mb_substr(trim($_POST['reason'] ?? ''), 0, 255);
        if ($r === '') flash('Vui lòng nhập lý do từ chối.', 'bad');
        else { $pdo->prepare('UPDATE posts SET status=2, reject_reason=? WHERE id=?')->execute([$r, $id]); log_action('Từ chối tin', "#$id: $r"); flash("Đã từ chối tin #$id."); }
    } elseif ($act === 'delete' && $id) { $pdo->prepare('DELETE FROM posts WHERE id=?')->execute([$id]); log_action('Xóa tin', "#$id"); flash("Đã xóa tin #$id."); }
    elseif (in_array($act, ['bulk_approve', 'bulk_delete'], true) && $ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $pdo->prepare($act === 'bulk_approve' ? "UPDATE posts SET status=1, reject_reason=NULL WHERE id IN ($in)" : "DELETE FROM posts WHERE id IN ($in)")->execute($ids);
        log_action($act === 'bulk_approve' ? 'Duyệt hàng loạt' : 'Xóa hàng loạt', count($ids) . ' tin: #' . implode(', #', $ids)); flash('Đã xử lý ' . count($ids) . ' tin.');
    } else flash('Thao tác không hợp lệ hoặc chưa chọn tin.', 'bad');
    go('admin/tin-dang.php?' . http_build_query(array_filter(array_intersect_key($_POST, array_flip($keep)), 'strlen')));
}
$s = $_GET['s'] ?? '0'; $cat = (int)($_GET['cat'] ?? 0); $q = trim($_GET['q'] ?? ''); $last = (int)($_GET['last'] ?? 0);
$where = []; $args = [];
if (in_array($s, ['0', '1', '2'], true)) { $where[] = 'p.status=?'; $args[] = (int)$s; } else $s = 'all';
if ($cat) { $where[] = 'p.category_id=?'; $args[] = $cat; }
if ($q !== '') { $where[] = '(p.title LIKE ? OR p.seller_name LIKE ? OR p.phone LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%"); }
if ($last) { $where[] = 'p.id<?'; $args[] = $last; }
$st = $pdo->prepare('SELECT p.id,p.title,p.price,p.unit,p.status,p.created_at,p.seller_name,p.phone,c.name cat,u.email FROM posts p JOIN categories c ON c.id=p.category_id LEFT JOIN users u ON u.id=p.user_id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY p.id DESC LIMIT 21');
$st->execute($args); $rows = $st->fetchAll(); $more = count($rows) > 20; $rows = array_slice($rows, 0, 20);
$cnt = array_column($pdo->query('SELECT status, COUNT(*) n FROM posts GROUP BY status')->fetchAll(), 'n', 'status');
$cats = $pdo->query('SELECT id,name FROM categories ORDER BY id')->fetchAll();
$tabs = ['0' => 'Chờ duyệt', '1' => 'Đang hiển thị', '2' => 'Bị từ chối', 'all' => 'Tất cả'];
admin_header('Duyệt tin đăng', 'tin'); ?>
<div class="tabs"><?php foreach ($tabs as $k => $l): ?><a class="<?= (string)$k === $s ? 'on' : '' ?>" href="?s=<?= $k ?>"><?= $l ?><?php if ($k !== 'all'): ?> <em><?= (int)($cnt[$k] ?? 0) ?></em><?php endif ?></a><?php endforeach ?></div>
<form class="filter"><input type="hidden" name="s" value="<?= e($s) ?>">
  <input name="q" value="<?= e($q) ?>" placeholder="Tìm tiêu đề, người bán, SĐT...">
  <select name="cat"><option value="0">Mọi danh mục</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach ?></select>
  <button class="btn">Lọc</button></form>
<form id="bulk" method="post" class="bulkbar"><?= csrf_field() . keep_fields($keep) ?>
  <button class="btn sm" name="act" value="bulk_approve">✔ Duyệt mục đã chọn</button>
  <button class="btn sm red" name="act" value="bulk_delete" onclick="return confirm('Xóa các tin đã chọn?')">Xóa mục đã chọn</button></form>
<div class="tbl"><table>
<tr><th><input type="checkbox" onclick="document.querySelectorAll('.ck').forEach(c=>c.checked=this.checked)"></th><th>Tin</th><th>Người đăng</th><th>Trạng thái</th><th class="r">Thao tác</th></tr>
<?php if (!$rows): ?><tr><td colspan="5" class="mute">Không có tin phù hợp.</td></tr><?php endif ?>
<?php foreach ($rows as $r): ?><tr>
  <td><input class="ck" type="checkbox" name="ids[]" value="<?= $r['id'] ?>" form="bulk"></td>
  <td><b>#<?= $r['id'] ?> · <?= e($r['title']) ?></b><br><small><?= e($r['cat']) ?> · <?= vnd((int)$r['price']) ?>đ/<?= e($r['unit']) ?> · <?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></small></td>
  <td><?= e($r['seller_name']) ?><br><small><?= e($r['phone']) ?><?= $r['email'] ? ' · ' . e($r['email']) : '' ?></small></td>
  <td><?= post_badge((int)$r['status']) ?></td>
  <td class="r act">
    <?php if ((int)$r['status'] !== 1): ?><form method="post"><?= csrf_field() . keep_fields($keep) ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn sm" name="act" value="approve">Duyệt</button></form><?php endif ?>
    <?php if ((int)$r['status'] !== 2): ?><form method="post"><?= csrf_field() . keep_fields($keep) ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input name="reason" placeholder="Lý do từ chối" class="sm-in"><button class="btn sm ghost" name="act" value="reject">Từ chối</button></form><?php endif ?>
    <form method="post" onsubmit="return confirm('Xóa tin này?')"><?= csrf_field() . keep_fields($keep) ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn sm red" name="act" value="delete">Xóa</button></form></td>
</tr><?php endforeach ?></table></div>
<?php if ($more): ?><p><a class="btn" href="?<?= e(http_build_query(array_filter(['s' => $s, 'cat' => $cat, 'q' => $q, 'last' => end($rows)['id']]))) ?>">Trang sau »</a></p><?php endif ?>
<?php admin_footer();
