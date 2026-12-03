<?php
// Trang Hỏi đáp nông nghiệp: danh sách, chi tiết câu hỏi, đặt câu hỏi, trả lời.
// Trang tự nhận diện tên cột của bảng `questions` / `answers`, nên dùng được với cấu trúc CSDL hiện có.
require __DIR__ . '/info_layout.php'; $pdo = db();

const QA_PER = 10;
const QA_TOPICS = ['ky-thuat' => 'Kỹ thuật trồng trọt', 'gia-ca' => 'Giá cả thị trường', 'giong' => 'Tìm giống', 'tim-noi-ban' => 'Tìm nơi bán / thu mua', 'bao-quan' => 'Bảo quản & chế biến', 'khac' => 'Khác'];
const QA_STATES = ['' => 'Tất cả', 'chua' => 'Chưa có trả lời', 'co' => 'Đã có trả lời', 'giai' => 'Đã giải quyết'];

function qa_cols(PDO $p, string $t): array {
    static $c = [];
    if (!isset($c[$t])) { try { $c[$t] = array_column($p->query('SHOW COLUMNS FROM `' . $t . '`')->fetchAll(), 'Field'); } catch (Throwable $e) { $c[$t] = []; } }
    return $c[$t];
}
function qa_pick(array $cols, array $cand): ?string { foreach ($cand as $x) if (in_array($x, $cols, true)) return $x; return null; }
function qa_ago(?string $d): string {
    $t = $d ? strtotime($d) : 0; if (!$t) return '';
    $s = time() - $t;
    if ($s < 60) return 'Vừa xong'; if ($s < 3600) return floor($s / 60) . ' phút trước';
    if ($s < 86400) return floor($s / 3600) . ' giờ trước'; if ($s < 2592000) return floor($s / 86400) . ' ngày trước';
    return date('d/m/Y', $t);
}
function qa_insert(PDO $pdo, string $table, array $d): int {
    $k = array_keys($d);
    $pdo->prepare('INSERT INTO `' . $table . '` (`' . implode('`,`', $k) . '`) VALUES (' . implode(',', array_fill(0, count($k), '?')) . ')')->execute(array_values($d));
    return (int)$pdo->lastInsertId();
}
function qa_login_url(): string {
    if (function_exists('user_menu') && preg_match('#<a[^>]*href="([^"]+)"[^>]*>\s*Đăng nhập#u', user_menu(), $m)) return html_entity_decode($m[1]);
    return 'dang-nhap.php';
}
function qa_initial(string $n): string { $n = trim($n); return $n === '' ? '?' : mb_strtoupper(mb_substr($n, 0, 1)); }
function qa_url(array $over = []): string {
    $q = array_merge(['q' => $_GET['q'] ?? '', 'cd' => $_GET['cd'] ?? '', 'tt' => $_GET['tt'] ?? '', 'p' => 1], $over);
    $q = array_filter($q, function ($v) { return $v !== '' && $v !== null && $v !== 1; });
    return 'hoi-dap.php' . ($q ? '?' . http_build_query($q) : '');
}

$QC = qa_cols($pdo, 'questions'); $AC = qa_cols($pdo, 'answers'); $UC = qa_cols($pdo, 'users');
$qT = qa_pick($QC, ['title', 'question', 'subject', 'heading']);   $qB = qa_pick($QC, ['content', 'body', 'description', 'detail', 'details', 'text']);
$qTp = qa_pick($QC, ['topic', 'category', 'chu_de', 'topic_slug', 'tag']); $qU = qa_pick($QC, ['user_id', 'author_id', 'asker_id']);
$qN = qa_pick($QC, ['author_name', 'user_name', 'asker_name', 'name', 'author']); $qC = qa_pick($QC, ['created_at', 'created', 'date']);
$qV = qa_pick($QC, ['views', 'view_count']); $qS = in_array('status', $QC, true) ? 'status' : null;
$qBest = in_array('best_answer_id', $QC, true) ? 'best_answer_id' : null; $qCnt = in_array('answers_count', $QC, true) ? 'answers_count' : null;
$aQ = qa_pick($AC, ['question_id', 'qid']); $aB = qa_pick($AC, ['content', 'body', 'answer', 'text', 'description']);
$aU = qa_pick($AC, ['user_id', 'author_id']); $aN = qa_pick($AC, ['author_name', 'user_name', 'name', 'author']);
$aC = qa_pick($AC, ['created_at', 'created', 'date']); $aS = in_array('status', $AC, true) ? 'status' : null;
$hasUserName = in_array('name', $UC, true);

