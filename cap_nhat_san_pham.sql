-- CẬP NHẬT SẢN PHẨM (chạy 1 lần hoặc nhiều lần đều được, không tạo trùng)
-- Việc làm: bỏ danh mục "Giống cây trồng"; xóa "Gạo tẻ"; gộp Cam sành loại 1 + loại 2 thành 1 sản phẩm;
-- gán mỗi sản phẩm 3 ảnh (1 ảnh đại diện + 2 ảnh hiện ở trang chi tiết) và viết mô tả chi tiết.
-- Bước trước khi chạy: chép thư mục `uploads/` mới (có các file sp-*.jpg) vào C:\xampp\htdocs\nongsan\
-- LƯU Ý: giá, tên người bán, số điện thoại là DỮ LIỆU MẪU, hãy sửa lại cho đúng thực tế.
USE nongsan;

-- 1) Bảng bộ ảnh (nếu chưa có) và danh mục Đặc sản
CREATE TABLE IF NOT EXISTS post_images (
  id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  post_id INT UNSIGNED NOT NULL,
  image VARCHAR(255) NOT NULL,
  sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
  KEY idx_post (post_id, sort_order),
  FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
) ENGINE=InnoDB;
INSERT INTO categories (slug,name,is_active)
SELECT 'dac-san','Đặc sản & Thực phẩm khô',1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug='dac-san');
UPDATE categories SET is_active=1 WHERE slug IN ('rau-cu-qua','trai-cay','lua-gao','dac-san');

-- 2) Bỏ danh mục "Giống cây trồng" cùng các tin trong đó
DELETE FROM posts WHERE category_id IN (SELECT id FROM categories WHERE slug='giong-cay');
DELETE FROM categories WHERE slug='giong-cay';

-- 3) Xóa sản phẩm Gạo tẻ
DELETE FROM posts WHERE title LIKE 'Gạo tẻ%';

-- 4) Gộp Cam sành loại 1 / loại 2 thành 1 sản phẩm (không chia loại)
UPDATE posts SET title='Cam sành Hàm Yên' WHERE title='Cam sành Hàm Yên loại 1';
DELETE FROM posts WHERE title='Cam sành Hàm Yên loại 2';

