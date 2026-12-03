<?php
/* ------------------------------------------------------------------
 * BỔ SUNG SẢN PHẨM: đảm bảo MỖI DANH MỤC có tối thiểu 10 sản phẩm đang hiển thị.
 *  - Mở:  http://localhost/nongsan/bo-sung-san-pham.php         → chỉ XEM TRƯỚC, chưa ghi gì.
 *  - Chạy: http://localhost/nongsan/bo-sung-san-pham.php?run=1   → thêm sản phẩm còn thiếu.
 *  - An toàn: chạy nhiều lần không sao (không thêm trùng tên); chỉ chạy được trên localhost.
 *  - Không đụng tới tin hiện có; không tạo "thịt gác bếp", không tạo tin "loại 1/2/3".
 *  - Dữ liệu là TIN MẪU (người bán = tên website, SĐT = SITE_PHONE). Hãy sửa giá/địa danh/ảnh trong trang quản trị.
 *  - XÓA file này sau khi dùng xong.
 * ------------------------------------------------------------------ */
require __DIR__ . '/config.php';
header('Content-Type: text/html; charset=utf-8');
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Chỉ chạy được trên máy chủ nội bộ (localhost).'); }

const MIN_PER_CAT = 10;
$run = isset($_GET['run']);
$pdo = db();