if (!($qT && $qB && $aQ && $aB)) {
    header_html('Hỏi đáp', 'hd'); ?>
    <div class="wrap page"><div class="empty"><p>Không nhận diện được cấu trúc bảng <b>questions</b> / <b>answers</b>.<br>Cột hiện có: questions (<?= e(implode(', ', $QC)) ?>), answers (<?= e(implode(', ', $AC)) ?>).</p><a class="btn-primary" href="lien-he.php">Báo cho quản trị viên</a></div></div>
    <?php footer_html(); exit;
}

// Biểu thức SQL dùng chung
$authQ = 'COALESCE(' . ($qN ? "NULLIF(q.`$qN`,'')" : 'NULL') . ',' . ($qU && $hasUserName ? "(SELECT u.`name` FROM `users` u WHERE u.`id`=q.`$qU`)" : 'NULL') . ",'Thành viên')";
$authA = 'COALESCE(' . ($aN ? "NULLIF(a.`$aN`,'')" : 'NULL') . ',' . ($aU && $hasUserName ? "(SELECT u.`name` FROM `users` u WHERE u.`id`=a.`$aU`)" : 'NULL') . ",'Thành viên')";
$acExpr = "(SELECT COUNT(*) FROM `answers` a WHERE a.`$aQ`=q.`id`" . ($aS ? " AND a.`$aS`=1" : '') . ')';
$svExpr = $qBest ? "(q.`$qBest` IS NOT NULL AND q.`$qBest`<>0)" : '0';
$baseWhere = '1=1' . ($qS ? " AND q.`$qS`=1" : '');
$selQ = "q.`id` AS id, q.`$qT` AS t, q.`$qB` AS b, " . ($qTp ? "q.`$qTp`" : 'NULL') . ' AS tp, ' . ($qC ? "q.`$qC`" : 'NULL') . ' AS c, '
      . ($qV ? "q.`$qV`" : '0') . " AS v, $acExpr AS ac, $svExpr AS sv, $authQ AS au, " . ($qU ? "q.`$qU`" : 'NULL') . ' AS uid, ' . ($qBest ? "q.`$qBest`" : 'NULL') . ' AS best';

$me = function_exists('current_user') ? current_user() : null; $meId = (int)($me['id'] ?? 0);
$loginUrl = qa_login_url(); $err = ''; $form = ['title' => '', 'body' => '', 'topic' => 'ky-thuat', 'answer' => ''];

