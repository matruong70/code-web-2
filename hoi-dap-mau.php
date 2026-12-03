<?php
// THÊM CÂU HỎI + TRẢ LỜI MẪU cho trang Hỏi đáp. Mở 1 lần: http://localhost/nongsan/hoi-dap-mau.php
// Chạy lại không bị trùng (bỏ qua câu hỏi đã có). Xong việc nên XÓA file này khỏi máy chủ.
require __DIR__ . '/config.php'; $pdo = db();
header('Content-Type: text/html; charset=utf-8');
function cols(PDO $p, string $t): array { try { return array_column($p->query('SHOW COLUMNS FROM `' . $t . '`')->fetchAll(), 'Field'); } catch (Throwable $e) { return []; } }
function pick(array $c, array $cand): ?string { foreach ($cand as $x) if (in_array($x, $c, true)) return $x; return null; }
function ins(PDO $pdo, string $t, array $d): int { $k = array_keys($d); $pdo->prepare('INSERT INTO `' . $t . '` (`' . implode('`,`', $k) . '`) VALUES (' . implode(',', array_fill(0, count($k), '?')) . ')')->execute(array_values($d)); return (int)$pdo->lastInsertId(); }

$QC = cols($pdo, 'questions'); $AC = cols($pdo, 'answers');
$qT = pick($QC, ['title', 'question', 'subject', 'heading']); $qB = pick($QC, ['content', 'body', 'description', 'detail', 'details', 'text']);
$qTp = pick($QC, ['topic', 'category', 'chu_de', 'topic_slug', 'tag']); $qU = pick($QC, ['user_id', 'author_id', 'asker_id']);
$qN = pick($QC, ['author_name', 'user_name', 'asker_name', 'name', 'author']); $qC = pick($QC, ['created_at', 'created', 'date']);
$qV = pick($QC, ['views', 'view_count']); $qS = in_array('status', $QC, true) ? 'status' : null;
$qBest = in_array('best_answer_id', $QC, true) ? 'best_answer_id' : null; $qCnt = in_array('answers_count', $QC, true) ? 'answers_count' : null;
$aQ = pick($AC, ['question_id', 'qid']); $aB = pick($AC, ['content', 'body', 'answer', 'text', 'description']);
$aU = pick($AC, ['user_id', 'author_id']); $aN = pick($AC, ['author_name', 'user_name', 'name', 'author']);
$aC = pick($AC, ['created_at', 'created', 'date']); $aS = in_array('status', $AC, true) ? 'status' : null;
if (!($qT && $qB && $aQ && $aB)) exit('Không nhận diện được cấu trúc bảng questions/answers. Cột questions: ' . implode(', ', $QC) . ' | answers: ' . implode(', ', $AC));

$uid = null;
if ($qU || $aU) { try { $uid = (int)$pdo->query('SELECT id FROM users ORDER BY id LIMIT 1')->fetchColumn(); } catch (Throwable $e) {} if (!$uid) exit('Bảng users chưa có tài khoản nào. Hãy đăng ký 1 tài khoản rồi chạy lại.'); }

