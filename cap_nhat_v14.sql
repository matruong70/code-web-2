-- CẬP NHẬT v14 (chạy được nhiều lần, không tạo trùng):
--  1) Bỏ cách chia "loại 1 / loại 2": mỗi nông sản chỉ còn 1 sản phẩm.
--  2) Tạo bảng bài viết/báo cáo + thêm 9 bài viết mẫu (báo cáo sản phẩm, thị trường, kỹ thuật...).
-- TRƯỚC KHI CHẠY: nếu chưa chạy cap_nhat_san_pham.sql (nạp thêm sản phẩm + ảnh sp-*.jpg) thì chạy file đó trước.
-- LƯU Ý: các mức giá trong bài là DỮ LIỆU MẪU lấy theo tin đăng mẫu, hãy sửa cho đúng thực tế.
USE nongsan;

-- 1) Bỏ phân loại sản phẩm (loại 1, loại 2...) --------------------------------------------
-- Đảm bảo có đúng 1 sản phẩm "Cam sành Hàm Yên"
INSERT INTO posts (category_id,title,description,price,unit,province,seller_name,phone,image)
SELECT c.id,'Cam sành Hàm Yên','Cam sành Hàm Yên hái tại vườn, vỏ sần mỏng, múi mọng nước, vị ngọt thanh xen chút chua nhẹ.',30000,'kg','Tuyên Quang','Chú Ba','0912000201','uploads/sp-cam-sanh-1.jpg'
FROM categories c WHERE c.slug='trai-cay'
AND NOT EXISTS (SELECT 1 FROM posts p WHERE p.title='Cam sành Hàm Yên');
-- Xóa các tin tách theo loại: "... loại 1", "... loại 2", "... loại 1 (xxx)"
DELETE FROM posts WHERE title LIKE '% loại _' OR title LIKE '% loại _ %';

-- 2) Bài viết / báo cáo sản phẩm -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS articles (
  id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  topic VARCHAR(30) NOT NULL,
  title VARCHAR(200) NOT NULL,
  excerpt VARCHAR(400) NOT NULL DEFAULT '',
  body MEDIUMTEXT NOT NULL,
  image VARCHAR(255) NULL,
  post_id INT UNSIGNED NULL,
  author VARCHAR(100) NOT NULL DEFAULT 'Ban biên tập Nông Sản Tuyên Quang',
  status TINYINT NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_status_id (status, id),
  KEY idx_topic (topic, status, id)
) ENGINE=InnoDB;

INSERT INTO articles (topic,title,excerpt,body,image,post_id,author,created_at)
SELECT 'bao-cao','Báo cáo sản phẩm: Cam sành Hàm Yên','Cam sành là đặc sản nổi tiếng của vùng Hàm Yên, Tuyên Quang với vỏ sần mỏng, múi mọng nước. Bài viết tổng hợp đặc điểm, giá tham khảo, cách chọn mua và bảo quản.','## Tổng quan
Cam sành Hàm Yên là một trong những đặc sản trái cây tiêu biểu của Tuyên Quang. Quả có vỏ sần, mỏng, màu xanh hoặc vàng xanh khi chín; múi mọng nước, vị ngọt thanh xen chút chua nhẹ nên rất dễ ăn.
## Mùa vụ
Cam thường cho thu hoạch rộ vào khoảng cuối năm, trước Tết Nguyên đán, nên đây cũng là thời điểm nhu cầu mua làm quà tăng cao.
## Đặc điểm nhận biết
- Vỏ sần, mỏng, quả cầm chắc tay và nặng tay.
- Cắt đôi thấy múi đều, nhiều nước, ít hạt hoặc hạt nhỏ.
- Cuống còn tươi, không héo, không có vết thâm.
## Giá tham khảo
Theo tin đăng trên trang, cam sành hiện ở mức khoảng 30.000đ/kg. Giá thay đổi theo mùa vụ, kích cỡ quả và số lượng mua; loại quả to, đẹp để biếu quà thường cao hơn.
## Cách chọn mua
- Chọn quả vừa tay, vỏ căng, không mềm nhũn hoặc có đốm nấm.
- Hỏi người bán về ngày hái; cam hái gần ngày giao thường tươi và mọng nước hơn.
- Mua số lượng lớn nên xin xem ảnh thật của lô hàng.
## Bảo quản và sử dụng
Để nơi thoáng mát, tránh nắng, không chồng quá nhiều lớp; muốn giữ lâu hơn có thể để ngăn mát tủ lạnh. Cam dùng ăn trực tiếp, vắt lấy nước hoặc làm quà biếu.',NULL,(SELECT id FROM posts WHERE title='Cam sành Hàm Yên' ORDER BY id LIMIT 1),'Ban biên tập Nông Sản Tuyên Quang',NOW() - INTERVAL 1 DAY
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM articles WHERE title='Báo cáo sản phẩm: Cam sành Hàm Yên');

