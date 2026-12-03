<?php
require __DIR__ . '/_boot.php'; $u = a_require(); $pdo = db(); a_mod_ensure();

$type = (string)($_GET['type'] ?? ''); if (!isset(A_MOD_TYPES[$type])) $type = '';
$tid = $type !== '' ? (int)($_GET['id'] ?? 0) : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {   // đổi quyết định
    a_csrf_check();
    $pt = (string)($_POST['target_type'] ?? ''); $pid = (int)($_POST['target_id'] ?? 0);
    $act = (string)($_POST['action'] ?? ''); $note = trim((string)($_POST['note'] ?? ''));
    if (!isset(A_MOD_TYPES[$pt]) || $pid < 1 || !isset(a_mod_actions($pt)[$act])) { a_flash('err', 'Quyết định không hợp lệ.'); a_back('moderation.php'); }
    try { $n = a_mod_apply($pt, [$pid], $act, $note); } catch (Throwable $ex) { error_log($ex); $n = -1; }
    if ($n > 0) {
        a_log('mod.' . $pt . '.' . $act, A_MOD_TYPES[$pt][0], (string)$pid);
        if ($pt === 'answer') { try { $s = $pdo->prepare('SELECT question_id FROM answers WHERE id=?'); $s->execute([$pid]); $qid = (int)$s->fetchColumn(); if ($qid) recount_answers($pdo, $qid); } catch (Throwable $ex) { error_log($ex); } }
    }
    a_flash($n > 0 ? 'ok' : 'err', $n > 0 ? 'Đã đổi quyết định và ghi vào lịch sử kiểm duyệt.' : ($n === 0 ? 'Mục đang ở trạng thái này nên không có gì thay đổi.' : 'Không đổi được quyết định, vui lòng thử lại.'));
    a_back('moderation.php');
}

function thumb_html(string $t, string $im): string {   // ảnh đại diện (sản phẩm, bài viết)
    if ($t !== 'post' && $t !== 'article') return '';
    return '<span class="thumb big">' . (img_ok($im) ? '<img src="../' . e($im) . '" alt="" loading="lazy">' : a_i('box', 22)) . '</span>';
}
function redo_form(string $t, int $id, ?int $cur, string $back): string {   // biểu mẫu đổi quyết định cho một mục
    if ($cur === null) return '<small class="mstate">Mục đã bị xóa</small>';
    $o = ''; foreach (a_mod_actions($t) as $k => $l) if (a_mod_new($t, $k) !== $cur) $o .= '<option value="' . e($k) . '">' . e($l) . '</option>';
    if ($o === '') return '—';
    return '<form method="post" class="redo">' . a_csrf_field() . '<input type="hidden" name="back" value="' . e($back) . '"><input type="hidden" name="target_type" value="' . e($t) . '"><input type="hidden" name="target_id" value="' . $id . '">'
        . '<select name="action" aria-label="Quyết định mới">' . $o . '</select><input name="note" maxlength="255" placeholder="Lý do (không bắt buộc)" aria-label="Lý do"><button class="btn sm primary">Đổi</button></form>';
}

$actF = (string)($_GET['action'] ?? ''); if (!isset(A_MOD_ACT[$actF])) $actF = '';
$q = trim((string)($_GET['q'] ?? ''));
$where = ['1']; $args = [];
if ($type !== '') { $where[] = 'h.target_type=?'; $args[] = $type; }
if ($tid) { $where[] = 'h.target_id=?'; $args[] = $tid; }
if ($actF !== '') { $where[] = 'h.action=?'; $args[] = $actF; }
if ($q !== '') { $where[] = '(h.target_title LIKE ? OR h.note LIKE ? OR h.admin_name LIKE ?)'; $like = '%' . addcslashes($q, '%_\\') . '%'; array_push($args, $like, $like, $like); }
$W = implode(' AND ', $where); $per = 20;
$st = $pdo->prepare("SELECT COUNT(*) FROM moderation_history h WHERE $W"); $st->execute($args); $total = (int)$st->fetchColumn();
[$page, $pages, $off] = a_page($total, $per);
$st = $pdo->prepare("SELECT h.* FROM moderation_history h WHERE $W ORDER BY h.id DESC LIMIT $per OFFSET $off"); $st->execute($args); $rows = $st->fetchAll();
$cnt = []; foreach ($pdo->query('SELECT target_type, COUNT(*) n FROM moderation_history GROUP BY target_type')->fetchAll() as $x) $cnt[$x['target_type']] = (int)$x['n'];

