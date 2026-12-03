<?php
require 'config.php'; $pdo = db();

// Mô tả: dòng bắt đầu bằng "- " thành gạch đầu dòng, dòng còn lại thành đoạn văn
function render_desc(string $t): string {
    $out = ''; $ul = false;
    foreach (preg_split('/\R/u', trim($t)) as $line) {
        $line = trim($line); if ($line === '') continue;
        if (preg_match('/^[-•*]\s+(.+)$/u', $line, $m)) { if (!$ul) { $out .= '<ul>'; $ul = true; } $out .= '<li>' . e($m[1]) . '</li>'; }
        else { if ($ul) { $out .= '</ul>'; $ul = false; } $out .= '<p>' . e($line) . '</p>'; }
    }
    return $out . ($ul ? '</ul>' : '');
}
function time_ago(string $dt): string {
    $t = strtotime($dt); if (!$t) return '';
    $d = max(0, time() - $t);
    if ($d < 3600)       return max(1, (int)($d / 60)) . ' phút trước';
    if ($d < 86400)      return (int)($d / 3600) . ' giờ trước';
    if ($d < 86400 * 30) return (int)($d / 86400) . ' ngày trước';
    if ($d < 86400 * 365) return (int)($d / (86400 * 30)) . ' tháng trước';
    return (int)($d / (86400 * 365)) . ' năm trước';
}
function initial(string $name): string {
    $parts = preg_split('/\s+/u', trim($name)) ?: []; $w = (string)end($parts);
    return $w === '' ? '?' : mb_strtoupper(mb_substr($w, 0, 1));
}
// Thẻ sản phẩm nhỏ dùng cho "Sản phẩm cùng người bán" và "Sản phẩm cùng danh mục"
function pd_card(array $r): string {
    $im = img_ok($r['image'] ?? null) ? $r['image'] : null; $id = (int)$r['id'];
    $h  = '<article class="card"><a class="img t' . ((int)$r['category_id'] % 6) . ($im ? ' has' : '') . '" href="san-pham.php?id=' . $id . '" aria-label="' . e($r['title']) . '"' . ($im ? ' style="--bg:url(\'' . e($im) . '\')"' : '') . '>';
    $h .= $im ? '<img src="' . e($im) . '" alt="' . e($r['title']) . '" loading="lazy">' : cat_icon((string)($r['cslug'] ?? ''), 52);
    $h .= '</a><div class="body"><h3><a href="san-pham.php?id=' . $id . '">' . e($r['title']) . '</a></h3>';
    $h .= '<div class="price">' . ((int)$r['price'] > 0 ? vnd((int)$r['price']) . 'đ<span>/' . e($r['unit']) . '</span>' : 'Liên hệ') . '</div>';
    if (!empty($r['province'])) $h .= '<div class="meta">' . icon('pin', 14) . e($r['province']) . '</div>';
    return $h . '</div></article>';
}

$GUIDES = [
    'rau-cu-qua' => ['Bảo quản' => 'Để nơi khô ráo, thoáng mát; rau lá bọc giấy ẩm, cất ngăn mát và dùng trong vài ngày.', 'Cách dùng' => 'Rửa sạch trước khi chế biến. Phù hợp luộc, xào, nấu canh hoặc làm nguyên liệu chế biến.', 'Đặt hàng' => 'Rau củ được thu hoạch theo đơn, nên báo trước để người bán chuẩn bị hàng tươi.'],
    'trai-cay'   => ['Bảo quản' => 'Để nơi thoáng mát, tránh nắng, không chồng nhiều lớp; ngăn mát tủ lạnh giúp giữ được lâu hơn.', 'Cách dùng' => 'Rửa sạch, gọt hoặc bóc vỏ và dùng ngay để giữ độ ngọt, độ giòn.', 'Đặt hàng' => 'Hỏi người bán về cỡ quả và cách đóng gói (thùng, lưới, hộp quà) trước khi chốt đơn.'],
    'lua-gao'    => ['Bảo quản' => 'Đựng trong túi hoặc thùng kín, đặt nơi khô ráo, tránh ẩm mốc và côn trùng.', 'Cách dùng' => 'Sơ chế sạch trước khi dùng; tùy sản phẩm có thể nấu xôi, nấu chè, rang hoặc luộc.', 'Đặt hàng' => 'Hàng đóng túi theo cân; mua số lượng lớn nên thỏa thuận giá sỉ với người bán.'],
    'dac-san'    => ['Bảo quản' => 'Giữ nơi khô ráo, thoáng mát hoặc ngăn mát tủ lạnh; sau khi mở bao bì nên dùng sớm.', 'Cách dùng' => 'Thịt, lạp xưởng cần chế biến chín; măng và nấm khô nên ngâm nở rồi nấu kỹ trước khi dùng.', 'Đặt hàng' => 'Đặc sản có thể đóng gói theo cân hoặc hộp quà; hỏi người bán về hạn dùng và cách vận chuyển.'],
];

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT p.id,p.title,p.description,p.price,p.unit,p.province,p.seller_name,p.phone,p.image,p.created_at,p.category_id,c.name cat,c.slug cslug
    FROM posts p JOIN categories c ON c.id=p.category_id WHERE p.id=? AND p.status=1 AND c.is_active=1');