/* ---------------- Xử lý gửi biểu mẫu ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = (string)($_POST['act'] ?? '');
    if (!$me) { flash('Vui lòng đăng nhập để tham gia hỏi đáp.'); go($loginUrl); }
    $now = date('Y-m-d H:i:s');
    if ($act === 'ask') {
        $form = ['title' => trim($_POST['title'] ?? ''), 'body' => trim($_POST['body'] ?? ''), 'topic' => (string)($_POST['topic'] ?? 'khac'), 'answer' => ''];
        if (!isset(QA_TOPICS[$form['topic']])) $form['topic'] = 'khac';
        if (time() - (int)($_SESSION['last_qa'] ?? 0) < 20) $err = 'Bạn thao tác quá nhanh, vui lòng thử lại sau ít giây.';
        elseif (mb_strlen($form['title']) < 10 || mb_strlen($form['title']) > 200) $err = 'Tiêu đề cần từ 10 đến 200 ký tự.';
        elseif (mb_strlen($form['body']) < 20 || mb_strlen($form['body']) > 3000) $err = 'Nội dung cần từ 20 đến 3000 ký tự.';
        else {
            $d = [$qT => $form['title'], $qB => $form['body']];
            if ($qTp) $d[$qTp] = $form['topic']; if ($qU) $d[$qU] = $meId; if ($qN) $d[$qN] = mb_substr((string)($me['name'] ?? ''), 0, 100);
            if ($qC) $d[$qC] = $now; if ($qS) $d[$qS] = 1; if ($qV) $d[$qV] = 0; if ($qCnt) $d[$qCnt] = 0;
            try { $nid = qa_insert($pdo, 'questions', $d); $_SESSION['last_qa'] = time(); flash('Đã đăng câu hỏi. Cộng đồng sẽ sớm trả lời bạn.'); go('hoi-dap.php?id=' . $nid); }
            catch (Throwable $ex) { $err = 'Không lưu được câu hỏi, vui lòng thử lại hoặc liên hệ quản trị viên.'; }
        }
        $_GET['hoi'] = 1;
    } elseif ($act === 'answer') {
        $qid = (int)($_POST['qid'] ?? 0); $form['answer'] = trim($_POST['answer'] ?? '');
        if (time() - (int)($_SESSION['last_qa'] ?? 0) < 10) $err = 'Bạn thao tác quá nhanh, vui lòng thử lại sau ít giây.';
        elseif (mb_strlen($form['answer']) < 5 || mb_strlen($form['answer']) > 3000) $err = 'Câu trả lời cần từ 5 đến 3000 ký tự.';
        else {
            $ex = $pdo->prepare("SELECT 1 FROM questions q WHERE q.`id`=? AND $baseWhere"); $ex->execute([$qid]);
            if ($ex->fetchColumn()) {
                $d = [$aQ => $qid, $aB => $form['answer']];
                if ($aU) $d[$aU] = $meId; if ($aN) $d[$aN] = mb_substr((string)($me['name'] ?? ''), 0, 100); if ($aC) $d[$aC] = $now; if ($aS) $d[$aS] = 1;
                try { qa_insert($pdo, 'answers', $d); $_SESSION['last_qa'] = time(); try { recount_answers($pdo, $qid); } catch (Throwable $e2) {} flash('Cảm ơn bạn đã trả lời!'); go('hoi-dap.php?id=' . $qid . '#tra-loi'); }
                catch (Throwable $ex2) { $err = 'Không lưu được câu trả lời, vui lòng thử lại.'; }
            } else $err = 'Câu hỏi không tồn tại.';
        }
        $_GET['id'] = $qid;
    } elseif ($act === 'best' && $qBest && $qU) {
        $qid = (int)($_POST['qid'] ?? 0); $aid = (int)($_POST['aid'] ?? 0);
        $own = $pdo->prepare("SELECT 1 FROM questions q WHERE q.`id`=? AND q.`$qU`=?"); $own->execute([$qid, $meId]);
        $okA = $pdo->prepare("SELECT 1 FROM answers a WHERE a.`id`=? AND a.`$aQ`=?"); $okA->execute([$aid, $qid]);
        if ($own->fetchColumn() && $okA->fetchColumn()) { $pdo->prepare("UPDATE questions SET `$qBest`=? WHERE `id`=?")->execute([$aid, $qid]); flash('Đã đánh dấu câu trả lời hay nhất.'); }
        go('hoi-dap.php?id=' . $qid . '#tra-loi');
    }
}

$id = (int)($_GET['id'] ?? 0); $topicLbl = function ($v) { return $v === null || $v === '' ? '' : (QA_TOPICS[$v] ?? (string)$v); };

/* ================= CHI TIẾT CÂU HỎI ================= */
if ($id > 0) {
    $st = $pdo->prepare("SELECT $selQ FROM `questions` q WHERE q.`id`=? AND $baseWhere"); $st->execute([$id]); $Q = $st->fetch();
    if (!$Q) { http_response_code(404); header_html('Không tìm thấy', 'hd'); ?>
        <div class="wrap page"><div class="empty"><p>Câu hỏi không tồn tại hoặc đã bị gỡ.</p><a class="btn-primary" href="hoi-dap.php">Về trang Hỏi đáp</a></div></div>
        <?php footer_html(); exit; }
    if ($qV && empty($_SESSION['qv'][$id])) { $_SESSION['qv'][$id] = 1; try { $pdo->prepare("UPDATE questions SET `$qV`=`$qV`+1 WHERE `id`=?")->execute([$id]); $Q['v'] = (int)$Q['v'] + 1; } catch (Throwable $e) {} }
    $bestId = (int)($Q['best'] ?? 0);
    $as = $pdo->prepare("SELECT a.`id` AS id, a.`$aB` AS b, " . ($aC ? "a.`$aC`" : 'NULL') . " AS c, $authA AS au FROM `answers` a WHERE a.`$aQ`=?" . ($aS ? " AND a.`$aS`=1" : '') . ' ORDER BY (a.`id`=?) DESC, a.`id` ASC');
    $as->execute([$id, $bestId]); $A = $as->fetchAll();
    $rel = $pdo->prepare("SELECT $selQ FROM `questions` q WHERE $baseWhere AND q.`id`<>? ORDER BY " . ($qTp && $Q['tp'] !== null ? 'CASE WHEN q.`' . $qTp . '`=? THEN 0 ELSE 1 END, ' : '') . 'q.`id` DESC LIMIT 5');
    $rel->execute($qTp && $Q['tp'] !== null ? [$id, $Q['tp']] : [$id]); $R = $rel->fetchAll();
    $isOwner = $qU && $meId > 0 && (int)$Q['uid'] === $meId;
    header_html($Q['t'], 'hd'); ?>
<section class="info-hero qa-hero"><div class="wrap">
  <nav class="crumb" aria-label="Đường dẫn"><a href="index.php">Trang chủ</a><span>›</span><a href="hoi-dap.php">Hỏi đáp</a><span>›</span><b>Chi tiết câu hỏi</b></nav>
</div></section>
<div class="wrap qa-grid">
  <main class="qa-main-col">
    <article class="isec qa-q">
      <div class="qa-tags"><?php if ($topicLbl($Q['tp'])): ?><span class="tag"><?= e($topicLbl($Q['tp'])) ?></span><?php endif ?><?php if ((int)$Q['sv']): ?><span class="qa-badge ok">✓ Đã giải quyết</span><?php elseif ((int)$Q['ac'] === 0): ?><span class="qa-badge wait">Chờ trả lời</span><?php endif ?></div>
      <h1 class="qa-title"><?= e((string)$Q['t']) ?></h1>
      <div class="qa-who"><span class="qav"><?= e(qa_initial((string)$Q['au'])) ?></span><div><b><?= e((string)$Q['au']) ?></b><small><?= e(qa_ago($Q['c'])) ?> · <?= (int)$Q['v'] ?> lượt xem</small></div></div>
      <div class="qa-body"><?= nl2br(e((string)$Q['b'])) ?></div>
    </article>

    <section class="isec" id="tra-loi"><h2><i><?= count($A) ?></i><?= count($A) ? 'Câu trả lời' : 'Chưa có câu trả lời' ?></h2>
      <?php if (!$A): ?><p class="mute">Hãy là người đầu tiên chia sẻ kinh nghiệm của bạn.</p><?php endif ?>
      <?php foreach ($A as $a): $isBest = $bestId && (int)$a['id'] === $bestId; ?>
        <div class="qa-ans<?= $isBest ? ' best' : '' ?>">
          <?php if ($isBest): ?><span class="qa-badge ok">✓ Trả lời hay nhất</span><?php endif ?>
          <div class="qa-who"><span class="qav sm"><?= e(qa_initial((string)$a['au'])) ?></span><div><b><?= e((string)$a['au']) ?></b><small><?= e(qa_ago($a['c'])) ?></small></div></div>
          <div class="qa-body"><?= nl2br(e((string)$a['b'])) ?></div>
          <?php if ($isOwner && !$isBest): ?><form method="post" class="qa-bestform"><?= csrf_field() ?><input type="hidden" name="act" value="best"><input type="hidden" name="qid" value="<?= $id ?>"><input type="hidden" name="aid" value="<?= (int)$a['id'] ?>"><button class="btn-outline sm">Đánh dấu hay nhất</button></form><?php endif ?>
        </div>
      <?php endforeach ?>
    </section>

    <section class="isec" id="viet-tra-loi"><h2><i>✎</i>Viết câu trả lời</h2>
      <?php if ($err): ?><p class="err" role="alert"><?= e($err) ?></p><?php endif ?>
      <?php if ($me): ?>
      <form method="post" class="cform"><?= csrf_field() ?><input type="hidden" name="act" value="answer"><input type="hidden" name="qid" value="<?= $id ?>">
        <label>Câu trả lời của bạn<textarea name="answer" rows="5" required minlength="5" maxlength="3000" placeholder="Chia sẻ kinh nghiệm, cách làm hoặc nơi bán cụ thể..."><?= e($form['answer']) ?></textarea></label>
        <button class="btn-primary">Gửi câu trả lời</button>
      </form>
      <?php else: ?><div class="callout">Bạn cần <a href="<?= e($loginUrl) ?>"><b>đăng nhập</b></a> để trả lời câu hỏi này.</div><?php endif ?>
    </section>
  </main>
  <aside class="qa-side">
    <section class="panel"><h2 class="ph"><span class="pi"><?= icon('chat', 18) ?></span>Câu hỏi liên quan</h2>
      <div class="qa-rel"><?php foreach ($R as $r): ?><a href="hoi-dap.php?id=<?= (int)$r['id'] ?>"><b><?= e((string)$r['t']) ?></b><small><?= (int)$r['ac'] ?> trả lời · <?= e(qa_ago($r['c'])) ?></small></a><?php endforeach ?><?php if (!$R): ?><p class="mute pad">Chưa có câu hỏi khác.</p><?php endif ?></div>
    </section>
    <?php support_card(); ?>
    <a class="btn-primary qa-ask-side" href="hoi-dap.php?hoi=1">+ Đặt câu hỏi mới</a>
  </aside>
</div>
<?php footer_html(); exit; }

