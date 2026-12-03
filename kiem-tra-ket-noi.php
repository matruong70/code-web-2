<?php
// Trang chẩn đoán kết nối MySQL. Chỉ chạy được trên chính máy của bạn (localhost).
// XÓA file này khi đưa website lên mạng thật.
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Chỉ truy cập được từ chính máy đang chạy website.'); }
header('Content-Type: text/html; charset=utf-8');
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
$DB = 'nongsan'; $USER = 'root'; $PASS = '';
$rows = [];
function row($label, $st, $detail = '') { global $rows; $rows[] = [$label, $st, $detail]; }

row('Phiên bản PHP', 'ok', PHP_VERSION);
row('Phần mở rộng pdo_mysql', extension_loaded('pdo_mysql') ? 'ok' : 'bad', extension_loaded('pdo_mysql') ? 'Đã bật' : 'Chưa bật: mở php.ini, bỏ dấu ; ở dòng extension=pdo_mysql rồi khởi động lại Apache.');

// Cổng đang cấu hình trong config.php
$cfg = @file_get_contents(__DIR__ . '/config.php'); $cfgPort = 3306;
if ($cfg && preg_match('/const\s+DB_PORT\s*=\s*(\d+)/', $cfg, $m)) $cfgPort = (int)$m[1];
row('Cổng đặt trong config.php', 'ok', (string)$cfgPort);

// Cổng nào đang có chương trình lắng nghe
$open = [];
foreach ([3306, 3307, 3308, 3309, 3310] as $p) {
    $s = @fsockopen('127.0.0.1', $p, $en, $es, 1);
    if ($s) { fclose($s); $open[] = $p; row('Cổng ' . $p, 'ok', 'Có chương trình đang lắng nghe (thường là MySQL/MariaDB).'); }
    else row('Cổng ' . $p, $p === 3306 ? 'bad' : 'off', 'Không có gì lắng nghe.');
}

// Đăng nhập thử và kiểm tra CSDL
$good = 0; $hasDb = false;
foreach ($open as $p) {
    try {
        $x = new PDO('mysql:host=127.0.0.1;port=' . $p . ';charset=utf8mb4', $USER, $PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]);
        $ver = $x->query('SELECT VERSION()')->fetchColumn();
        row('Đăng nhập MySQL ở cổng ' . $p, 'ok', 'Tài khoản root, không mật khẩu. Phiên bản ' . $ver);
        $good = $good ?: $p;
        $has = $x->query('SHOW DATABASES LIKE ' . $x->quote($DB))->fetchColumn();
        if ($has) {
            $n = (int)$x->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=' . $x->quote($DB))->fetchColumn();
            row('Cơ sở dữ liệu ' . $DB . ' (cổng ' . $p . ')', $n > 0 ? 'ok' : 'warn', $n > 0 ? 'Có, gồm ' . $n . ' bảng.' : 'Có nhưng chưa có bảng nào: vào phpMyAdmin, Import file schema.sql.');
            if ($n > 0) $hasDb = true;
        } else row('Cơ sở dữ liệu ' . $DB . ' (cổng ' . $p . ')', 'bad', 'Chưa có: vào phpMyAdmin, bấm Import và chọn file schema.sql.');
    } catch (PDOException $e) { row('Đăng nhập MySQL ở cổng ' . $p, 'bad', $e->getMessage()); }
}

// Đọc cấu hình và nhật ký lỗi của XAMPP nếu có quyền đọc
$xampp = dirname($_SERVER['DOCUMENT_ROOT'] ?? '');
$ini = $xampp . '/mysql/bin/my.ini';
if (is_readable($ini) && preg_match_all('/^\s*port\s*=\s*(\d+)/mi', (string)file_get_contents($ini), $mm)) row('Cổng ghi trong my.ini của XAMPP', 'ok', implode(', ', array_unique($mm[1])));
$log = $xampp . '/mysql/data/mysql_error.log'; $tail = '';
if (is_readable($log)) {
    $fh = fopen($log, 'rb'); fseek($fh, max(0, filesize($log) - 6000)); $t = stream_get_contents($fh); fclose($fh);
    $tail = implode("\n", array_slice(preg_split('/\R/', trim((string)$t)), -22));
}