INSERT INTO articles (topic,title,excerpt,body,image,post_id,author,created_at)
SELECT 'bao-cao','Báo cáo sản phẩm: Thịt gác bếp Tuyên Quang','Thịt gác bếp là món ăn truyền thống của đồng bào vùng núi phía Bắc: thớ thịt đỏ sẫm, thơm mùi khói bếp củi. Cùng tìm hiểu các dạng sản phẩm, cách chọn mua và chế biến.','## Tổng quan
Thịt gác bếp được làm bằng cách ướp gia vị rồi treo trên gác bếp để hong khô và ngấm khói. Đây là cách bảo quản thịt quen thuộc của bà con vùng núi, nay trở thành món đặc sản được nhiều người tìm mua.
## Các dạng sản phẩm
- Thịt hun khói nguyên miếng, đóng túi hút chân không.
- Thịt khô xé sợi tẩm gia vị, ăn kèm cơm hoặc dùng làm món nhắm.
## Giá tham khảo
Theo tin đăng trên trang, thịt gác bếp có giá khoảng 320.000đ/kg. Giá có thể khác nhau tùy loại thịt, cách chế biến và quy cách đóng gói.
## Cách chọn mua
- Thịt có màu đỏ sẫm tự nhiên, thơm mùi khói, không có mùi chua hoặc ôi.
- Bao bì hút chân không kín, không phồng, không rỉ nước.
- Ưu tiên người bán có nguồn gốc rõ ràng, cho xem ảnh hoặc video thực tế.
## Chế biến và bảo quản
Thịt cần được chế biến chín kỹ trước khi ăn: hấp, nướng, xào măng hoặc xào rau củ. Bảo quản nơi khô ráo, thoáng mát; sau khi mở bao bì nên để ngăn mát và dùng sớm.',NULL,(SELECT id FROM posts WHERE title='Thịt gác bếp Tuyên Quang' ORDER BY id LIMIT 1),'Ban biên tập Nông Sản Tuyên Quang',NOW() - INTERVAL 2 DAY
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM articles WHERE title='Báo cáo sản phẩm: Thịt gác bếp Tuyên Quang');

INSERT INTO articles (topic,title,excerpt,body,image,post_id,author,created_at)
SELECT 'bao-cao','Báo cáo sản phẩm: Măng ngâm ớt và măng khô Na Hang','Măng là nguyên liệu quen thuộc của vùng núi Tuyên Quang. Bài viết giới thiệu hai dạng được tìm mua nhiều là măng ngâm ớt chua cay và măng khô phơi tự nhiên.','## Tổng quan
Măng vùng núi được chế biến theo nhiều cách để dùng quanh năm. Hai dạng phổ biến trên trang là măng ngâm ớt, ăn ngay, và măng khô, cần sơ chế trước khi nấu.
## Măng ngâm ớt
Măng tươi thái sợi, ngâm ớt cho vị chua cay giòn ngon. Dùng ăn kèm cơm, bún, phở, làm gỏi hoặc xào thịt. Theo tin đăng, măng ngâm ớt có giá khoảng 60.000đ/hũ, có hũ lớn cho gia đình và quán ăn, hũ nhỏ làm quà.
## Măng khô Na Hang
Măng phơi khô tự nhiên, màu vàng nâu, thơm mùi măng rừng. Giá tham khảo khoảng 180.000đ/kg.
## Cách chọn mua
- Măng ngâm: sợi trắng ngà, giòn, nước ngâm trong, không có mùi hôi lạ.
- Măng khô: màu vàng nâu tự nhiên, khô giòn, không ẩm mốc.
## Sơ chế và bảo quản
Măng khô ngâm nước 1-2 giờ (măng dày ngâm qua đêm), luộc thay nước 1-2 lần rồi mới nấu canh xương, kho thịt hoặc nấu bún măng. Măng ngâm sau khi mở nên để ngăn mát và giữ măng ngập trong nước ngâm.',NULL,(SELECT id FROM posts WHERE title='Măng ngâm ớt' ORDER BY id LIMIT 1),'Ban biên tập Nông Sản Tuyên Quang',NOW() - INTERVAL 3 DAY
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM articles WHERE title='Báo cáo sản phẩm: Măng ngâm ớt và măng khô Na Hang');

