<?php
require __DIR__ . '/_boot.php'; $u = a_require(); $pdo = db(); a_mod_ensure();
$id = (int)($_GET['id'] ?? 0);
$cats = $pdo->query('SELECT id,name FROM categories ORDER BY id')->fetchAll();
$row = ['title' => '', 'category_id' => (int)($cats[0]['id'] ?? 0), 'price' => 0, 'unit' => 'kg', 'province' => 'Tuyên Quang', 'seller_name' => '', 'phone' => '', 'description' => '', 'status' => 1, 'image' => ''];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM posts WHERE id=?'); $st->execute([$id]); $found = $st->fetch();
    if (!$found) { http_response_code(404); a_error_page('Không tìm thấy sản phẩm', 'Sản phẩm này không tồn tại hoặc đã bị xóa.'); }
    $row = array_merge($row, $found);
    foreach (['title', 'unit', 'province', 'seller_name', 'phone', 'description'] as $k) $row[$k] = (string)($row[$k] ?? '');
}
$gallery = [];
if ($id && a_table('post_images')) { $g = $pdo->prepare('SELECT id,image FROM post_images WHERE post_id=? ORDER BY sort_order,id'); $g->execute([$id]); $gallery = $g->fetchAll(); }

$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    a_csrf_check();
    $in = [
        'title' => trim((string)($_POST['title'] ?? '')), 'category_id' => (int)($_POST['category_id'] ?? 0),
        'price' => (int)preg_replace('/\D/', '', (string)($_POST['price'] ?? '0')), 'unit' => trim((string)($_POST['unit'] ?? '')),
        'province' => trim((string)($_POST['province'] ?? '')), 'seller_name' => trim((string)($_POST['seller_name'] ?? '')),
        'phone' => trim((string)($_POST['phone'] ?? '')), 'description' => trim((string)($_POST['description'] ?? '')), 'status' => (int)($_POST['status'] ?? 1),
    ];
    if ($in['title'] === '' || mb_strlen($in['title']) > 200) $err[] = 'Tên sản phẩm là bắt buộc, tối đa 200 ký tự.';
    if (!in_array($in['category_id'], array_map('intval', array_column($cats, 'id')), true)) $err[] = 'Hãy chọn danh mục hợp lệ.';
    if ($in['price'] < 0 || $in['price'] > 2000000000) $err[] = 'Giá không hợp lệ.';
    if ($in['unit'] === '' || mb_strlen($in['unit']) > 20) $err[] = 'Đơn vị tính là bắt buộc, tối đa 20 ký tự (ví dụ: kg, quả, hộp).';
    if ($in['province'] === '' || mb_strlen($in['province']) > 100) $err[] = 'Nơi bán/xuất xứ là bắt buộc, tối đa 100 ký tự.';
    if ($in['seller_name'] === '' || mb_strlen($in['seller_name']) > 100) $err[] = 'Tên người bán là bắt buộc, tối đa 100 ký tự.';
    if (!preg_match('/^[0-9+().\s-]{8,20}$/', $in['phone'])) $err[] = 'Số điện thoại không hợp lệ (8-20 ký tự số).';
    if (mb_strlen($in['description']) > 8000) $err[] = 'Mô tả tối đa 8000 ký tự.';
    if (!in_array($in['status'], [0, 1, 2], true)) $in['status'] = 0;
    $row = array_merge($row, $in);

    if (!$err) {
        $new = [];
        try {
            $main = a_upload($_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE]); if ($main) $new[] = $main;
            $add = []; foreach (a_files('gallery') as $f) { $x = a_upload($f); if ($x) { $add[] = $x; $new[] = $x; } }
            $old = (string)($id ? ($found['image'] ?? '') : '');
            $img = $main ?: (!empty($_POST['remove_main']) ? '' : $old);
            $drop = array_values(array_filter(array_map('intval', (array)($_POST['drop'] ?? []))));
            $removed = [];
            $pdo->beginTransaction();
            if ($id) {
                $pdo->prepare('UPDATE posts SET title=?,category_id=?,price=?,unit=?,province=?,seller_name=?,phone=?,description=?,status=?,image=? WHERE id=?')
                    ->execute([$in['title'], $in['category_id'], $in['price'], $in['unit'], $in['province'], $in['seller_name'], $in['phone'], $in['description'], $in['status'], $img, $id]);
                if ($found && (int)$found['status'] !== (int)$in['status']) a_mod_record('post', $id, (int)$found['status'], (int)$in['status'], (string)$in['title'], 'Đổi trạng thái khi sửa tin');
            } else {
                $pdo->prepare('INSERT INTO posts(title,category_id,price,unit,province,seller_name,phone,description,status,image,created_at) VALUES(?,?,?,?,?,?,?,?,?,?,NOW())')
                    ->execute([$in['title'], $in['category_id'], $in['price'], $in['unit'], $in['province'], $in['seller_name'], $in['phone'], $in['description'], $in['status'], $img]);
                $id = (int)$pdo->lastInsertId();
            }
            if ($drop && a_table('post_images')) {
                $m = implode(',', array_fill(0, count($drop), '?'));
                $s = $pdo->prepare("SELECT image FROM post_images WHERE post_id=? AND id IN ($m)"); $s->execute(array_merge([$id], $drop)); $removed = array_column($s->fetchAll(), 'image');
                $pdo->prepare("DELETE FROM post_images WHERE post_id=? AND id IN ($m)")->execute(array_merge([$id], $drop));
            }
            if ($add) {
                $s = $pdo->prepare('SELECT COALESCE(MAX(sort_order),0) FROM post_images WHERE post_id=?'); $s->execute([$id]); $n = (int)$s->fetchColumn();
                $ins = $pdo->prepare('INSERT INTO post_images(post_id,image,sort_order) VALUES(?,?,?)');
                foreach ($add as $a) $ins->execute([$id, $a, ++$n]);
            }
            $pdo->commit();
            if ($old !== '' && $old !== $img) a_unlink($old);
            foreach ($removed as $rm) a_unlink($rm);
            a_log(isset($found) ? 'post.update' : 'post.create', 'posts', '#' . $id . ' ' . $in['title']);
            a_flash('ok', isset($found) ? 'Đã lưu thay đổi.' : 'Đã thêm sản phẩm mới.');
            header('Location: product_edit.php?id=' . $id); exit;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            foreach ($new as $f) a_unlink($f);
            if ($ex instanceof RuntimeException) $err[] = $ex->getMessage();
            else { error_log($ex); $err[] = 'Không lưu được vào cơ sở dữ liệu: ' . $ex->getMessage(); }
        }
    }
}
a_head($id ? 'Sửa sản phẩm' : 'Thêm sản phẩm', 'products'); ?>
<?php if ($err): ?><div class="flash err" role="alert"><?php foreach ($err as $x) echo '<div>' . e($x) . '</div>'; ?></div><?php endif ?>
<form method="post" enctype="multipart/form-data" class="editor">
  <?= a_csrf_field() ?>
  <div class="ecol">
    <section class="card">
      <label class="fld"><span>Tên sản phẩm *</span><input name="title" value="<?= e($row['title']) ?>" maxlength="200" required></label>
      <div class="grid3">
        <label class="fld"><span>Giá bán (đ), 0 = Liên hệ</span><input name="price" inputmode="numeric" value="<?= (int)$row['price'] ?>"></label>
        <label class="fld"><span>Đơn vị tính *</span><input name="unit" value="<?= e($row['unit']) ?>" maxlength="20" required></label>
        <label class="fld"><span>Nơi bán / xuất xứ *</span><input name="province" value="<?= e($row['province']) ?>" maxlength="100" required></label>
      </div>
      <label class="fld"><span>Mô tả</span><textarea name="description" rows="9" maxlength="8000"><?= e($row['description']) ?></textarea><em>Dòng bắt đầu bằng “- ” sẽ hiển thị thành gạch đầu dòng trên trang sản phẩm.</em></label>
    </section>
    <section class="card">
      <h2 class="sub">Người bán</h2>
      <div class="grid2">
        <label class="fld"><span>Tên người bán *</span><input name="seller_name" value="<?= e($row['seller_name']) ?>" maxlength="100" required></label>
        <label class="fld"><span>Điện thoại / Zalo *</span><input name="phone" value="<?= e($row['phone']) ?>" maxlength="20" required inputmode="tel"></label>
      </div>
    </section>
  </div>
  <aside class="ecol side-col">
    <section class="card">
      <label class="fld"><span>Trạng thái</span><select name="status"><?php foreach (A_ST_POST as $k => [$l]): ?><option value="<?= $k ?>" <?= (int)$row['status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach ?></select></label>
      <label class="fld"><span>Danh mục *</span><select name="category_id"><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$row['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach ?></select></label>
      <div class="btnrow"><button class="btn primary"><?= $id ? 'Lưu thay đổi' : 'Thêm sản phẩm' ?></button><a class="btn ghost" href="products.php">Quay lại</a></div>
      <?php if ($id && (int)$row['status'] === 1): ?><p class="hint"><a href="../san-pham.php?id=<?= $id ?>" target="_blank" rel="noopener">Xem trên website</a></p><?php endif ?>
    </section>
    <section class="card">
      <h2 class="sub">Ảnh đại diện</h2>
      <?php if (img_ok($row['image'])): ?>
        <img class="prev" src="../<?= e($row['image']) ?>" alt="Ảnh đại diện hiện tại">
        <label class="chk"><input type="checkbox" name="remove_main" value="1"> Gỡ ảnh đại diện hiện tại</label>
      <?php endif ?>
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-preview>
      <p class="hint">JPG, PNG hoặc WebP, tối đa 5 MB. Tải ảnh mới sẽ thay ảnh cũ.</p>
    </section>
    <section class="card">
      <h2 class="sub">Ảnh phụ</h2>
      <?php if ($gallery): ?><div class="gal"><?php foreach ($gallery as $g): ?><label class="gi"><img src="../<?= e($g['image']) ?>" alt="" loading="lazy"><span class="chk"><input type="checkbox" name="drop[]" value="<?= (int)$g['id'] ?>"> Xóa</span></label><?php endforeach ?></div><?php endif ?>
      <input type="file" name="gallery[]" accept="image/jpeg,image/png,image/webp" multiple data-preview>
      <p class="hint">Có thể chọn nhiều ảnh cùng lúc.</p>
    </section>
  </aside>
</form>
<?php a_foot();
