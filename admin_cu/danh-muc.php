<?php
require __DIR__ . '/_layout.php'; $pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['act'] ?? ''; $id = (int)($_POST['id'] ?? 0); $name = mb_substr(trim($_POST['name'] ?? ''), 0, 100);
    try {
        if ($act === 'add') {
            $slug = strtolower(trim($_POST['slug'] ?? ''));
            if ($name === '' || !preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug) || strlen($slug) > 50) flash('Nhập tên và slug hợp lệ (chữ thường không dấu, số, dấu gạch ngang).', 'bad');
            else { $pdo->prepare('INSERT INTO categories (slug,name) VALUES (?,?)')->execute([$slug, $name]); log_action('Thêm danh mục', $name); flash('Đã thêm danh mục.'); }
        } elseif ($act === 'rename' && $id && $name !== '') { $pdo->prepare('UPDATE categories SET name=? WHERE id=?')->execute([$name, $id]); log_action('Đổi tên danh mục', "#$id → $name"); flash('Đã lưu.'); }
        elseif ($act === 'toggle' && $id) { $pdo->prepare('UPDATE categories SET is_active = 1 - is_active WHERE id=?')->execute([$id]); log_action('Bật/tắt danh mục', "#$id"); flash('Đã cập nhật hiển thị.'); }
        elseif ($act === 'delete' && $id) {
            $n = $pdo->prepare('SELECT COUNT(*) FROM posts WHERE category_id=?'); $n->execute([$id]);
            if ($n->fetchColumn() > 0) flash('Danh mục còn tin đăng, hãy ẩn thay vì xóa.', 'bad');
            else { $pdo->prepare('DELETE FROM categories WHERE id=?')->execute([$id]); log_action('Xóa danh mục', "#$id"); flash('Đã xóa danh mục.'); }
        }
    } catch (PDOException $ex) { flash($ex->getCode() === '23000' ? 'Slug đã tồn tại.' : 'Có lỗi xảy ra.', 'bad'); }
    go('admin/danh-muc.php');
}
$rows = $pdo->query('SELECT c.id,c.slug,c.name,c.is_active,COUNT(p.id) n FROM categories c LEFT JOIN posts p ON p.category_id=c.id GROUP BY c.id,c.slug,c.name,c.is_active ORDER BY c.id')->fetchAll();
admin_header('Danh mục', 'cat'); ?>
<form method="post" class="filter"><?= csrf_field() ?><input type="hidden" name="act" value="add"><input name="name" placeholder="Tên danh mục" required><input name="slug" placeholder="slug-khong-dau" required><button class="btn">+ Thêm danh mục</button></form>
<div class="tbl"><table><tr><th>Tên</th><th>Slug</th><th>Số tin</th><th>Hiển thị</th><th class="r">Thao tác</th></tr>
<?php foreach ($rows as $r): ?><tr>
  <td><form method="post" style="display:flex;gap:6px;margin:0"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input name="name" value="<?= e($r['name']) ?>" class="sm-in"><button class="btn sm ghost" name="act" value="rename">Lưu</button></form></td>
  <td><small><?= e($r['slug']) ?></small></td><td><?= (int)$r['n'] ?></td>
  <td><?= (int)$r['is_active'] ? '<span class="bd ok">Đang hiện</span>' : '<span class="bd warn">Đang ẩn</span>' ?></td>
  <td class="r act"><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn sm ghost" name="act" value="toggle"><?= (int)$r['is_active'] ? 'Ẩn' : 'Hiện' ?></button></form>
    <form method="post" onsubmit="return confirm('Xóa danh mục này?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn sm red" name="act" value="delete" <?= $r['n'] ? 'disabled title="Còn tin đăng"' : '' ?>>Xóa</button></form></td></tr><?php endforeach ?></table></div>
<?php admin_footer();
