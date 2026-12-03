<?php
require __DIR__ . '/info_layout.php';
info_start('chinh-sach-bao-mat', 'Chính sách bảo mật', 'Chúng tôi thu thập những dữ liệu nào, dùng vào việc gì và bảo vệ chúng ra sao.',
    ['pham-vi' => 'Phạm vi áp dụng', 'thu-thap' => 'Dữ liệu chúng tôi thu thập', 'muc-dich' => 'Mục đích sử dụng', 'cong-khai' => 'Thông tin hiển thị công khai',
     'chia-se' => 'Chia sẻ với bên thứ ba', 'bao-ve' => 'Lưu trữ và bảo vệ', 'cookie' => 'Cookie', 'quyen' => 'Quyền của bạn', 'thay-doi' => 'Thay đổi chính sách và liên hệ']); ?>

<div class="summary"><b>Tóm tắt nhanh</b>
  <ul><li>Chỉ thu thập dữ liệu cần thiết để vận hành tài khoản, tin đăng và hỗ trợ.</li>
      <li>Không bán dữ liệu của bạn cho bên thứ ba.</li>
      <li>Mật khẩu được mã hóa; bạn có thể sửa thông tin hoặc yêu cầu xóa dữ liệu bất cứ lúc nào.</li></ul></div>

<section class="isec" id="pham-vi"><h2><i>1</i>Phạm vi áp dụng</h2>
  <p>Chính sách này áp dụng cho mọi người truy cập và sử dụng <?= e(SITE_NAME) ?>, bao gồm khách xem tin, thành viên đã đăng ký và quản trị viên. Khi đăng ký hoặc tiếp tục sử dụng website, bạn đồng ý với nội dung dưới đây.</p></section>

<section class="isec" id="thu-thap"><h2><i>2</i>Dữ liệu chúng tôi thu thập</h2>
  <div class="tbl-wrap"><table class="dtable">
    <tr><th>Nhóm dữ liệu</th><th>Gồm những gì</th><th>Khi nào</th></tr>
    <tr><td>Tài khoản</td><td>Họ tên, email, số điện thoại, mật khẩu (lưu dạng đã mã hóa)</td><td>Khi đăng ký hoặc cập nhật hồ sơ</td></tr>
    <tr><td>Nội dung bạn đăng</td><td>Tin bán hàng, hình ảnh, giá, nơi bán, câu hỏi và câu trả lời</td><td>Khi đăng tin hoặc tham gia hỏi đáp</td></tr>
    <tr><td>Tin nhắn liên hệ</td><td>Họ tên, email và nội dung bạn gửi qua form liên hệ</td><td>Khi bạn gửi form</td></tr>
    <tr><td>Dữ liệu kỹ thuật</td><td>Cookie phiên đăng nhập; địa chỉ IP trong nhật ký thao tác của quản trị viên</td><td>Khi đăng nhập và sử dụng website</td></tr>
  </table></div></section>

<section class="isec" id="muc-dich"><h2><i>3</i>Mục đích sử dụng</h2>
  <ul class="ticks"><li>Tạo và quản lý tài khoản, xác thực đăng nhập.</li><li>Hiển thị tin đăng để người mua liên hệ người bán.</li><li>Kiểm duyệt nội dung, phát hiện và xử lý tin vi phạm hoặc dấu hiệu lừa đảo.</li><li>Phản hồi câu hỏi, góp ý và yêu cầu hỗ trợ của bạn.</li><li>Cải thiện chất lượng website và đảm bảo an toàn hệ thống.</li></ul></section>

<section class="isec" id="cong-khai"><h2><i>4</i>Thông tin hiển thị công khai</h2>
  <p>Để người mua liên hệ được, một số thông tin trong tin đăng sẽ hiển thị cho mọi người xem: tên người bán, số điện thoại bán hàng, nơi bán, giá và hình ảnh sản phẩm. Câu hỏi và câu trả lời trong mục Hỏi đáp cũng hiển thị công khai cùng tên của bạn.</p>
  <div class="callout warn"><b>Lưu ý:</b> hãy dùng số điện thoại bạn muốn công khai khi đăng tin. Email và mật khẩu của bạn không bao giờ hiển thị cho người khác.</div></section>

