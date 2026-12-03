<?php
// Phiên đăng nhập, CSRF, phân quyền, nhật ký quản trị.
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])]);
    session_start();
}
function go(string $path) { header('Location: ' . ($GLOBALS['BASE'] ?? '') . $path); exit; }
function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="'.csrf_token().'">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) { http_response_code(400); exit('Phiên làm việc không hợp lệ. Vui lòng tải lại trang.'); }
}
function flash(string $m, string $t = 'ok'): void { $_SESSION['flash'] = [$m, $t]; }
function flash_html(): string {
    if (empty($_SESSION['flash'])) return '';
    [$m, $t] = $_SESSION['flash']; unset($_SESSION['flash']);
    return '<div class="flash '.e($t).'" role="status">'.e($m).'</div>';
}
function current_user(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!empty($_SESSION['uid'])) {
        $st = db()->prepare('SELECT id,name,email,phone,role,status FROM users WHERE id=?');
        $st->execute([$_SESSION['uid']]);
        $r = $st->fetch();
        if ($r && (int)$r['status'] === 1) $u = $r; else unset($_SESSION['uid']);   // bị khóa → đăng xuất ngay
    }
    return $u;
}
function login_user(int $id): void {
    session_regenerate_id(true);                      // chống session fixation
    $_SESSION['uid'] = $id;
    db()->prepare('UPDATE users SET last_login=NOW(), failed_logins=0, locked_until=NULL WHERE id=?')->execute([$id]);
}
function require_login(): array {
    $u = current_user();
    if (!$u) go('dang-nhap.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '/'));
    return $u;
}
function require_admin(): array {
    $u = require_login();
    if ($u['role'] !== 'admin') { http_response_code(403); exit('<h1>403</h1><p>Bạn không có quyền truy cập trang này.</p><a href="../index.php">Về trang chủ</a>'); }
    return $u;
}
function safe_next(string $n): string {   // chỉ cho phép đường dẫn nội bộ
    return (preg_match('#^/[^/\\\\]#', $n) && !preg_match('/[\r\n]/', $n)) ? $n : 'index.php';
}
function valid_password(string $p): bool { return strlen($p) >= 8 && preg_match('/[A-Za-z]/', $p) && preg_match('/\d/', $p); }
function log_action(string $action, string $detail = ''): void {
    $u = current_user();
    db()->prepare('INSERT INTO admin_logs (user_id,action,detail,ip) VALUES (?,?,?,?)')
        ->execute([$u['id'] ?? null, $action, mb_substr($detail, 0, 255), substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45)]);
}
function post_badge(int $s): string {
    [$t, $c] = [0 => ['Chờ duyệt', 'warn'], 1 => ['Đang hiển thị', 'ok'], 2 => ['Bị từ chối', 'bad']][$s] ?? ['?', 'warn'];
    return '<span class="bd '.$c.'">'.$t.'</span>';
}
function user_menu(): string {
    $u = current_user(); $h = '<div class="acct">';
    if ($u) {
        if ($u['role'] === 'admin') $h .= '<a class="lnk" href="admin/index.php">Quản trị</a>';
        $h .= '<a class="lnk who" href="tai-khoan.php">'.e($u['name']).'</a>'
            . '<form method="post" action="dang-xuat.php" class="inl">'.csrf_field().'<button class="lnk btn-lnk">Đăng xuất</button></form>';
    } else $h .= '<a class="lnk" href="dang-nhap.php">Đăng nhập</a><a class="lnk" href="dang-ky.php">Đăng ký</a>';
    return $h . '<a class="btn-primary" href="dang-tin.php">+ Đăng tin</a></div>';
}