/* ================= ĐẶT CÂU HỎI ================= */
if (!empty($_GET['hoi'])) { header_html('Đặt câu hỏi', 'hd'); ?>
<section class="info-hero qa-hero"><div class="wrap">
  <nav class="crumb" aria-label="Đường dẫn"><a href="index.php">Trang chủ</a><span>›</span><a href="hoi-dap.php">Hỏi đáp</a><span>›</span><b>Đặt câu hỏi</b></nav>
  <div class="ih-row"><span class="ih-ico"><?= icon('chat', 30) ?></span><div><h1>Đặt câu hỏi cho cộng đồng</h1><p>Mô tả càng cụ thể (loại cây, vùng trồng, tình trạng), bạn càng nhận được câu trả lời hữu ích.</p></div></div>
</div></section>
<div class="wrap qa-grid">
  <main class="qa-main-col"><section class="isec" id="dat-cau-hoi"><h2><i>?</i>Nội dung câu hỏi</h2>
    <?php if ($err): ?><p class="err" role="alert"><?= e($err) ?></p><?php endif ?>
    <?php if ($me): ?>
    <form method="post" class="cform"><?= csrf_field() ?><input type="hidden" name="act" value="ask">
      <label>Chủ đề<select name="topic"><?php foreach (QA_TOPICS as $k => $v): ?><option value="<?= e($k) ?>" <?= $form['topic'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach ?></select></label>
      <label>Tiêu đề câu hỏi<input name="title" required minlength="10" maxlength="200" value="<?= e($form['title']) ?>" placeholder="Ví dụ: Cam sành bị rụng quả non, nguyên nhân là gì?"></label>
      <label>Mô tả chi tiết<textarea name="body" rows="7" required minlength="20" maxlength="3000" placeholder="Nêu rõ loại cây/sản phẩm, vùng, thời điểm, điều bạn đã thử..."><?= e($form['body']) ?></textarea></label>
      <button class="btn-primary">Đăng câu hỏi</button>
    </form>
    <?php else: ?><div class="callout">Bạn cần <a href="<?= e($loginUrl) ?>"><b>đăng nhập</b></a> để đặt câu hỏi.</div><?php endif ?>
  </section></main>
  <aside class="qa-side">
    <section class="panel"><h2 class="ph"><span class="pi"><?= icon('compass', 18) ?></span>Mẹo hỏi hiệu quả</h2>
      <ul class="qa-tips"><li>Một câu hỏi cho một vấn đề.</li><li>Nêu rõ vùng, giống, thời điểm.</li><li>Đính kèm số liệu: diện tích, sản lượng, giá.</li><li>Không đăng số điện thoại hay quảng cáo.</li></ul></section>
    <?php support_card(); ?>
  </aside>
</div>
<?php footer_html(); exit; }

/* ================= DANH SÁCH ================= */
$kw = trim($_GET['q'] ?? ''); $cd = (string)($_GET['cd'] ?? ''); $tt = (string)($_GET['tt'] ?? ''); $page = max(1, (int)($_GET['p'] ?? 1));
if (!isset(QA_TOPICS[$cd])) $cd = ''; if (!isset(QA_STATES[$tt])) $tt = '';
$w = $baseWhere; $par = [];
if ($kw !== '') { $w .= " AND (q.`$qT` LIKE ? OR q.`$qB` LIKE ?)"; $par[] = '%' . $kw . '%'; $par[] = '%' . $kw . '%'; }
if ($cd !== '' && $qTp) { $w .= " AND q.`$qTp`=?"; $par[] = $cd; }
if ($tt === 'chua') $w .= " AND $acExpr=0"; elseif ($tt === 'co') $w .= " AND $acExpr>0"; elseif ($tt === 'giai' && $qBest) $w .= " AND $svExpr";
$total = 0; $rows = [];
try {
    $c = $pdo->prepare("SELECT COUNT(*) FROM `questions` q WHERE $w"); $c->execute($par); $total = (int)$c->fetchColumn();
    $pages = max(1, (int)ceil($total / QA_PER)); $page = min($page, $pages); $off = ($page - 1) * QA_PER;
    $l = $pdo->prepare("SELECT $selQ FROM `questions` q WHERE $w ORDER BY q.`id` DESC LIMIT " . QA_PER . " OFFSET $off"); $l->execute($par); $rows = $l->fetchAll();
} catch (Throwable $ex) { $pages = 1; }
$S = ['q' => 0, 'a' => 0, 'sv' => 0, 'un' => 0]; $tc = [];
try {
    $S['q'] = (int)$pdo->query("SELECT COUNT(*) FROM `questions` q WHERE $baseWhere")->fetchColumn();
    $S['a'] = (int)$pdo->query('SELECT COUNT(*) FROM `answers` a' . ($aS ? " WHERE a.`$aS`=1" : ''))->fetchColumn();
    if ($qBest) $S['sv'] = (int)$pdo->query("SELECT COUNT(*) FROM `questions` q WHERE $baseWhere AND $svExpr")->fetchColumn();
    $S['un'] = (int)$pdo->query("SELECT COUNT(*) FROM `questions` q WHERE $baseWhere AND $acExpr=0")->fetchColumn();
    if ($qTp) foreach ($pdo->query("SELECT q.`$qTp` k, COUNT(*) n FROM `questions` q WHERE $baseWhere GROUP BY q.`$qTp`")->fetchAll() as $r) $tc[(string)$r['k']] = (int)$r['n'];
} catch (Throwable $ex) {}
header_html('Hỏi đáp', 'hd'); ?>
<section class="info-hero qa-hero"><div class="wrap">
  <nav class="crumb" aria-label="Đường dẫn"><a href="index.php">Trang chủ</a><span>›</span><b>Hỏi đáp</b></nav>
  <div class="ih-row"><span class="ih-ico"><?= icon('chat', 30) ?></span>
    <div style="flex:1"><h1>Hỏi đáp nông nghiệp</h1><p>Hỏi kỹ thuật trồng trọt, giá cả, tìm giống, tìm nơi bán... cộng đồng bà con sẽ trả lời.</p>
      <div class="ih-meta"><span><?= icon('chat', 14) ?><?= $S['q'] ?> câu hỏi</span><span><?= icon('user', 14) ?><?= $S['a'] ?> câu trả lời</span><?php if ($qBest): ?><span>✓ <?= $S['sv'] ?> đã giải quyết</span><?php endif ?></div></div>
    <a class="btn-primary qa-ask" href="hoi-dap.php?hoi=1">+ Đặt câu hỏi</a>
  </div>
</div></section>
<div class="wrap qa-grid">
  <main class="qa-main-col">
    <form class="qa-filter2" method="get" action="hoi-dap.php">
      <div class="qa-search"><?= icon('search', 18) ?><input name="q" value="<?= e($kw) ?>" placeholder="Tìm câu hỏi: cam sành, rụng quả, giá gạo..." aria-label="Tìm câu hỏi"></div>
      <?php if ($qTp): ?><select name="cd" aria-label="Chủ đề"><option value="">Mọi chủ đề</option><?php foreach (QA_TOPICS as $k => $v): ?><option value="<?= e($k) ?>" <?= $cd === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach ?></select><?php endif ?>
      <select name="tt" aria-label="Trạng thái"><?php foreach (QA_STATES as $k => $v): if ($k === 'giai' && !$qBest) continue; ?><option value="<?= e($k) ?>" <?= $tt === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach ?></select>
      <button class="btn-primary">Lọc</button>
    </form>
    <div class="qa-count"><?= $total ?> câu hỏi<?= ($kw !== '' || $cd !== '' || $tt !== '') ? ' phù hợp' : '' ?><?php if ($kw !== '' || $cd !== '' || $tt !== ''): ?> · <a href="hoi-dap.php">Xóa bộ lọc</a><?php endif ?></div>

    <?php if (!$rows): ?><div class="empty"><p>Chưa có câu hỏi phù hợp.</p><a class="btn-primary" href="hoi-dap.php?hoi=1">Đặt câu hỏi đầu tiên</a></div><?php endif ?>
    <?php foreach ($rows as $r): ?>
    <article class="qa-card">
      <div class="qa-stats"><div class="<?= (int)$r['sv'] ? 'ok' : ((int)$r['ac'] > 0 ? 'has' : '') ?>"><b><?= (int)$r['ac'] ?></b><small>trả lời</small></div><div><b><?= (int)$r['v'] ?></b><small>lượt xem</small></div></div>
      <div class="qa-cm">
        <h3><a href="hoi-dap.php?id=<?= (int)$r['id'] ?>"><?= e((string)$r['t']) ?></a></h3>
        <p><?= e(mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)$r['b']))), 0, 170)) ?>…</p>
        <div class="qa-foot">
          <?php if ($topicLbl($r['tp'])): ?><span class="tag"><?= e($topicLbl($r['tp'])) ?></span><?php endif ?>
          <?php if ((int)$r['sv']): ?><span class="qa-badge ok">✓ Đã giải quyết</span><?php elseif ((int)$r['ac'] === 0): ?><span class="qa-badge wait">Chờ trả lời</span><?php endif ?>
          <span class="qa-by"><span class="qav xs"><?= e(qa_initial((string)$r['au'])) ?></span><?= e((string)$r['au']) ?> · <?= e(qa_ago($r['c'])) ?></span>
        </div>
      </div>
    </article>
    <?php endforeach ?>

    <?php if ($pages > 1): ?><nav class="qa-pg" aria-label="Phân trang">
      <?php if ($page > 1): ?><a href="<?= e(qa_url(['p' => $page - 1])) ?>">‹ Trước</a><?php endif ?>
      <?php for ($i = 1; $i <= $pages; $i++): ?><a class="<?= $i === $page ? 'on' : '' ?>" href="<?= e(qa_url(['p' => $i])) ?>"><?= $i ?></a><?php endfor ?>
      <?php if ($page < $pages): ?><a href="<?= e(qa_url(['p' => $page + 1])) ?>">Sau ›</a><?php endif ?>
    </nav><?php endif ?>
  </main>

  <aside class="qa-side">
    <?php if ($qTp): ?><section class="panel"><h2 class="ph"><span class="pi"><?= icon('filter', 18) ?></span>Chủ đề</h2>
      <nav class="cat-list"><a href="<?= e(qa_url(['cd' => '', 'p' => 1])) ?>" class="<?= $cd === '' ? 'on' : '' ?>"><?= icon('layers') ?>Tất cả <em class="cnt"><?= $S['q'] ?></em></a>
      <?php foreach (QA_TOPICS as $k => $v): ?><a href="<?= e(qa_url(['cd' => $k, 'p' => 1])) ?>" class="<?= $cd === $k ? 'on' : '' ?>"><?= icon('sprout') ?><?= e($v) ?> <em class="cnt"><?= (int)($tc[$k] ?? 0) ?></em></a><?php endforeach ?></nav></section><?php endif ?>
    <section class="panel"><h2 class="ph"><span class="pi blue"><?= icon('compass', 18) ?></span>Quy tắc hỏi đáp</h2>
      <ul class="qa-tips"><li>Hỏi rõ ràng, một vấn đề một câu hỏi.</li><li>Trả lời dựa trên kinh nghiệm thực tế.</li><li>Không quảng cáo, không công kích cá nhân.</li><li>Xem <a href="dieu-khoan.php#cong-dong">Điều khoản</a> để biết thêm.</li></ul></section>
    <?php support_card(); ?>
  </aside>
</div>
<?php footer_html();
