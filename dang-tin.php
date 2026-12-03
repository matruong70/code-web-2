<?php
require 'config.php'; $pdo = db(); $msg = '';
$cats = visible_cats($pdo);
const DT_MAX_IMG = 5;                 // số ảnh tối đa cho mỗi tin
const DT_MAX_BYTES = 5 * 1024 * 1024; // 5 MB mỗi ảnh

/** Gom $_FILES['images'] (dạng mảng song song) thành danh sách từng tệp, bỏ ô trống. */
function dt_files(string $k): array {
    if (empty($_FILES[$k]) || !is_array($_FILES[$k]['name'])) return [];
    $o = [];
    foreach ($_FILES[$k]['name'] as $i => $n) {
        if (($_FILES[$k]['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
        $o[] = ['name' => $n, 'tmp_name' => $_FILES[$k]['tmp_name'][$i], 'error' => $_FILES[$k]['error'][$i], 'size' => $_FILES[$k]['size'][$i]];
    }
    return $o;
}
/** Kiểm tra và lưu 1 ảnh vào uploads/. Trả về đường dẫn tương đối, lỗi thì ném RuntimeException. */
function dt_save(array $f): string {
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE ? 'Ảnh vượt quá giới hạn dung lượng của máy chủ.' : 'Tải ảnh lên thất bại, vui lòng thử lại.');
    if ($f['size'] > DT_MAX_BYTES) throw new RuntimeException('Mỗi ảnh tối đa 5 MB.');
    if (!is_uploaded_file($f['tmp_name'])) throw new RuntimeException('Tệp tải lên không hợp lệ.');
    $info = @getimagesize($f['tmp_name']);
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($ext[$info[2]])) throw new RuntimeException('Chỉ nhận ảnh JPG, PNG hoặc WebP.');
    if ($info[0] * $info[1] > 40000000) throw new RuntimeException('Kích thước ảnh quá lớn.');
    $dir = __DIR__ . '/uploads';
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) throw new RuntimeException('Máy chủ chưa tạo được thư mục uploads/.');
    $name = date('Ymd') . '-' . bin2hex(random_bytes(6)) . '.' . $ext[$info[2]];
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) throw new RuntimeException('Không lưu được ảnh (kiểm tra quyền ghi thư mục uploads/).');
    return 'uploads/' . $name;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $t = trim($_POST['title'] ?? ''); $ph = preg_replace('/\D/', '', $_POST['phone'] ?? '');
    $catId = (int)($_POST['category_id'] ?? 0);
    $files = dt_files('images');
    if ($t === '' || strlen($ph) < 9) $msg = 'Vui lòng nhập tiêu đề và số điện thoại hợp lệ.';
    elseif (!in_array($catId, array_map('intval', array_column($cats, 'id')), true)) $msg = 'Vui lòng chọn danh mục hợp lệ.';
    elseif (count($files) > DT_MAX_IMG) $msg = 'Mỗi tin đăng tối đa ' . DT_MAX_IMG . ' ảnh.';
    else {
        $saved = [];
        try {
            foreach ($files as $f) $saved[] = dt_save($f);
            $uid = current_user()['id'] ?? null;
            $pdo->beginTransaction();
            // status = 0: tin chờ quản trị viên duyệt, chưa hiển thị trên website
            try {
                $pdo->prepare('INSERT INTO posts (user_id,category_id,title,description,price,unit,province,seller_name,phone,image,status) VALUES (?,?,?,?,?,?,?,?,?,?,0)')
                    ->execute([$uid, $catId, mb_substr($t,0,200), $_POST['description'] ?? '', max(0,(int)($_POST['price'] ?? 0)),
                               mb_substr($_POST['unit'] ?? 'kg',0,20), mb_substr($_POST['province'] ?? '',0,60), mb_substr($_POST['seller_name'] ?? '',0,100), $ph, $saved[0] ?? null]);
            } catch (PDOException $ex) {   // CSDL chưa có cột user_id
                if (!str_contains($ex->getMessage(), 'user_id')) throw $ex;
                $pdo->prepare('INSERT INTO posts (category_id,title,description,price,unit,province,seller_name,phone,image,status) VALUES (?,?,?,?,?,?,?,?,?,0)')
                    ->execute([$catId, mb_substr($t,0,200), $_POST['description'] ?? '', max(0,(int)($_POST['price'] ?? 0)),
                               mb_substr($_POST['unit'] ?? 'kg',0,20), mb_substr($_POST['province'] ?? '',0,60), mb_substr($_POST['seller_name'] ?? '',0,100), $ph, $saved[0] ?? null]);
            }
            $pid = (int)$pdo->lastInsertId();
            if (count($saved) > 1) {   // ảnh đầu = ảnh đại diện; các ảnh còn lại vào bộ ảnh phụ
                $pdo->exec('CREATE TABLE IF NOT EXISTS post_images (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, post_id INT NOT NULL, image VARCHAR(255) NOT NULL, sort_order INT NOT NULL DEFAULT 0, KEY idx_post (post_id, sort_order)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
                $ins = $pdo->prepare('INSERT INTO post_images (post_id,image,sort_order) VALUES (?,?,?)');
                foreach (array_slice($saved, 1) as $i => $img) $ins->execute([$pid, $img, $i + 1]);
            }
            if ($pdo->inTransaction()) $pdo->commit();
            flash('Đã gửi tin! Tin của bạn sẽ hiển thị sau khi quản trị viên duyệt.');
            go('index.php');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            foreach ($saved as $s) @unlink(__DIR__ . '/' . $s);   // dọn ảnh đã lưu nếu đăng tin thất bại
            if (!$ex instanceof RuntimeException) error_log($ex);
            $msg = $ex instanceof RuntimeException ? $ex->getMessage() : 'Không đăng được tin, vui lòng thử lại sau.';
        }
    }
}
header_html('Đăng tin', 'dang'); ?>
<div class="wrap"><form method="post" class="form" enctype="multipart/form-data" id="postForm">
  <?= csrf_field() ?>
  <h1>Đăng tin bán nông sản</h1>
  <p class="sub">Điền thông tin sản phẩm. Tin sẽ hiển thị trên website sau khi quản trị viên duyệt.</p>
  <?php if ($msg): ?><p class="err" role="alert"><?= e($msg) ?></p><?php endif ?>
  <label>Danh mục<select name="category_id"><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= (int)($_POST['category_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach ?></select></label>
  <label>Tiêu đề<input name="title" required maxlength="200" value="<?= e($_POST['title'] ?? '') ?>" placeholder="Ví dụ: Cam sành Hàm Yên loại 1"></label>
  <label>Mô tả<textarea name="description" rows="4" placeholder="Chất lượng, số lượng, cách giao hàng..."><?= e($_POST['description'] ?? '') ?></textarea></label>

  <div class="up">
    <span class="up-label">Ảnh sản phẩm <small>(tối đa <?= DT_MAX_IMG ?> ảnh, JPG/PNG/WebP, mỗi ảnh ≤ 5 MB)</small></span>
    <label class="up-drop" id="upDrop" for="upInput">
      <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="9" cy="9" r="1.8"/><path d="M21 15l-5-5L5 21"/></svg>
      <b>Bấm để chọn ảnh</b><span>hoặc kéo thả ảnh vào đây · ảnh đầu tiên là ảnh đại diện</span>
    </label>
    <input type="file" name="images[]" id="upInput" accept="image/jpeg,image/png,image/webp" multiple hidden>
    <div class="up-grid" id="upGrid" aria-live="polite"></div>
    <p class="up-err" id="upErr" role="alert" hidden></p>
  </div>

  <div class="two">
    <label>Giá (VNĐ)<input name="price" type="number" min="0" value="<?= e($_POST['price'] ?? '0') ?>"></label>
    <label>Đơn vị<input name="unit" value="<?= e($_POST['unit'] ?? 'kg') ?>"></label>
  </div>
  <label>Tỉnh/Thành<input name="province" required value="<?= e($_POST['province'] ?? 'Tuyên Quang') ?>"></label>
  <div class="two">
    <label>Tên người bán<input name="seller_name" required value="<?= e($_POST['seller_name'] ?? '') ?>"></label>
    <label>Số điện thoại<input name="phone" required inputmode="tel" value="<?= e($_POST['phone'] ?? '') ?>"></label>
  </div>
  <button class="btn-primary">Đăng tin</button>
</form></div>
<script>
(function(){
  var MAX=<?= DT_MAX_IMG ?>, BYTES=5*1024*1024, OK=['image/jpeg','image/png','image/webp'];
  var input=document.getElementById('upInput'), grid=document.getElementById('upGrid'), err=document.getElementById('upErr'), drop=document.getElementById('upDrop');
  var files=[];
  function sync(){ // đưa danh sách đã chọn vào input để gửi cùng form
    var dt=new DataTransfer(); files.forEach(function(f){dt.items.add(f);}); input.files=dt.files;
  }
  function show(m){ err.textContent=m||''; err.hidden=!m; }
  function render(){
    grid.innerHTML='';
    files.forEach(function(f,i){
      var d=document.createElement('div'); d.className='up-item';
      var im=document.createElement('img'); im.alt=''; im.src=URL.createObjectURL(f); im.onload=function(){URL.revokeObjectURL(im.src);};
      var b=document.createElement('button'); b.type='button'; b.className='up-x'; b.setAttribute('aria-label','Bỏ ảnh '+(i+1)); b.textContent='×';
      b.onclick=function(){files.splice(i,1);sync();render();show('');};
      d.appendChild(im); d.appendChild(b);
      if(i===0){var t=document.createElement('span');t.className='up-main';t.textContent='Ảnh đại diện';d.appendChild(t);}
      grid.appendChild(d);
    });
  }
  function add(list){
    var m='';
    Array.prototype.forEach.call(list,function(f){
      if(OK.indexOf(f.type)<0){m='Chỉ nhận ảnh JPG, PNG hoặc WebP.';return;}
      if(f.size>BYTES){m='Ảnh "'+f.name+'" lớn hơn 5 MB nên chưa được thêm.';return;}
      if(files.length>=MAX){m='Chỉ được chọn tối đa '+MAX+' ảnh.';return;}
      files.push(f);
    });
    sync();render();show(m);
  }
  input.addEventListener('change',function(){add(input.files);});
  ['dragenter','dragover'].forEach(function(n){drop.addEventListener(n,function(e){e.preventDefault();drop.classList.add('on');});});
  ['dragleave','drop'].forEach(function(n){drop.addEventListener(n,function(e){e.preventDefault();drop.classList.remove('on');});});
  drop.addEventListener('drop',function(e){add(e.dataTransfer.files);});
})();
</script>
<?php footer_html();