/* [tên sản phẩm, xuất xứ, giá (đ), đơn vị, giới thiệu ngắn] — giá mang tính tham khảo */
$PT = ', Tuyên Quang';
$SEED = [
  'rau-cu-qua' => [
    ['Bí đỏ Sơn Dương',          'Sơn Dương' . $PT, 15000, 'kg', 'Bí đỏ ruột vàng, thịt dày, bở và ngọt; dùng nấu canh, hầm xương, nấu chè hoặc làm bánh.'],
    ['Khoai sọ Hàm Yên',         'Hàm Yên' . $PT,   25000, 'kg', 'Khoai sọ củ chắc, bùi, dẻo; thích hợp nấu canh sườn, nấu canh cua hoặc luộc.'],
    ['Bí xanh Yên Sơn',          'Yên Sơn' . $PT,   12000, 'kg', 'Bí xanh quả to, thịt dày, ít hạt; dùng nấu canh, luộc hoặc xào.'],
    ['Khoai lang tím Chiêm Hóa', 'Chiêm Hóa' . $PT, 18000, 'kg', 'Khoai lang tím ruột đậm màu, bở và ngọt; thích hợp hấp, nướng hoặc nấu chè.'],
    ['Củ cải trắng Hàm Yên',     'Hàm Yên' . $PT,    8000, 'kg', 'Củ cải trắng giòn, ngọt nước; dùng nấu canh, kho thịt hoặc muối dưa.'],
    ['Cà chua Sơn Dương',        'Sơn Dương' . $PT, 20000, 'kg', 'Cà chua chín cây, mọng nước; dùng nấu canh, làm sốt hoặc ăn sống.'],
    ['Dưa chuột Sơn Dương',      'Sơn Dương' . $PT, 15000, 'kg', 'Dưa chuột giòn, mát; ăn sống, làm salad hoặc muối chua.'],
    ['Mướp đắng Yên Sơn',        'Yên Sơn' . $PT,   22000, 'kg', 'Mướp đắng (khổ qua) quả xanh, ít đắng; dùng xào trứng, nhồi thịt hoặc nấu canh.'],
    ['Đậu cô ve Lâm Bình',       'Lâm Bình' . $PT,  30000, 'kg', 'Đậu cô ve non, giòn, ít xơ; dùng xào, luộc hoặc nấu canh.'],
    ['Cải bắp Na Hang',          'Na Hang' . $PT,   10000, 'kg', 'Cải bắp cuộn chắc, ngọt giòn; dùng luộc, xào, nấu canh hoặc muối dưa.'],
    ['Ớt chỉ thiên Chiêm Hóa',   'Chiêm Hóa' . $PT, 60000, 'kg', 'Ớt chỉ thiên cay nồng, thơm; dùng làm gia vị, ngâm mắm hoặc xay nhuyễn.'],
    ['Khoai môn Lâm Bình',       'Lâm Bình' . $PT,  28000, 'kg', 'Khoai môn củ to, bở, thơm; dùng nấu canh, hầm, chiên hoặc làm chè.'],
  ],
  'trai-cay' => [
    ['Cam sành Hàm Yên',               'Hàm Yên' . $PT,    30000, 'kg', 'Cam sành vỏ sần, múi mọng nước, vị ngọt thanh; ăn tươi hoặc vắt lấy nước.'],
    ['Bưởi da xanh Yên Sơn',           'Yên Sơn' . $PT,    35000, 'kg', 'Bưởi da xanh múi hồng, ráo, ngọt; thích hợp ăn tươi và biếu tặng.'],
    ['Hồng giòn Yên Sơn',              'Yên Sơn' . $PT,    40000, 'kg', 'Hồng giòn ăn liền, ngọt, không chát; bảo quản được nhiều ngày ở nơi thoáng mát.'],
    ['Ổi lê Tứ Quận',                  'Yên Sơn' . $PT,    25000, 'kg', 'Ổi lê quả to, thịt giòn, ít hạt, vị ngọt dịu; ăn tươi hoặc làm sinh tố.'],
    ['Na dai Lực Hành',                'Yên Sơn' . $PT,    60000, 'kg', 'Na dai múi dày, thơm, ngọt đậm, hạt nhỏ; thích hợp ăn tươi và làm quà.'],
    ['Thanh long ruột đỏ Sơn Dương',   'Sơn Dương' . $PT,  35000, 'kg', 'Thanh long ruột đỏ mọng nước, ngọt; ăn tươi, ép nước hoặc làm sinh tố.'],
    ['Quýt Hàm Yên',                   'Hàm Yên' . $PT,    28000, 'kg', 'Quýt vỏ mỏng, dễ bóc, múi ngọt thơm; phù hợp ăn tươi và làm quà biếu.'],
    ['Chuối tiêu Yên Sơn',             'Yên Sơn' . $PT,    18000, 'kg', 'Chuối tiêu chín tự nhiên, thơm, ngọt; ăn tươi hoặc làm sinh tố.'],
    ['Dưa hấu Sơn Dương',              'Sơn Dương' . $PT,  14000, 'kg', 'Dưa hấu ruột đỏ, giòn, ngọt mát; thích hợp ăn tươi và ép nước.'],
    ['Mít Thái Chiêm Hóa',             'Chiêm Hóa' . $PT,  25000, 'kg', 'Mít Thái múi dày, giòn, ráo; ăn tươi hoặc dùng làm chè, sấy.'],
    ['Đu đủ chín Yên Sơn',             'Yên Sơn' . $PT,    20000, 'kg', 'Đu đủ chín ruột cam, mềm, ngọt; ăn tươi hoặc làm sinh tố.'],
  ],
  'lua-gao' => [
    ['Gạo nếp nương Na Hang',            'Na Hang' . $PT,    45000, 'kg', 'Gạo nếp nương vùng cao, hạt tròn, thơm, dẻo; dùng đồ xôi, gói bánh chưng, nấu cơm lam.'],
    ['Lạc nhân Chiêm Hóa phơi khô',      'Chiêm Hóa' . $PT,  65000, 'kg', 'Lạc nhân phơi khô, hạt chắc, bùi béo; dùng rang, nấu chè, làm bánh kẹo hoặc ép dầu.'],
    ['Ngô nếp Lâm Bình',                 'Lâm Bình' . $PT,   15000, 'kg', 'Ngô nếp hạt dẻo, thơm; dùng luộc, nướng hoặc nấu chè.'],
    ['Đậu đen xanh lòng Chiêm Hóa',      'Chiêm Hóa' . $PT,  60000, 'kg', 'Đậu đen xanh lòng hạt nhỏ, chắc; dùng nấu chè, nấu cháo hoặc nấu nước uống.'],
    ['Gạo tẻ Chiêm Hóa',                 'Chiêm Hóa' . $PT,  20000, 'kg', 'Gạo tẻ hạt dài, cơm mềm, thơm nhẹ; phù hợp bữa cơm hằng ngày của gia đình.'],
    ['Gạo lứt Hàm Yên',                  'Hàm Yên' . $PT,    32000, 'kg', 'Gạo lứt còn lớp cám, nhiều chất xơ; dùng nấu cơm, nấu cháo hoặc xay bột.'],
    ['Nếp cẩm Na Hang',                  'Na Hang' . $PT,    55000, 'kg', 'Nếp cẩm màu tím sẫm, thơm; dùng nấu xôi, nấu chè hoặc làm rượu cẩm.'],
    ['Đậu xanh Chiêm Hóa',               'Chiêm Hóa' . $PT,  50000, 'kg', 'Đậu xanh hạt tròn, mẩy; dùng nấu chè, làm bánh, xôi vò hoặc nấu cháo.'],
    ['Đậu tương Hàm Yên',                'Hàm Yên' . $PT,    35000, 'kg', 'Đậu tương (đậu nành) hạt vàng, chắc; dùng làm sữa đậu, đậu phụ hoặc tương.'],
    ['Vừng đen Sơn Dương',               'Sơn Dương' . $PT,  90000, 'kg', 'Vừng đen hạt nhỏ, thơm béo; dùng rang giã muối vừng, nấu chè hoặc làm bánh.'],
    ['Ngô hạt khô Lâm Bình',             'Lâm Bình' . $PT,    9000, 'kg', 'Ngô hạt phơi khô, sạch; dùng làm thức ăn chăn nuôi hoặc xay bột.'],
  ],
  'dac-san' => [
    ['Lạp xưởng gác bếp Chiêm Hóa', 'Chiêm Hóa' . $PT, 280000, 'kg', 'Lạp xưởng làm thủ công, hun khói gác bếp; thơm mùi khói, dùng hấp, nướng hoặc chiên.'],
    ['Nấm hương khô Lâm Bình',      'Lâm Bình' . $PT,  350000, 'kg', 'Nấm hương sấy khô, thơm đậm; ngâm nở dùng nấu canh, xào, kho hoặc hầm.'],
    ['Măng ngâm ớt Na Hang',        'Na Hang' . $PT,    60000, 'kg', 'Măng ngâm ớt chua cay, giòn; dùng ăn kèm cơm, nấu canh hoặc xào.'],
    ['Măng khô Na Hang',            'Na Hang' . $PT,   180000, 'kg', 'Măng phơi khô thủ công; ngâm nở rồi nấu kỹ, dùng hầm xương, nấu canh hoặc xào.'],
    ['Chè Shan tuyết Na Hang',      'Na Hang' . $PT,   450000, 'kg', 'Chè Shan tuyết cổ thụ, búp phủ lớp lông trắng; nước chè vàng sáng, vị chát dịu, hậu ngọt.'],
    ['Miến dong Hợp Thành',         'Tuyên Quang',       70000, 'kg', 'Miến làm từ củ dong riềng, sợi dai, không nát; dùng nấu canh, xào hoặc trộn.'],
    ['Mật ong rừng Na Hang',        'Na Hang' . $PT,   350000, 'kg', 'Mật ong thu từ vùng núi rừng, vị ngọt thơm; dùng pha nước uống hoặc ăn kèm bánh.'],
    ['Hạt dổi Lâm Bình',            'Lâm Bình' . $PT,  400000, 'kg', 'Hạt dổi phơi khô, mùi thơm đặc trưng; dùng làm gia vị cho món nướng, kho, xào.'],
    ['Mộc nhĩ khô Chiêm Hóa',       'Chiêm Hóa' . $PT, 220000, 'kg', 'Mộc nhĩ sấy khô, tai dày, giòn; ngâm nở dùng nấu canh, làm nem, xào.'],
    ['Chè xanh Yên Sơn',            'Yên Sơn' . $PT,   180000, 'kg', 'Chè xanh sao khô, nước xanh vàng, vị chát dịu; thích hợp uống hằng ngày.'],
    ['Cam sành sấy dẻo Hàm Yên',    'Hàm Yên' . $PT,   150000, 'kg', 'Cam sành sấy dẻo giữ vị chua ngọt tự nhiên; dùng ăn vặt hoặc làm quà.'],
    ['Bột nghệ vàng Sơn Dương',     'Sơn Dương' . $PT, 160000, 'kg', 'Bột nghệ xay từ củ nghệ phơi khô, màu vàng đậm; dùng nấu ăn hoặc làm đẹp.'],
  ],
];

