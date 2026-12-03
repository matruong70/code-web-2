<?php
/* ------------------------------------------------------------------
 * CẬP NHẬT SẢN PHẨM BAN ĐẦU (chạy 1 lần, chỉ cho phép từ localhost)
 *   cap-nhat-san-pham.php         → XEM TRƯỚC (chưa ghi gì vào database)
 *   cap-nhat-san-pham.php?run=1   → ghi ảnh mới + đổi người bán/liên hệ cho các tin khớp
 *   cap-nhat-san-pham.php?run=1&all=1 → như trên, đồng thời đổi người bán/liên hệ cho TẤT CẢ tin
 * Ảnh mới nằm trong uploads/ns-<nhóm>-1..3.jpg. Tin được ghép theo từ khóa trong TÊN sản phẩm.
 * Chạy lại nhiều lần vẫn cho cùng kết quả. Xong việc nên XÓA file này khỏi máy chủ.
 * ------------------------------------------------------------------ */
require __DIR__ . '/config.php';
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Chỉ chạy được trên localhost.'); }

// nhóm ảnh => [từ khóa khớp, từ khóa loại trừ]; cụ thể đứng trước, chung chung đứng sau
$RULES = [
  'ns-mang-ot'    => [['măng ớt', 'măng ngâm', 'măng chua', 'măng muối'], []],
  'ns-mang-kho'   => [['măng khô', 'măng sấy', 'măng nứa khô'], []],
  'ns-lap-xuong'  => [['lạp xưởng', 'lạp sườn'], []],
  'ns-nam-huong'  => [['nấm hương', 'nấm đông cô', 'nấm khô'], []],
  'ns-gung'       => [['gừng'], ['trà', 'mứt', 'bột', 'kẹo', 'tinh dầu', 'sấy', 'ô mai']],
  'ns-dong-rieng' => [['dong riềng', 'củ dong'], ['miến']],
  'ns-su-su'      => [['su su'], []],
  'ns-hong-gion'  => [['hồng giòn', 'hồng đỏ', 'hồng chín', 'hồng tươi', 'hồng'], ['xiêm', 'sấy', 'khô', 'treo', 'dẻo', 'sa pô chê', 'xa pô chê', 'sapoche', 'mứt']],
  'ns-buoi'       => [['bưởi'], ['mứt', 'tinh dầu']],
  'ns-cam-sanh'   => [['cam sành', 'cam', 'quýt'], ['mứt', 'tinh dầu']],
  'ns-cai'        => [['cải'], ['bắp cải', 'củ cải', 'cải bắp', 'dưa']],
  'ns-ngo'        => [['ngô', 'bắp'], ['bột', 'dầu', 'rượu', 'bắp cải']],
  'ns-lac'        => [['lạc', 'đậu phộng'], ['kẹo', 'dầu', 'bơ', 'mứt', 'bột']],
];

function norm_t(string $t): string {
    if (class_exists('Normalizer')) $t = Normalizer::normalize($t, Normalizer::FORM_C) ?: $t;
    return mb_strtolower(trim($t), 'UTF-8');
}
function has_kw(string $t, string $kw): bool {
    return (bool)preg_match('/(?<![\p{L}\p{N}])' . preg_quote($kw, '/') . '(?![\p{L}\p{N}])/u', $t);
}
function match_group2(string $title, array $rules): ?string {
    $t = norm_t($title);
    foreach ($rules as $g => [$kws, $not]) {
        foreach ($not as $n) if (mb_strpos($t, $n, 0, 'UTF-8') !== false) continue 2;
        foreach ($kws as $kw) if (has_kw($t, $kw)) return $g;
    }
    return null;
}
function group_imgs(string $g): array {
    $o = []; for ($i = 1; $i <= 9; $i++) { $p = "uploads/$g-$i.jpg"; if (img_ok($p)) $o[] = $p; } return $o;
}

$run = isset($_GET['run']); $all = isset($_GET['all']);
$pdo = db();
$pdo->exec('CREATE TABLE IF NOT EXISTS post_images (id INT AUTO_INCREMENT PRIMARY KEY, post_id INT NOT NULL, image VARCHAR(255) NOT NULL, sort_order INT NOT NULL DEFAULT 0, KEY(post_id)) CHARACTER SET utf8mb4');
$posts = $pdo->query('SELECT id,title,image,seller_name,phone FROM posts ORDER BY id')->fetchAll();

