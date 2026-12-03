<?php
require __DIR__ . '/_boot.php'; $u = a_require(); $pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    a_csrf_check();
    [$op, $ids] = a_selection();
    if (!$ids) { a_flash('err', 'Bạn chưa chọn sản phẩm nào.'); a_back('products.php'); }
    $in = implode(',', array_fill(0, count($ids), '?'));
    if ($op === 'approve' || $op === 'hide' || $op === 'reject') {
        try { $n = a_mod_apply('post', $ids, $op, trim((string)($_POST['note'] ?? ''))); } catch (Throwable $ex) { error_log($ex); $n = -1; }
        if ($n > 0) a_log('post.' . $op, 'posts', implode(',', $ids));
        a_flash($n > 0 ? 'ok' : 'err', $n > 0 ? ($op === 'approve' ? 'Đã duyệt ' : ($op === 'reject' ? 'Đã từ chối ' : 'Đã ẩn ')) . $n . ' tin. Quyết định đã được ghi vào lịch sử kiểm duyệt.' : ($n === 0 ? 'Các tin đã chọn đang ở trạng thái này, không có gì thay đổi.' : 'Không ghi được quyết định, vui lòng thử lại.'));
    } elseif ($op === 'delete') {
        if ($u['role'] !== 'admin') { a_flash('err', 'Chỉ quản trị viên cấp cao mới được xóa tin.'); a_back('products.php'); }
        $files = [];
        try {
            $st = $pdo->prepare("SELECT image FROM posts WHERE id IN ($in)"); $st->execute($ids); $files = array_column($st->fetchAll(), 'image');
            $pdo->beginTransaction();
            if (a_table('post_images')) {
                $st = $pdo->prepare("SELECT image FROM post_images WHERE post_id IN ($in)"); $st->execute($ids); $files = array_merge($files, array_column($st->fetchAll(), 'image'));
                $pdo->prepare("DELETE FROM post_images WHERE post_id IN ($in)")->execute($ids);
            }
            if (a_table('reviews')) $pdo->prepare("DELETE FROM reviews WHERE post_id IN ($in)")->execute($ids);
            if (in_array('post_id', a_cols('articles'), true)) { try { $pdo->prepare("UPDATE articles SET post_id=NULL WHERE post_id IN ($in)")->execute($ids); } catch (Throwable $ex) {} }
            $pdo->prepare("DELETE FROM posts WHERE id IN ($in)")->execute($ids);
            $pdo->commit();
            foreach (array_unique(array_filter($files)) as $f) a_unlink($f);
            a_log('post.delete', 'posts', implode(',', $ids));
            a_flash('ok', 'Đã xóa ' . count($ids) . ' tin.');
        } catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); error_log($ex); a_flash('err', 'Không xóa được: dữ liệu đang được bảng khác tham chiếu. ' . $ex->getMessage()); }
    } else a_flash('err', 'Thao tác không hợp lệ.');
    a_back('products.php');
}