function slugify_v(string $s): string { $s = mb_strtolower($s); $s = preg_replace('/[^\p{L}\p{N}]+/u', '-', $s); return trim((string)$s, '-'); }

$cols = [];
foreach ($pdo->query('SHOW COLUMNS FROM posts') as $c) $cols[$c['Field']] = $c;
$cats = $pdo->query('SELECT c.id,c.slug,c.name,(SELECT COUNT(*) FROM posts p WHERE p.category_id=c.id AND p.status=1) n FROM categories c WHERE c.is_active=1 ORDER BY c.id')->fetchAll();

$plan = []; // slug => [cat, list of rows]
foreach ($cats as $c) {
    $need = MIN_PER_CAT - (int)$c['n'];
    $rows = [];
    if ($need > 0 && isset($SEED[$c['slug']])) {
        $q = $pdo->prepare('SELECT title FROM posts WHERE category_id=?'); $q->execute([$c['id']]);
        $have = array_map('mb_strtolower', array_column($q->fetchAll(), 'title'));
        foreach ($SEED[$c['slug']] as $row) {
            if (count($rows) >= $need) break;
            if (in_array(mb_strtolower($row[0]), $have, true)) continue;
            $rows[] = $row;
        }
    }
    $plan[$c['slug']] = ['cat' => $c, 'need' => max(0, $need), 'rows' => $rows];
}

