# Lịch sử kiểm duyệt (v22)

- Trang mới: **Quản trị → Lịch sử kiểm duyệt** (`admin/moderation.php`). Bảng `moderation_history` tự được tạo ở lần mở đầu tiên, không cần import SQL (`admin/schema.sql` cũng đã có sẵn cho cài mới).
- Mỗi lần **duyệt / từ chối / ẩn / đưa về chờ duyệt** một sản phẩm, bài viết, đánh giá hoặc câu trả lời đều được ghi lại: thời gian, mục, trạng thái cũ → mới, người duyệt, lý do.
- **Đổi quyết định bất cứ lúc nào:** ở trang lịch sử chọn quyết định mới, nhập lý do (nếu muốn), bấm "Đổi". Mỗi lần đổi ghi thêm một dòng nên không mất dấu quyết định trước.
- Mỗi dòng ở Sản phẩm, Bài viết, Duyệt đánh giá có nút biểu tượng nhật ký để xem riêng lịch sử của mục đó.
- Sản phẩm: nút **Từ chối** giờ hiện cả với tin đang hiển thị hoặc đã ẩn (trước đây chỉ có với tin chờ duyệt). Đổi "Trạng thái" trong form sửa tin/bài cũng được ghi vào lịch sử.
- Quyết định đã làm trước khi cài bản này không có trong lịch sử.

## Cập nhật v23
- Sản phẩm **bị từ chối** có trạng thái riêng (3 – "Bị từ chối", tách khỏi "Đã ẩn") và **rời khỏi danh sách Sản phẩm**. Chúng nằm ở đầu trang Lịch sử kiểm duyệt, mục "Bị từ chối, chờ xác nhận lại", kèm ảnh, người bán, lý do; từ đó có thể duyệt lại, ẩn hoặc đưa về chờ duyệt. Danh sách Sản phẩm hiện thông báo số tin đang chờ xác nhận lại.
- Lịch sử hiển thị ảnh sản phẩm / bài viết cạnh tiêu đề.
- Website công khai chỉ hiển thị tin có trạng thái 1 nên tin bị từ chối không bao giờ lộ ra ngoài. Tin đã bị "Từ chối" trước bản này (đang ở trạng thái Đã ẩn) giữ nguyên trạng thái cũ.
