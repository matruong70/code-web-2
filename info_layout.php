<?php
// Bố cục chung cho nhóm trang thông tin: Về chúng tôi, Chính sách bảo mật, Điều khoản dịch vụ, Liên hệ.
require_once __DIR__ . '/config.php';

const INFO_UPDATED = '30/11/2026';

// [file, tên, mô tả ngắn, icon]
function info_pages(): array {
    return [
        've-chung-toi'       => ['ve-chung-toi.php', 'Về chúng tôi', 'Sứ mệnh, cách hoạt động và cam kết', 'sprout'],
        'chinh-sach-bao-mat' => ['chinh-sach-bao-mat.php', 'Chính sách bảo mật', 'Dữ liệu nào được thu thập và bảo vệ ra sao', 'shield'],
        'dieu-khoan'         => ['dieu-khoan.php', 'Điều khoản dịch vụ', 'Quyền và trách nhiệm khi sử dụng', 'scale'],
        'lien-he'            => ['lien-he.php', 'Liên hệ', 'Góp ý, hỗ trợ, báo cáo vi phạm', 'mail'],
    ];
}

// Khối nút liên hệ nhanh (Zalo + gọi điện), dùng ở nhiều trang
function contact_buttons(): string {
    $tel = preg_replace('/\D/', '', SITE_PHONE);
    return '<div class="qc-btns"><a class="qc zalo" href="https://zalo.me/' . e(SITE_ZALO) . '" target="_blank" rel="noopener">' . icon('chat', 18) . 'Nhắn Zalo</a>'
         . '<a class="qc call" href="tel:' . e($tel) . '">' . icon('phone', 18) . 'Gọi ' . e(SITE_PHONE) . '</a></div>';
}

// Thẻ "Cần hỗ trợ?" đặt ở cột trái
function support_card(): void { ?>
    <div class="support-card">
      <b>Cần hỗ trợ?</b>
      <p>Liên hệ trực tiếp qua Zalo hoặc điện thoại, chúng tôi phản hồi trong giờ làm việc.</p>
      <div class="sc-num"><?= icon('phone', 16) ?><span><?= e(SITE_PHONE) ?></span><small>Zalo / Điện thoại</small></div>
      <?= contact_buttons() ?>
      <small class="sc-hours"><?= icon('clock', 14) ?><?= e(SITE_HOURS) ?></small>
    </div>
<?php }

// $toc: [id-mục => tiêu đề] để dựng mục lục bên trái và đánh số các mục
function info_start(string $key, string $title, string $lead, array $toc = [], bool $showDate = true): void {
    $pages = info_pages(); $ic = $pages[$key][3] ?? 'sprout';
    header_html($title, 'khac'); ?>
<section class="info-hero"><div class="wrap">
  <nav class="crumb" aria-label="Đường dẫn"><a href="index.php">Trang chủ</a><span>›</span><a href="khac.php">Thông tin chung</a><span>›</span><b><?= e($title) ?></b></nav>
  <div class="ih-row">
    <span class="ih-ico"><?= icon($ic, 30) ?></span>
    <div><h1><?= e($title) ?></h1><p><?= e($lead) ?></p>
      <div class="ih-meta">
        <?php if ($showDate): ?><span><?= icon('clock', 14) ?>Cập nhật: <?= e(INFO_UPDATED) ?></span><?php endif ?>
        <span><?= icon('phone', 14) ?>Zalo / ĐT: <?= e(SITE_PHONE) ?></span>
      </div>
    </div>
  </div>
</div></section>
<div class="wrap info-grid">
  <aside class="info-side">
    <nav class="info-nav" aria-label="Trang thông tin"><strong>Thông tin chung</strong>
      <?php foreach ($pages as $k => [$href, $label, $hint, $pic]): ?>
        <a href="<?= e($href) ?>" class="<?= $k === $key ? 'on' : '' ?>"><span class="ni"><?= icon($pic, 18) ?></span><span class="nt"><span><?= e($label) ?></span><small><?= e($hint) ?></small></span></a>
      <?php endforeach ?>
    </nav>
    <?php if ($toc): ?>
    <nav class="info-toc" aria-label="Mục lục"><strong>Nội dung trang</strong>
      <?php $i = 0; foreach ($toc as $id => $t): $i++; ?><a href="#<?= e($id) ?>"><i><?= $i ?></i><?= e($t) ?></a><?php endforeach ?>
    </nav>
    <?php endif ?>
    <?php support_card(); ?>
  </aside>
  <main class="info-main">
<?php }

function info_end(string $key = ''): void {
    $pages = info_pages(); $keys = array_keys($pages); $i = array_search($key, $keys, true); ?>
    <?php if ($i !== false): ?>
    <nav class="pn-pager" aria-label="Chuyển trang">
      <?php if ($i > 0): $pp = $pages[$keys[$i - 1]]; ?><a class="prev" href="<?= e($pp[0]) ?>"><small>← Trang trước</small><b><?= e($pp[1]) ?></b></a><?php else: ?><span></span><?php endif ?>
      <?php if ($i < count($keys) - 1): $np = $pages[$keys[$i + 1]]; ?><a class="next" href="<?= e($np[0]) ?>"><small>Trang sau →</small><b><?= e($np[1]) ?></b></a><?php endif ?>
    </nav>
    <?php endif ?>
  </main>
</div>
<script>
// Mục lục: tô sáng mục đang đọc
(function(){var links=[].slice.call(document.querySelectorAll('.info-toc a'));if(!links.length||!('IntersectionObserver' in window))return;
var map={};links.forEach(function(a){map[a.getAttribute('href').slice(1)]=a;});
var io=new IntersectionObserver(function(es){es.forEach(function(en){if(en.isIntersecting){links.forEach(function(a){a.classList.remove('cur');});var a=map[en.target.id];if(a)a.classList.add('cur');}});},{rootMargin:'-20% 0px -70% 0px'});
document.querySelectorAll('.isec[id]').forEach(function(s){io.observe(s);});})();
</script>
<?php footer_html(); }