// Kết luận
if (!extension_loaded('pdo_mysql')) { $sum = ['bad', 'PHP chưa bật pdo_mysql.', 'Bật extension=pdo_mysql trong php.ini rồi khởi động lại Apache.']; }
elseif (!$open) { $sum = ['bad', 'MySQL chưa chạy (không có cổng nào từ 3306 đến 3310 mở).', 'Mở XAMPP Control Panel và bấm Start ở MySQL. Nếu nó tự tắt ngay, xem nhật ký lỗi bên dưới để biết nguyên nhân (cổng bị chiếm hoặc dữ liệu bị hỏng).']; }
elseif ($good && $hasDb) { $sum = ['ok', 'Kết nối tốt ở cổng ' . $good . '.', $good !== $cfgPort ? 'config.php đang đặt cổng ' . $cfgPort . '. Website vẫn chạy nhờ tự dò cổng, nhưng bạn nên sửa DB_PORT thành ' . $good . '.' : 'Không cần làm gì thêm. Hãy tải lại trang website.']; }
elseif ($good) { $sum = ['warn', 'MySQL chạy nhưng cơ sở dữ liệu ' . $DB . ' chưa sẵn sàng.', 'Vào phpMyAdmin, chọn Import và nhập file schema.sql, sau đó các file SQL cập nhật nếu có.']; }
else { $sum = ['bad', 'Có chương trình dùng cổng MySQL nhưng không đăng nhập được bằng root (không mật khẩu).', 'Nếu bạn đã đặt mật khẩu cho root, sửa DB_PASS trong config.php. Nếu cổng bị một phần mềm khác chiếm, tắt phần mềm đó hoặc đổi cổng MySQL của XAMPP.']; }
$col = ['ok' => '#2e7d32', 'warn' => '#b26a00', 'bad' => '#b3261e', 'off' => '#8a8a8a'];
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Chẩn đoán kết nối MySQL</title>
<style>body{font-family:Arial,sans-serif;max-width:820px;margin:30px auto;padding:0 16px;color:#222;line-height:1.55}h1{font-size:22px}
.box{border-radius:12px;padding:16px 18px;margin:16px 0;border:1px solid #ddd}.box b{display:block;font-size:17px;margin-bottom:4px}
table{width:100%;border-collapse:collapse}td{padding:9px 8px;border-bottom:1px solid #eee;vertical-align:top;font-size:14px}td:first-child{width:36%;font-weight:700}
.dot{display:inline-block;width:10px;height:10px;border-radius:50%;margin-right:8px}pre{background:#1e1e1e;color:#e6e6e6;padding:12px;border-radius:10px;overflow:auto;font-size:12.5px;white-space:pre-wrap}</style></head><body>
<h1>Chẩn đoán kết nối MySQL</h1>
<div class="box" style="border-color:<?= $col[$sum[0]] ?>;background:<?= $sum[0] === 'ok' ? '#f1f8f2' : '#fff7f6' ?>"><b style="color:<?= $col[$sum[0]] ?>"><?= h($sum[1]) ?></b><?= h($sum[2]) ?></div>
<table><?php foreach ($rows as [$label, $st, $detail]): ?><tr><td><span class="dot" style="background:<?= $col[$st] ?>"></span><?= h($label) ?></td><td><?= h($detail) ?></td></tr><?php endforeach ?></table>
<?php if ($tail !== ''): ?><h2 style="font-size:17px;margin-top:26px">Nhật ký lỗi MySQL gần nhất (mysql_error.log)</h2><pre><?= h($tail) ?></pre>
<p style="color:#666;font-size:13px">Nếu cần hỗ trợ, hãy chụp hoặc sao chép đoạn này gửi cho người giúp bạn.</p><?php endif ?>
<p style="color:#888;font-size:12.5px;margin-top:30px">Trang này chỉ dùng trên máy của bạn. Hãy xóa file kiem-tra-ket-noi.php khi đưa website lên mạng.</p>
</body></html>
