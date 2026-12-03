<?php
require __DIR__ . '/_boot.php'; $u = a_require(); $pdo = db(); a_mod_ensure();
if (!a_table('articles')) a_error_page('Chưa có bảng articles', 'Hãy chạy file cap_nhat_v14.sql của website trong phpMyAdmin.');
$bodyCol = a_pick('articles', ['content', 'body', 'noi_dung', 'detail']);
$id = (int)($_GET['id'] ?? 0);
$row = ['topic' => 'bao-cao', 'title' => '', 'excerpt' => '', 'author' => $u['full_name'] ?: 'Ban biên tập', 'status' => 1, 'image' => '', 'post_id' => '', 'body' => ''];
$found = null;
if ($id) {
    $st = $pdo->prepare('SELECT * FROM articles WHERE id=?'); $st->execute([$id]); $found = $st->fetch();
    if (!$found) { http_response_code(404); a_error_page('Không tìm thấy bài viết', 'Bài viết này không tồn tại hoặc đã bị xóa.'); }
    foreach (['topic', 'title', 'excerpt', 'author', 'status', 'image', 'post_id'] as $k) $row[$k] = (string)($found[$k] ?? '');
    $row['body'] = $bodyCol ? (string)($found[$bodyCol] ?? '') : '';
}
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    a_csrf_check();
    $in = ['topic' => (string)($_POST['topic'] ?? ''), 'title' => trim((string)($_POST['title'] ?? '')), 'excerpt' => trim((string)($_POST['excerpt'] ?? '')),
        'author' => trim((string)($_POST['author'] ?? '')), 'status' => (int)($_POST['status'] ?? 0), 'post_id' => trim((string)($_POST['post_id'] ?? '')), 'body' => trim((string)($_POST['body'] ?? ''))];
    if (!isset(TOPICS[$in['topic']])) $err[] = 'Hãy chọn chuyên mục hợp lệ.';
    if ($in['title'] === '' || mb_strlen($in['title']) > 200) $err[] = 'Tiêu đề là bắt buộc, tối đa 200 ký tự.';
    if (mb_strlen($in['excerpt']) > 500) $err[] = 'Tóm tắt tối đa 500 ký tự.';
    if ($in['author'] === '' || mb_strlen($in['author']) > 100) $err[] = 'Tên tác giả là bắt buộc, tối đa 100 ký tự.';
    if (!in_array($in['status'], [0, 1, 2], true)) $in['status'] = 0;
    $pid = null;
    if ($in['post_id'] !== '') {
        $pid = (int)$in['post_id'];
        $c = $pdo->prepare('SELECT COUNT(*) FROM posts WHERE id=?'); $c->execute([$pid]);
        if (!$c->fetchColumn()) $err[] = 'Mã sản phẩm liên kết #' . $pid . ' không tồn tại.';
    }
    $row = array_merge($row, $in);
    if (!$err) {
        $new = [];
        try {
            $main = a_upload($_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE]); if ($main) $new[] = $main;
            $old = $found ? (string)($found['image'] ?? '') : '';
            $img = $main ?: (!empty($_POST['remove_main']) ? null : ($old !== '' ? $old : null));
            $cols = ['topic' => $in['topic'], 'title' => $in['title'], 'excerpt' => $in['excerpt'], 'author' => $in['author'], 'status' => $in['status'], 'image' => $img, 'post_id' => $pid];
            if ($bodyCol) $cols[$bodyCol] = $in['body'];
            if ($id) {
                $pdo->prepare('UPDATE articles SET ' . implode(',', array_map(fn($c) => "`$c`=?", array_keys($cols))) . ' WHERE id=?')->execute(array_merge(array_values($cols), [$id]));
                if ($found && isset($cols['status']) && (int)$found['status'] !== (int)$cols['status']) a_mod_record('article', $id, (int)$found['status'], (int)$cols['status'], (string)($cols['title'] ?? ''), 'Đổi trạng thái khi sửa bài');
            } else {
                $pdo->prepare('INSERT INTO articles(' . implode(',', array_map(fn($c) => "`$c`", array_keys($cols))) . ',created_at) VALUES(' . implode(',', array_fill(0, count($cols), '?')) . ',NOW())')->execute(array_values($cols));
                $id = (int)$pdo->lastInsertId();
            }
            if ($old !== '' && $old !== (string)$img) a_unlink($old);
            a_log($found ? 'article.update' : 'article.create', 'articles', '#' . $id . ' ' . $in['title']);
            a_flash('ok', $found ? 'Đã lưu bài viết.' : 'Đã tạo bài viết mới.');
            header('Location: article_edit.php?id=' . $id); exit;
        } catch (Throwable $ex) {
            foreach ($new as $f) a_unlink($f);
            if ($ex instanceof RuntimeException) $err[] = $ex->getMessage();
            else { error_log($ex); $err[] = 'Không lưu được vào cơ sở dữ liệu: ' . $ex->getMessage(); }
        }
    }
}
a_head($found ? 'Sửa bài viết' : 'Viết bài mới', 'articles'); ?>
<?php if ($err): ?><div class="flash err" role="alert"><?php foreach ($err as $x) echo '<div>' . e($x) . '</div>'; ?></div><?php endif ?>
<form method="post" enctype="multipart/form-data" class="editor">
  <?= a_csrf_field() ?>
  <div class="ecol"><section class="card">
    <label class="fld"><span>Tiêu đề *</span><input name="title" value="<?= e($row['title']) ?>" maxlength="200" required></label>
    <label class="fld"><span>Tóm tắt (hiện ở danh sách bài viết)</span><textarea name="excerpt" rows="3" maxlength="500"><?= e($row['excerpt']) ?></textarea></label>
    <?php if ($bodyCol): ?><label class="fld"><span>Nội dung bài viết</span><textarea name="body" rows="16"><?= e($row['body']) ?></textarea></label>
    <?php else: ?><p class="hint">Bảng articles chưa có cột nội dung (content/body) nên chưa thể soạn nội dung chi tiết tại đây.</p><?php endif ?>
  </section></div>
  <aside class="ecol side-col">
    <section class="card">
      <label class="fld"><span>Trạng thái</span><select name="status"><?php foreach (A_ST_ARTICLE as $k => [$l]): ?><option value="<?= $k ?>" <?= (int)$row['status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach ?></select></label>
      <label class="fld"><span>Chuyên mục *</span><select name="topic"><?php foreach (TOPICS as $k => $v): ?><option value="<?= e($k) ?>" <?= $row['topic'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach ?></select></label>
      <label class="fld"><span>Tác giả *</span><input name="author" value="<?= e($row['author']) ?>" maxlength="100" required></label>
      <label class="fld"><span>Mã sản phẩm liên kết (tùy chọn)</span><input name="post_id" inputmode="numeric" value="<?= e($row['post_id']) ?>"><em>Nếu bài không có ảnh riêng, website dùng ảnh của sản phẩm này.</em></label>
      <div class="btnrow"><button class="btn primary"><?= $found ? 'Lưu thay đổi' : 'Tạo bài viết' ?></button><a class="btn ghost" href="articles.php">Quay lại</a></div>
    </section>
    <section class="card">
      <h2 class="sub">Ảnh bài viết</h2>
      <?php if (img_ok($row['image'])): ?><img class="prev" src="../<?= e($row['image']) ?>" alt="Ảnh hiện tại"><label class="chk"><input type="checkbox" name="remove_main" value="1"> Gỡ ảnh hiện tại</label><?php endif ?>
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-preview>
      <p class="hint">JPG, PNG hoặc WebP, tối đa 5 MB.</p>
    </section>
  </aside>
</form>
<?php a_foot();