$q = trim((string)($_GET['q'] ?? '')); $fs = (string)($_GET['status'] ?? ''); $fc = (int)($_GET['cat'] ?? 0);
$where = ['p.status<>3']; $args = [];   // tin bị từ chối nằm trong Lịch sử kiểm duyệt, chờ xác nhận lại
if ($q !== '') { $where[] = '(p.title LIKE ? OR p.seller_name LIKE ? OR p.phone LIKE ?)'; $like = '%' . addcslashes($q, '%_\\') . '%'; array_push($args, $like, $like, $like); }
if (in_array($fs, ['0', '1', '2'], true)) { $where[] = 'p.status=?'; $args[] = (int)$fs; }
if ($fc > 0) { $where[] = 'p.category_id=?'; $args[] = $fc; }
$W = implode(' AND ', $where); $per = 15;
$st = $pdo->prepare("SELECT COUNT(*) FROM posts p WHERE $W"); $st->execute($args); $total = (int)$st->fetchColumn();
[$page, $pages, $off] = a_page($total, $per);
$st = $pdo->prepare("SELECT p.id,p.title,p.price,COALESCE(p.unit,'') unit,COALESCE(p.province,'') province,COALESCE(p.seller_name,'') seller_name,COALESCE(p.phone,'') phone,p.image,p.status,p.created_at,c.name cat FROM posts p LEFT JOIN categories c ON c.id=p.category_id WHERE $W ORDER BY p.id DESC LIMIT $per OFFSET $off");
$st->execute($args); $rows = $st->fetchAll();
$imgCount = [];
if ($rows && a_table('post_images')) {
    $m = implode(',', array_fill(0, count($rows), '?'));
    $g = $pdo->prepare("SELECT post_id, COUNT(*) n FROM post_images WHERE post_id IN ($m) GROUP BY post_id"); $g->execute(array_column($rows, 'id'));
    foreach ($g->fetchAll() as $x) $imgCount[(int)$x['post_id']] = (int)$x['n'];
}
$pendingN = a_count('posts', 'status=0');
$cats = $pdo->query('SELECT id,name FROM categories ORDER BY id')->fetchAll();
$rejectedN = a_count('posts', 'status=3');
$tabs = ['' => ['Tất cả', a_count('posts', 'status<>3')], '0' => ['Chờ duyệt', a_count('posts', 'status=0')], '1' => ['Đang hiển thị', a_count('posts', 'status=1')], '2' => ['Đã ẩn', a_count('posts', 'status=2')]];
$back = 'products.php' . ($_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : '');
a_head('Sản phẩm', 'products'); ?>
<?php if ($pendingN > 0 && $fs !== '0'): ?><div class="flash warn" role="status">Có <b><?= $pendingN ?></b> tin do khách đăng đang chờ duyệt. <a href="products.php?status=0"><b>Duyệt ngay →</b></a></div><?php endif ?>
<?php if ($rejectedN > 0): ?><div class="flash warn" role="status"><b><?= $rejectedN ?></b> tin bị từ chối đã chuyển sang Lịch sử kiểm duyệt, đang chờ xác nhận lại. <a href="moderation.php"><b>Xem và xác nhận lại →</b></a></div><?php endif ?>
<div class="toolbar">
  <nav class="tabs"><?php foreach ($tabs as $k => [$l, $n]): ?><a class="<?= (string)$k === $fs ? 'on' : '' ?>" href="?<?= e(http_build_query(array_filter(['status' => (string)$k, 'q' => $q, 'cat' => $fc ?: null], fn($x) => $x !== null && $x !== ''))) ?>"><?= e($l) ?> <b><?= $n ?></b></a><?php endforeach ?></nav>
  <a class="btn primary" href="product_edit.php"><?= a_i('plus', 17) ?>Thêm sản phẩm</a>
</div>
<form class="filters" method="get">
  <?php if ($fs !== ''): ?><input type="hidden" name="status" value="<?= e($fs) ?>"><?php endif ?>
  <label class="search"><?= a_i('search', 17) ?><input name="q" value="<?= e($q) ?>" placeholder="Tìm theo tên, người bán, số điện thoại" aria-label="Tìm sản phẩm"></label>
  <select name="cat" aria-label="Danh mục"><option value="0">Mọi danh mục</option><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $fc === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach ?></select>
  <button class="btn">Lọc</button><?php if ($q !== '' || $fc): ?><a class="btn ghost" href="products.php<?= $fs !== '' ? '?status=' . e($fs) : '' ?>">Xóa lọc</a><?php endif ?>
</form>

