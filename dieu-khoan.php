<?php
require __DIR__ . '/info_layout.php';
info_start('dieu-khoan', 'Điều khoản dịch vụ', 'Quy định khi đăng ký, đăng tin, mua bán và tham gia cộng đồng trên website.',
    ['chap-nhan' => 'Chấp nhận điều khoản', 'tai-khoan' => 'Tài khoản thành viên', 'dang-tin' => 'Quy định khi đăng tin', 'cam' => 'Nội dung bị cấm', 'kiem-duyet' => 'Kiểm duyệt và xử lý vi phạm',
     'giao-dich' => 'Giao dịch mua bán', 'noi-dung' => 'Nội dung do người dùng đăng', 'cong-dong' => 'Hỏi đáp và ứng xử', 'trach-nhiem' => 'Giới hạn trách nhiệm', 'hieu-luc' => 'Hiệu lực và thay đổi']); ?>

<div class="summary"><b>Tóm tắt nhanh</b>
  <ul><li>Đăng thông tin trung thực: đúng sản phẩm, đúng giá, đúng nơi bán.</li>
      <li>Tin được kiểm duyệt trước khi hiển thị; tin vi phạm sẽ bị từ chối, ẩn hoặc xóa.</li>
      <li>Website chỉ kết nối người mua và người bán, không thu hộ tiền và không bảo đảm giao dịch.</li></ul></div>

<section class="isec" id="chap-nhan"><h2><i>1</i>Chấp nhận điều khoản</h2>
  <p>Khi truy cập, đăng ký hoặc sử dụng <?= e(SITE_NAME) ?>, bạn xác nhận đã đọc, hiểu và đồng ý với các điều khoản này cùng <a href="chinh-sach-bao-mat.php">Chính sách bảo mật</a>. Nếu không đồng ý, vui lòng ngừng sử dụng website.</p></section>

<section class="isec" id="tai-khoan"><h2><i>2</i>Tài khoản thành viên</h2>
  <ul class="ticks"><li>Bạn cần có năng lực hành vi dân sự phù hợp để đăng ký và giao dịch.</li><li>Thông tin đăng ký (họ tên, email, số điện thoại) phải đúng và còn sử dụng được.</li><li>Bạn tự chịu trách nhiệm giữ bí mật mật khẩu và mọi hoạt động diễn ra trong tài khoản.</li><li>Mỗi người nên dùng một tài khoản; không mạo danh, không chia sẻ tài khoản để lách quy định.</li></ul></section>

<section class="isec" id="dang-tin"><h2><i>3</i>Quy định khi đăng tin</h2>
  <div class="dodont">
    <div class="do"><b>Nên</b><ul><li>Mô tả đúng loại sản phẩm, quy cách, số lượng và nơi bán.</li><li>Dùng ảnh thật của sản phẩm bạn đang bán.</li><li>Ghi giá và đơn vị tính rõ ràng (kg, quả, hũ...).</li><li>Cập nhật hoặc xóa tin khi đã hết hàng.</li></ul></div>
    <div class="dont"><b>Không nên</b><ul><li>Ghi sai xuất xứ, mạo danh chỉ dẫn địa lý hoặc thương hiệu của người khác.</li><li>Dùng ảnh lấy từ nguồn khác khi không có quyền sử dụng.</li><li>Đăng trùng nhiều tin cho cùng một sản phẩm.</li><li>Để giá hoặc thông tin liên hệ gây hiểu nhầm.</li></ul></div>
  </div></section>

<section class="isec" id="cam"><h2><i>4</i>Nội dung bị cấm</h2>
  <ul class="ticks"><li>Hàng hóa pháp luật cấm kinh doanh, hàng giả, hàng kém chất lượng, hàng không rõ nguồn gốc.</li><li>Nội dung lừa đảo, thu tiền đặt cọc rồi không giao hàng, hoặc yêu cầu chuyển khoản bất thường.</li><li>Nội dung xúc phạm, kỳ thị, kích động, vi phạm đạo đức hoặc quyền riêng tư của người khác.</li><li>Quảng cáo rác, đường link độc hại, thông tin sai lệch nhằm trục lợi.</li><li>Hành vi gây ảnh hưởng đến hoạt động của website hoặc truy cập trái phép.</li></ul></section>

