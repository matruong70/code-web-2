<?php
require 'config.php'; $pdo = db();
$cats = visible_cats($pdo);
$slug = $_GET['cat'] ?? ''; $q = trim($_GET['q'] ?? ''); $last = (int)($_GET['last'] ?? 0);
$per = 12; $where = ['p.status = 1']; $args = [];
$catName = 'Tin và sản phẩm mới';
// Chỉ lấy tin thuộc các danh mục đang hiển thị
$ids = array_column($cats, 'id') ?: [0];
$where[] = 'p.category_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')'; $args = array_merge($args, $ids);
foreach ($cats as $c) if ($c['slug'] === $slug) { $where[] = 'p.category_id = ?'; $args[] = $c['id']; $catName = $c['name']; }
if ($q !== '') { $where[] = 'MATCH(p.title,p.description) AGAINST(? IN NATURAL LANGUAGE MODE)'; $args[] = $q; }
if ($last > 0) { $where[] = 'p.id < ?'; $args[] = $last; }   // keyset pagination, không dùng OFFSET
// Chỉ lấy cột cần thiết (không SELECT *), +1 dòng để biết còn trang sau
$sql = 'SELECT p.id,p.title,p.price,p.unit,p.province,p.seller_name,p.created_at,p.category_id,p.image FROM posts p
        WHERE ' . implode(' AND ', $where) . ' ORDER BY p.id DESC LIMIT ' . ($per + 1);
$st = $pdo->prepare($sql); $st->execute($args); $rows = $st->fetchAll();
$more = count($rows) > $per; $rows = array_slice($rows, 0, $per);
$slugById = array_column($cats, 'slug', 'id');
$heading = $q !== '' ? 'Kết quả cho “' . $q . '”' : $catName;
$prices = market_prices(); $w = weather_now();
// Bài viết mới (chỉ hiện ở trang đầu, khi chưa lọc/tìm kiếm)
$news = [];
if ($slug === '' && $q === '' && $last === 0) {
    try { $news = $pdo->query('SELECT a.id,a.topic,a.title,a.created_at,COALESCE(a.image,p.image) AS image FROM articles a LEFT JOIN posts p ON p.id=a.post_id WHERE a.status=1 ORDER BY a.id DESC LIMIT 3')->fetchAll(); }
    catch (Throwable $ex) { $news = []; }
}
header_html($catName, 'home'); ?>

<div class="wrap layout">
  <?php sidebar_left($cats, $slug) ?>

  <main id="tin-rao" data-feed data-unit="tin" tabindex="-1" aria-label="Danh sách tin và sản phẩm">
    <div class="stats">
      <div class="stat"><span class="si"><?= icon('trend', 22) ?></span><div><small><?= e(mb_strtoupper($prices[0][0])) ?></small><b><?= vnd($prices[0][1]) ?> <?= e($prices[0][2]) ?></b></div></div>
      <div class="stat"><span class="si blue"><?= icon('cloud', 22) ?></span><div><small><?= e(mb_strtoupper($w['place'])) ?></small><b><?= $w['temp'] ?>°C</b><em>Độ ẩm <?= $w['humidity'] ?>%</em></div></div>
    </div>

    <a class="compose" href="dang-tin.php">
      <span class="plus"><?= icon('plus', 22) ?></span>
      <span><b>Bạn có nông sản cần bán?</b><small>Đăng tin miễn phí, người mua liên hệ trực tiếp.</small></span>
    </a>

    <?php if ($news): ?>
    <section class="panel news-strip">
      <h2 class="ph"><span class="pi"><?= icon('news', 18) ?></span>Bài viết &amp; báo cáo mới<a class="more" href="tin-tuc.php">Xem tất cả →</a></h2>
      <?php foreach ($news as $n): $u = 'bai-viet.php?id=' . (int)$n['id']; ?>
      <a class="ns-row" href="<?= $u ?>">
        <span class="ns-img <?= $n['image'] ? 'has' : '' ?>" <?= $n['image'] ? 'style="--bg:url(\'' . e($n['image']) . '\')"' : '' ?>><?= $n['image'] ? '<img src="' . e($n['image']) . '" alt="" loading="lazy">' : icon('news', 28) ?></span>
        <span><small><?= e(TOPICS[$n['topic']] ?? '') ?> · <?= date('d/m/Y', strtotime($n['created_at'])) ?></small><b><?= e($n['title']) ?></b></span>
      </a>
      <?php endforeach ?>
    </section>
    <?php endif ?>

    <div class="head"><h1><?= e($heading) ?></h1><span class="count"><?= count($rows) ?><?= $more ? '+' : '' ?> tin</span></div>

    <?php if (!$rows): ?>
      <div class="empty"><p>Chưa có tin phù hợp. Thử từ khóa khác hoặc là người đầu tiên đăng tin ở mục này.</p><a class="btn-primary" href="dang-tin.php">Đăng tin ngay</a></div>
    <?php endif ?>

    <div class="grid" data-items><?php foreach ($rows as $r): $s = $slugById[$r['category_id']] ?? ''; $hasImg = img_ok($r['image'] ?? null); ?>
      <article class="card">
        <a class="img t<?= (int)$r['category_id'] % 6 ?><?= $hasImg ? ' has' : '' ?>" href="san-pham.php?id=<?= (int)$r['id'] ?>" aria-label="<?= e($r['title']) ?>"<?= $hasImg ? ' style="--bg:url(\'' . e($r['image']) . '\')"' : '' ?>>
          <?php if ($hasImg): ?><img src="<?= e($r['image']) ?>" alt="<?= e($r['title']) ?>" loading="lazy"><?php else: ?><?= cat_icon($s, 52) ?><?php endif ?>
        </a>
        <div class="body">
          <span class="tag"><?= e($cats[array_search($r['category_id'], array_column($cats, 'id'))]['name'] ?? '') ?></span>
          <h3><a href="san-pham.php?id=<?= (int)$r['id'] ?>"><?= e($r['title']) ?></a></h3>
          <div class="price"><?= vnd((int)$r['price']) ?>đ<span>/<?= e($r['unit']) ?></span></div>
          <div class="meta"><?= icon('pin', 14) ?><?= e($r['province']) ?></div>
          <div class="meta"><?= icon('user', 14) ?><?= e($r['seller_name']) ?></div>
          <div class="date"><?= date('d/m/Y', strtotime($r['created_at'])) ?></div>
          <a class="card-more" href="san-pham.php?id=<?= (int)$r['id'] ?>">Xem chi tiết <?= icon('arrow', 14) ?></a>
        </div>
      </article>
    <?php endforeach ?></div>

    <?php if ($more): $next = ['last' => end($rows)['id']] + array_filter(['cat' => $slug, 'q' => $q]); ?>
    <p class="pager"><a class="btn-primary" href="?<?= e(http_build_query($next)) ?>#tin-rao">Xem thêm tin</a></p><?php endif ?>
  </main>

  <?php sidebar_right() ?>
</div>
<?php footer_html();