INSERT INTO articles (topic,title,excerpt,body,image,post_id,author,created_at)
SELECT 'bao-cao','Báo cáo sản phẩm: Nấm hương khô','Nấm hương sấy khô với mũ dày, thơm đậm, dùng nấu canh, hầm, xào hay làm nhân bánh. Tổng hợp cách chọn nấm ngon, sơ chế và bảo quản.','## Tổng quan
Nấm hương khô là nguyên liệu quen thuộc trong bếp Việt: nấu canh, hầm gà, xào, nấu cháo hoặc làm nhân bánh. Nấm sấy khô giúp để được lâu và mùi thơm đậm hơn nấm tươi.
## Giá tham khảo
Theo tin đăng trên trang, nấm hương khô có giá khoảng 380.000đ/kg. Giá phụ thuộc kích cỡ mũ nấm và mức độ tuyển chọn.
## Cách chọn mua
- Mũ nấm dày, tròn đều, ít vụn vỡ.
- Màu nâu tự nhiên, thơm đặc trưng, không có mùi hắc hoặc ẩm mốc.
- Nấm khô giòn, cầm nhẹ; nấm còn mềm ẩm dễ bị mốc khi để lâu.
## Sơ chế
Ngâm nấm trong nước ấm 20-30 phút cho nở. Nước ngâm có thể lọc bỏ cặn rồi dùng nấu canh hoặc hầm xương để tăng vị ngọt.
## Bảo quản
Cho vào túi kín hoặc hũ khô, để nơi khô ráo, tránh ẩm và ánh nắng trực tiếp.',NULL,(SELECT id FROM posts WHERE title='Nấm hương khô' ORDER BY id LIMIT 1),'Ban biên tập Nông Sản Tuyên Quang',NOW() - INTERVAL 4 DAY
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM articles WHERE title='Báo cáo sản phẩm: Nấm hương khô');

INSERT INTO articles (topic,title,excerpt,body,image,post_id,author,created_at)
SELECT 'bao-cao','Báo cáo sản phẩm: Lạc nhân (đậu phộng) phơi khô','Lạc nhân vụ mới, hạt chắc, vỏ lụa đỏ, đã phơi khô là mặt hàng bán đều quanh năm. Bài viết nêu giá tham khảo, cách chọn hạt ngon và bảo quản tránh ẩm mốc.','## Tổng quan
Lạc nhân dùng rang, luộc, nấu chè, làm bánh kẹo, ép dầu hoặc giã muối lạc. Trên trang có cả lạc nhân đã bóc vỏ cứng và lạc vỏ lụa đóng túi tiện lợi cho khách mua lẻ lẫn mua sỉ.
## Giá tham khảo
Theo tin đăng, lạc nhân có giá khoảng 65.000đ/kg. Giá thay đổi theo vụ mùa và số lượng.
## Cách chọn mua
- Hạt chắc, đều, vỏ lụa đỏ còn nguyên, ít hạt lép hoặc vỡ.
- Không có mùi ẩm mốc, không có hạt đen hoặc nấm mốc.
- Hạt khô, cầm lên nghe tiếng lạo xạo.
## Bảo quản
Để nơi khô ráo, đậy kín hoặc đóng túi hút chân không, tránh ẩm. Lạc đã ẩm mốc không nên sử dụng.',NULL,(SELECT id FROM posts WHERE title='Lạc nhân (đậu phộng) phơi khô' ORDER BY id LIMIT 1),'Ban biên tập Nông Sản Tuyên Quang',NOW() - INTERVAL 5 DAY
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM articles WHERE title='Báo cáo sản phẩm: Lạc nhân (đậu phộng) phơi khô');

