<?php
require __DIR__ . '/_layout.php'; $pdo = db(); $last = (int)($_GET['last'] ?? 0);
$st = $pdo->prepare('SELECT l.id,l.action,l.detail,l.ip,l.created_at,u.name FROM admin_logs l LEFT JOIN users u ON u.id=l.user_id' . ($last ? ' WHERE l.id<?' : '') . ' ORDER BY l.id DESC LIMIT 31');
$st->execute($last ? [$last] : []); $rows = $st->fetchAll(); $more = count($rows) > 30; $rows = array_slice($rows, 0, 30);
admin_header('Nhật ký hoạt động', 'log'); ?>
<div class="tbl"><table><tr><th>Thời gian</th><th>Quản trị viên</th><th>Hành động</th><th>Chi tiết</th><th>IP</th></tr>
<?php if (!$rows): ?><tr><td colspan="5" class="mute">Chưa có hoạt động nào.</td></tr><?php endif ?>
<?php foreach ($rows as $r): ?><tr><td><small><?= date('d/m/Y H:i:s', strtotime($r['created_at'])) ?></small></td><td><?= e($r['name'] ?? '(đã xóa)') ?></td><td><b><?= e($r['action']) ?></b></td><td><?= e($r['detail']) ?></td><td><small><?= e($r['ip']) ?></small></td></tr><?php endforeach ?></table></div>
<?php if ($more): ?><p><a class="btn" href="?last=<?= end($rows)['id'] ?>">Trang sau »</a></p><?php endif ?>
<?php admin_footer();
