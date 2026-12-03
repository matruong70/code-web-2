<?php
/* ------------------------------------------------------------------
 * GẮN ẢNH VÀO SẢN PHẨM (chạy 1 lần, chỉ cho phép từ localhost)
 *   gan-anh.php            → XEM TRƯỚC (chưa ghi gì vào database)
 *   gan-anh.php?run=1      → ghi ảnh cho các tin CHƯA có ảnh
 *   gan-anh.php?run=1&force=1 → ghi đè cả những tin đã có ảnh
 * Ảnh nằm trong thư mục uploads/ (144 ảnh, tên dạng tra-gung-1.jpg ...).
 * Tin được ghép theo từ khóa trong TÊN sản phẩm. Cùng loại sản phẩm
 * (vd. 2 tin "Chuối sấy") sẽ xoay vòng ảnh để không trùng nhau.
 * Xong việc nên XÓA file này khỏi máy chủ.
 * ------------------------------------------------------------------ */
require __DIR__ . '/config.php';
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Chỉ chạy được trên localhost.'); }

// nhóm ảnh => từ khóa trong tên sản phẩm (cụ thể đứng trước, chung chung đứng sau)
$RULES = [
  'bot-san-day'    => ['bột sắn dây', 'sắn dây'],
  'tra-gung'       => ['trà gừng'],
  'mut-gung'       => ['mứt gừng'],
  'chuoi-say'      => ['chuối sấy', 'chuối'],
  'khoai-lang-say' => ['khoai lang'],
  'ca-kho'         => ['cá khô', 'cá sấy', 'khô cá', 'cá suối', 'cá chép sấy', 'cá'],
  'mac-khen'       => ['mắc khén'],
  'muoi-ot'        => ['muối ớt', 'chẩm chéo', 'muối chấm'],
  'keo-lac'        => ['kẹo lạc', 'kẹo đậu phộng'],
  'mat-ong'        => ['mật ong'],
  'bot-dau-xanh'   => ['bột đậu xanh'],
  'bot-nep'        => ['bột nếp', 'bột gạo'],
  'bot-ngo'        => ['bột ngô', 'tinh bột ngô', 'bột bắp'],
  'cu-den'         => ['củ dền'],
  'cu-dau'         => ['củ đậu'],
  'hong-xiem'      => ['hồng xiêm', 'sa pô chê', 'xa pô chê', 'sapoche'],
  'hong-say'       => ['hồng sấy', 'hồng dẻo', 'hồng khô', 'hồng treo', 'hồng'],
  'dau-xanh'       => ['đậu xanh'],
  'dau-ha-lan'     => ['đậu hà lan'],
  'dau-do'         => ['đậu đỏ'],
  'dau-van'        => ['đậu ván', 'đậu vằn'],
  'dau-que'        => ['đậu cô ve', 'đậu đũa', 'đậu que'],
  'hat-ke'         => ['hạt kê', 'gạo kê', 'kê nếp', 'kê vàng'],
  'gao-khang-dan'  => ['khang dân'],
  'gao-bac-huong'  => ['bắc hương'],
  'gao-bac-thom'   => ['bắc thơm'],
  'gao-nep'        => ['gạo nếp', 'nếp cái hoa vàng', 'nếp'],
  'gao-thai-nguyen'=> ['gạo thái', 'gạo tám', 'gạo tẻ', 'gạo'],
  'me-vung'        => ['vừng', 'hạt mè', 'mè'],
  'lac'            => ['đậu phộng', 'dầu lạc', 'lạc'],
  'qua-bau'        => ['quả bầu', 'bầu'],
  'bo-sap'         => ['bơ sáp', 'bơ nước', 'bơ'],
  'chanh-leo'      => ['chanh leo', 'chanh dây'],
  'dua'            => ['dứa'],
  'quat'           => ['quất', 'tắc'],
  'vai-thieu'      => ['vải thiều', 'vải'],
  'nhan'           => ['nhãn'],
  'xoai-cat'       => ['xoài'],
  'oi'             => ['ổi'],
  'tao-xanh'       => ['táo xanh', 'táo'],
  'man-tam-hoa'    => ['mận'],
  'dau-tam'        => ['dâu tằm', 'dâu'],
  'ca-tim'         => ['cà tím'],
  'ca-rot'         => ['cà rốt', 'carot'],
  'bong-cai-xanh'  => ['bông cải', 'súp lơ'],
  'cai-ngot'       => ['cải ngọt', 'cải bẹ', 'rau cải', 'cải'],
  'rau-muong'      => ['rau muống'],
  'rau-den'        => ['rau dền'],
  'mong-toi'       => ['mồng tơi', 'mùng tơi'],
  'hanh-la'        => ['hành lá', 'hành'],
];