$byType = []; foreach ($rows as $r) $byType[$r['target_type']][] = (int)$r['target_id'];
if ($tid) $byType[$type][] = $tid;
$img = []; $cur = [];   // trạng thái hiện tại của từng mục (thiếu = đã bị xóa)
foreach ($byType as $t => $ids) {
    $tb = A_MOD_TYPES[$t][0] ?? ''; if ($tb === '' || !a_table($tb)) continue;
    $ids = array_values(array_unique($ids)); $in = implode(',', array_fill(0, count($ids), '?'));
    $hasImg = ($t === 'post' || $t === 'article') && in_array('image', a_cols($tb), true);
    $s = $pdo->prepare('SELECT id,status' . ($hasImg ? ',image' : '') . " FROM `$tb` WHERE id IN ($in)"); $s->execute($ids);
    foreach ($s->fetchAll() as $x) { $cur[$t][(int)$x['id']] = (int)$x['status']; if ($hasImg) $img[$t][(int)$x['id']] = (string)$x['image']; }
}
$back = 'moderation.php' . ($_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : '');
$tabQ = function (string $t) use ($actF, $q) { return '?' . http_build_query(array_filter(['type' => $t, 'action' => $actF, 'q' => $q], fn($x) => $x !== '')); };
a_head('Lịch sử kiểm duyệt', 'mod');
if ($tid) {   // xem riêng một mục
    $title = $rows ? (string)$rows[0]['target_title'] : a_mod_title($type, $tid);
    $curSt = $cur[$type][$tid] ?? null; $map = a_mod_map($type);
    ?>
<div class="card mhead">
  <div class="mh2"><?= thumb_html($type, $img[$type][$tid] ?? '') ?><div><h2><span class="chip"><?= e(A_MOD_TYPES[$type][1]) ?> #<?= $tid ?></span><?= e($title !== '' ? $title : 'Không có tiêu đề') ?></h2>
    <small>Trạng thái hiện tại: <?= $curSt === null ? '<b>đã bị xóa</b>' : a_badge($curSt, $map) ?><?php if (A_MOD_TYPES[$type][2] !== '' && $curSt !== null): ?> · <a href="<?= e(A_MOD_TYPES[$type][2] . $tid) ?>">Mở mục này</a><?php endif ?> · <a href="moderation.php">Xem toàn bộ lịch sử</a></small></div></div>
  <div><?= redo_form($type, $tid, $curSt, $back) ?></div>
</div>
<?php } else { ?>
<?php
$rej = [];
if ($type === '' || $type === 'post') {
    try {
        $rej = $pdo->query("SELECT p.id,p.title,p.image,p.price,COALESCE(p.unit,'') unit,COALESCE(p.seller_name,'') seller_name,COALESCE(p.phone,'') phone,
            (SELECT h.note FROM moderation_history h WHERE h.target_type='post' AND h.target_id=p.id AND h.action='reject' ORDER BY h.id DESC LIMIT 1) note,
            (SELECT h.admin_name FROM moderation_history h WHERE h.target_type='post' AND h.target_id=p.id AND h.action='reject' ORDER BY h.id DESC LIMIT 1) by_admin,
            (SELECT h.created_at FROM moderation_history h WHERE h.target_type='post' AND h.target_id=p.id AND h.action='reject' ORDER BY h.id DESC LIMIT 1) at_time
            FROM posts p WHERE p.status=3 ORDER BY p.id DESC LIMIT 50")->fetchAll();
    } catch (Throwable $ex) { error_log($ex); }
}
if ($rej): ?>
<div class="card rejbox"><h2>Bị từ chối, chờ xác nhận lại <span class="badge bad"><?= count($rej) ?></span></h2>
  <p class="hint">Các sản phẩm này đã bị từ chối và không hiển thị trên website. Xem lại ảnh và nội dung rồi duyệt lại, ẩn hoặc đưa về chờ duyệt.</p>
  <ul class="mod">
  <?php foreach ($rej as $r): $rid = (int)$r['id']; ?>
    <li><div class="mb"><div class="pcell"><?= thumb_html('post', (string)$r['image']) ?><div>
      <a href="product_edit.php?id=<?= $rid ?>"><b><?= e($r['title']) ?></b></a>
      <small class="mstate"><?= e($r['seller_name']) ?> · <?= e($r['phone']) ?> · <?= a_money((int)$r['price'], (string)$r['unit']) ?></small>
      <small class="mstate">Từ chối<?= $r['by_admin'] ? ' bởi ' . e($r['by_admin']) : '' ?><?= $r['at_time'] ? ' · ' . e(a_ago($r['at_time'])) : '' ?><?= (string)$r['note'] !== '' ? ' · Lý do: ' . e($r['note']) : '' ?></small>
    </div></div></div>
    <div class="acts"><?= redo_form('post', $rid, 3, $back) ?></div></li>
  <?php endforeach ?>
  </ul></div>
<?php endif ?>
<p class="hint">Mọi quyết định duyệt, từ chối, ẩn đều được lưu lại tại đây. Bạn có thể <b>đổi quyết định bất cứ lúc nào</b>, ví dụ khôi phục tin đã từ chối hoặc đưa một mục về chờ duyệt; mỗi lần đổi lại được ghi thêm một dòng.</p>
<div class="toolbar">
  <nav class="tabs">
    <a class="<?= $type === '' ? 'on' : '' ?>" href="<?= e($tabQ('')) ?>">Tất cả <b><?= array_sum($cnt) ?></b></a>
    <?php foreach (A_MOD_TYPES as $k => $v): ?><a class="<?= $type === $k ? 'on' : '' ?>" href="<?= e($tabQ($k)) ?>"><?= e($v[1]) ?> <b><?= $cnt[$k] ?? 0 ?></b></a><?php endforeach ?>
  </nav>
</div>
<form class="filters" method="get">
  <?php if ($type !== ''): ?><input type="hidden" name="type" value="<?= e($type) ?>"><?php endif ?>
  <label class="search"><?= a_i('search', 17) ?><input name="q" value="<?= e($q) ?>" placeholder="Tìm theo nội dung, lý do hoặc người duyệt" aria-label="Tìm trong lịch sử"></label>
  <select name="action" aria-label="Lọc quyết định"><option value="">Mọi quyết định</option><?php foreach (A_MOD_ACT as $k => [$l]): ?><option value="<?= e($k) ?>" <?= $actF === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach ?></select>
  <button class="btn">Lọc</button><?php if ($q !== '' || $actF !== ''): ?><a class="btn ghost" href="moderation.php<?= $type !== '' ? '?type=' . e($type) : '' ?>">Xóa lọc</a><?php endif ?>
</form>
<?php } ?>
<div class="card flush"><div class="tw"><table class="data">
  <thead><tr><th>Thời gian</th><?php if (!$tid): ?><th>Mục</th><?php endif ?><th>Quyết định</th><th>Người duyệt</th><th>Lý do</th><?php if (!$tid): ?><th>Hiện tại</th><th>Đổi quyết định</th><?php endif ?></tr></thead>
  <tbody>
  <?php $seen = []; foreach ($rows as $r): $t = (string)$r['target_type']; $id = (int)$r['target_id']; $map = a_mod_map($t); $ca = A_MOD_ACT[$r['action']] ?? [$r['action'], 'muted']; $key = $t . ':' . $id; $first = !isset($seen[$key]); $seen[$key] = true; ?>
  <tr>
    <td class="nowrap"><?= e(date('d/m/Y H:i', strtotime($r['created_at']))) ?><small class="mstate"><?= e(a_ago($r['created_at'])) ?></small></td>
    <?php if (!$tid): ?><td><div class="pcell"><?= thumb_html($t, $img[$t][$id] ?? '') ?><div><span class="chip"><?= e(A_MOD_TYPES[$t][1] ?? $t) ?></span><a href="moderation.php?type=<?= e($t) ?>&amp;id=<?= $id ?>"><b><?= e($r['target_title'] !== '' ? mb_strimwidth($r['target_title'], 0, 70, '…') : '#' . $id) ?></b></a></div></div></td><?php endif ?>
    <td><span class="badge <?= e($ca[1]) ?>"><?= e($ca[0]) ?></span><small class="mstate"><?= e(($map[(int)$r['old_status']][0] ?? 'Mới') . ' → ' . ($map[(int)$r['new_status']][0] ?? '?')) ?></small></td>
    <td><?= e($r['admin_name'] !== '' ? $r['admin_name'] : 'Hệ thống') ?></td>
    <td><?= $r['note'] !== '' ? e($r['note']) : '<small class="mstate">—</small>' ?></td>
    <?php if (!$tid): $c = $cur[$t][$id] ?? null; ?>
    <td><?= $c === null ? '<small class="mstate">Đã xóa</small>' : a_badge($c, $map) ?></td>
    <td><?= $first ? redo_form($t, $id, $c, $back) : '<small class="mstate">Xem dòng mới nhất của mục này</small>' ?></td>
    <?php endif ?>
  </tr>
  <?php endforeach ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="empty">Chưa có quyết định nào được ghi lại<?= ($q !== '' || $actF !== '') ? ' phù hợp với bộ lọc' : '. Mỗi lần duyệt, từ chối hoặc ẩn một mục sẽ xuất hiện ở đây' ?>.</td></tr><?php endif ?>
  </tbody>
</table></div></div>
<?= a_pager($page, $pages) ?>
<p class="hint"><?= $total ?> dòng lịch sử<?= $total > $per ? ' · trang ' . $page . '/' . $pages : '' ?>. Quyết định cũ trước khi có tính năng này không có trong lịch sử.</p>
<?php a_foot();