<section class="isec" id="kiem-duyet"><h2><i>5</i>Kiểm duyệt và xử lý vi phạm</h2>
  <ol class="flow"><li><b>Gửi tin</b><span>Tin của thành viên vào trạng thái &ldquo;Chờ duyệt&rdquo;.</span></li><li><b>Xem xét</b><span>Quản trị viên kiểm tra nội dung theo điều khoản.</span></li><li><b>Kết quả</b><span>Hiển thị, hoặc từ chối kèm lý do để bạn chỉnh sửa và gửi lại.</span></li></ol>
  <p>Tin vi phạm có thể bị ẩn hoặc xóa mà không cần báo trước. Tài khoản vi phạm nghiêm trọng hoặc nhiều lần có thể bị khóa. Nếu cho rằng quyết định chưa phù hợp, bạn có thể khiếu nại qua trang <a href="lien-he.php">Liên hệ</a>.</p></section>

<section class="isec" id="giao-dich"><h2><i>6</i>Giao dịch mua bán</h2>
  <p><?= e(SITE_NAME) ?> là nơi đăng tin và kết nối, <b>không phải là bên bán hàng</b>, không thu hộ hay giữ tiền và không bảo đảm chất lượng từng giao dịch. Việc thỏa thuận giá, số lượng, thanh toán và giao nhận do người mua và người bán tự thực hiện.</p>
  <div class="callout"><b>Khuyến nghị cho người mua:</b> hỏi kỹ về sản phẩm, kiểm tra hàng khi nhận, hạn chế chuyển khoản trước cho người bán chưa quen biết. Gặp dấu hiệu lừa đảo, hãy báo ngay cho chúng tôi.</div></section>

<section class="isec" id="noi-dung"><h2><i>7</i>Nội dung do người dùng đăng</h2>
  <p>Bạn giữ quyền với nội dung mình đăng và chịu trách nhiệm về tính hợp pháp của nội dung đó. Bằng việc đăng, bạn cho phép website hiển thị nội dung này trên các trang của mình nhằm phục vụ việc rao bán, tìm kiếm và giới thiệu sản phẩm.</p></section>

<section class="isec" id="cong-dong"><h2><i>8</i>Hỏi đáp và ứng xử</h2>
  <p>Hãy đặt câu hỏi rõ ràng và trả lời dựa trên hiểu biết, kinh nghiệm thực tế. Không dùng mục Hỏi đáp để quảng cáo rác hoặc công kích cá nhân. Quản trị viên có thể ẩn hoặc xóa nội dung không phù hợp.</p></section>

<section class="isec" id="trach-nhiem"><h2><i>9</i>Giới hạn trách nhiệm</h2>
  <p>Chúng tôi nỗ lực duy trì website hoạt động ổn định nhưng không bảo đảm không bao giờ gián đoạn hay không có lỗi. Thông tin giá thị trường trên website mang tính tham khảo. Chúng tôi không chịu trách nhiệm đối với thiệt hại phát sinh từ giao dịch giữa người dùng, trừ trường hợp pháp luật có quy định khác.</p></section>

<section class="isec" id="hieu-luc"><h2><i>10</i>Hiệu lực và thay đổi</h2>
  <p>Điều khoản có hiệu lực từ khi được đăng tải. Chúng tôi có thể cập nhật khi cần và sẽ ghi ngày cập nhật ở đầu trang; việc bạn tiếp tục sử dụng website sau khi cập nhật được xem là chấp nhận nội dung mới. Điều khoản được điều chỉnh theo pháp luật Việt Nam. Mọi thắc mắc xin liên hệ <a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a>, nhắn Zalo hoặc gọi <a href="https://zalo.me/<?= e(SITE_ZALO) ?>" target="_blank" rel="noopener"><?= e(SITE_PHONE) ?></a>.</p>
  <div class="callout"><b>Đơn vị vận hành:</b> <?= e(SITE_NAME) ?> · <?= e(SITE_ADDRESS) ?> · Zalo/ĐT: <?= e(SITE_PHONE) ?>.</div></section>
<?php info_end('dieu-khoan');
