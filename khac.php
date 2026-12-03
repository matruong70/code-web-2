<?php
require __DIR__ . '/info_layout.php';
header_html('Thông tin chung', 'khac'); ?>
<script>(function(){var m={'#gioi-thieu':'ve-chung-toi.php','#bao-mat':'chinh-sach-bao-mat.php','#dieu-khoan':'dieu-khoan.php','#lien-he-form':'lien-he.php'};if(m[location.hash])location.replace(m[location.hash]);})();</script>
<section class="info-hero"><div class="wrap">
  <nav class="crumb" aria-label="Đường dẫn"><a href="index.php">Trang chủ</a><span>›</span><b>Thông tin chung</b></nav>
  <h1>Thông tin chung</h1><p>Tìm hiểu về <?= e(SITE_NAME) ?>, quy định sử dụng và cách liên hệ với chúng tôi.</p>
</div></section>
<div class="wrap hub">
  <div class="hub-grid">
    <?php $ic = ['ve-chung-toi' => 'sprout', 'chinh-sach-bao-mat' => 'layers', 'dieu-khoan' => 'news', 'lien-he' => 'mail'];
    foreach (info_pages() as $k => [$href, $label, $hint, $pic]): ?>
      <a class="hub-card" href="<?= e($href) ?>"><span class="fi"><?= icon($pic, 24) ?></span><b><?= e($label) ?></b><p><?= e($hint) ?></p><em>Xem chi tiết →</em></a>
    <?php endforeach ?>
  </div>
  <h2 class="hub-h">Liên kết nhanh</h2>
  <div class="chips">
    <a href="index.php#tin-rao"><?= icon('store', 15) ?>Chợ nông sản</a><a href="thi-truong.php"><?= icon('trend', 15) ?>Giá thị trường</a><a href="ban-do-nong-vu.php"><?= icon('map', 15) ?>Bản đồ nông vụ</a>
    <a href="tin-tuc.php"><?= icon('news', 15) ?>Bài viết &amp; báo cáo</a><a href="hoi-dap.php"><?= icon('chat', 15) ?>Hỏi đáp</a><a href="dang-tin.php"><?= icon('plus', 15) ?>Đăng tin bán nông sản</a>
  </div>
</div>
<?php footer_html();
