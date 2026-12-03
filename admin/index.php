<?php
require __DIR__ . '/_boot.php'; $u = a_require(); $pdo = db();
$p = a_pending();
$stat = [
    ['Sản phẩm đang hiển thị', a_count('posts', 'status=1'), 'products.php?status=1', 'box'],
    ['Tin chờ duyệt', $p['posts'], 'products.php?status=0', 'box'],
    ['Đánh giá & hỏi đáp chờ duyệt', $p['reviews'] + $p['answers'], 'reviews.php', 'star'],
    ['Bài viết chờ duyệt', $p['articles'], 'articles.php?status=0', 'news'],
];
// Tin đăng 14 ngày gần nhất
$days = []; for ($i = 13; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i day"))] = 0;
try {
    foreach ($pdo->query('SELECT DATE(created_at) d, COUNT(*) c FROM posts WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY DATE(created_at)')->fetchAll() as $r) if (isset($days[$r['d']])) $days[$r['d']] = (int)$r['c'];
} catch (Throwable $ex) {}
$max = max(1, max($days));
$pending = []; try { $pending = $pdo->query("SELECT p.id,p.title,COALESCE(p.seller_name,'') AS seller_name,p.created_at,c.name AS cat FROM posts p LEFT JOIN categories c ON c.id=p.category_id WHERE p.status=0 ORDER BY p.id DESC LIMIT 6")->fetchAll(); } catch (Throwable $ex) {}
$logs = []; try { $logs = $pdo->query('SELECT l.action,l.target,l.detail,l.created_at,a.username FROM admin_activity l LEFT JOIN admin_users a ON a.id=l.admin_id ORDER BY l.id DESC LIMIT 8')->fetchAll(); } catch (Throwable $ex) {}
a_head('Bảng điều khiển', 'dash'); ?>
<div class="stats">
<?php foreach ($stat as [$label, $n, $href, $ic]): ?>
  <a class="stat <?= $n > 0 && strpos($label, 'chờ') !== false ? 'alert' : '' ?>" href="<?= $href ?>"><span class="si"><?= a_i($ic, 22) ?></span><div><b><?= (int)$n ?></b><small><?= e($label) ?></small></div></a>
<?php endforeach ?>
</div>

<div class="cols2">
  <section class="card">
    <div class="ch"><h2>Tin chờ duyệt</h2><a class="more" href="products.php?status=0">Xem tất cả</a></div>
    <?php if (!$pending): ?><p class="empty">Không có tin nào đang chờ duyệt.</p><?php else: ?>
    <form method="post" action="products.php"><?= a_csrf_field() ?><input type="hidden" name="back" value="index.php">
    <ul class="list">
      <?php foreach ($pending as $r): ?>
      <li><div><a href="product_edit.php?id=<?= (int)$r['id'] ?>"><b><?= e($r['title']) ?></b></a><small><?= e($r['seller_name']) ?> · <?= e((string)$r['cat']) ?> · <?= e(a_ago($r['created_at'])) ?></small></div>
        <div class="acts"><button class="btn sm primary" name="single" value="<?= (int)$r['id'] ?>:approve"><?= a_i('check', 15) ?>Duyệt</button><button class="btn sm ghost" name="single" value="<?= (int)$r['id'] ?>:hide">Ẩn</button></div></li>
      <?php endforeach ?>
    </ul></form>
    <?php endif ?>
  </section>

  <section class="card">
    <div class="ch"><h2>Tin đăng 14 ngày qua</h2></div>
    <div class="bars" role="img" aria-label="Biểu đồ số tin đăng mỗi ngày">
      <?php foreach ($days as $d => $n): ?><div class="bar" title="<?= e(date('d/m', strtotime($d))) ?>: <?= $n ?> tin"><i style="height:<?= max(3, (int)round($n / $max * 100)) ?>%"></i><small><?= e(date('d', strtotime($d))) ?></small></div><?php endforeach ?>
    </div>
    <p class="hint">Tổng cộng <?= array_sum($days) ?> tin trong 14 ngày. Tổng số tin: <?= a_count('posts') ?>.</p>
  </section>
</div>

<?php if ($u['role'] === 'admin'): ?>
<section class="card">
  <div class="ch"><h2>Hoạt động gần đây</h2><a class="more" href="logs.php">Xem nhật ký</a></div>
  <?php if (!$logs): ?><p class="empty">Chưa có thao tác nào được ghi lại.</p><?php else: ?>
  <ul class="list tight"><?php foreach ($logs as $l): ?>
    <li><div><b><?= e((string)$l['username'] ?: 'Hệ thống') ?></b> <span class="code"><?= e($l['action']) ?></span> <small><?= e($l['target']) ?> <?= e($l['detail']) ?></small></div><small><?= e(a_ago($l['created_at'])) ?></small></li>
  <?php endforeach ?></ul><?php endif ?>
</section>
<?php endif ?>
<?php a_foot();