-- 5) Bảng tạm chứa sản phẩm: danh mục, tiêu đề, giá, đơn vị, người bán, SĐT, ảnh đại diện, ảnh 2, ảnh 3, mô tả
DROP TABLE IF EXISTS tmp_sp;
CREATE TABLE tmp_sp (
  slug VARCHAR(50), title VARCHAR(200), price INT, unit VARCHAR(20), seller VARCHAR(100), phone VARCHAR(15),
  cover VARCHAR(255), img2 VARCHAR(255), img3 VARCHAR(255), descr TEXT
) ENGINE=InnoDB;
INSERT INTO tmp_sp VALUES
('rau-cu-qua','Dong riềng củ tươi Chiêm Hóa',9000,'kg','Anh Dũng','0912000101','uploads/sp-dong-rieng-1.jpg','uploads/sp-dong-rieng-2.jpg','uploads/sp-dong-rieng-3.jpg','Dong riềng củ tươi đào tại ruộng ở Chiêm Hóa, củ to, chắc, nhiều tinh bột.\n- Đào theo đơn đặt để giữ củ tươi.\n- Dùng làm nguyên liệu nấu miến dong, nấu chè, hầm xương hoặc luộc ăn.\n- Bán lẻ theo cân, nhận bán sỉ cho cơ sở chế biến.\nBảo quản nơi khô ráo, thoáng mát; củ đã gọt vỏ nên ngâm nước và dùng trong ngày.'),
('rau-cu-qua','Gừng tươi củ già',35000,'kg','Chú Tâm','0912000103','uploads/sp-gung-1.jpg','uploads/sp-gung-2.jpg','uploads/sp-gung-3.jpg','Gừng trồng đồi, củ già chắc, vỏ mỏng, vị thơm cay đậm đà.\n- Dùng làm gia vị, ướp thịt cá, nấu nước gừng, ngâm mật ong hoặc làm mứt.\n- Củ được rửa sạch đất, chọn lọc và đóng bao theo cân.\n- Nhận bán sỉ số lượng lớn cho quán ăn, cơ sở chế biến.\nBảo quản nơi khô ráo, tránh ẩm; gừng đã gọt nên để ngăn mát tủ lạnh.'),
('rau-cu-qua','Su su ngọn và quả',12000,'kg','Cô Mai','0912000104','uploads/sp-su-su-1.jpg','uploads/sp-su-su-2.jpg','uploads/sp-su-su-3.jpg','Su su trồng vùng đồi núi Tuyên Quang, quả xanh, giòn, vị ngọt mát; có bán cả ngọn su su non.\n- Quả dùng luộc, xào, nấu canh xương; ngọn non xào tỏi hoặc luộc chấm.\n- Hái theo đơn, đóng túi hoặc thùng theo yêu cầu.\n- Bán lẻ và bán sỉ.\nBảo quản nơi thoáng mát; ngọn su su nên dùng trong 1-2 ngày.'),
('rau-cu-qua','Rau cải xanh vườn nhà',15000,'kg','Chị Lan','0912000105','uploads/sp-rau-cai-1.jpg','uploads/sp-rau-cai-2.jpg','uploads/sp-rau-cai-3.jpg','Rau cải xanh vườn nhà, lá non, xanh tươi, cắt theo đơn đặt.\n- Phù hợp nấu canh cải thịt băm, luộc, xào tỏi hoặc muối dưa.\n- Rau cắt buổi sáng, bó gọn gàng.\n- Bán theo cân, nhận số lượng lớn cho bếp ăn.\nBảo quản bọc giấy ẩm, để ngăn mát và dùng trong 2-3 ngày.'),
('trai-cay','Cam sành Hàm Yên',30000,'kg','Chú Ba','0912000201','uploads/sp-cam-sanh-1.jpg','uploads/sp-cam-sanh-2.jpg','uploads/sp-cam-sanh-3.jpg','Cam sành Hàm Yên hái tại vườn, vỏ sần mỏng, múi mọng nước, vị ngọt thanh xen chút chua nhẹ.\n- Có nhiều cỡ quả để chọn: loại đẹp biếu quà, loại vừa ăn gia đình, giá tốt cho khách mua sỉ.\n- Quả hái theo đơn, đóng thùng chống dập.\n- Dùng ăn trực tiếp, vắt nước uống hoặc làm quà biếu.\nBảo quản nơi thoáng mát, tránh nắng; để ngăn mát tủ lạnh giúp giữ được lâu hơn.'),
('trai-cay','Bưởi da xanh vườn nhà',45000,'quả','Chị Thu','0912000203','uploads/sp-buoi-da-xanh-1.jpg','uploads/sp-buoi-da-xanh-2.jpg','uploads/sp-buoi-da-xanh-3.jpg','Bưởi da xanh chín cây, vỏ xanh mỏng, múi hồng, ít hạt, vị ngọt thanh.\n- Quả được chọn theo cân nặng, có thể đóng lưới hoặc thùng khi làm quà.\n- Dùng ăn tươi, làm gỏi, ép nước.\n- Bán lẻ theo quả, nhận bán sỉ.\nBảo quản nơi thoáng mát, để nguyên quả được lâu; bóc ra nên dùng trong ngày hoặc để ngăn mát.'),
('trai-cay','Hồng giòn Tuyên Quang',40000,'kg','Anh Lâm','0912000204','uploads/sp-hong-gion-1.jpg','uploads/sp-hong-gion-2.jpg','uploads/sp-hong-gion-3.jpg','Hồng giòn chín vàng, ăn giòn, ngọt thanh, không chát, ăn được ngay.\n- Đóng thùng 10kg, xếp lớp chống dập.\n- Ăn trực tiếp sau khi gọt vỏ hoặc cắt múi.\n- Bán lẻ và bán sỉ theo thùng.\nBảo quản nơi thoáng mát, không chồng nhiều lớp; để ngăn mát tủ lạnh giữ được lâu hơn.'),
('lua-gao','Gạo nếp nương thơm dẻo',38000,'kg','Bác Sinh','0912000301','uploads/sp-nep-nuong-1.jpg','uploads/sp-nep-nuong-2.jpg','uploads/sp-nep-nuong-3.jpg','Gạo nếp trồng trên nương vùng cao, hạt trắng, thơm mùi nếp, dẻo, xay tại chỗ.\n- Dùng nấu xôi, đồ xôi ngũ sắc, gói bánh chưng, bánh giầy, nấu chè.\n- Đóng túi theo cân, bán lẻ và bán sỉ.\nBảo quản nơi khô ráo, đậy kín, tránh ẩm mốc để giữ hương thơm.'),
('lua-gao','Lạc nhân (đậu phộng) phơi khô',65000,'kg','Anh Toàn','0912000303','uploads/sp-lac-nhan-1.jpg','uploads/sp-lac-nhan-2.jpg','uploads/sp-lac-nhan-3.jpg','Lạc nhân vụ mới, hạt chắc, vỏ lụa đỏ, đã bóc vỏ cứng và phơi khô.\n- Dùng rang, luộc, nấu chè, làm bánh kẹo, ép dầu hoặc giã muối lạc.\n- Đóng túi theo cân, nhận bán sỉ.\nBảo quản nơi khô ráo, kín gió; tránh ẩm vì dễ bị mốc.'),
('lua-gao','Ngô nếp luộc, ngô hạt khô',15000,'kg','Cô Hạnh','0912000304','uploads/sp-ngo-nep-1.jpg','uploads/sp-ngo-nep-2.jpg','uploads/sp-ngo-nep-3.jpg','Ngô nếp dẻo ngọt, bắp lớn, hạt trắng đều; có bán cả bắp tươi và ngô hạt khô.\n- Bắp tươi dùng luộc, nướng; ngô hạt khô dùng nấu chè, nấu xôi hoặc xay bột.\n- Bẻ theo đơn để bắp còn tươi.\n- Bán lẻ và bán sỉ.\nBắp tươi nên dùng trong 1-2 ngày hoặc luộc rồi để ngăn đá; ngô hạt khô bảo quản nơi khô ráo.'),
('dac-san','Thịt gác bếp Tuyên Quang',320000,'kg','Anh Hưng','0912000502','uploads/sp-thit-gac-bep-1.jpg','uploads/sp-thit-gac-bep-2.jpg','uploads/sp-thit-gac-bep-3.jpg','Thịt gác bếp hun khói truyền thống, thớ thịt đỏ sẫm, thơm mùi khói bếp củi.\n- Gồm thịt nguyên miếng hun khói hút chân không và thịt khô xé sợi tẩm gia vị.\n- Dùng chấm chanh ớt, xào măng, xào rau củ hoặc ăn kèm cơm.\n- Đóng gói hút chân không, tiện làm quà.\nBảo quản nơi khô ráo, thoáng mát; sau khi mở nên để ngăn mát và dùng sớm.'),
('dac-san','Lạp xưởng gác bếp',260000,'kg','Cô Thảo','0912000503','uploads/sp-lap-xuong-1.jpg','uploads/sp-lap-xuong-2.jpg','uploads/sp-lap-xuong-3.jpg','Lạp xưởng làm thủ công, tỉ lệ thịt nạc mỡ vừa phải, hong gác bếp cho màu đỏ đẹp và thơm hương khói.\n- Hấp, nướng hoặc chiên nhỏ lửa; ăn cùng cơm, xôi hoặc làm cơm chiên.\n- Đóng gói theo cân, hút chân không khi làm quà.\nBảo quản nơi khô ráo, thoáng mát hoặc ngăn mát tủ lạnh; dùng trong thời hạn ghi trên bao bì.'),
('dac-san','Nấm hương khô',380000,'kg','Anh Đạt','0912000504','uploads/sp-nam-huong-1.jpg','uploads/sp-nam-huong-2.jpg','uploads/sp-nam-huong-3.jpg','Nấm hương sấy khô, mũ dày, thơm đậm, ít vụn.\n- Ngâm nước ấm 20-30 phút cho nở; nước ngâm có thể dùng nấu canh, hầm xương.\n- Dùng nấu canh, xào, hầm gà, làm nhân bánh, nấu cháo.\n- Đóng túi theo cân.\nBảo quản trong túi kín, nơi khô ráo, tránh ẩm.'),
('dac-san','Măng ngâm ớt',60000,'hũ','Chị Mai','0912000505','uploads/sp-mang-ngam-1.jpg','uploads/sp-mang-ngam-2.jpg','uploads/sp-mang-ngam-3.jpg','Măng tươi thái sợi, ngâm ớt chua cay giòn ngon, đóng hũ nhựa nhiều cỡ.\n- Ăn kèm cơm, bún, phở, làm gỏi hoặc xào thịt.\n- Có hũ lớn cho gia đình, quán ăn và hũ nhỏ làm quà.\n- Nhận bán sỉ và lẻ.\nBảo quản nơi thoáng mát; sau khi mở nên để ngăn mát và giữ măng ngập trong nước ngâm.'),
('dac-san','Măng khô Na Hang',180000,'kg','Chị Hoa','0912000102','uploads/sp-mang-kho-1.jpg','uploads/sp-mang-kho-2.jpg','uploads/sp-mang-kho-3.jpg','Măng phơi khô tự nhiên ở Na Hang, màu vàng nâu, thơm mùi măng rừng, không chất bảo quản.\n- Ngâm nước 1-2 giờ (măng dày ngâm qua đêm), luộc thay nước 1-2 lần rồi mới nấu.\n- Dùng nấu canh xương, kho thịt, xào hoặc nấu bún măng.\n- Đóng túi theo cân.\nBảo quản trong túi kín, nơi khô ráo, tránh ẩm mốc.');

