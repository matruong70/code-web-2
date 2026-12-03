<?php
require __DIR__ . '/_layout.php'; $pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $id = (int)($_POST['id'] ?? 0); $act = $_POST['act'] ?? '';
    if ($act === 'read') $pdo->prepare('UPDATE contacts SET is_read=1 WHERE id=?')->execute([$id]);
    elseif ($act === 'all') $pdo->exec('UPDATE contacts SET is_read=1');
    elseif ($act === 'del') { $pdo->prepare('DELETE FROM contacts WHERE id=?')->execute([$id]); flash('Đã xóa tin nhắn.'); }
    go('admin/lien-he.php');
}
$last = (int)($_GET['last'] ?? 0);
$st = $pdo->prepare('SELECT id,name,email,message,is_read,created_at FROM contacts' . ($last ? ' WHERE id<?' : '') . ' ORDER BY id DESC LIMIT 21');
$st->execute($last ? [$last] : []); $rows = $st->fetchAll(); $more = count($rows) > 20; $rows = array_slice($rows, 0, 20);
admin_header('Hộp thư liên hệ', 'lh'); ?>
<form method="post" class="bulkbar"><?= csrf_field() ?><button class="btn sm ghost" name="act" value="all">Đánh dấu tất cả đã đọc</button></form>
<div class="tbl"><table>
<?php if (!$rows): ?><tr><td class="mute">Chưa có tin nhắn.</td></tr><?php endif ?>
<?php foreach ($rows as $r): ?><tr style="<?= $r['is_read'] ? '' : 'background:#fff8e6' ?>"><td><b><?= e($r['name']) ?></b> · <a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a> <small>· <?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></small><br><?= nl2br(e($r['message'])) ?></td>
  <td class="r act"><?php if (!$r['is_read']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn sm ghost" name="act" value="read">Đã đọc</button></form><?php endif ?>
  <form method="post" onsubmit="return confirm('Xóa tin nhắn?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn sm red" name="act" value="del">Xóa</button></form></td></tr><?php endforeach ?></table></div>
<?php if ($more): ?><p><a class="btn" href="?last=<?= end($rows)['id'] ?>">Trang sau »</a></p><?php endif ?>
<?php admin_footer();