<form method="post" class="card flush" id="bulk">
  <?= a_csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
  <div class="tw"><table class="data">
    <thead><tr><th class="ck"><input type="checkbox" data-all aria-label="Chọn tất cả"></th><th>Sản phẩm</th><th>Danh mục</th><th>Giá</th><th>Trạng thái</th><th>Ngày đăng</th><th class="r">Thao tác</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $id = (int)$r['id']; ?>
    <tr<?= (int)$r['status'] === 0 ? ' class="pend"' : '' ?>>
      <td class="ck"><input type="checkbox" name="ids[]" value="<?= $id ?>" aria-label="Chọn tin <?= $id ?>"></td>
      <td><div class="pcell"><span class="thumb"><?php if (img_ok($r['image'])): ?><img src="../<?= e($r['image']) ?>" alt="" loading="lazy"><?php else: ?><?= a_i('box', 20) ?><?php endif ?></span>
        <div><a href="product_edit.php?id=<?= $id ?>"><b><?= e($r['title']) ?></b></a><small><?= e($r['seller_name']) ?> · <?= e($r['phone']) ?> · <?= e($r['province']) ?><?php $ni = (img_ok($r['image']) ? 1 : 0) + ($imgCount[$id] ?? 0); ?> · <?= $ni ? $ni . ' ảnh' : 'chưa có ảnh' ?></small></div></div></td>
      <td><?= e((string)$r['cat']) ?></td>
      <td class="nowrap"><?= a_money((int)$r['price'], (string)$r['unit']) ?></td>
      <td><?= a_badge((int)$r['status'], A_ST_POST) ?></td>
      <td class="nowrap"><?= e(date('d/m/Y', strtotime($r['created_at']))) ?></td>
      <td class="r nowrap acts">
        <?php if ((int)$r['status'] !== 1): ?><button class="btn sm primary" name="single" value="<?= $id ?>:approve" title="Duyệt và hiển thị"><?= a_i('check', 15) ?>Duyệt</button><?php endif ?>
        <?php if ((int)$r['status'] !== 3): ?><button class="btn sm danger" name="single" value="<?= $id ?>:reject" title="Từ chối: tin chuyển sang Lịch sử kiểm duyệt để xác nhận lại" data-confirm="Từ chối tin này? Tin sẽ chuyển sang Lịch sử kiểm duyệt để xác nhận lại.">Từ chối</button><?php endif ?>
        <?php if ((int)$r['status'] === 1): ?><button class="btn sm ghost" name="single" value="<?= $id ?>:hide" title="Ẩn khỏi website">Ẩn</button><?php endif ?>
        <a class="btn sm ghost icon" href="moderation.php?type=post&amp;id=<?= $id ?>" title="Lịch sử kiểm duyệt và đổi quyết định"><?= a_i('log', 15) ?></a>
        <a class="btn sm ghost icon" href="product_edit.php?id=<?= $id ?>" title="<?= (int)$r['status'] === 0 ? 'Xem chi tiết và ảnh trước khi duyệt' : 'Sửa' ?>"><?= a_i('edit', 15) ?></a>
        <?php if ((int)$r['status'] === 1): ?><a class="btn sm ghost icon" href="../san-pham.php?id=<?= $id ?>" target="_blank" rel="noopener" title="Xem trên website"><?= a_i('eye', 15) ?></a><?php endif ?>
        <?php if ($u['role'] === 'admin'): ?><button class="btn sm danger icon" name="single" value="<?= $id ?>:delete" data-confirm="Xóa vĩnh viễn tin “<?= e($r['title']) ?>” cùng ảnh và đánh giá của nó?" title="Xóa"><?= a_i('trash', 15) ?></button><?php endif ?>
      </td>
    </tr>
    <?php endforeach ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="empty">Không có sản phẩm phù hợp.</td></tr><?php endif ?>
    </tbody>
  </table></div>
  <div class="bulkbar" data-bulk hidden>
    <span><b data-count>0</b> tin đã chọn</span>
    <select name="op" aria-label="Thao tác hàng loạt"><option value="approve">Duyệt và hiển thị</option><option value="reject">Từ chối</option><option value="hide">Ẩn khỏi website</option><?php if ($u['role'] === 'admin'): ?><option value="delete">Xóa</option><?php endif ?></select>
    <button class="btn primary sm" data-confirm-if="delete" data-confirm-text="Xóa vĩnh viễn các tin đã chọn?">Áp dụng</button>
  </div>
</form>
<?= a_pager($page, $pages) ?>
<p class="hint"><?= $total ?> tin<?= $total > $per ? ' · trang ' . $page . '/' . $pages : '' ?></p>
<?php a_foot();