$st->execute([$id]); $p = $st->fetch();
if (!$p) {
    http_response_code(404); header_html('Không tìm thấy', 'home'); ?>
    <div class="wrap page"><div class="empty"><p>Sản phẩm không tồn tại hoặc đã bị gỡ.</p><a class="btn-primary" href="index.php">Về trang chủ</a></div></div>
    <?php footer_html(); exit;
}
if (!img_ok($p['image'] ?? null)) $p['image'] = null;

// Bộ ảnh: ảnh đại diện đứng đầu, các ảnh phụ (bảng post_images) hiện tiếp theo
$extra = [];
try {
    $q = $pdo->prepare('SELECT image FROM post_images WHERE post_id=? ORDER BY sort_order,id'); $q->execute([$id]);
    $extra = array_column($q->fetchAll(), 'image');
} catch (Throwable $ex) { /* chưa tạo bảng post_images */ }
$imgs = array_values(array_filter(array_unique(array_filter(array_merge([$p['image']], $extra))), 'img_ok'));

$tel = preg_replace('/\D/', '', (string)$p['phone']);
$hasPrice = (int)$p['price'] > 0;
$priceTxt = $hasPrice ? vnd((int)$p['price']) . 'đ' : 'Liên hệ';
$isNew = (time() - (int)strtotime($p['created_at'])) < 86400 * 3;

// Người bán: số tin đang đăng + tin khác của cùng người bán (nhận diện theo số điện thoại)
$sellerCount = 1; $sellerPosts = [];
if ($tel !== '') {
    try {
        $c = $pdo->prepare('SELECT COUNT(*) FROM posts p JOIN categories c ON c.id=p.category_id WHERE p.phone=? AND p.status=1 AND c.is_active=1'); $c->execute([$p['phone']]); $sellerCount = max(1, (int)$c->fetchColumn());
        $s = $pdo->prepare('SELECT p.id,p.title,p.price,p.unit,p.province,p.image,p.category_id,c.slug cslug FROM posts p JOIN categories c ON c.id=p.category_id
            WHERE p.phone=? AND p.status=1 AND c.is_active=1 AND p.id<>? ORDER BY p.id DESC LIMIT 4'); $s->execute([$p['phone'], $id]); $sellerPosts = $s->fetchAll();
    } catch (Throwable $ex) {}
}
// Sản phẩm cùng danh mục (loại trừ tin đã hiện ở "cùng người bán")
$skip = array_merge([$id], array_column($sellerPosts, 'id'));
$in = implode(',', array_fill(0, count($skip), '?'));
$rel = $pdo->prepare("SELECT p.id,p.title,p.price,p.unit,p.province,p.image,p.category_id,c.slug cslug FROM posts p JOIN categories c ON c.id=p.category_id
    WHERE p.category_id=? AND p.status=1 AND p.id NOT IN ($in) ORDER BY p.id DESC LIMIT 8");
$rel->execute(array_merge([$p['category_id']], $skip)); $rel = $rel->fetchAll();

// Sản phẩm liền trước / liền sau trong cùng danh mục (để xem lần lượt từng mặt hàng)
$pv = $pdo->prepare('SELECT id,title FROM posts WHERE category_id=? AND status=1 AND id>? ORDER BY id ASC LIMIT 1'); $pv->execute([$p['category_id'], $id]); $pv = $pv->fetch();
$nx = $pdo->prepare('SELECT id,title FROM posts WHERE category_id=? AND status=1 AND id<? ORDER BY id DESC LIMIT 1'); $nx->execute([$p['category_id'], $id]); $nx = $nx->fetch();

$g = $GUIDES[$p['cslug']] ?? $GUIDES['dac-san'];
$descHtml = render_desc((string)$p['description']);

// Dữ liệu có cấu trúc (SEO)
$ld = ['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $p['title'], 'category' => $p['cat'],
    'description' => mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)$p['description']))) ?: ($p['title'] . ' - ' . $p['province']), 0, 300),
    'image' => array_map(fn($im) => site_url($im), $imgs)];