<section class="isec" id="chia-se"><h2><i>5</i>Chia sẻ với bên thứ ba</h2>
  <p>Chúng tôi không bán, trao đổi hay cho thuê dữ liệu cá nhân của bạn. Dữ liệu chỉ được cung cấp cho cơ quan nhà nước có thẩm quyền khi có yêu cầu hợp pháp bằng văn bản, hoặc khi cần thiết để bảo vệ quyền lợi chính đáng của người dùng và của website.</p></section>

<section class="isec" id="bao-ve"><h2><i>6</i>Lưu trữ và bảo vệ</h2>
  <ul class="ticks"><li>Mật khẩu được băm một chiều, kể cả quản trị viên cũng không đọc được mật khẩu của bạn.</li><li>Các biểu mẫu có mã chống giả mạo yêu cầu (CSRF); phiên đăng nhập được làm mới sau khi đăng nhập.</li><li>Đăng nhập sai nhiều lần sẽ bị tạm khóa trong thời gian ngắn để chống dò mật khẩu.</li><li>Chỉ quản trị viên được phân quyền mới truy cập khu vực quản trị; thao tác quản trị được ghi nhật ký.</li></ul>
  <p class="note">Không có hệ thống nào an toàn tuyệt đối. Bạn nên đặt mật khẩu mạnh, không dùng chung với tài khoản khác và đăng xuất khi dùng máy tính chung.</p></section>

<section class="isec" id="cookie"><h2><i>7</i>Cookie</h2>
  <p>Website chỉ dùng cookie cần thiết để ghi nhớ phiên đăng nhập và bảo mật biểu mẫu. Chúng tôi không dùng cookie quảng cáo hay theo dõi hành vi để bán cho bên khác. Bạn có thể xóa cookie trong trình duyệt, nhưng khi đó sẽ phải đăng nhập lại.</p></section>

<section class="isec" id="quyen"><h2><i>8</i>Quyền của bạn</h2>
  <ul class="ticks"><li><b>Xem và sửa:</b> cập nhật họ tên, số điện thoại, mật khẩu trong trang <a href="tai-khoan.php">Tài khoản</a>.</li><li><b>Xóa tin:</b> tự xóa hoặc chỉnh sửa tin đăng của mình bất cứ lúc nào.</li><li><b>Yêu cầu xóa tài khoản và dữ liệu:</b> gửi yêu cầu qua trang <a href="lien-he.php">Liên hệ</a>, chọn chủ đề &ldquo;Yêu cầu xóa hoặc sửa dữ liệu cá nhân&rdquo;.</li><li><b>Khiếu nại:</b> nếu cho rằng dữ liệu bị sử dụng sai mục đích, hãy liên hệ để chúng tôi xem xét.</li></ul></section>

<section class="isec" id="thay-doi"><h2><i>9</i>Thay đổi chính sách và liên hệ</h2>
  <p>Chính sách có thể được cập nhật khi website thay đổi tính năng hoặc quy định pháp luật thay đổi. Ngày cập nhật gần nhất luôn được ghi ở đầu trang. Mọi thắc mắc xin gửi về <a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a>, nhắn Zalo hoặc gọi <a href="https://zalo.me/<?= e(SITE_ZALO) ?>" target="_blank" rel="noopener"><?= e(SITE_PHONE) ?></a>.</p>
  <div class="callout"><b>Đơn vị vận hành:</b> <?= e(SITE_NAME) ?> · <?= e(SITE_ADDRESS) ?> · Zalo/ĐT: <?= e(SITE_PHONE) ?>.</div></section>
<?php info_end('chinh-sach-bao-mat');