INSERT INTO articles (topic,title,excerpt,body,image,post_id,author,created_at)
SELECT 'thi-truong','Bảng giá nông sản: những mặt hàng được quan tâm cuối năm','Tổng hợp mức giá của một số mặt hàng đang hiển thị trên bảng giá của trang như hồ tiêu, cà phê, cam sành, chè búp tươi, gạo nếp nương và gợi ý cách theo dõi giá.','## Các mặt hàng trên bảng giá
Theo bảng giá hiển thị trên trang, một số mức giá tham khảo hiện nay gồm:
- Hồ tiêu: khoảng 128.000đ/kg.
- Cà phê Đắk Lắk: khoảng 71.000đ/kg; cà phê Đắk Nông khoảng 71.300đ/kg.
- Cam sành Hàm Yên: khoảng 30.000đ/kg.
- Chè búp tươi: khoảng 12.000đ/kg.
- Gạo nếp nương: khoảng 38.000đ/kg.
## Vì sao giá thay đổi
Giá nông sản phụ thuộc vào mùa vụ, thời tiết, chi phí vận chuyển và nhu cầu từng thời điểm. Cuối năm, nhu cầu mua làm quà và chuẩn bị Tết thường kéo theo biến động ở nhóm trái cây và đặc sản.
## Cách theo dõi giá hiệu quả
- So sánh nhiều tin đăng cùng loại, cùng quy cách trước khi quyết định.
- Hỏi rõ giá đã gồm phí vận chuyển và đóng gói hay chưa.
- Với số lượng lớn, thỏa thuận giá và thời gian giao hàng bằng tin nhắn hoặc điện thoại để có bằng chứng trao đổi.
Lưu ý: các mức giá trên chỉ mang tính tham khảo, vui lòng xác nhận lại với người bán tại thời điểm mua.','uploads/sp-cam-sanh-1.jpg',NULL,'Ban biên tập Nông Sản Tuyên Quang',NOW() - INTERVAL 6 DAY
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM articles WHERE title='Bảng giá nông sản: những mặt hàng được quan tâm cuối năm');

INSERT INTO articles (topic,title,excerpt,body,image,post_id,author,created_at)
SELECT 'ky-thuat','Cách bảo quản nông sản khô: măng, nấm, lạc tránh ẩm mốc','Nông sản khô để được lâu nhưng rất sợ ẩm. Một vài nguyên tắc đơn giản giúp măng khô, nấm hương và lạc giữ được hương vị và an toàn khi sử dụng.','## Nguyên tắc chung
Kẻ thù lớn nhất của nông sản khô là độ ẩm. Hãy giữ sản phẩm thật khô, kín và để ở nơi thoáng mát, tránh ánh nắng trực tiếp.
## Măng khô
- Đựng trong túi kín, đặt nơi khô ráo.
- Trước khi nấu, ngâm nước 1-2 giờ rồi luộc thay nước để măng mềm và bớt mùi hăng.
## Nấm hương khô
- Cho vào túi kín hoặc hũ thủy tinh khô, có thể kèm gói hút ẩm dùng cho thực phẩm.
- Chỉ ngâm đủ lượng cần dùng, phần còn lại cất lại ngay.
## Lạc nhân
- Để nơi khô ráo, đậy kín; lượng lớn nên chia thành các túi nhỏ.
- Nếu thấy hạt có mùi ẩm mốc hoặc đốm đen thì không sử dụng.
## Khi nào nên bỏ đi
Sản phẩm có mùi lạ, đổi màu bất thường hoặc có mốc thì không nên dùng. An toàn thực phẩm luôn đặt lên trên tiếc rẻ.','uploads/sp-mang-kho-1.jpg',NULL,'Ban biên tập Nông Sản Tuyên Quang',NOW() - INTERVAL 7 DAY
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM articles WHERE title='Cách bảo quản nông sản khô: măng, nấm, lạc tránh ẩm mốc');

