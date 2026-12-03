<?php
require __DIR__ . '/info_layout.php'; $pdo = db(); $err = '';
$topics = ['Góp ý, đề xuất', 'Cần hỗ trợ sử dụng', 'Báo cáo tin hoặc người dùng vi phạm', 'Yêu cầu xóa hoặc sửa dữ liệu cá nhân', 'Hợp tác, quảng bá nông sản'];
$v = ['name' => '', 'email' => '', 'topic' => $topics[0], 'message' => ''];
$me = current_user();
if ($me) { $v['name'] = $me['name']; $v['email'] = $me['email']; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $v = ['name' => trim($_POST['name'] ?? ''), 'email' => trim($_POST['email'] ?? ''), 'topic' => (string)($_POST['topic'] ?? ''), 'message' => trim($_POST['message'] ?? '')];
    if (time() - (int)($_SESSION['last_contact'] ?? 0) < 30) $err = 'Bạn gửi quá nhanh, vui lòng thử lại sau ít giây.';
    elseif (!in_array($v['topic'], $topics, true)) $err = 'Vui lòng chọn chủ đề.';
    elseif ($v['name'] === '' || !filter_var($v['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($v['message']) < 10) $err = 'Vui lòng nhập họ tên, email hợp lệ và nội dung (tối thiểu 10 ký tự).';
    else {
        $pdo->prepare('INSERT INTO contacts (name,email,message) VALUES (?,?,?)')
            ->execute([mb_substr($v['name'], 0, 100), mb_substr($v['email'], 0, 150), mb_substr('[' . $v['topic'] . '] ' . $v['message'], 0, 3000)]);
        $_SESSION['last_contact'] = time();
        flash('Cảm ơn bạn! Chúng tôi đã nhận được tin nhắn và sẽ phản hồi qua email.'); go('lien-he.php');
    }
}
$tel = preg_replace('/\D/', '', SITE_PHONE);
info_start('lien-he', 'Liên hệ', 'Cần hỗ trợ, muốn góp ý hoặc báo cáo tin vi phạm? Nhắn Zalo để được phản hồi nhanh nhất.',
    ['kenh' => 'Kênh liên hệ', 'gui-tin' => 'Gửi tin nhắn', 'hoi-nhieu' => 'Câu hỏi thường gặp'], false); ?>

<section class="isec" id="kenh"><h2><i>1</i>Kênh liên hệ</h2>
  <a class="zalo-hero" href="https://zalo.me/<?= e(SITE_ZALO) ?>" target="_blank" rel="noopener">
    <span class="zh-ico"><?= icon('chat', 28) ?></span>
    <span class="zh-txt"><small>Nhanh nhất · Khuyên dùng</small><b>Nhắn Zalo: <?= e(SITE_PHONE) ?></b><em>Gửi câu hỏi, hình ảnh hoặc đường link tin cần báo cáo</em></span>
    <span class="zh-go">Mở Zalo →</span>
  </a>
  <div class="contact-cards">
    <a class="cc" href="tel:<?= e($tel) ?>"><span class="fi"><?= icon('phone', 22) ?></span><small>Điện thoại</small><b><?= e(SITE_PHONE) ?></b></a>
    <a class="cc" href="mailto:<?= e(SITE_EMAIL) ?>"><span class="fi"><?= icon('mail', 22) ?></span><small>Email</small><b><?= e(SITE_EMAIL) ?></b></a>
    <div class="cc"><span class="fi"><?= icon('pin', 22) ?></span><small>Địa chỉ</small><b><?= e(SITE_ADDRESS) ?></b></div>
    <div class="cc"><span class="fi"><?= icon('clock', 22) ?></span><small>Giờ làm việc</small><b><?= e(SITE_HOURS) ?></b></div>
  </div>
  <div class="callout"><b>Thời gian phản hồi:</b> Zalo và điện thoại được trả lời trong giờ làm việc; tin nhắn gửi qua biểu mẫu và email được phản hồi qua email, thường trong vòng 1-2 ngày làm việc.</div>
</section>

<section class="isec" id="gui-tin"><h2><i>2</i>Gửi tin nhắn</h2>
  <p>Chọn đúng chủ đề để chúng tôi xử lý nhanh hơn. Với báo cáo vi phạm, hãy ghi kèm đường link hoặc mã tin.</p>
  <?php if ($err): ?><p class="err" role="alert"><?= e($err) ?></p><?php endif ?>
  <form method="post" class="cform"><?= csrf_field() ?>
    <div class="two"><label>Họ và tên<input name="name" required maxlength="100" value="<?= e($v['name']) ?>"></label>
      <label>Email nhận phản hồi<input name="email" type="email" required maxlength="150" value="<?= e($v['email']) ?>"></label></div>
    <label>Chủ đề<select name="topic"><?php foreach ($topics as $t): ?><option <?= $v['topic'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach ?></select></label>
    <label>Nội dung<textarea name="message" rows="5" required minlength="10" maxlength="2500" placeholder="Mô tả vấn đề hoặc góp ý của bạn (tối thiểu 10 ký tự)."><?= e($v['message']) ?></textarea></label>
    <button class="btn-primary">Gửi tin nhắn</button>
  </form></section>

<section class="isec" id="hoi-nhieu"><h2><i>3</i>Câu hỏi thường gặp</h2>
  <div class="faq">
    <details><summary>Tin tôi đăng bao giờ được hiển thị?</summary><p>Tin của thành viên được quản trị viên xem xét trước khi hiển thị. Bạn theo dõi trạng thái (Chờ duyệt, Đang hiển thị, Bị từ chối) trong trang <a href="tai-khoan.php">Tài khoản</a>.</p></details>
    <details><summary>Tin bị từ chối thì làm thế nào?</summary><p>Mở trang Tài khoản để xem lý do từ chối, chỉnh sửa tin cho phù hợp rồi gửi lại. Tin đã sửa sẽ được xem xét lại.</p></details>
    <details><summary>Làm sao báo cáo tin lừa đảo hoặc sai sự thật?</summary><p>Nhắn Zalo <?= e(SITE_PHONE) ?> hoặc gửi biểu mẫu phía trên, chọn chủ đề &ldquo;Báo cáo tin hoặc người dùng vi phạm&rdquo; và ghi mã tin hoặc đường link. Chúng tôi sẽ kiểm tra và xử lý theo <a href="dieu-khoan.php#kiem-duyet">Điều khoản dịch vụ</a>.</p></details>
    <details><summary>Website có thu phí hoặc giữ tiền giao dịch không?</summary><p>Website chỉ kết nối người mua và người bán. Việc thanh toán và giao hàng do hai bên tự thỏa thuận; website không thu hộ hay giữ tiền.</p></details>
    <details><summary>Tôi muốn xóa tài khoản và dữ liệu của mình?</summary><p>Gửi biểu mẫu với chủ đề &ldquo;Yêu cầu xóa hoặc sửa dữ liệu cá nhân&rdquo; hoặc nhắn Zalo. Xem thêm <a href="chinh-sach-bao-mat.php#quyen">Quyền của bạn</a>.</p></details>
  </div></section>
<?php info_end('lien-he');
