<?php
// Khởi tạo chung cho khu quản trị. Mọi hàm đều có tiền tố a_ để không đụng hàm trong auth.php / config.php.
define('A_ROOT', dirname(__DIR__));
require_once __DIR__ . '/_core.php';
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();   // dùng phiên riêng cho admin
session_name('nsadmin');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
    'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')]);
session_start();
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

define('A_UPLOADS', A_ROOT . '/uploads');

/* ---------- Cơ sở dữ liệu ---------- */
function a_table(string $t): bool {
    static $c = [];
    if (!empty($c[$t])) return true;
    $st = db()->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?');
    $st->execute([$t]);
    return ($c[$t] = ((int)$st->fetchColumn() > 0));
}
function a_cols(string $t): array {
    static $c = [];
    if (!empty($c[$t])) return $c[$t];
    if (!a_table($t)) return [];
    $st = db()->prepare('SELECT column_name AS c FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=?');
    $st->execute([$t]);
    return $c[$t] = array_map('strval', array_column($st->fetchAll(), 'c'));
}
function a_pick(string $t, array $cands): ?string {
    $have = a_cols($t);
    foreach ($cands as $c) if (in_array($c, $have, true)) return $c;
    return null;
}
function a_count(string $t, string $where = '1'): int {
    try { return a_table($t) ? (int)db()->query("SELECT COUNT(*) FROM `$t` WHERE $where")->fetchColumn() : 0; }
    catch (Throwable $e) { return 0; }
}
function a_install_schema(): void {
    $sql = (string)file_get_contents(__DIR__ . '/schema.sql');
    foreach (preg_split('/;\s*[\r\n]+/', $sql) as $s) { $s = trim($s); if ($s !== '') db()->exec($s); }
}

/* ---------- Phiên, CSRF, thông báo ---------- */
function a_csrf(): string {
    if (empty($_SESSION['a_csrf'])) $_SESSION['a_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['a_csrf'];
}
function a_csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(a_csrf()) . '">'; }
function a_csrf_check(): void {
    $t = $_POST['_csrf'] ?? '';
    if (!is_string($t) || !hash_equals(a_csrf(), $t)) { http_response_code(419); a_error_page('Phiên làm việc đã hết hạn', 'Hãy tải lại trang rồi thử lại.'); }
}
function a_flash(string $type, string $msg): void { $_SESSION['a_flash'][] = [$type, $msg]; }
function a_flash_out(): string {
    $h = '';
    foreach (($_SESSION['a_flash'] ?? []) as [$t, $m]) $h .= '<div class="flash ' . e($t) . '" role="status">' . e($m) . '</div>';
    unset($_SESSION['a_flash']);
    return $h;
}
function a_back(string $default): void {   // quay lại trang đã gửi form (chỉ chấp nhận đường dẫn nội bộ trong thư mục admin)
    $b = (string)($_POST['back'] ?? '');
    header('Location: ' . (preg_match('/^[a-z_]+\.php(\?[A-Za-z0-9_=&%.+-]*)?$/', $b) ? $b : $default));
    exit;
}
function a_error_page(string $title, string $msg): void {
    echo '<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . e($title) . '</title><link rel="stylesheet" href="admin.css"></head><body class="plain"><div class="box-msg"><h1>' . e($title) . '</h1><p>' . e($msg) . '</p><p><a class="btn" href="index.php">Về bảng điều khiển</a></p></div></body></html>';
    exit;
}

/* ---------- Xác thực ---------- */
function a_user(bool $fresh = false): ?array {
    static $u = false;
    if ($fresh) $u = false;
    if ($u !== false) return $u;
    $u = null;
    $id = (int)($_SESSION['a_id'] ?? 0);
    if ($id > 0 && a_table('admin_users')) {
        $st = db()->prepare('SELECT id,username,full_name,role,is_active FROM admin_users WHERE id=?');
        $st->execute([$id]);
        $r = $st->fetch();
        if ($r && (int)$r['is_active'] === 1) $u = $r; else unset($_SESSION['a_id']);
    }
    return $u;
}
function a_require(string $role = ''): array {
    $u = a_user();
    if (!$u) { header('Location: login.php'); exit; }
    if ($role === 'admin' && $u['role'] !== 'admin') { http_response_code(403); a_error_page('403', 'Mục này chỉ dành cho quản trị viên cấp cao.'); }
    return $u;
}
function a_log(string $action, string $target = '', string $detail = ''): void {
    try {
        $u = a_user();
        db()->prepare('INSERT INTO admin_activity(admin_id,action,target,detail,ip) VALUES(?,?,?,?,?)')
            ->execute([$u['id'] ?? null, $action, mb_substr($target, 0, 60), mb_substr($detail, 0, 255), substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45)]);
    } catch (Throwable $e) { /* nhật ký lỗi không được làm hỏng thao tác chính */ }
}