$done = 0; $errors = [];
if ($run) {
    $i = 0;
    foreach ($plan as $slug => $pl) {
        $cid = (int)$pl['cat']['id'];
        $tpl = $pdo->query('SELECT * FROM posts WHERE category_id=' . $cid . ' LIMIT 1')->fetch() ?: ($pdo->query('SELECT * FROM posts LIMIT 1')->fetch() ?: []);
        foreach ($pl['rows'] as [$title, $prov, $price, $unit, $intro]) {
            $i++;
            $desc = $intro . "\n- Xuất xứ: " . $prov . "\n- Nhận đóng gói theo yêu cầu của người mua\n- Liên hệ người bán để biết giá chốt, số lượng còn và thời gian giao hàng";
            $v = ['title' => $title, 'description' => $desc, 'price' => $price, 'unit' => $unit, 'province' => $prov,
                  'seller_name' => SITE_NAME, 'phone' => SITE_PHONE, 'category_id' => $cid, 'status' => 1,
                  'created_at' => date('Y-m-d H:i:s', time() - 86400 * (1 + ($i * 3) % 24) - ($i * 977) % 80000)];
            // Cột bắt buộc khác (user_id, slug...) mà bảng không có giá trị mặc định
            foreach ($cols as $f => $col) {
                if (array_key_exists($f, $v)) continue;
                if (stripos($col['Extra'], 'auto_increment') !== false || stripos($col['Extra'], 'GENERATED') !== false) continue;
                if ($col['Null'] === 'NO' && $col['Default'] === null) {
                    if (stripos($f, 'slug') !== false) $v[$f] = slugify_v($title) . '-' . substr(md5($title . $i), 0, 6);
                    elseif (array_key_exists($f, $tpl)) $v[$f] = $tpl[$f];
                    else $v[$f] = preg_match('/int|decimal|float|double/i', $col['Type']) ? 0 : '';
                }
            }
            $v = array_intersect_key($v, $cols);
            try {
                $sql = 'INSERT INTO posts (`' . implode('`,`', array_keys($v)) . '`) VALUES (' . implode(',', array_fill(0, count($v), '?')) . ')';
                $pdo->prepare($sql)->execute(array_values($v)); $done++;
            } catch (Throwable $ex) { $errors[] = $title . ': ' . $ex->getMessage(); }
        }
    }
}
?><!doctype html><html lang="vi"><head><meta charset="utf-8"><title>Bổ sung sản phẩm</title>
<style>body{font:15px/1.6 Roboto,Arial,sans-serif;max-width:860px;margin:30px auto;padding:0 18px;color:#1f2d22}h1{color:#1b5e20}
table{border-collapse:collapse;width:100%;margin:12px 0}th,td{border:1px solid #dcebdc;padding:8px 12px;text-align:left}th{background:#e8f5e9}
.ok{color:#15803d;font-weight:700}.warn{color:#b45309;font-weight:700}.btn{display:inline-block;background:#2e7d32;color:#fff;padding:10px 22px;border-radius:999px;text-decoration:none;font-weight:700}
.err{background:#fdeceb;border:1px solid #f5d0cc;padding:10px 14px;border-radius:10px}</style></head><body>
<h1>Bổ sung sản phẩm (tối thiểu <?= MIN_PER_CAT ?> / danh mục)</h1>
<table><tr><th>Danh mục</th><th>Đang hiển thị</th><th>Cần thêm</th><th>Sẽ thêm</th></tr>
<?php foreach ($plan as $pl): $c = $pl['cat']; ?>
<tr><td><?= e($c['name']) ?></td><td><?= (int)$c['n'] ?></td>
<td class="<?= $pl['need'] ? 'warn' : 'ok' ?>"><?= $pl['need'] ?: 'Đủ' ?></td>
<td><?= $pl['rows'] ? e(implode(', ', array_column($pl['rows'], 0))) : '-' ?><?php if ($pl['need'] && count($pl['rows']) < $pl['need']): ?><br><span class="warn">Danh sách mẫu chưa đủ <?= $pl['need'] - count($pl['rows']) ?> mục - hãy đăng thêm tin trong trang quản trị.</span><?php endif ?></td></tr>
<?php endforeach ?></table>
<?php if ($run): ?>
  <p class="ok">Đã thêm <?= $done ?> sản phẩm. Hãy xóa file bo-sung-san-pham.php khỏi máy chủ.</p>
  <?php if ($errors): ?><div class="err"><b>Lỗi:</b><br><?= implode('<br>', array_map('e', $errors)) ?></div><?php endif ?>
  <p><a class="btn" href="index.php">Về trang chủ</a></p>
<?php else: ?>
  <p>Đây là bản xem trước, chưa có gì được ghi vào cơ sở dữ liệu.</p>
  <p><a class="btn" href="?run=1" onclick="return confirm('Thêm các sản phẩm mẫu còn thiếu?')">Thêm sản phẩm còn thiếu</a></p>
<?php endif ?>
</body></html>
