<?php
require __DIR__ . '/_boot.php'; $u = a_require(); $pdo = db();
$tab = (($_GET['tab'] ?? $_POST['tab'] ?? 'reviews') === 'answers') ? 'answers' : 'reviews';
$T = $tab === 'answers' ? 'answers' : 'reviews';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    a_csrf_check();
    [$op, $ids] = a_selection();
    $back = 'reviews.php?tab=' . $tab;
    if (!$ids || !a_table($T)) { a_flash('err', 'Bạn chưa chọn mục nào.'); a_back($back); }
    $in = implode(',', array_fill(0, count($ids), '?'));
    $qids = [];
    if ($tab === 'answers') { $s = $pdo->prepare("SELECT DISTINCT question_id FROM answers WHERE id IN ($in)"); $s->execute($ids); $qids = array_column($s->fetchAll(), 'question_id'); }
    if ($op === 'approve' || $op === 'reject') {
        try { $n = a_mod_apply($tab === 'answers' ? 'answer' : 'review', $ids, $op); } catch (Throwable $ex) { error_log($ex); $n = -1; }
        if ($n > 0) a_log($tab . ($op === 'approve' ? '.approve' : '.reject'), $T, implode(',', $ids));
        a_flash($n > 0 ? 'ok' : 'err', $n > 0 ? ($op === 'approve' ? 'Đã duyệt ' : 'Đã từ chối ') . $n . ' mục. Quyết định đã được ghi vào lịch sử kiểm duyệt.' : ($n === 0 ? 'Các mục đã chọn đang ở trạng thái này, không có gì thay đổi.' : 'Không ghi được quyết định, vui lòng thử lại.'));
    } elseif ($op === 'delete') {
        if ($u['role'] !== 'admin') { a_flash('err', 'Chỉ quản trị viên cấp cao mới được xóa.'); a_back($back); }
        $pdo->prepare("DELETE FROM `$T` WHERE id IN ($in)")->execute($ids);
        a_log($tab . '.delete', $T, implode(',', $ids));
        a_flash('ok', 'Đã xóa ' . count($ids) . ' mục.');
    } else { a_flash('err', 'Thao tác không hợp lệ.'); a_back($back); }
    foreach ($qids as $qid) { try { recount_answers($pdo, (int)$qid); } catch (Throwable $ex) { error_log($ex); } }   // cập nhật lại số trả lời của câu hỏi
    a_back($back);
}

$fs = isset($_GET['status']) ? (string)$_GET['status'] : ($tab === 'reviews' ? '0' : '');
$per = 15; $rows = []; $total = 0; $tableOk = a_table($T);
$counts = ['reviews' => a_count('reviews', 'status=0'), 'answers' => a_count('answers', 'status=0')];
if ($tableOk) {
    $where = ['1']; $args = [];
    if (in_array($fs, ['0', '1', '2'], true)) { $where[] = 't.status=?'; $args[] = (int)$fs; }
    $W = implode(' AND ', $where);
    $st = $pdo->prepare("SELECT COUNT(*) FROM `$T` t WHERE $W"); $st->execute($args); $total = (int)$st->fetchColumn();
    [$page, $pages, $off] = a_page($total, $per);
    if ($tab === 'reviews') {
        $cC = a_pick('reviews', ['content', 'comment', 'body']); $cA = a_pick('reviews', ['author_name', 'name', 'user_name']);
        $cR = a_pick('reviews', ['rating', 'stars']); $cP = a_pick('reviews', ['post_id', 'product_id']);
        $sel = 't.id,t.status,t.created_at,' . ($cC ? "t.`$cC`" : "''") . ' AS body,' . ($cA ? "t.`$cA`" : "''") . ' AS author,' . ($cR ? "t.`$cR`" : '0') . ' AS rating,' . ($cP ? "t.`$cP`" : '0') . ' AS pid,' . ($cP ? 'p.title' : "''") . ' AS subject';
        $sql = "SELECT $sel FROM reviews t " . ($cP ? "LEFT JOIN posts p ON p.id=t.`$cP`" : '') . " WHERE $W ORDER BY t.id DESC LIMIT $per OFFSET $off";
    } else {
        $cC = a_pick('answers', ['content', 'body', 'answer', 'text']); $cA = a_pick('answers', ['author', 'author_name', 'user_name', 'name']);
        $cQ = a_table('questions') ? a_pick('questions', ['title', 'question', 'subject', 'content']) : null;
        $sel = 't.id,t.status,t.created_at,' . ($cC ? "t.`$cC`" : "''") . ' AS body,' . ($cA ? "t.`$cA`" : "''") . ' AS author,0 AS rating,t.question_id AS pid,' . ($cQ ? "q.`$cQ`" : "''") . ' AS subject';
        $sql = "SELECT $sel FROM answers t " . ($cQ ? 'LEFT JOIN questions q ON q.id=t.question_id' : '') . " WHERE $W ORDER BY t.id DESC LIMIT $per OFFSET $off";
    }
    $st = $pdo->prepare($sql); $st->execute($args); $rows = $st->fetchAll();
} else { $page = 1; $pages = 1; }
$stMap = $tab === 'reviews' ? A_ST_REVIEW : [0 => ['Chờ duyệt', 'warn'], 1 => ['Đang hiển thị', 'ok'], 2 => ['Đã ẩn', 'muted']];
$back = 'reviews.php?' . http_build_query(array_filter(['tab' => $tab, 'status' => $fs, 'page' => $_GET['page'] ?? null], fn($x) => $x !== null && $x !== ''));
a_head('Duyệt đánh giá & hỏi đáp', 'reviews'); ?>
<div class="toolbar">
  <nav class="tabs">
    <a class="<?= $tab === 'reviews' ? 'on' : '' ?>" href="?tab=reviews">Đánh giá sản phẩm <b><?= $counts['reviews'] ?></b></a>
    <a class="<?= $tab === 'answers' ? 'on' : '' ?>" href="?tab=answers">Câu trả lời hỏi đáp <b><?= $counts['answers'] ?></b></a>
  </nav>
  <form class="filters inline" method="get"><input type="hidden" name="tab" value="<?= e($tab) ?>">
    <select name="status" aria-label="Lọc trạng thái" onchange="this.form.submit()">
      <option value="" <?= $fs === '' ? 'selected' : '' ?>>Mọi trạng thái</option>
      <?php foreach ($stMap as $k => [$l]): ?><option value="<?= $k ?>" <?= $fs === (string)$k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach ?>
    </select><noscript><button class="btn">Lọc</button></noscript>
  </form>
