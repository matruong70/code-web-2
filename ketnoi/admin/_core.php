<?php
// Lõi độc lập cho khu quản trị: KHÔNG nạp config.php / auth.php của website,
// nên các cơ chế chặn truy cập (403) của website không ảnh hưởng tới trang admin.
if (!defined('A_ROOT')) define('A_ROOT', dirname(__DIR__));
const SITE_NAME = 'Nông Sản Tuyên Quang';
const TOPICS = ['bao-cao' => 'Báo cáo sản phẩm', 'thi-truong' => 'Thị trường', 'ky-thuat' => 'Kỹ thuật & bảo quản', 'kinh-nghiem' => 'Kinh nghiệm bán hàng', 'van-hoa' => 'Văn hóa & đặc sản'];
// Thông tin kết nối: phải trùng với config.php của website
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $f = is_file(dirname(__DIR__) . '/db-config.local.php') ? '/db-config.local.php' : '/db-config.php';
        $c = require dirname(__DIR__) . $f;
        $pdo = new PDO('mysql:host=' . $c['host'] . ';port=' . ($c['port'] ?? 3306) . ';dbname=' . $c['name'] . ';charset=utf8mb4', $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function vnd(int $n): string { return number_format($n, 0, ',', '.'); }
function img_ok($p): bool { return is_string($p) && preg_match('#^uploads/[A-Za-z0-9._-]+$#', $p) && is_file(A_ROOT . '/' . $p); }
function logo_mark(int $s = 40, string $u = 'h'): string {
    return '<svg width="'.$s.'" height="'.$s.'" viewBox="0 0 64 64" role="img" aria-label="Nông Sản Tuyên Quang"><defs><linearGradient id="lg'.$u.'" x1="8" y1="2" x2="56" y2="62" gradientUnits="userSpaceOnUse"><stop offset="0" stop-color="#43a047"/><stop offset="1" stop-color="#14532d"/></linearGradient><clipPath id="cp'.$u.'"><circle cx="32" cy="32" r="20.2"/></clipPath><path id="dm'.$u.'" d="M32 3.4l2.5 2.9-2.5 2.9-2.5-2.9z"/><circle id="dt'.$u.'" cx="32" cy="6.3" r="0.95"/></defs><circle cx="32" cy="32" r="32" fill="url(#lg'.$u.')"/><circle cx="32" cy="32" r="30.8" fill="none" stroke="#fbc02d" stroke-width=".9"/><g fill="#fbc02d"><use href="#dm'.$u.'" transform="rotate(0 32 32)"/><use href="#dm'.$u.'" transform="rotate(30 32 32)"/><use href="#dm'.$u.'" transform="rotate(60 32 32)"/><use href="#dm'.$u.'" transform="rotate(90 32 32)"/><use href="#dm'.$u.'" transform="rotate(120 32 32)"/><use href="#dm'.$u.'" transform="rotate(150 32 32)"/><use href="#dm'.$u.'" transform="rotate(180 32 32)"/><use href="#dm'.$u.'" transform="rotate(210 32 32)"/><use href="#dm'.$u.'" transform="rotate(240 32 32)"/><use href="#dm'.$u.'" transform="rotate(270 32 32)"/><use href="#dm'.$u.'" transform="rotate(300 32 32)"/><use href="#dm'.$u.'" transform="rotate(330 32 32)"/></g><g fill="#ef5350"><use href="#dt'.$u.'" transform="rotate(15 32 32)"/><use href="#dt'.$u.'" transform="rotate(45 32 32)"/><use href="#dt'.$u.'" transform="rotate(75 32 32)"/><use href="#dt'.$u.'" transform="rotate(105 32 32)"/><use href="#dt'.$u.'" transform="rotate(135 32 32)"/><use href="#dt'.$u.'" transform="rotate(165 32 32)"/><use href="#dt'.$u.'" transform="rotate(195 32 32)"/><use href="#dt'.$u.'" transform="rotate(225 32 32)"/><use href="#dt'.$u.'" transform="rotate(255 32 32)"/><use href="#dt'.$u.'" transform="rotate(285 32 32)"/><use href="#dt'.$u.'" transform="rotate(315 32 32)"/><use href="#dt'.$u.'" transform="rotate(345 32 32)"/></g><circle cx="32" cy="32" r="23" fill="none" stroke="#fff" stroke-opacity=".55" stroke-width=".8"/><circle cx="32" cy="32" r="21.2" fill="#fff8e1"/><g clip-path="url(#cp'.$u.')"><g fill="#fbc02d"><path d="M32 12.2l1.7 4.6h-3.4z" transform="rotate(0 32 25.5)"/><path d="M32 12.2l1.7 4.6h-3.4z" transform="rotate(30 32 25.5)"/><path d="M32 12.2l1.7 4.6h-3.4z" transform="rotate(60 32 25.5)"/><path d="M32 12.2l1.7 4.6h-3.4z" transform="rotate(90 32 25.5)"/><path d="M32 12.2l1.7 4.6h-3.4z" transform="rotate(120 32 25.5)"/><path d="M32 12.2l1.7 4.6h-3.4z" transform="rotate(150 32 25.5)"/><path d="M32 12.2l1.7 4.6h-3.4z" transform="rotate(180 32 25.5)"/><path d="M32 12.2l1.7 4.6h-3.4z" transform="rotate(210 32 25.5)"/><path d="M32 12.2l1.7 4.6h-3.4z" transform="rotate(240 32 25.5)"/><path d="M32 12.2l1.7 4.6h-3.4z" transform="rotate(270 32 25.5)"/><path d="M32 12.2l1.7 4.6h-3.4z" transform="rotate(300 32 25.5)"/><path d="M32 12.2l1.7 4.6h-3.4z" transform="rotate(330 32 25.5)"/></g><circle cx="32" cy="25.5" r="7.4" fill="#fb8c00"/><path d="M27.6 22.2a5.6 5.6 0 0 1 3.6-2.6" stroke="#fff" stroke-opacity=".55" stroke-width="1.4" fill="none" stroke-linecap="round"/><path d="M32 18.4c0-2.6 1.9-4.4 5-4.4 0 2.6-1.9 4.4-5 4.4z" fill="#7cb342"/><g transform="translate(0,-4.5)"><path d="M8 47l9-9 5 5 8-9 6 7 5-5 12 11v10H8z" fill="#81c784"/><path d="M8 50l7-6 6 5 8-7 7 7 6-5 13 9v8H8z" fill="#2e7d32"/><path d="M8 51.2q6-2.6 12 0t12 0 12 0 12 0V60H8z" fill="#0288d1"/><path d="M8 54.4q6-2.2 12 0t12 0 12 0 12 0" stroke="#b3e5fc" stroke-width="1" fill="none"/></g></g><circle cx="32" cy="32" r="21.2" fill="none" stroke="#fbc02d" stroke-width="1"/></svg>';
}

function recount_answers(PDO $pdo, int $qid): void {
    $pdo->prepare('UPDATE questions SET answers_count=(SELECT COUNT(*) FROM answers WHERE question_id=? AND status=1) WHERE id=?')->execute([$qid, $qid]);
    $pdo->prepare('UPDATE questions SET best_answer_id=NULL WHERE id=? AND best_answer_id IS NOT NULL AND best_answer_id NOT IN (SELECT id FROM answers WHERE question_id=? AND status=1)')->execute([$qid, $qid]);
}
