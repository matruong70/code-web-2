<?php
// Nạp 40 mặt hàng mẫu (mỗi danh mục 10 mặt hàng). Chỉ quản trị viên cấp cao dùng được; chạy lại không tạo trùng.
require __DIR__ . '/_boot.php'; $u = a_require('admin'); $pdo = db();
$sql = (string)file_get_contents(__DIR__ . '/seed.sql');
$stmts = array_values(array_filter(array_map('trim', preg_split('/;\s*[\r\n]+/', $sql)), fn($s) => stripos($s, 'INSERT') === 0));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    a_csrf_check();
    $before = a_count('posts'); 
    try {
        $pdo->beginTransaction();
        foreach ($stmts as $s) $pdo->exec($s);
        $pdo->commit();
        $added = a_count('posts') - $before;
        a_log('seed', 'posts', 'Thêm ' . $added . ' mặt hàng mẫu');
        a_flash('ok', $added > 0 ? 'Đã thêm ' . $added . ' mặt hàng mẫu.' : 'Các mặt hàng mẫu đã có sẵn, không thêm mới.');
    } catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); error_log($ex); a_flash('err', 'Không thêm được: ' . $ex->getMessage()); }
    header('Location: seed.php'); exit;
}
$cats = $pdo->query('SELECT c.name,(SELECT COUNT(*) FROM posts p WHERE p.category_id=c.id) n FROM categories c ORDER BY c.id')->fetchAll();
a_head('Nạp dữ liệu mẫu', 'products'); ?>
<form method="post" class="card narrow">
  <?= a_csrf_field() ?>
  <p>Thêm <b><?= count($stmts) ?></b> mặt hàng đặc sản Tuyên Quang (rau củ quả, trái cây, lúa gạo, đặc sản), trạng thái <b>đang hiển thị</b>. Mặt hàng trùng tên sẽ được bỏ qua.</p>
  <ul class="list"><?php foreach ($cats as $c): ?><li><span><?= e($c['name']) ?></span><b><?= (int)$c['n'] ?> tin hiện có</b></li><?php endforeach ?></ul>
  <p class="hint">Dữ liệu mẫu chưa có ảnh; hãy vào mục Sản phẩm để tải ảnh thật và sửa giá, người bán, số điện thoại cho đúng.</p>
  <button class="btn primary">Thêm mặt hàng mẫu</button> <a class="btn ghost" href="products.php">Quay lại</a>
</form>
<?php a_foot();