// [chủ đề, tiêu đề, nội dung, người hỏi, số ngày trước, lượt xem, [[người trả lời, nội dung, giờ trước]...], chỉ số câu hay nhất (hoặc null)]
$S = [
 ['ky-thuat', 'Cam sành bị rụng quả non nhiều, nguyên nhân và cách xử lý?',
  "Vườn cam sành nhà mình ở Hàm Yên khoảng 5 năm tuổi, năm nay sau khi đậu quả khoảng 3 tuần thì rụng khá nhiều quả non.\nTrời gần đây mưa xen nắng, mình có bón phân đợt trước khi ra hoa. Bà con cho mình hỏi nguyên nhân và cách khắc phục với?",
  'Anh Quang', 12, 186, [
   ['Chú Hải', "Cam đậu quả thường có đợt rụng sinh lý tự nhiên, nên rụng một phần là bình thường. Nếu rụng quá nhiều thì hay do: thiếu nước hoặc úng nước, bón đạm quá nhiều lúc ra hoa, thiếu canxi - bo, hoặc bị nhện, bọ xít chích hút.\nBạn nên giữ ẩm đều gốc, tỉa cành tạo thoáng, bón cân đối thêm kali, và phun bổ sung canxi - bo lúc đậu quả.", 280],
   ['Cô Lan', "Mình trồng cam ở gần vườn bạn, năm nào mưa nắng thất thường cũng bị như vậy. Bạn thử kiểm tra mặt dưới lá và quả non xem có nhện đỏ không. Nếu có sâu bệnh thì nên hỏi cán bộ khuyến nông xã về thuốc và liều dùng cho đúng.", 200]], 0],
 ['gia-ca', 'Giá cam sành Hàm Yên bán sỉ thường biến động theo thời điểm nào?',
  "Nhà mình chuẩn bị thu hoạch cam sành vụ chính. Bà con cho hỏi thường thời điểm nào trong vụ giá cao, lúc nào giá xuống để mình sắp xếp bán cho hợp lý?",
  'Chị Hoa', 9, 142, [
   ['Anh Tuấn', "Thường đầu vụ và gần Tết giá cao hơn, chính vụ hàng ra nhiều thì giá xuống. Giá còn phụ thuộc cỡ quả, độ mã và có đóng thùng hay không. Bạn xem thêm trang Thị trường của website để so sánh với mặt bằng giá các tin đang đăng, rồi chốt trực tiếp với người mua.", 200]], null],
 ['bao-quan', 'Làm sao bảo quản măng khô, nấm hương khô để không bị mốc?',
  "Mình mua măng khô và nấm hương khô số lượng nhiều về dùng dần, nhưng để vài tuần thấy có mùi ẩm. Cần bảo quản thế nào cho để được lâu?",
  'Cô Nga', 7, 98, [
   ['Cô Mai', "Quan trọng nhất là hàng phải thật khô trước khi cất. Bạn đựng trong túi hút chân không hoặc hũ thủy tinh đậy kín, cho thêm gói hút ẩm, để nơi khô thoáng, tránh nắng trực tiếp. Mỗi lần dùng lấy bằng dụng cụ khô và đóng kín lại ngay.", 160],
   ['Anh Việt', "Nếu thời tiết nồm ẩm, thỉnh thoảng bạn đem phơi nắng nhẹ hoặc sấy lại một lần cho khô. Hàng đã có đốm mốc đen hoặc mùi lạ thì nên bỏ, không dùng.", 120]], 0],
 ['tim-noi-ban', 'Mình có khoảng 2 tấn bưởi da xanh ở Yên Sơn, tìm nơi thu mua ở đâu?',
  "Vườn bưởi da xanh nhà mình sắp đến kỳ thu hoạch, khoảng 2 tấn. Bà con có ai biết hợp tác xã hoặc người thu mua uy tín thì chỉ giúp mình với.",
  'Chú Sơn', 5, 121, [
   ['Ban quản trị', "Bạn có thể đăng tin bán trên sàn (miễn phí) kèm ảnh thật, giá và số điện thoại để người mua liên hệ trực tiếp. Ngoài ra nên hỏi hợp tác xã nông nghiệp ở địa phương. Khi giao dịch, hạn chế chuyển tiền trước cho người chưa quen biết và nên thỏa thuận rõ cách cân, giá, thời gian lấy hàng.", 100],
   ['Chị Ngân', "Bạn nên phân loại quả theo cỡ trước khi chào hàng, người mua thường trả giá tốt hơn cho hàng đồng đều.", 70]], 0],
 ['giong', 'Trồng chè Shan tuyết cần chọn giống và đất như thế nào?',
  "Gia đình mình có khoảng 1 ha đất đồi cao ở vùng núi, muốn trồng chè Shan tuyết. Cần lưu ý gì về giống, đất và chăm sóc ban đầu?",
  'Anh Dũng', 4, 77, [
   ['Chú Hải', "Chè Shan tuyết ưa khí hậu mát, độ cao lớn, đất tơi xốp, thoát nước tốt, tầng đất dày và hơi chua. Bạn nên mua cây giống ở cơ sở có nguồn gốc rõ ràng, không lấy giống trôi nổi. Nên liên hệ khuyến nông địa phương để được hướng dẫn mật độ trồng và cách chăm cây giai đoạn đầu.", 80]], null],
 ['ky-thuat', 'Gừng củ già Hàm Yên bảo quản thế nào để không bị thối củ?',
  "Mình thu hoạch gừng nhưng chưa bán ngay, để trong nhà một thời gian thấy một số củ bị mềm và thối. Có cách nào bảo quản được lâu không?",
  'Cô Thủy', 3, 54, [
   ['Cô Lan', "Bạn thu hoạch lúc đất khô ráo, để gừng ráo vết xước rồi mới cất, không rửa nước. Cất nơi khô thoáng, có thể xếp lớp với cát khô hoặc trấu. Thường xuyên kiểm tra và loại bỏ củ hỏng để không lây sang củ khác.", 40]], 0],
 ['khac', 'Đăng tin bán nông sản trên website có mất phí không?',
  "Mình mới tham gia, muốn đăng tin bán nông sản nhà làm. Cho mình hỏi có mất phí không và tin bao lâu thì hiển thị?",
  'Chị Oanh', 1, 33, [
   ['Ban quản trị', "Đăng tin hoàn toàn miễn phí. Tin của thành viên được quản trị viên xem xét trước khi hiển thị, bạn theo dõi trạng thái trong trang Tài khoản. Website chỉ kết nối người mua và người bán, không thu hộ tiền. Cần hỗ trợ thêm bạn nhắn Zalo " . SITE_PHONE . ".", 20]], 0],
 ['tim-noi-ban', 'Ai có nhu cầu thu mua măng khô Na Hang số lượng lớn không ạ?',
  "Bên mình có nguồn măng khô Na Hang sản lượng ổn định theo mùa, muốn tìm đầu ra. Bà con có thông tin thì cho mình xin với.",
  'Anh Việt', 0, 12, [], null],
];
$ts = function (int $d, int $h = 0) { return date('Y-m-d H:i:s', time() - $d * 86400 - $h * 3600 - 600); };
$done = []; $skip = 0;
foreach ($S as [$tp, $title, $body, $who, $days, $views, $answers, $bestIdx]) {
    $ex = $pdo->prepare('SELECT 1 FROM `questions` WHERE `' . $qT . '`=?'); $ex->execute([$title]);
    if ($ex->fetchColumn()) { $skip++; continue; }
    $d = [$qT => $title, $qB => $body];
    if ($qTp) $d[$qTp] = $tp; if ($qU) $d[$qU] = $uid; if ($qN) $d[$qN] = $who; if ($qC) $d[$qC] = $ts($days, 5);
    if ($qS) $d[$qS] = 1; if ($qV) $d[$qV] = $views; if ($qCnt) $d[$qCnt] = 0;
    $qid = ins($pdo, 'questions', $d); $aids = [];
    foreach ($answers as [$an, $abody, $hAgo]) {
        $a = [$aQ => $qid, $aB => $abody];
        if ($aU) $a[$aU] = $uid; if ($aN) $a[$aN] = $an; if ($aC) $a[$aC] = $ts(max(0, $days - 1), max(1, (int)($hAgo / 10))); if ($aS) $a[$aS] = 1;
        $aids[] = ins($pdo, 'answers', $a);
    }
    if ($qCnt) $pdo->prepare("UPDATE questions SET `$qCnt`=? WHERE id=?")->execute([count($aids), $qid]);
    if ($qBest && $bestIdx !== null && isset($aids[$bestIdx])) $pdo->prepare("UPDATE questions SET `$qBest`=? WHERE id=?")->execute([$aids[$bestIdx], $qid]);
    $done[] = $title;
}
?><!doctype html><meta charset="utf-8"><title>Câu hỏi mẫu</title>
<body style="font-family:Arial,sans-serif;max-width:640px;margin:40px auto;line-height:1.7">
<h2>Đã thêm <?= count($done) ?> câu hỏi mẫu (bỏ qua <?= $skip ?> câu đã có)</h2>
<ul><?php foreach ($done as $t): ?><li><?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach ?></ul>
<p><a href="hoi-dap.php">Xem trang Hỏi đáp →</a></p>
<p style="color:#b91c1c"><b>Quan trọng:</b> hãy xóa file <code>hoi-dap-mau.php</code> sau khi chạy xong.</p></body>