if ($hasPrice) $ld['offers'] = ['@type' => 'Offer', 'priceCurrency' => 'VND', 'price' => (int)$p['price'], 'availability' => 'https://schema.org/InStock',
    'url' => site_url('san-pham.php?id=' . $id), 'seller' => ['@type' => 'Person', 'name' => $p['seller_name']]];

header_html($p['title'], 'home'); ?>
<style>@media(max-width:860px){.float-contact{display:none!important}.sn{bottom:92px!important}}</style>
<div class="wrap page pd">
  <nav class="crumb" aria-label="Đường dẫn">
    <a href="index.php">Trang chủ</a><span>›</span><a href="index.php?cat=<?= e($p['cslug']) ?>#tin-rao"><?= e($p['cat']) ?></a><span>›</span><b><?= e($p['title']) ?></b>
  </nav>

  <!-- ===== Khối đầu: ảnh + thông tin chính ===== -->
  <section class="pd-top">
    <div class="pd-gal">
      <div class="gal-main t<?= (int)$p['category_id'] % 6 ?><?= $imgs ? ' has zoom' : '' ?>"<?= $imgs ? ' style="--bg:url(\'' . e($imgs[0]) . '\')"' : '' ?>>
        <?php if ($imgs): ?>
          <img id="gmain" src="<?= e($imgs[0]) ?>" alt="<?= e($p['title']) ?>">
          <?php if (count($imgs) > 1): ?>
            <button type="button" class="gnav prev" aria-label="Ảnh trước">‹</button>
            <button type="button" class="gnav next" aria-label="Ảnh sau">›</button>
          <?php endif ?>
          <span class="gcount"><b id="gcur">1</b>/<?= count($imgs) ?></span>
          <span class="gzoom" aria-hidden="true"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3M11 8v6M8 11h6"/></svg>Bấm để phóng to</span>
        <?php else: ?><?= cat_icon($p['cslug'], 96) ?><?php endif ?>
      </div>
      <?php if (count($imgs) > 1): ?>
      <div class="thumbs"><?php foreach ($imgs as $i => $im): ?>
        <button type="button" class="th<?= $i === 0 ? ' on' : '' ?>" data-src="<?= e($im) ?>" aria-label="Xem ảnh <?= $i + 1 ?>"><img src="<?= e($im) ?>" alt="" loading="lazy"></button>
      <?php endforeach ?></div>
      <?php endif ?>
    </div>

    <div class="pd-sum">
      <div class="pd-badges"><a class="tag" href="index.php?cat=<?= e($p['cslug']) ?>#tin-rao"><?= e($p['cat']) ?></a><?php if ($isNew): ?><span class="pd-new">Mới đăng</span><?php endif ?></div>
      <h1><?= e($p['title']) ?></h1>
      <div class="pd-price"><b><?= $priceTxt ?></b><?php if ($hasPrice): ?><span>/<?= e($p['unit']) ?></span><?php endif ?></div>
      <ul class="pd-meta">
        <li><?= icon('pin', 16) ?><span><?= e($p['province']) ?></span></li>
        <li><?= icon('clock', 16) ?><span>Đăng <?= e(time_ago($p['created_at'])) ?> · <?= date('d/m/Y', strtotime($p['created_at'])) ?></span></li>
        <li><?= icon('layers', 16) ?><span>Mã tin #<?= (int)$p['id'] ?></span></li>
      </ul>

      <div class="pd-seller">
        <span class="pd-av" aria-hidden="true"><?= e(initial((string)$p['seller_name'])) ?></span>
        <div><b><?= e($p['seller_name']) ?></b><small>Người bán · đang đăng <?= $sellerCount ?> tin</small></div>
        <a class="pd-tel" href="tel:<?= e($tel) ?>"><?= icon('phone', 15) ?><?= e($p['phone']) ?></a>
      </div>

      <div class="pd-cta">
        <a class="btn-primary" href="tel:<?= e($tel) ?>"><?= icon('phone', 17) ?> Gọi ngay</a>
        <a class="pd-zalo" href="https://zalo.me/<?= e($tel) ?>" target="_blank" rel="noopener"><?= icon('chat', 17) ?> Nhắn Zalo</a>
        <button type="button" class="pd-ghost" data-copy="<?= e($p['phone']) ?>" title="Sao chép số điện thoại"><?= icon('copy', 16) ?><span>Sao chép số</span></button>
        <button type="button" class="pd-ghost" id="pd-share" title="Chia sẻ tin này"><?= icon('share', 16) ?><span>Chia sẻ</span></button>
      </div>
      <p class="pd-say">Hãy nói bạn xem tin trên <b><?= e(SITE_NAME) ?></b> khi liên hệ người bán.</p>

      <ul class="pd-trust">
        <li><?= icon('phone', 18) ?><div><b>Liên hệ trực tiếp</b><small>Gọi hoặc nhắn Zalo cho người bán</small></div></li>
        <li><?= icon('scale', 18) ?><div><b>Thỏa thuận minh bạch</b><small>Chốt giá, phí giao trước khi đặt</small></div></li>
        <li><?= icon('shield', 18) ?><div><b>Kiểm tra khi nhận hàng</b><small>Hạn chế chuyển khoản trước</small></div></li>
      </ul>
    </div>
  </section>

  <!-- ===== Nội dung chi tiết + cột liên hệ ===== -->
  <div class="pd-body">
    <div class="pd-main">
      <nav class="pd-tabs" aria-label="Mục lục trang">
        <a href="#mo-ta" class="on">Mô tả</a><a href="#thong-tin">Thông tin</a><a href="#bao-quan">Bảo quản &amp; cách dùng</a><a href="#luu-y">Lưu ý khi mua</a>
      </nav>

      <section class="pd-sec" id="mo-ta"><h2><i><?= icon('news', 18) ?></i>Mô tả sản phẩm</h2>
        <div class="desc rich"><?= $descHtml ?: '<p class="mute">Người bán chưa thêm mô tả. Hãy gọi hoặc nhắn Zalo để hỏi thêm về sản phẩm.</p>' ?></div></section>

      <section class="pd-sec" id="thong-tin"><h2><i><?= icon('layers', 18) ?></i>Thông tin chi tiết</h2>
        <dl class="spec pd-spec">
          <div><dt>Danh mục</dt><dd><a href="index.php?cat=<?= e($p['cslug']) ?>#tin-rao"><?= e($p['cat']) ?></a></dd></div>
          <div><dt>Giá bán</dt><dd><?= $hasPrice ? vnd((int)$p['price']) . 'đ/' . e($p['unit']) : 'Liên hệ' ?></dd></div>
          <div><dt>Đơn vị tính</dt><dd><?= e($p['unit']) ?></dd></div>
          <div><dt>Xuất xứ</dt><dd><?= e($p['province']) ?></dd></div>
          <div><dt>Người bán</dt><dd><?= e($p['seller_name']) ?></dd></div>
          <div><dt>Điện thoại / Zalo</dt><dd><a href="tel:<?= e($tel) ?>"><?= e($p['phone']) ?></a></dd></div>
          <div><dt>Ngày đăng</dt><dd><?= date('d/m/Y', strtotime($p['created_at'])) ?></dd></div>
          <div><dt>Mã tin</dt><dd>#<?= (int)$p['id'] ?></dd></div>
        </dl></section>

      <section class="pd-sec" id="bao-quan"><h2><i><?= icon('sprout', 18) ?></i>Bảo quản và cách dùng</h2>
        <div class="guide"><?php foreach ($g as $k => $v): ?><div><b><?= e($k) ?></b><p><?= e($v) ?></p></div><?php endforeach ?></div></section>

      <section class="pd-sec" id="luu-y"><h2><i><?= icon('shield', 18) ?></i>Lưu ý khi mua hàng</h2>
        <ul class="tips">
          <li>Xem kỹ ảnh và mô tả, hỏi người bán về chất lượng, số lượng và xuất xứ thực tế.</li>
          <li>Thỏa thuận rõ giá, phí vận chuyển và thời gian giao hàng trước khi đặt.</li>
          <li>Kiểm tra hàng khi nhận; hạn chế chuyển khoản trước cho người bán chưa quen biết.</li>
          <li>Thấy tin có dấu hiệu lừa đảo, hãy báo cho quản trị viên qua mục <a href="lien-he.php">Liên hệ</a>.</li>
        </ul></section>
    </div>

    <aside class="pd-aside" aria-label="Liên hệ người bán">
      <div class="pd-card">
        <div class="pd-ct">Liên hệ người bán</div>
        <div class="pd-seller pd-seller-s">
          <span class="pd-av" aria-hidden="true"><?= e(initial((string)$p['seller_name'])) ?></span>
          <div><b><?= e($p['seller_name']) ?></b><small><?= e($p['province']) ?></small></div>
        </div>
        <div class="pd-aprice"><b><?= $priceTxt ?></b><?php if ($hasPrice): ?><span>/<?= e($p['unit']) ?></span><?php endif ?></div>
        <a class="btn-primary wide" href="tel:<?= e($tel) ?>"><?= icon('phone', 17) ?> Gọi <?= e($p['phone']) ?></a>
        <a class="pd-zalo wide" href="https://zalo.me/<?= e($tel) ?>" target="_blank" rel="noopener"><?= icon('chat', 17) ?> Nhắn Zalo</a>
        <button type="button" class="pd-ghost wide" data-copy="<?= e($p['phone']) ?>"><?= icon('copy', 16) ?><span>Sao chép số điện thoại</span></button>
      </div>
      <div class="pd-card pd-help">
        <div class="pd-ct">Cần hỗ trợ?</div>
        <p>Gặp vấn đề khi liên hệ người bán hoặc muốn báo tin sai sự thật, hãy liên hệ ban quản trị.</p>
        <a class="lk" href="lien-he.php">Gửi liên hệ →</a> <span class="mute"> · </span> <a class="lk" href="https://zalo.me/<?= e(SITE_ZALO) ?>" target="_blank" rel="noopener">Zalo <?= e(SITE_PHONE) ?></a>
      </div>
    </aside>
  </div>

  <?php if ($pv || $nx): ?>
  <nav class="pd-nav" aria-label="Chuyển sản phẩm">
    <?php if ($pv): ?><a class="prev" href="san-pham.php?id=<?= (int)$pv['id'] ?>"><small>← Sản phẩm trước</small><b><?= e($pv['title']) ?></b></a><?php else: ?><span></span><?php endif ?>
    <?php if ($nx): ?><a class="next" href="san-pham.php?id=<?= (int)$nx['id'] ?>"><small>Sản phẩm sau →</small><b><?= e($nx['title']) ?></b></a><?php endif ?>
  </nav>
  <?php endif ?>

  <?php if ($sellerPosts): ?>
  <section class="pd-more"><div class="head"><h2 class="rel-t">Sản phẩm khác của <?= e($p['seller_name']) ?></h2></div>
    <div class="grid"><?php foreach ($sellerPosts as $r) echo pd_card($r); ?></div></section>
  <?php endif ?>
  <?php if ($rel): ?>
  <section class="pd-more"><div class="head"><h2 class="rel-t">Sản phẩm cùng danh mục</h2><a class="more" href="index.php?cat=<?= e($p['cslug']) ?>#tin-rao">Xem tất cả →</a></div>
    <div class="grid"><?php foreach ($rel as $r) echo pd_card($r); ?></div></section>
  <?php endif ?>