-- 6) Thêm sản phẩm chưa có
INSERT INTO posts (category_id,title,description,price,unit,province,seller_name,phone,image)
SELECT c.id,t.title,t.descr,t.price,t.unit,'Tuyên Quang',t.seller,t.phone,t.cover
FROM tmp_sp t JOIN categories c ON c.slug=t.slug
WHERE NOT EXISTS (SELECT 1 FROM posts p WHERE p.title=t.title);

-- 7) Cập nhật mô tả + ảnh đại diện + danh mục cho sản phẩm đã có (giữ nguyên giá, người bán)
UPDATE posts p JOIN tmp_sp t ON t.title=p.title JOIN categories c ON c.slug=t.slug
SET p.description=t.descr, p.image=t.cover, p.category_id=c.id, p.status=1;

-- 8) Ảnh phụ: mỗi sản phẩm 2 ảnh hiện ở trang chi tiết (ảnh đại diện đã nằm trong posts.image)
DELETE FROM post_images WHERE post_id IN (SELECT id FROM posts WHERE title IN (SELECT title FROM tmp_sp));
INSERT INTO post_images (post_id,image,sort_order) SELECT p.id,t.img2,1 FROM posts p JOIN tmp_sp t ON t.title=p.title;
INSERT INTO post_images (post_id,image,sort_order) SELECT p.id,t.img3,2 FROM posts p JOIN tmp_sp t ON t.title=p.title;

DROP TABLE tmp_sp;
