<?php
require __DIR__ . '/_boot.php'; $u = a_require(); $pdo = db();
if (!a_table('articles')) { a_head('Bài viết', 'articles'); echo '<div class="card"><p class="empty">Chưa có bảng <b>articles</b>. Hãy chạy file cap_nhat_v14.sql của website trong phpMyAdmin.</p></div>'; a_foot(); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    a_csrf_check();
    [$op, $ids] = a_selection();
    if (!$ids) { a_flash('err', 'Bạn chưa chọn bài viết nào.'); a_back('articles.php'); }
    $in = implode(',', array_fill(0, count($ids), '?'));
    if ($op === 'approve' || $op === 'hide') {
        try { $n = a_mod_apply('article', $ids, $op); } catch (Throwable $ex) { error_log($ex); $n = -1; }
        if ($n > 0) a_log($op === 'approve' ? 'article.publish' : 'article.hide', 'articles', implode(',', $ids));
        a_flash($n > 0 ? 'ok' : 'err', $n > 0 ? ($op === 'approve' ? 'Đã đăng ' : 'Đã ẩn ') . $n . ' bài viết. Quyết định đã được ghi vào lịch sử kiểm duyệt.' : ($n === 0 ? 'Các bài đã chọn đang ở trạng thái này, không có gì thay đổi.' : 'Không ghi được quyết định, vui lòng thử lại.'));
    } elseif ($op === 'delete') {
        if ($u['role'] !== 'admin') { a_flash('err', 'Chỉ quản trị viên cấp cao mới được xóa bài viết.'); a_back('articles.php'); }
        $st = $pdo->prepare("SELECT image FROM articles WHERE id IN ($in)"); $st->execute($ids); $files = array_column($st->fetchAll(), 'image');
        $pdo->prepare("DELETE FROM articles WHERE id IN ($in)")->execute($ids);
        foreach (array_filter($files) as $f) a_unlink($f);
        a_log('article.delete', 'articles', implode(',', $ids));
        a_flash('ok', 'Đã xóa ' . count($ids) . ' bài viết.');
    } else a_flash('err', 'Thao tác không hợp lệ.');
    a_back('articles.php');
}

$q = trim((string)($_GET['q'] ?? '')); $fs = (string)($_GET['status'] ?? ''); $ft = (string)($_GET['topic'] ?? '');
$where = ['1']; $args = [];
if ($q !== '') { $where[] = 'a.title LIKE ?'; $args[] = '%' . addcslashes($q, '%_\\') . '%'; }
if (in_array($fs, ['0', '1', '2'], true)) { $where[] = 'a.status=?'; $args[] = (int)$fs; }
if (isset(TOPICS[$ft])) { $where[] = 'a.topic=?'; $args[] = $ft; }
$W = implode(' AND ', $where); $per = 15;
$st = $pdo->prepare("SELECT COUNT(*) FROM articles a WHERE $W"); $st->execute($args); $total = (int)$st->fetchColumn();
[$page, $pages, $off] = a_page($total, $per);
$st = $pdo->prepare("SELECT a.id,a.topic,a.title,COALESCE(a.author,'') author,a.status,a.created_at,a.image FROM articles a WHERE $W ORDER BY a.id DESC LIMIT $per OFFSET $off");
$st->execute($args); $rows = $st->fetchAll();
$tabs = ['' => ['Tất cả', a_count('articles')], '0' => ['Chờ duyệt', a_count('articles', 'status=0')], '1' => ['Đã đăng', a_count('articles', 'status=1')], '2' => ['Đã ẩn', a_count('articles', 'status=2')]];
$back = 'articles.php' . ($_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : '');
a_head('Bài viết & báo cáo', 'articles'); ?>
<div class="toolbar">
  <nav class="tabs"><?php foreach ($tabs as $k => [$l, $n]): ?><a class="<?= (string)$k === $fs ? 'on' : '' ?>" href="?<?= e(http_build_query(array_filter(['status' => (string)$k, 'q' => $q, 'topic' => $ft], fn($x) => $x !== ''))) ?>"><?= e($l) ?> <b><?= $n ?></b></a><?php endforeach ?></nav>
  <a class="btn primary" href="article_edit.php"><?= a_i('plus', 17) ?>Viết bài mới</a>