</div>

<!-- Thanh liên hệ cố định trên điện thoại -->
<div class="pd-bar" role="region" aria-label="Liên hệ nhanh người bán">
  <div class="pd-bp"><b><?= $priceTxt ?></b><?php if ($hasPrice): ?><small>/<?= e($p['unit']) ?></small><?php endif ?></div>
  <a class="pd-zalo" href="https://zalo.me/<?= e($tel) ?>" target="_blank" rel="noopener"><?= icon('chat', 17) ?>Zalo</a>
  <a class="btn-primary" href="tel:<?= e($tel) ?>"><?= icon('phone', 17) ?>Gọi ngay</a>
</div>

<!-- Xem ảnh lớn -->
<div class="pd-lb" id="pd-lb" hidden role="dialog" aria-modal="true" aria-label="Xem ảnh lớn">
  <button type="button" class="pd-lbx" aria-label="Đóng">×</button>
  <button type="button" class="gnav prev" aria-label="Ảnh trước">‹</button>
  <img id="pd-lbimg" src="" alt=""><span class="pd-lbc" id="pd-lbc" aria-live="polite"></span>
  <button type="button" class="gnav next" aria-label="Ảnh sau">›</button>
</div>
<div class="pd-toast" id="pd-toast" role="status" aria-live="polite"></div>