/* ---------- Tiện ích ---------- */
const A_ST_POST    = [0 => ['Chờ duyệt', 'warn'], 1 => ['Đang hiển thị', 'ok'], 2 => ['Đã ẩn', 'muted'], 3 => ['Bị từ chối', 'bad']];
const A_ST_ARTICLE = [0 => ['Nháp / chờ duyệt', 'warn'], 1 => ['Đã đăng', 'ok'], 2 => ['Đã ẩn', 'muted']];
const A_ST_REVIEW  = [0 => ['Chờ duyệt', 'warn'], 1 => ['Đã duyệt', 'ok'], 2 => ['Từ chối', 'bad']];
function a_badge(int $s, array $map): string {
    [$l, $c] = $map[$s] ?? ['Không rõ', 'muted'];
    return '<span class="badge ' . $c . '">' . e($l) . '</span>';
}
function a_pending(): array {
    static $r = null;
    if ($r !== null) return $r;
    $r = ['posts' => a_count('posts', 'status=0'), 'articles' => a_count('articles', 'status=0'), 'reviews' => a_count('reviews', 'status=0'), 'answers' => a_count('answers', 'status=0')];
    return $r;
}
function a_page(int $total, int $per): array {
    $pages = max(1, (int)ceil($total / $per));
    $p = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
    return [$p, $pages, ($p - 1) * $per];
}
function a_pager(int $p, int $pages): string {
    if ($pages <= 1) return '';
    $q = $_GET; unset($q['page']);
    $link = function (int $n, string $label, bool $on = false) use ($q) {
        return '<a class="' . ($on ? 'on' : '') . '" href="?' . e(http_build_query($q + ['page' => $n])) . '">' . $label . '</a>';
    };
    $h = '<nav class="pager" aria-label="Phân trang">';
    if ($p > 1) $h .= $link($p - 1, '‹');
    for ($i = max(1, $p - 2); $i <= min($pages, $p + 2); $i++) $h .= $link($i, (string)$i, $i === $p);
    if ($p < $pages) $h .= $link($p + 1, '›');
    return $h . '</nav>';
}
function a_slug(string $s): string {
    $s = mb_strtolower(trim($s), 'UTF-8');
    $from = preg_split('//u', 'àáạảãâầấậẩẫăằắặẳẵèéẹẻẽêềếệểễìíịỉĩòóọỏõôồốộổỗơờớợởỡùúụủũưừứựửữỳýỵỷỹđ', -1, PREG_SPLIT_NO_EMPTY);
    $to   = preg_split('//u', 'aaaaaaaaaaaaaaaaaeeeeeeeeeeeiiiiiooooooooooooooooouuuuuuuuuuuyyyyyd', -1, PREG_SPLIT_NO_EMPTY);
    $s = strtr($s, array_combine($from, $to));
    return trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-');
}
function a_money(int $n, string $unit = ''): string { return $n > 0 ? vnd($n) . 'đ' . ($unit !== '' ? '/' . e($unit) : '') : 'Liên hệ'; }
function a_ago(string $dt): string {
    $t = strtotime($dt); if (!$t) return '';
    $d = max(0, time() - $t);
    if ($d < 3600) return max(1, (int)($d / 60)) . ' phút trước';
    if ($d < 86400) return (int)($d / 3600) . ' giờ trước';
    if ($d < 86400 * 30) return (int)($d / 86400) . ' ngày trước';
    return date('d/m/Y', $t);
}
// Tạo danh sách id từ POST (ids[] hoặc nút "single" dạng "12:approve")
function a_selection(): array {
    if (!empty($_POST['single']) && preg_match('/^(\d+):([a-z]+)$/', (string)$_POST['single'], $m)) return [(string)$m[2], [(int)$m[1]]];
    $ids = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['ids'] ?? [])))));
    return [(string)($_POST['op'] ?? ''), $ids];
}

