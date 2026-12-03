<?php
require __DIR__ . '/_layout.php'; $pdo = db();
$ps = $pdo->query("SELECT COUNT(*) total, SUM(status=0) pending, SUM(status=1) ok, SUM(status=2) bad, SUM(created_at>=CURDATE()) today FROM posts")->fetch();
$us = $pdo->query("SELECT COUNT(*) total, SUM(role='admin') admins, SUM(status=0) locked, SUM(created_at>=CURDATE()) today FROM users")->fetch();
$bycat = $pdo->query("SELECT c.name, COUNT(p.id) n FROM categories c LEFT JOIN posts p ON p.category_id=c.id AND p.status=1 GROUP BY c.id,c.name ORDER BY n DESC")->fetchAll();
$pend = $pdo->query("SELECT id,title,seller_name,created_at FROM posts WHERE status=0 ORDER BY id DESC LIMIT 6")->fetchAll();
$newu = $pdo->query("SELECT name,email,created_at FROM users ORDER BY id DESC LIMIT 6")->fetchAll();
$max = max(1, ...array_column($bycat, 'n') ?: [1]);
admin_header('Tổng quan', 'index'); ?>
<div class="cards">
  <a class="card warn" href="tin-dang.php?s=0"><small>Tin chờ duyệt</small><b><?= (int)$ps['pending'] ?></b></a>
  <div class="card"><small>Tin đang hiển thị</small><b><?= (int)$ps['ok'] ?></b></div>
  <div class="card"><small>Tin mới hôm nay</small><b><?= (int)$ps['today'] ?></b></div>
  <div class="card"><small>Người dùng</small><b><?= (int)$us['total'] ?></b><em>+<?= (int)$us['today'] ?> hôm nay · <?= (int)$us['locked'] ?> bị khóa</em></div>
</div>
<div class="two-col">
  <section class="box"><h2>Tin chờ duyệt mới nhất</h2>
    <?php if (!$pend): ?><p class="mute">Không có tin nào đang chờ. 🎉</p><?php endif ?>
    <table><?php foreach ($pend as $r): ?><tr><td><b><?= e($r['title']) ?></b><br><small><?= e($r['seller_name']) ?> · <?= date('d/m H:i', strtotime($r['created_at'])) ?></small></td><td class="r"><a class="btn sm" href="tin-dang.php?s=0">Xử lý</a></td></tr><?php endforeach ?></table></section>
  <section class="box"><h2>Tin hiển thị theo danh mục</h2>
    <?php foreach ($bycat as $c): ?><div class="bar"><span><?= e($c['name']) ?></span><i style="width:<?= round($c['n'] / $max * 100) ?>%"></i><b><?= (int)$c['n'] ?></b></div><?php endforeach ?></section>
  <section class="box"><h2>Thành viên mới</h2>
    <table><?php foreach ($newu as $r): ?><tr><td><b><?= e($r['name']) ?></b><br><small><?= e($r['email']) ?></small></td><td class="r"><small><?= date('d/m/Y', strtotime($r['created_at'])) ?></small></td></tr><?php endforeach ?></table></section>
  <section class="box"><h2>Thống kê tin</h2>
    <table><tr><td>Tổng số tin</td><td class="r"><b><?= (int)$ps['total'] ?></b></td></tr><tr><td>Bị từ chối</td><td class="r"><b><?= (int)$ps['bad'] ?></b></td></tr><tr><td>Quản trị viên</td><td class="r"><b><?= (int)$us['admins'] ?></b></td></tr></table></section>
</div>
<?php admin_footer();