function norm_title(string $t): string {
    if (class_exists('Normalizer')) $t = Normalizer::normalize($t, Normalizer::FORM_C) ?: $t;
    return mb_strtolower(trim($t), 'UTF-8');
}
function match_group(string $title, array $rules): ?string {
    $t = norm_title($title);
    foreach ($rules as $group => $kws) foreach ($kws as $kw)
        if (preg_match('/(?<![\p{L}\p{N}])' . preg_quote($kw, '/') . '(?![\p{L}\p{N}])/u', $t)) return $group;
    return null;
}
// các ảnh có thật của một nhóm: uploads/<nhóm>-1.jpg, -2.jpg ...
function group_images(string $g): array {
    $o = []; for ($i = 1; $i <= 9; $i++) { $p = "uploads/$g-$i.jpg"; if (img_ok($p)) $o[] = $p; } return $o;
}

$run = isset($_GET['run']); $force = isset($_GET['force']);
$pdo = db();
$posts = $pdo->query('SELECT id,title,image FROM posts ORDER BY id')->fetchAll();
$pdo->exec('CREATE TABLE IF NOT EXISTS post_images (id INT AUTO_INCREMENT PRIMARY KEY, post_id INT NOT NULL, image VARCHAR(255) NOT NULL, sort_order INT NOT NULL DEFAULT 0, KEY(post_id)) CHARACTER SET utf8mb4');

$seen = []; $plan = []; $skip = []; $none = [];
foreach ($posts as $p) {
    $g = match_group((string)$p['title'], $RULES);
    if ($g === null) { $none[] = $p; continue; }
    if (!$force && img_ok($p['image'] ?? null)) { $skip[] = $p; continue; }
    $imgs = group_images($g); if (!$imgs) { $none[] = $p; continue; }
    $n = $seen[$g] = ($seen[$g] ?? -1) + 1;          // thứ tự tin trong nhóm → xoay vòng ảnh đại diện
    $k = $n % count($imgs);
    $ordered = array_merge(array_slice($imgs, $k), array_slice($imgs, 0, $k));
    $plan[] = ['id' => (int)$p['id'], 'title' => $p['title'], 'group' => $g, 'main' => $ordered[0], 'extra' => array_slice($ordered, 1)];
}

if ($run) {
    $u = $pdo->prepare('UPDATE posts SET image=? WHERE id=?');
    $d = $pdo->prepare('DELETE FROM post_images WHERE post_id=?');
    $i = $pdo->prepare('INSERT INTO post_images (post_id,image,sort_order) VALUES (?,?,?)');
    $pdo->beginTransaction();
    try {
        foreach ($plan as $r) {
            $u->execute([$r['main'], $r['id']]); $d->execute([$r['id']]);
            foreach ($r['extra'] as $o => $im) $i->execute([$r['id'], $im, $o + 1]);
        }
        $pdo->commit();
    } catch (Throwable $ex) { $pdo->rollBack(); exit('Lỗi, đã hoàn tác: ' . e($ex->getMessage())); }
}
?><!doctype html><html lang="vi"><meta charset="utf-8"><title>Gắn ảnh sản phẩm</title>
<style>body{font:15px/1.5 Arial,sans-serif;margin:24px;color:#1f2d22}table{border-collapse:collapse;width:100%}td,th{border:1px solid #dcebdc;padding:6px 10px;text-align:left;vertical-align:middle}
th{background:#e8f5e9}img{height:48px;border-radius:6px;vertical-align:middle;margin-right:4px}.ok{color:#1b5e20;font-weight:700}.btn{display:inline-block;background:#2e7d32;color:#fff;padding:10px 18px;border-radius:999px;text-decoration:none;margin:8px 8px 8px 0}</style>
<h1><?= $run ? '✅ Đã gắn ảnh' : '👀 Xem trước (chưa ghi gì)' ?></h1>
<p class="<?= $run ? 'ok' : '' ?>"><?= count($plan) ?> tin <?= $run ? 'đã được gắn ảnh' : 'sẽ được gắn ảnh' ?> · <?= count($skip) ?> tin đã có ảnh (bỏ qua) · <?= count($none) ?> tin chưa ghép được.</p>
<?php if (!$run): ?><a class="btn" href="?run=1">Áp dụng cho tin chưa có ảnh</a><a class="btn" style="background:#a4491b" href="?run=1&force=1" onclick="return confirm('Ghi đè ảnh của TẤT CẢ tin khớp?')">Ghi đè tất cả</a><?php else: ?><a class="btn" href="index.php">Xem trang chủ</a><?php endif ?>
<h2>Tin được gắn ảnh</h2>
<table><tr><th>#</th><th>Tên sản phẩm</th><th>Nhóm ảnh</th><th>Ảnh</th></tr>
<?php foreach ($plan as $r): ?><tr><td><?= $r['id'] ?></td><td><?= e($r['title']) ?></td><td><?= e($r['group']) ?></td>
<td><?php foreach (array_merge([$r['main']], $r['extra']) as $im): ?><img src="<?= e($im) ?>" alt=""><?php endforeach ?></td></tr><?php endforeach ?></table>
<?php if ($none): ?><h2>Chưa ghép được (không có từ khóa phù hợp)</h2><ul><?php foreach ($none as $p): ?><li>#<?= (int)$p['id'] ?> — <?= e((string)$p['title']) ?></li><?php endforeach ?></ul>
<p>Muốn ghép thêm: thêm từ khóa vào mảng <code>$RULES</code> đầu file này rồi tải lại trang.</p><?php endif ?>