</div>
<?php if (!$tableOk): ?>
  <div class="card"><p class="empty">Chưa có bảng <b><?= e($T) ?></b> trong cơ sở dữ liệu. Đăng nhập lại để hệ thống tự tạo các bảng còn thiếu.</p></div>
<?php else: ?>
<form method="post" class="card flush">
  <?= a_csrf_field() ?><input type="hidden" name="tab" value="<?= e($tab) ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
  <?php if (!$rows): ?><p class="empty">Không có mục nào <?= $fs === '0' ? 'đang chờ duyệt. Mọi thứ đã được xử lý.' : 'phù hợp với bộ lọc.' ?></p><?php endif ?>
  <ul class="mod">
  <?php foreach ($rows as $r): $id = (int)$r['id']; ?>
    <li>
      <input type="checkbox" name="ids[]" value="<?= $id ?>" aria-label="Chọn mục <?= $id ?>">
      <div class="mb">
        <div class="mh">
          <b><?= e((string)$r['author'] ?: 'Ẩn danh') ?></b>
          <?php if ($tab === 'reviews' && (int)$r['rating'] > 0): ?><span class="stars" aria-label="<?= (int)$r['rating'] ?> sao"><?= str_repeat('★', min(5, (int)$r['rating'])) . str_repeat('☆', max(0, 5 - (int)$r['rating'])) ?></span><?php endif ?>
          <?= a_badge((int)$r['status'], $stMap) ?>
          <small><?= e(a_ago($r['created_at'])) ?></small>
        </div>
        <p><?= nl2br(e(mb_strimwidth((string)$r['body'], 0, 600, '…'))) ?></p>
        <small class="ref"><?= $tab === 'reviews' ? 'Sản phẩm: ' : 'Câu hỏi: ' ?><?php if ($tab === 'reviews' && (string)$r['subject'] !== ''): ?><a href="product_edit.php?id=<?= (int)$r['pid'] ?>"><?= e((string)$r['subject']) ?></a><?php elseif ((string)$r['subject'] !== ''): ?><?= e(mb_strimwidth((string)$r['subject'], 0, 120, '…')) ?><?php else: ?>#<?= (int)$r['pid'] ?><?php endif ?></small>
      </div>
      <div class="acts">
        <?php if ((int)$r['status'] !== 1): ?><button class="btn sm primary" name="single" value="<?= $id ?>:approve"><?= a_i('check', 15) ?>Duyệt</button><?php endif ?>
        <?php if ((int)$r['status'] !== 2): ?><button class="btn sm ghost" name="single" value="<?= $id ?>:reject"><?= a_i('x', 15) ?><?= $tab === 'reviews' ? 'Từ chối' : 'Ẩn' ?></button><?php endif ?>
        <a class="btn sm ghost icon" href="moderation.php?type=<?= $tab === 'answers' ? 'answer' : 'review' ?>&amp;id=<?= $id ?>" title="Lịch sử kiểm duyệt và đổi quyết định"><?= a_i('log', 15) ?></a>
        <?php if ($u['role'] === 'admin'): ?><button class="btn sm danger icon" name="single" value="<?= $id ?>:delete" data-confirm="Xóa vĩnh viễn mục này?" title="Xóa"><?= a_i('trash', 15) ?></button><?php endif ?>
      </div>
    </li>
  <?php endforeach ?>
  </ul>
  <?php if ($rows): ?>
  <div class="bulkbar always">
    <label class="chk"><input type="checkbox" data-all> Chọn tất cả trang này</label>
    <select name="op" aria-label="Thao tác hàng loạt"><option value="approve">Duyệt</option><option value="reject"><?= $tab === 'reviews' ? 'Từ chối' : 'Ẩn' ?></option><?php if ($u['role'] === 'admin'): ?><option value="delete">Xóa</option><?php endif ?></select>
    <button class="btn primary sm" data-confirm-if="delete" data-confirm-text="Xóa vĩnh viễn các mục đã chọn?">Áp dụng cho mục đã chọn</button>
  </div>
  <?php endif ?>
</form>
<?= a_pager($page, $pages) ?>
<?php endif ?>
<?php a_foot();