/* ---------- Ảnh tải lên ---------- */
function a_upload(array $f): ?string {
    $err = $f['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_NO_FILE) return null;
    if ($err !== UPLOAD_ERR_OK) throw new RuntimeException($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE ? 'Ảnh vượt quá giới hạn dung lượng của máy chủ.' : 'Tải ảnh lên thất bại (mã lỗi ' . (int)$err . ').');
    if ($f['size'] > 5 * 1024 * 1024) throw new RuntimeException('Ảnh quá lớn, tối đa 5 MB mỗi ảnh.');
    if (!is_uploaded_file($f['tmp_name'])) throw new RuntimeException('Tệp tải lên không hợp lệ.');
    $info = @getimagesize($f['tmp_name']);
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($ext[$info[2]])) throw new RuntimeException('Chỉ nhận ảnh JPG, PNG hoặc WebP.');
    if ($info[0] * $info[1] > 40000000) throw new RuntimeException('Kích thước ảnh quá lớn (tối đa khoảng 40 triệu điểm ảnh).');
    if (!is_dir(A_UPLOADS) && !@mkdir(A_UPLOADS, 0755, true)) throw new RuntimeException('Không tạo được thư mục uploads/.');
    $name = date('Ymd') . '-' . bin2hex(random_bytes(6)) . '.' . $ext[$info[2]];
    if (!move_uploaded_file($f['tmp_name'], A_UPLOADS . '/' . $name)) throw new RuntimeException('Không lưu được ảnh vào thư mục uploads/ (kiểm tra quyền ghi).');
    return 'uploads/' . $name;
}
function a_files(string $key): array {
    if (empty($_FILES[$key])) return [];
    $f = $_FILES[$key];
    if (!is_array($f['name'])) return [$f];
    $o = [];
    foreach ($f['name'] as $i => $n) $o[] = ['name' => $n, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    return $o;
}
// Xóa file ảnh chỉ khi không còn bản ghi nào dùng đến nó (gọi SAU khi đã cập nhật/xóa dữ liệu)
function a_unlink(?string $rel): void {
    if (!$rel || !preg_match('#^uploads/[A-Za-z0-9._-]+$#', $rel)) return;
    $n = 0;
    foreach ([['posts', 'image'], ['post_images', 'image'], ['articles', 'image']] as [$t, $c]) {
        if (in_array($c, a_cols($t), true)) { $st = db()->prepare("SELECT COUNT(*) FROM `$t` WHERE `$c`=?"); $st->execute([$rel]); $n += (int)$st->fetchColumn(); }
    }
    if ($n === 0 && is_file(A_ROOT . '/' . $rel)) @unlink(A_ROOT . '/' . $rel);
}

/* ---------- Giao diện ---------- */
function a_i(string $n, int $s = 18): string {
    static $p = [
        'dash' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'box' => '<path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/>',
        'news' => '<path d="M5 4h11a2 2 0 012 2v13a1 1 0 001 1H7a2 2 0 01-2-2z"/><path d="M8 8h7M8 12h7M8 16h4"/>',
        'star' => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
        'tag' => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.3"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 3-6 6.5-6s6.5 2.4 6.5 6"/><path d="M16 4.5a3.5 3.5 0 010 7M18.5 14.4c1.9.8 3 2.6 3 5.6"/>',
        'log' => '<path d="M8 6h12M8 12h12M8 18h12"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>',
        'logout' => '<path d="M9 4H5a2 2 0 00-2 2v12a2 2 0 002 2h4"/><path d="M16 8l4 4-4 4M20 12H9"/>',
        'edit' => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13.5 6.5l4 4"/>',
        'trash' => '<path d="M4 7h16M10 11v6M14 11v6"/><path d="M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        'eye' => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'x' => '<path d="M6 6l12 12M18 6L6 18"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'ext' => '<path d="M14 4h6v6M20 4l-9 9"/><path d="M18 14v5a1 1 0 01-1 1H5a1 1 0 01-1-1V7a1 1 0 011-1h5"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
        'chat' => '<path d="M21 12a8 8 0 01-11.5 7.2L4 20l1-4.3A8 8 0 1121 12z"/>',
    ];
    return '<svg class="i" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? $p['dash']) . '</svg>';
}
function a_head(string $title, string $active = ''): array {
    $u = a_require(); $p = a_pending();
    $nav = [
        'Tổng quan' => [['dash', 'index.php', 'Bảng điều khiển', 'dash', 0, false]],
        'Nội dung'  => [['products', 'products.php', 'Sản phẩm', 'box', $p['posts'], false],
                        ['articles', 'articles.php', 'Bài viết', 'news', $p['articles'], false],
                        ['reviews', 'reviews.php', 'Duyệt đánh giá', 'star', $p['reviews'] + $p['answers'], false],
                        ['mod', 'moderation.php', 'Lịch sử kiểm duyệt', 'log', 0, false]],
        'Hệ thống'  => [['cats', 'categories.php', 'Danh mục', 'tag', 0, true],
                        ['admins', 'admins.php', 'Quản trị viên', 'users', 0, true],
                        ['logs', 'logs.php', 'Nhật ký thao tác', 'log', 0, true]],
    ];
?><!doctype html><html lang="vi"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= e($title) ?> · Quản trị <?= e(SITE_NAME) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="admin.css?v=<?= (int)@filemtime(__DIR__ . '/admin.css') ?>">
<link rel="icon" type="image/svg+xml" href="../favicon.svg"></head>
<body class="app">
<aside class="side" id="side">
  <a class="brand" href="index.php"><?= logo_mark(38, 'ad') ?><span><strong>Nông Sản</strong><em>Khu quản trị</em></span></a>
  <nav aria-label="Menu quản trị">
  <?php foreach ($nav as $group => $items): ?>
    <div class="ng"><?= e($group) ?></div>
    <?php foreach ($items as [$key, $href, $label, $ic, $badge, $adminOnly]): if ($adminOnly && $u['role'] !== 'admin') continue; ?>
      <a href="<?= $href ?>" class="<?= $key === $active ? 'on' : '' ?>"><?= a_i($ic, 19) ?><span><?= e($label) ?></span><?php if ($badge > 0): ?><b class="nb"><?= (int)$badge ?></b><?php endif ?></a>
    <?php endforeach ?>
  <?php endforeach ?>
  </nav>
  <a class="viewsite" href="../index.php" target="_blank" rel="noopener"><?= a_i('ext', 16) ?>Xem website</a>
</aside>
<div class="main">
  <header class="topbar">
    <button type="button" class="burger" id="burger" aria-label="Mở menu"><?= a_i('menu', 22) ?></button>
    <h1><?= e($title) ?></h1>
    <div class="who">
      <a href="account.php" class="me"><span class="av"><?= e(mb_strtoupper(mb_substr($u['full_name'] ?: $u['username'], 0, 1))) ?></span><span class="mn"><b><?= e($u['full_name'] ?: $u['username']) ?></b><small><?= $u['role'] === 'admin' ? 'Quản trị viên' : 'Biên tập viên' ?></small></span></a>
      <form method="post" action="logout.php"><?= a_csrf_field() ?><button class="btn ghost sm" title="Đăng xuất"><?= a_i('logout', 17) ?><span>Đăng xuất</span></button></form>
    </div>
  </header>
  <main class="content">
  <?= a_flash_out() ?>
<?php
    return $u;
}
function a_foot(): void { ?>
  </main>
</div>
<script src="admin.js?v=<?= (int)@filemtime(__DIR__ . '/admin.js') ?>" defer></script>
</body></html>
<?php }

/* ---------- Lịch sử kiểm duyệt ---------- */
const A_MOD_TYPES = ['post' => ['posts', 'Sản phẩm', 'product_edit.php?id='], 'article' => ['articles', 'Bài viết', 'article_edit.php?id='], 'review' => ['reviews', 'Đánh giá', ''], 'answer' => ['answers', 'Câu trả lời', '']];
const A_MOD_ACT = ['approve' => ['Duyệt', 'ok'], 'reject' => ['Từ chối', 'bad'], 'hide' => ['Ẩn', 'muted'], 'pending' => ['Về chờ duyệt', 'warn']];
const A_MOD_NEW = ['approve' => 1, 'reject' => 2, 'hide' => 2, 'pending' => 0];
function a_mod_new(string $type, string $action): ?int {   // trạng thái mới ứng với một quyết định; sản phẩm bị từ chối = 3 (tách khỏi "đã ẩn")
    if ($type === 'post' && $action === 'reject') return 3;
    return A_MOD_NEW[$action] ?? null;
}
function a_mod_actions(string $type): array {   // các quyết định có thể chọn cho từng loại nội dung
    $all = [
        'post'    => ['approve' => 'Duyệt và hiển thị', 'reject' => 'Từ chối', 'hide' => 'Ẩn khỏi website', 'pending' => 'Đưa về chờ duyệt'],
        'article' => ['approve' => 'Đăng bài', 'hide' => 'Ẩn bài', 'pending' => 'Đưa về nháp / chờ duyệt'],
        'review'  => ['approve' => 'Duyệt', 'reject' => 'Từ chối', 'pending' => 'Đưa về chờ duyệt'],
        'answer'  => ['approve' => 'Duyệt', 'reject' => 'Ẩn', 'pending' => 'Đưa về chờ duyệt'],
    ];
    return $all[$type] ?? [];
}
function a_mod_map(string $type): array {
    if ($type === 'post') return A_ST_POST;
    if ($type === 'article') return A_ST_ARTICLE;
    if ($type === 'review') return A_ST_REVIEW;
    return [0 => ['Chờ duyệt', 'warn'], 1 => ['Đang hiển thị', 'ok'], 2 => ['Đã ẩn', 'muted']];
}
function a_mod_ensure(): void {   // tự tạo bảng lịch sử nếu chưa có (không cần đăng nhập lại)
    static $done = false; if ($done) return; $done = true;
    if (a_table('moderation_history')) return;   // đã có: không chạy lệnh DDL (tránh tự động commit giữa transaction)
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS moderation_history (
          id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
          target_type VARCHAR(12) NOT NULL,
          target_id INT UNSIGNED NOT NULL,
          target_title VARCHAR(200) NOT NULL DEFAULT '',
          action VARCHAR(12) NOT NULL,
          old_status TINYINT NULL,
          new_status TINYINT NOT NULL,
          note VARCHAR(255) NOT NULL DEFAULT '',
          admin_id INT UNSIGNED NULL,
          admin_name VARCHAR(100) NOT NULL DEFAULT '',
          created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          KEY idx_target (target_type, target_id),
          KEY idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $e) { error_log($e); }
}
function a_mod_title(string $type, int $id): string {
    $tb = A_MOD_TYPES[$type][0] ?? ''; if ($tb === '' || !a_table($tb)) return '';
    $tc = a_pick($tb, ['title', 'content', 'comment', 'body', 'answer', 'text']); if (!$tc) return '';
    $st = db()->prepare("SELECT `$tc` FROM `$tb` WHERE id=?"); $st->execute([$id]);
    return mb_substr(trim((string)preg_replace('/\s+/u', ' ', (string)$st->fetchColumn())), 0, 200);
}
/** Ghi một dòng lịch sử (không đổi trạng thái). Không bao giờ làm hỏng thao tác chính. */
function a_mod_record(string $type, int $id, ?int $old, int $new, string $title, string $note = ''): void {
    try {
        a_mod_ensure(); $u = a_user();
        $action = $new === 1 ? 'approve' : ($new === 0 ? 'pending' : (($type === 'review' || ($type === 'post' && $new === 3)) ? 'reject' : 'hide'));
        db()->prepare('INSERT INTO moderation_history(target_type,target_id,target_title,action,old_status,new_status,note,admin_id,admin_name) VALUES(?,?,?,?,?,?,?,?,?)')
            ->execute([$type, $id, mb_substr(trim((string)preg_replace('/\s+/u', ' ', $title)), 0, 200), $action, $old, $new, mb_substr($note, 0, 255), $u['id'] ?? null, mb_substr((string)(($u['full_name'] ?? '') ?: ($u['username'] ?? '')), 0, 100)]);
    } catch (Throwable $e) { error_log($e); }
}
/** Đổi quyết định hàng loạt + ghi lịch sử. Trả về số mục thực sự đổi trạng thái (0 = không có gì đổi). */
function a_mod_apply(string $type, array $ids, string $action, string $note = ''): int {
    if (!isset(A_MOD_TYPES[$type]) || !$ids || a_mod_new($type, $action) === null) return 0;
    a_mod_ensure(); $pdo = db(); $tbl = A_MOD_TYPES[$type][0]; if (!a_table($tbl)) return 0;
    $new = (int)a_mod_new($type, $action); $u = a_user();
    $tc = a_pick($tbl, ['title', 'content', 'comment', 'body', 'answer', 'text']);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare('SELECT id,status' . ($tc ? ",`$tc` AS t" : ",'' AS t") . " FROM `$tbl` WHERE id IN ($in)"); $st->execute(array_values($ids));
    $chg = array_values(array_filter($st->fetchAll(), fn($r) => (int)$r['status'] !== $new));
    if (!$chg) return 0;
    $cids = array_map(fn($r) => (int)$r['id'], $chg); $in2 = implode(',', array_fill(0, count($cids), '?'));
    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE `$tbl` SET status=? WHERE id IN ($in2)")->execute(array_merge([$new], $cids));
        $ins = $pdo->prepare('INSERT INTO moderation_history(target_type,target_id,target_title,action,old_status,new_status,note,admin_id,admin_name) VALUES(?,?,?,?,?,?,?,?,?)');
        foreach ($chg as $r) $ins->execute([$type, (int)$r['id'], mb_substr(trim((string)preg_replace('/\s+/u', ' ', (string)$r['t'])), 0, 200), $action, (int)$r['status'], $new, mb_substr($note, 0, 255), $u['id'] ?? null, mb_substr((string)(($u['full_name'] ?? '') ?: ($u['username'] ?? '')), 0, 100)]);
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    return count($chg);
}
