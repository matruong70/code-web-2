<?php
require 'config.php'; $pdo = db(); $me = require_login(); $cats = visible_cats($pdo); $err = ''; $d = ['title' => '', 'body' => '', 'cat' => 0];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $d = ['title' => trim($_POST['title'] ?? ''), 'body' => trim($_POST['body'] ?? ''), 'cat' => (int)($_POST['cat'] ?? 0)];
    if (mb_strlen($d['title']) < 10) $err = 'Tiêu đề cần ít nhất 10 ký tự.';
    elseif (mb_strlen($d['body']) < 10) $err = 'Nội dung cần ít nhất 10 ký tự.';
    else {
        $cid = in_array($d['cat'], array_column($cats, 'id')) ? $d['cat'] : null;
        $pdo->prepare('INSERT INTO questions (user_id,category_id,title,body) VALUES (?,?,?,?)')->execute([$me['id'], $cid, mb_substr($d['title'], 0, 200), mb_substr($d['body'], 0, 5000)]);
        flash('Đã đăng câu hỏi.'); go('cau-hoi.php?id=' . $pdo->lastInsertId());
    }
}
header_html('Đặt câu hỏi', 'hd'); ?>
<div class="wrap"><form method="post" class="form"><h1>Đặt câu hỏi</h1><p class="sub">Mô tả rõ vấn đề để nhận được câu trả lời chính xác.</p>
  <?php if ($err): ?><p class="err" role="alert"><?= e($err) ?></p><?php endif ?><?= csrf_field() ?>
  <label>Chủ đề<select name="cat"><option value="0">Khác</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $d['cat'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach ?></select></label>
  <label>Tiêu đề<input name="title" required maxlength="200" value="<?= e($d['title']) ?>" placeholder="Ví dụ: Cam sành bị vàng lá nên xử lý thế nào?"></label>
  <label>Nội dung<textarea name="body" rows="6" required maxlength="5000"><?= e($d['body']) ?></textarea></label>
  <button class="btn-primary">Đăng câu hỏi</button></form></div>
<?php footer_html();
