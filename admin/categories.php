<?php
require __DIR__ . '/_boot.php'; $u = a_require('admin'); $pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    a_csrf_check();
    $op = (string)($_POST['op'] ?? ''); $id = (int)($_POST['id'] ?? 0);
    try {
        if ($op === 'create') {
            $name = trim((string)($_POST['name'] ?? '')); $slug = a_slug((string)($_POST['slug'] ?? '') ?: $name);
            if ($name === '' || mb_strlen($name) > 100) throw new RuntimeException('Tên danh mục là bắt buộc, tối đa 100 ký tự.');
            if ($slug === '') throw new RuntimeException('Đường dẫn (slug) không hợp lệ.');
            $c = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE slug=?'); $c->execute([$slug]);
            if ($c->fetchColumn()) throw new RuntimeException('Đường dẫn “' . $slug . '” đã được dùng cho danh mục khác.');
            $pdo->prepare('INSERT INTO categories(slug,name,is_active) VALUES(?,?,1)')->execute([$slug, $name]);
            a_log('category.create', 'categories', $name); a_flash('ok', 'Đã thêm danh mục “' . $name . '”.');
        } elseif ($op === 'rename') {
            $name = trim((string)($_POST['name'] ?? ''));
            if ($name === '' || mb_strlen($name) > 100) throw new RuntimeException('Tên danh mục là bắt buộc, tối đa 100 ký tự.');
            $pdo->prepare('UPDATE categories SET name=? WHERE id=?')->execute([$name, $id]);
            a_log('category.rename', 'categories', '#' . $id . ' ' . $name); a_flash('ok', 'Đã đổi tên danh mục.');
        } elseif ($op === 'toggle') {
            $pdo->prepare('UPDATE categories SET is_active=1-is_active WHERE id=?')->execute([$id]);
            a_log('category.toggle', 'categories', '#' . $id); a_flash('ok', 'Đã cập nhật hiển thị của danh mục.');
        } elseif ($op === 'delete') {
            $c = $pdo->prepare('SELECT COUNT(*) FROM posts WHERE category_id=?'); $c->execute([$id]);
            if ((int)$c->fetchColumn() > 0) throw new RuntimeException('Danh mục còn sản phẩm nên chưa thể xóa. Hãy chuyển sản phẩm sang danh mục khác hoặc chỉ ẩn danh mục.');
            $pdo->prepare('DELETE FROM categories WHERE id=?')->execute([$id]);
            a_log('category.delete', 'categories', '#' . $id); a_flash('ok', 'Đã xóa danh mục.');
        }
    } catch (RuntimeException $ex) { a_flash('err', $ex->getMessage()); }
    catch (Throwable $ex) { error_log($ex); a_flash('err', 'Không thực hiện được: ' . $ex->getMessage()); }
    header('Location: categories.php'); exit;
}
$rows = $pdo->query('SELECT c.id,c.slug,c.name,c.is_active,(SELECT COUNT(*) FROM posts p WHERE p.category_id=c.id) n, (SELECT COUNT(*) FROM posts p WHERE p.category_id=c.id AND p.status=1) nv FROM categories c ORDER BY c.id')->fetchAll();
a_head('Danh mục', 'cats'); ?>
<div class="cols2 wide-left">
<section class="card flush"><div class="tw"><table class="data">
  <thead><tr><th>Tên danh mục</th><th>Đường dẫn</th><th>Số tin</th><th>Hiển thị</th><th class="r">Xóa</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $id = (int)$r['id']; ?>
  <tr>
    <td><form method="post" class="inl"><?= a_csrf_field() ?><input type="hidden" name="op" value="rename"><input type="hidden" name="id" value="<?= $id ?>"><input name="name" value="<?= e($r['name']) ?>" maxlength="100" aria-label="Tên danh mục"><button class="btn sm ghost">Lưu</button></form></td>
    <td><span class="code"><?= e($r['slug']) ?></span></td>
    <td><?= (int)$r['nv'] ?> hiển thị / <?= (int)$r['n'] ?> tổng</td>
    <td><form method="post"><?= a_csrf_field() ?><input type="hidden" name="op" value="toggle"><input type="hidden" name="id" value="<?= $id ?>"><button class="btn sm <?= (int)$r['is_active'] ? 'primary' : 'ghost' ?>"><?= (int)$r['is_active'] ? 'Đang hiện' : 'Đang ẩn' ?></button></form></td>
    <td class="r"><form method="post"><?= a_csrf_field() ?><input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= $id ?>"><button class="btn sm danger icon" data-confirm="Xóa danh mục “<?= e($r['name']) ?>”?" title="Xóa"><?= a_i('trash', 15) ?></button></form></td>
  </tr>
  <?php endforeach ?>
  </tbody>
</table></div></section>
<section class="card">
  <h2 class="sub">Thêm danh mục</h2>
  <form method="post"><?= a_csrf_field() ?><input type="hidden" name="op" value="create">
    <label class="fld"><span>Tên danh mục *</span><input name="name" maxlength="100" required></label>
    <label class="fld"><span>Đường dẫn (tùy chọn)</span><input name="slug" maxlength="60" placeholder="tự tạo từ tên"><em>Dùng trong địa chỉ trang, không đổi được sau khi tạo.</em></label>
    <button class="btn primary">Thêm danh mục</button>
  </form>
  <p class="hint">Danh mục mới dùng biểu tượng mặc định trên website. Ẩn danh mục sẽ ẩn cả các tin thuộc danh mục đó khỏi trang chủ.</p>
</section>
</div>
<?php a_foot();
