<?php
require __DIR__ . '/_boot.php'; $u = a_require('admin'); $pdo = db();
$per = 30; $total = a_count('admin_activity'); [$page, $pages, $off] = a_page($total, $per);
$rows = $pdo->query("SELECT l.action,l.target,l.detail,l.ip,l.created_at,a.username FROM admin_activity l LEFT JOIN admin_users a ON a.id=l.admin_id ORDER BY l.id DESC LIMIT $per OFFSET $off")->fetchAll();
a_head('Nhật ký thao tác', 'logs'); ?>
<section class="card flush"><div class="tw"><table class="data">
  <thead><tr><th>Thời gian</th><th>Người thực hiện</th><th>Thao tác</th><th>Đối tượng</th><th>IP</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $l): ?>
  <tr><td class="nowrap"><?= e(date('d/m/Y H:i:s', strtotime($l['created_at']))) ?></td><td><?= e((string)$l['username'] ?: '—') ?></td><td><span class="code"><?= e($l['action']) ?></span></td><td><?= e($l['target']) ?> <small><?= e($l['detail']) ?></small></td><td class="nowrap"><small><?= e($l['ip']) ?></small></td></tr>
  <?php endforeach ?>
  <?php if (!$rows): ?><tr><td colspan="5" class="empty">Chưa có thao tác nào.</td></tr><?php endif ?>
  </tbody>
</table></div></section>
<?= a_pager($page, $pages) ?>
<?php a_foot();