INSERT INTO articles (topic,title,excerpt,body,image,post_id,author,created_at)
SELECT 'kinh-nghiem','Kinh nghiệm chụp ảnh và viết tin bán nông sản hiệu quả','Một tin đăng có ảnh rõ, tiêu đề cụ thể và mô tả đầy đủ sẽ được nhiều người liên hệ hơn. Gợi ý nhanh dành cho bà con khi đăng tin bán nông sản.','## Chụp ảnh
- Chụp bằng ánh sáng tự nhiên, nền sạch, không bị ngược sáng.
- Chụp nhiều góc: toàn cảnh lô hàng, cận cảnh sản phẩm, sản phẩm cắt lát hoặc đã đóng gói.
- Có thể đặt thêm vật quen thuộc (bàn tay, rổ, cân) để người mua hình dung kích cỡ.
Trang cho phép mỗi sản phẩm có nhiều ảnh, hãy tận dụng để người xem thấy rõ sản phẩm thật.
## Viết tiêu đề
Nêu tên sản phẩm kèm đặc điểm quan trọng, ví dụ: Cam sành Hàm Yên hái tại vườn, hoặc Măng khô Na Hang phơi tự nhiên.
## Viết mô tả
- Nêu xuất xứ, cách thu hoạch hoặc chế biến, quy cách đóng gói.
- Ghi rõ giá, đơn vị tính, số lượng hiện có và cách giao hàng.
- Thêm hướng dẫn bảo quản, cách dùng ngắn gọn.
## Chăm sóc người mua
Trả lời điện thoại và tin nhắn sớm, báo giá rõ ràng và hẹn thời gian giao hàng cụ thể. Người mua yên tâm sẽ quay lại và giới thiệu thêm khách mới.','uploads/sp-gung-1.jpg',NULL,'Ban biên tập Nông Sản Tuyên Quang',NOW() - INTERVAL 8 DAY
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM articles WHERE title='Kinh nghiệm chụp ảnh và viết tin bán nông sản hiệu quả');

INSERT INTO articles (topic,title,excerpt,body,image,post_id,author,created_at)
SELECT 'van-hoa','Hương vị Tuyên Quang: từ cam sành Hàm Yên đến chè Shan tuyết Na Hang','Núi rừng, sông suối và nếp sống của nhiều dân tộc làm nên những đặc sản riêng của Tuyên Quang. Điểm qua vài hương vị quen thuộc mà bà con đang rao bán trên trang.','## Vùng đất nhiều đặc sản
Tuyên Quang có địa hình đồi núi, khí hậu thuận lợi cho nhiều loại cây trồng và cách chế biến truyền thống của đồng bào các dân tộc. Mỗi sản phẩm mang theo câu chuyện của vùng đất đã sinh ra nó.
## Cam sành Hàm Yên
Quả cam vỏ sần, múi mọng nước, là món quà quen thuộc mỗi dịp cuối năm.
## Chè Shan tuyết Na Hang
Vùng núi cao Na Hang nổi tiếng với chè Shan tuyết, búp chè phủ lớp lông trắng mịn. Chè được hái, sao và sấy theo nhiều cách khác nhau tùy người làm.
## Món ăn gác bếp và đồ khô
Thịt gác bếp, lạp xưởng, măng khô, nấm hương là những món vừa để dành được lâu, vừa đậm hương vị núi rừng, thường có mặt trong mâm cơm ngày Tết.
## Gạo nếp nương
Hạt nếp trồng trên nương cao thơm dẻo, dùng đồ xôi, gói bánh chưng, bánh giầy hay nấu chè.
## Đến với người bán
Mỗi tin trên trang đều để lại số điện thoại của người bán. Bà con và quý khách có thể gọi hỏi thêm về nguồn gốc, cách làm và quy cách đóng gói trước khi mua.','uploads/sp-cam-sanh-3.jpg',NULL,'Ban biên tập Nông Sản Tuyên Quang',NOW() - INTERVAL 9 DAY
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM articles WHERE title='Hương vị Tuyên Quang: từ cam sành Hàm Yên đến chè Shan tuyết Na Hang');