<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<script>
(function(){
  var IM = <?= json_encode($imgs, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>, i = 0;
  var $ = function(id){ return document.getElementById(id); };
  var main = $('gmain'), cur = $('gcur'), th = [].slice.call(document.querySelectorAll('.th'));
  var toastEl = $('pd-toast'), tt;
  function toast(msg){ toastEl.textContent = msg; toastEl.classList.add('on'); clearTimeout(tt); tt = setTimeout(function(){ toastEl.classList.remove('on'); }, 1800); }

  /* Thư viện ảnh */
  function go(n){
    if (!main || !IM.length) return; i = (n + IM.length) % IM.length;
    main.src = IM[i]; main.parentNode.style.setProperty('--bg', "url('" + IM[i] + "')");
    th.forEach(function(t, k){ t.classList.toggle('on', k === i); }); if (cur) cur.textContent = i + 1;
    if (!lb.hidden) { lbimg.src = IM[i]; lbc.textContent = (i + 1) + ' / ' + IM.length; }
  }
  var lb = $('pd-lb'), lbimg = $('pd-lbimg'), lbc = $('pd-lbc');
  function openLb(){ lbimg.src = IM[i]; lbc.textContent = IM.length > 1 ? (i + 1) + ' / ' + IM.length : ''; lb.hidden = false; document.body.style.overflow = 'hidden'; lb.querySelector('.pd-lbx').focus(); }
  function closeLb(){ lb.hidden = true; document.body.style.overflow = ''; }
  th.forEach(function(t, k){ t.addEventListener('click', function(){ go(k); }); });
  document.querySelectorAll('.pd-gal .gnav').forEach(function(b){ b.addEventListener('click', function(e){ e.stopPropagation(); go(i + (b.classList.contains('prev') ? -1 : 1)); }); });
  lb.querySelectorAll('.gnav').forEach(function(b){ b.addEventListener('click', function(e){ e.stopPropagation(); go(i + (b.classList.contains('prev') ? -1 : 1)); }); });
  if (main) main.parentNode.addEventListener('click', function(e){ if (!e.target.closest('.gnav')) openLb(); });
  lb.addEventListener('click', function(e){ if (e.target === lb || e.target.classList.contains('pd-lbx')) closeLb(); });
  var sx = null;
  lb.addEventListener('touchstart', function(e){ sx = e.touches[0].clientX; }, { passive: true });
  lb.addEventListener('touchend', function(e){ if (sx === null) return; var dx = e.changedTouches[0].clientX - sx; sx = null; if (Math.abs(dx) > 50) go(i + (dx < 0 ? 1 : -1)); }, { passive: true });
  document.addEventListener('keydown', function(e){
    if (lb.hidden) return;
    if (e.key === 'Escape') closeLb(); else if (e.key === 'ArrowLeft') go(i - 1); else if (e.key === 'ArrowRight') go(i + 1);
  });

  /* Sao chép số điện thoại / chia sẻ */
  function copy(text, ok){
    function done(){ toast(ok); }
    if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(text).then(done, fallback); else fallback();
    function fallback(){ var t = document.createElement('textarea'); t.value = text; t.style.position = 'fixed'; t.style.opacity = '0'; document.body.appendChild(t); t.select();
      try { document.execCommand('copy'); done(); } catch (x) { toast('Không sao chép được, hãy chép thủ công'); } document.body.removeChild(t); }
  }
  document.querySelectorAll('[data-copy]').forEach(function(b){ b.addEventListener('click', function(){ copy(b.getAttribute('data-copy'), 'Đã sao chép số điện thoại'); }); });
  var sh = $('pd-share');
  if (sh) sh.addEventListener('click', function(){
    var data = { title: document.title, url: location.href };
    if (navigator.share) navigator.share(data).catch(function(){}); else copy(location.href, 'Đã sao chép liên kết');
  });

  /* Mục lục: tô sáng phần đang đọc */
  var tabs = [].slice.call(document.querySelectorAll('.pd-tabs a'));
  if (tabs.length && 'IntersectionObserver' in window) {
    var map = {}; tabs.forEach(function(a){ map[a.getAttribute('href').slice(1)] = a; });
    var io = new IntersectionObserver(function(es){
      es.forEach(function(en){ if (en.isIntersecting) { tabs.forEach(function(a){ a.classList.remove('on'); }); map[en.target.id].classList.add('on'); } });
    }, { rootMargin: '-25% 0px -65% 0px' });
    Object.keys(map).forEach(function(id){ var s = $(id); if (s) io.observe(s); });
  }
})();
</script>
<?php footer_html();
