<?php
require __DIR__ . '/_layout.php'; $pdo = db(); $t = ($_GET['t'] ?? 'q') === 'a' ? 'a' : 'q';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['act'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if (in_array($act, ['q_hide', 'q_show'], true)) { $pdo->prepare('UPDATE questions SET status=? WHERE id=?')->execute([$act === 'q_show' ? 1 : 0, $id]); log_action($act === 'q_show' ? 'Hiện câu hỏi' : 'Ẩn câu hỏi', "#$id"); flash('Đã cập nhật câu hỏi.'); }
    elseif ($act === 'q_del') { $pdo->prepare('DELETE FROM questions WHERE id=?')->execute([$id]); log_action('Xóa câu hỏi', "#$id"); flash('Đã xóa câu hỏi.'); }
    elseif (in_array($act, ['a_hide', 'a_show', 'a_del'], true)) {
        $s = $pdo->prepare('SELECT question_id FROM answers WHERE id=?'); $s->execute([$id]); $qid = (int)$s->fetchColumn();
        if ($act === 'a_del') $pdo->prepare('DELETE FROM answers WHERE id=?')->execute([$id]); else $pdo->prepare('UPDATE answers SET status=? WHERE id=?')->execute([$act === 'a_show' ? 1 : 0, $id]);
        if ($qid) recount_answers($pdo, $qid); log_action('Kiểm duyệt trả lời', "$act #$id"); flash('Đã cập nhật câu trả lời.');
    }
    go('admin/hoi-dap.php?t=' . $t);
}
$last = (int)($_GET['last'] ?? 0);
if ($t === 'q') $st = $pdo->prepare('SELECT q.id,q.title,q.status,q.answers_count,q.created_at,u.name FROM questions q JOIN users u ON u.id=q.user_id' . ($last ? ' WHERE q.id<?' : '') . ' ORDER BY q.id DESC LIMIT 21');
else $st = $pdo->prepare('SELECT a.id,a.body,a.status,a.created_at,u.name,q.title FROM answers a JOIN users u ON u.id=a.user_id JOIN questions q ON q.id=a.question_id' . ($last ? ' WHERE a.id<?' : '') . ' ORDER BY a.id DESC LIMIT 21');
$st->execute($last ? [$last] : []); $rows = $st->fetchAll(); $more = count($rows) > 20; $rows = array_slice($rows, 0, 20);
$btn = fn($a, $id, $l, $c = 'ghost', $cf = '') => '<form method="post"' . ($cf ? ' onsubmit="return confirm(\'' . $cf . '\')"' : '') . '>' . csrf_field() . '<input type="hidden" name="id" value="' . $id . '"><button class="btn sm ' . $c . '" name="act" value="' . $a . '">' . $l . '</button></form>';
admin_header('Hỏi đáp', 'hd'); ?>
<div class="tabs"><a class="<?= $t === 'q' ? 'on' : '' ?>" href="?t=q">Câu hỏi</a><a class="<?= $t === 'a' ? 'on' : '' ?>" href="?t=a">Câu trả lời</a></div>
<div class="tbl"><table>
<?php if (!$rows): ?><tr><td class="mute">Chưa có dữ liệu.</td></tr><?php endif ?>
<?php foreach ($rows as $r): ?><tr>
  <?php if ($t === 'q'): ?><td><b>#<?= $r['id'] ?> · <?= e($r['title']) ?></b><br><small><?= e($r['name']) ?> · <?= (int)$r['answers_count'] ?> trả lời · <?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></small></td>
  <td><?= (int)$r['status'] ? '<span class="bd ok">Hiện</span>' : '<span class="bd warn">Đã ẩn</span>' ?></td>
  <td class="r act"><?= (int)$r['status'] ? $btn('q_hide', $r['id'], 'Ẩn') : $btn('q_show', $r['id'], 'Hiện') ?><?= $btn('q_del', $r['id'], 'Xóa', 'red', 'Xóa câu hỏi và mọi câu trả lời?') ?></td>
  <?php else: ?><td><?= e(mb_strimwidth($r['body'], 0, 160, '…')) ?><br><small><?= e($r['name']) ?> · trong "<?= e(mb_strimwidth($r['title'], 0, 60, '…')) ?>" · <?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></small></td>
  <td><?= (int)$r['status'] ? '<span class="bd ok">Hiện</span>' : '<span class="bd warn">Đã ẩn</span>' ?></td>
  <td class="r act"><?= (int)$r['status'] ? $btn('a_hide', $r['id'], 'Ẩn') : $btn('a_show', $r['id'], 'Hiện') ?><?= $btn('a_del', $r['id'], 'Xóa', 'red', 'Xóa câu trả lời này?') ?></td><?php endif ?>
</tr><?php endforeach ?></table></div>
<?php if ($more): ?><p><a class="btn" href="?t=<?= $t ?>&last=<?= end($rows)['id'] ?>">Trang sau »</a></p><?php endif ?>
<?php admin_footer();
