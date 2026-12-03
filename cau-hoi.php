<?php
require 'config.php'; $pdo = db(); $id = (int)($_GET['id'] ?? $_POST['qid'] ?? 0);
$st = $pdo->prepare('SELECT q.*,u.name,c.name cat FROM questions q JOIN users u ON u.id=q.user_id LEFT JOIN categories c ON c.id=q.category_id WHERE q.id=? AND q.status=1'); $st->execute([$id]); $qs = $st->fetch();
if (!$qs) { http_response_code(404); header_html('Không tìm thấy', 'hd'); echo '<div class="wrap"><div class="form">Câu hỏi không tồn tại hoặc đã bị ẩn. <a href="hoi-dap.php"><b>Quay lại hỏi đáp</b></a></div></div>'; footer_html(); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $me = require_login(); csrf_check(); $act = $_POST['act'] ?? ''; $aid = (int)($_POST['aid'] ?? 0); $isAdmin = $me['role'] === 'admin';
    if ($act === 'answer') {
        $b = trim($_POST['body'] ?? '');
        if (mb_strlen($b) < 5) flash('Câu trả lời quá ngắn.', 'bad');
        else { $pdo->prepare('INSERT INTO answers (question_id,user_id,body) VALUES (?,?,?)')->execute([$id, $me['id'], mb_substr($b, 0, 3000)]); recount_answers($pdo, $id); flash('Đã gửi câu trả lời.'); }
    } elseif ($act === 'best' && (int)$qs['user_id'] === (int)$me['id']) {
        $pdo->prepare('UPDATE questions SET best_answer_id=? WHERE id=? AND EXISTS (SELECT 1 FROM answers WHERE id=? AND question_id=? AND status=1)')->execute([$aid, $id, $aid, $id]); flash('Đã chọn câu trả lời hay nhất.');
    } elseif ($act === 'del_answer') {
        $pdo->prepare('DELETE FROM answers WHERE id=? AND question_id=? AND (user_id=? OR ?=1)')->execute([$aid, $id, $me['id'], $isAdmin ? 1 : 0]); recount_answers($pdo, $id); flash('Đã xóa câu trả lời.');
    } elseif ($act === 'del_q' && ((int)$qs['user_id'] === (int)$me['id'] || $isAdmin)) {
        $pdo->prepare('DELETE FROM questions WHERE id=?')->execute([$id]); flash('Đã xóa câu hỏi.'); go('hoi-dap.php');
    }
    go('cau-hoi.php?id=' . $id . '#tra-loi');
}
$me = current_user();
$as = $pdo->prepare('SELECT a.id,a.user_id,a.body,a.created_at,u.name,u.role FROM answers a JOIN users u ON u.id=a.user_id WHERE a.question_id=? AND a.status=1 ORDER BY (a.id=?) DESC, a.id ASC LIMIT 100');
$as->execute([$id, (int)$qs['best_answer_id']]); $answers = $as->fetchAll();
header_html($qs['title'], 'hd'); ?>
<div class="wrap page narrow">
  <a class="back" href="hoi-dap.php">← Tất cả câu hỏi</a>
  <article class="panel pad"><h1 class="pt"><?= e($qs['title']) ?></h1>
    <div class="meta2"><?= $qs['cat'] ? e($qs['cat']) . ' · ' : '' ?><?= e($qs['name']) ?> · <?= date('d/m/Y H:i', strtotime($qs['created_at'])) ?></div>
    <div class="qbody"><?= nl2br(e($qs['body'])) ?></div>
    <?php if ($me && ((int)$me['id'] === (int)$qs['user_id'] || $me['role'] === 'admin')): ?><form method="post" class="inl" onsubmit="return confirm('Xóa câu hỏi này?')"><?= csrf_field() ?><input type="hidden" name="qid" value="<?= $id ?>"><input type="hidden" name="act" value="del_q"><button class="lnk btn-lnk danger">Xóa câu hỏi</button></form><?php endif ?></article>
  <h2 class="ph2" id="tra-loi"><?= count($answers) ?> câu trả lời</h2>
  <?php foreach ($answers as $a): $best = (int)$a['id'] === (int)$qs['best_answer_id']; ?>
  <div class="ans <?= $best ? 'best' : '' ?>"><?php if ($best): ?><span class="bd ok">✔ Trả lời hay nhất</span><?php endif ?>
    <div class="qbody"><?= nl2br(e($a['body'])) ?></div>
    <div class="meta2"><b><?= e($a['name']) ?></b><?= $a['role'] === 'admin' ? ' <span class="bd warn">Quản trị</span>' : '' ?> · <?= date('d/m/Y H:i', strtotime($a['created_at'])) ?>
    <?php if ($me): ?><span class="acts">
      <?php if ((int)$me['id'] === (int)$qs['user_id'] && !$best): ?><form method="post" class="inl"><?= csrf_field() ?><input type="hidden" name="qid" value="<?= $id ?>"><input type="hidden" name="aid" value="<?= $a['id'] ?>"><input type="hidden" name="act" value="best"><button class="lnk btn-lnk">Chọn hay nhất</button></form><?php endif ?>
      <?php if ((int)$me['id'] === (int)$a['user_id'] || $me['role'] === 'admin'): ?><form method="post" class="inl" onsubmit="return confirm('Xóa câu trả lời?')"><?= csrf_field() ?><input type="hidden" name="qid" value="<?= $id ?>"><input type="hidden" name="aid" value="<?= $a['id'] ?>"><input type="hidden" name="act" value="del_answer"><button class="lnk btn-lnk danger">Xóa</button></form><?php endif ?></span><?php endif ?></div></div><?php endforeach ?>
  <?php if ($me): ?><form method="post" class="form tight" style="max-width:none;margin:16px 0"><?= csrf_field() ?><input type="hidden" name="qid" value="<?= $id ?>"><input type="hidden" name="act" value="answer">
    <h1>Câu trả lời của bạn</h1><label><textarea name="body" rows="4" required maxlength="3000" placeholder="Chia sẻ kinh nghiệm của bạn..."></textarea></label><button class="btn-primary">Gửi trả lời</button></form>
  <?php else: ?><p class="panel pad"><a href="dang-nhap.php?next=<?= urlencode($_SERVER['REQUEST_URI']) ?>"><b>Đăng nhập</b></a> để trả lời câu hỏi này.</p><?php endif ?>
</div>
<?php footer_html();