</div>
<form class="filters" method="get">
  <?php if ($fs !== ''): ?><input type="hidden" name="status" value="<?= e($fs) ?>"><?php endif ?>
  <label class="search"><?= a_i('search', 17) ?><input name="q" value="<?= e($q) ?>" placeholder="Tìm theo tiêu đề" aria-label="Tìm bài viết"></label>
  <select name="topic" aria-label="Chuyên mục"><option value="">Mọi chuyên mục</option><?php foreach (TOPICS as $k => $v): ?><option value="<?= e($k) ?>" <?= $ft === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach ?></select>
  <button class="btn">Lọc</button>
</form>
<form method="post" class="card flush">
  <?= a_csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
  <div class="tw"><table class="data">
    <thead><tr><th class="ck"><input type="checkbox" data-all aria-label="Chọn tất cả"></th><th>Bài viết</th><th>Chuyên mục</th><th>Trạng thái</th><th>Ngày tạo</th><th class="r">Thao tác</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $id = (int)$r['id']; ?>
    <tr>
      <td class="ck"><input type="checkbox" name="ids[]" value="<?= $id ?>" aria-label="Chọn bài <?= $id ?>"></td>
      <td><div class="pcell"><span class="thumb"><?php if (img_ok($r['image'])): ?><img src="../<?= e($r['image']) ?>" alt="" loading="lazy"><?php else: ?><?= a_i('news', 20) ?><?php endif ?></span>
        <div><a href="article_edit.php?id=<?= $id ?>"><b><?= e($r['title']) ?></b></a><small>Tác giả: <?= e($r['author']) ?></small></div></div></td>
      <td><?= e(TOPICS[$r['topic']] ?? (string)$r['topic']) ?></td>
      <td><?= a_badge((int)$r['status'], A_ST_ARTICLE) ?></td>
      <td class="nowrap"><?= e(date('d/m/Y', strtotime($r['created_at']))) ?></td>
      <td class="r nowrap acts">
        <?php if ((int)$r['status'] !== 1): ?><button class="btn sm primary" name="single" value="<?= $id ?>:approve"><?= a_i('check', 15) ?>Đăng</button><?php else: ?><button class="btn sm ghost" name="single" value="<?= $id ?>:hide">Ẩn</button><?php endif ?>
        <a class="btn sm ghost icon" href="moderation.php?type=article&amp;id=<?= $id ?>" title="Lịch sử kiểm duyệt và đổi quyết định"><?= a_i('log', 15) ?></a>
        <a class="btn sm ghost icon" href="article_edit.php?id=<?= $id ?>" title="Sửa"><?= a_i('edit', 15) ?></a>
        <?php if ((int)$r['status'] === 1): ?><a class="btn sm ghost icon" href="../bai-viet.php?id=<?= $id ?>" target="_blank" rel="noopener" title="Xem trên website"><?= a_i('eye', 15) ?></a><?php endif ?>
        <?php if ($u['role'] === 'admin'): ?><button class="btn sm danger icon" name="single" value="<?= $id ?>:delete" data-confirm="Xóa vĩnh viễn bài “<?= e($r['title']) ?>”?" title="Xóa"><?= a_i('trash', 15) ?></button><?php endif ?>
      </td>
    </tr>
    <?php endforeach ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="empty">Không có bài viết phù hợp.</td></tr><?php endif ?>
    </tbody>
  </table></div>
  <div class="bulkbar" data-bulk hidden>
    <span><b data-count>0</b> bài đã chọn</span>
    <select name="op" aria-label="Thao tác hàng loạt"><option value="approve">Đăng</option><option value="hide">Ẩn</option><?php if ($u['role'] === 'admin'): ?><option value="delete">Xóa</option><?php endif ?></select>
    <button class="btn primary sm" data-confirm-if="delete" data-confirm-text="Xóa vĩnh viễn các bài đã chọn?">Áp dụng</button>
  </div>
</form>
<?= a_pager($page, $pages) ?>
<p class="hint"><?= $total ?> bài viết</p>
<?php a_foot();