$seen = []; $plan = []; $none = [];
foreach ($posts as $p) {
    $g = match_group2((string)$p['title'], $RULES);
    $imgs = $g ? group_imgs($g) : [];
    if (!$imgs) { $none[] = $p; continue; }
    $n = $seen[$g] = ($seen[$g] ?? -1) + 1;           // xoay vòng ảnh đại diện giữa các tin cùng loại
    $k = $n % count($imgs);
    $ord = array_merge(array_slice($imgs, $k), array_slice($imgs, 0, $k));
    $plan[] = ['p' => $p, 'group' => $g, 'main' => $ord[0], 'extra' => array_slice($ord, 1)];
}

if ($run) {
    $u  = $pdo->prepare('UPDATE posts SET image=?, seller_name=?, phone=? WHERE id=?');
    $d  = $pdo->prepare('DELETE FROM post_images WHERE post_id=?');
    $i  = $pdo->prepare('INSERT INTO post_images (post_id,image,sort_order) VALUES (?,?,?)');
    $pdo->beginTransaction();
    try {
        foreach ($plan as $r) {
            $id = (int)$r['p']['id'];
            $u->execute([$r['main'], SITE_NAME, SITE_ZALO, $id]);
            $d->execute([$id]);
            foreach ($r['extra'] as $o => $im) $i->execute([$id, $im, $o + 1]);
        }
        if ($all) $pdo->prepare('UPDATE posts SET seller_name=?, phone=?')->execute([SITE_NAME, SITE_ZALO]);
        $pdo->commit();
    } catch (Throwable $ex) { $pdo->rollBack(); exit('Lỗi, đã hoàn tác: ' . e($ex->getMessage())); }
}
?><!doctype html><html lang="vi"><meta charset="utf-8"><title>Cập nhật sản phẩm</title>
<style>body{font:15px/1.5 Arial,sans-serif;margin:24px;color:#1f2d22}table{border-collapse:collapse;width:100%}td,th{border:1px solid #dcebdc;padding:6px 10px;text-align:left;vertical-align:middle}
th{background:#e8f5e9}img{height:48px;border-radius:6px;vertical-align:middle;margin-right:4px}.ok{color:#1b5e20;font-weight:700}.btn{display:inline-block;background:#2e7d32;color:#fff;padding:10px 18px;border-radius:999px;text-decoration:none;margin:8px 8px 8px 0}</style>
<h1><?= $run ? '✅ Đã cập nhật' : '👀 Xem trước (chưa ghi gì)' ?></h1>
<p class="<?= $run ? 'ok' : '' ?>"><?= count($plan) ?> tin <?= $run ? 'đã được' : 'sẽ được' ?> gắn ảnh mới và đổi người bán thành “<?= e(SITE_NAME) ?>”, SĐT <?= e(SITE_ZALO) ?> · <?= count($none) ?> tin không khớp (giữ nguyên).<?= ($run && $all) ? ' Đã đổi người bán cho TẤT CẢ tin.' : '' ?></p>
<?php if (!$run): ?><a class="btn" href="?run=1">Áp dụng cho các tin khớp</a><a class="btn" style="background:#a4491b" href="?run=1&all=1" onclick="return confirm('Đổi người bán/liên hệ của TẤT CẢ tin?')">Áp dụng + đổi người bán cho tất cả tin</a><?php else: ?><a class="btn" href="index.php">Xem trang chủ</a><?php endif ?>
<h2>Tin được cập nhật</h2>
<table><tr><th>#</th><th>Tên sản phẩm</th><th>Người bán (cũ)</th><th>Nhóm ảnh</th><th>Ảnh</th></tr>
<?php foreach ($plan as $r): ?><tr><td><?= (int)$r['p']['id'] ?></td><td><?= e((string)$r['p']['title']) ?></td><td><?= e((string)$r['p']['seller_name']) ?> · <?= e((string)$r['p']['phone']) ?></td><td><?= e($r['group']) ?></td>
<td><?php foreach (array_merge([$r['main']], $r['extra']) as $im): ?><img src="<?= e($im) ?>" alt=""><?php endforeach ?></td></tr><?php endforeach ?></table>
<?php if ($none): ?><h2>Không khớp từ khóa (giữ nguyên)</h2><ul><?php foreach ($none as $p): ?><li>#<?= (int)$p['id'] ?> — <?= e((string)$p['title']) ?> (<?= e((string)$p['seller_name']) ?>)</li><?php endforeach ?></ul>
<p>Muốn ghép thêm: thêm từ khóa vào mảng <code>$RULES</code> đầu file rồi tải lại trang.</p><?php endif ?>
