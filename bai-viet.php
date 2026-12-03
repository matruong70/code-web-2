<?php
require 'config.php'; $pdo = db();
// Hiển thị nội dung: "## " = tiêu đề phần, "- " = gạch đầu dòng, còn lại là đoạn văn
function render_article(string $t): string {
    $out = ''; $ul = false;
    foreach (preg_split('/\R/u', trim($t)) as $line) {
        $line = trim($line);
        if ($line === '') continue;
        if (preg_match('/^[-•*]\s+(.+)$/u', $line, $m)) { if (!$ul) { $out .= '<ul>'; $ul = true; } $out .= '<li>' . e($m[1]) . '</li>'; continue; }
        if ($ul) { $out .= '</ul>'; $ul = false; }
        if (preg_match('/^##\s+(.+)$/u', $line, $m)) $out .= '<h2>' . e($m[1]) . '</h2>';
        else $out .= '<p>' . e($line) . '</p>';
    }
    return $out . ($ul ? '</ul>' : '');
}
$id = (int)($_GET['id'] ?? 0); $a = null;
try {
    $st = $pdo->prepare('SELECT a.id,a.topic,a.title,a.excerpt,a.body,a.author,a.created_at,a.post_id,COALESCE(a.image,p.image) AS image,
            p.title AS p_title,p.price AS p_price,p.unit AS p_unit,p.image AS p_image,p.status AS p_status
        FROM articles a LEFT JOIN posts p ON p.id=a.post_id WHERE a.id=? AND a.status=1');
    $st->execute([$id]); $a = $st->fetch();
} catch (Throwable $ex) { $a = null; }
if (!$a) {
    http_response_code(404); header_html('Không tìm thấy bài viết', 'bv'); ?>
    <div class="wrap page"><div class="empty"><p>Bài viết không tồn tại hoặc đã bị gỡ.</p><a class="btn-primary" href="tin-tuc.php">Xem các bài viết khác</a></div></div>
    <?php footer_html(); exit;
}
$others = $pdo->prepare('SELECT a.id,a.title,a.topic,a.created_at,COALESCE(a.image,p.image) AS image FROM articles a LEFT JOIN posts p ON p.id=a.post_id WHERE a.status=1 AND a.id<>? ORDER BY (a.topic=?) DESC, a.id DESC LIMIT 3');
$others->execute([$id, $a['topic']]); $others = $others->fetchAll();
$mins = max(1, (int)ceil(mb_strlen((string)$a['body']) / 900));
header_html($a['title'], 'bv'); ?>
<div class="wrap page">
  <nav class="crumb" aria-label="Đường dẫn">
    <a href="index.php">Trang chủ</a><span>›</span><a href="tin-tuc.php">Bài viết</a><span>›</span><a href="tin-tuc.php?cm=<?= e($a['topic']) ?>"><?= e(TOPICS[$a['topic']] ?? '') ?></a><span>›</span><b><?= e($a['title']) ?></b>
  </nav>

  <article class="art">
    <header>
      <a class="tag" href="tin-tuc.php?cm=<?= e($a['topic']) ?>"><?= e(TOPICS[$a['topic']] ?? '') ?></a>
      <h1><?= e($a['title']) ?></h1>
      <div class="art-meta"><span class="av"><?= logo_mark(34, 'ar') ?></span><b><?= e((string)$a['author']) ?></b><span><?= date('d/m/Y', strtotime($a['created_at'])) ?></span><span>Đọc khoảng <?= $mins ?> phút</span></div>
    </header>
    <?php if (!empty($a['image'])): ?>
      <figure class="art-hero has" style="--bg:url('<?= e($a['image']) ?>')"><img src="<?= e($a['image']) ?>" alt="<?= e($a['title']) ?>"></figure>
    <?php endif ?>
    <p class="art-lead"><?= e((string)$a['excerpt']) ?></p>
    <div class="art-body"><?= render_article((string)$a['body']) ?></div>

    <?php if ($a['post_id'] && (int)$a['p_status'] === 1): ?>
    <aside class="art-product">
      <?php if ($a['p_image']): ?><span class="ap-img has" style="--bg:url('<?= e($a['p_image']) ?>')"><img src="<?= e($a['p_image']) ?>" alt=""></span><?php endif ?>
      <div><small>Sản phẩm trong bài</small><b><?= e($a['p_title']) ?></b>
        <span class="price"><?= (int)$a['p_price'] > 0 ? vnd((int)$a['p_price']) . 'đ' : 'Liên hệ' ?><span>/<?= e($a['p_unit']) ?></span></span></div>
      <a class="btn-primary" href="san-pham.php?id=<?= (int)$a['post_id'] ?>">Xem sản phẩm</a>
    </aside>
    <?php endif ?>
    <p class="art-note">Thông tin trong bài mang tính tham khảo; giá và chất lượng cụ thể vui lòng xác nhận trực tiếp với người bán.</p>
  </article>

  <?php if ($others): ?>
  <section class="gap-top"><div class="head"><h2 class="rel-t">Bài viết khác</h2><a class="more" href="tin-tuc.php">Xem tất cả →</a></div>
    <div class="grid3"><?php foreach ($others as $o): $u = 'bai-viet.php?id=' . (int)$o['id']; ?>
      <article class="card">
        <?php if ($o['image']): ?><a class="img has" href="<?= $u ?>" style="--bg:url('<?= e($o['image']) ?>')"><img src="<?= e($o['image']) ?>" alt="" loading="lazy"></a><?php endif ?>
        <div class="body"><span class="tag"><?= e(TOPICS[$o['topic']] ?? '') ?></span><h3><a href="<?= $u ?>"><?= e($o['title']) ?></a></h3><div class="date"><?= date('d/m/Y', strtotime($o['created_at'])) ?></div></div>
      </article>
    <?php endforeach ?></div>
  </section>
  <?php endif ?>
</div>
<?php footer_html();
