-- Nạp ảnh + tin mẫu có ảnh cho CSDL `nongsan` ĐÃ TẠO TRƯỚC ĐÓ.
-- Có thể chạy lại nhiều lần (không tạo trùng). Chạy sau khi đã chép thư mục `uploads/`.
-- LƯU Ý: giá, tên người bán, số điện thoại bên dưới là DỮ LIỆU MẪU, hãy sửa lại cho đúng thực tế.
USE nongsan;

-- 1) Bảng bộ ảnh: mỗi sản phẩm có nhiều ảnh (hiện ở trang chi tiết)
CREATE TABLE IF NOT EXISTS post_images (
  id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  post_id INT UNSIGNED NOT NULL,
  image VARCHAR(255) NOT NULL,
  sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
  KEY idx_post (post_id, sort_order),
  FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 2) Danh mục mới cho thịt gác bếp, lạp xưởng, măng ngâm, nấm khô...
INSERT INTO categories (slug,name,is_active)
SELECT 'dac-san','Đặc sản & Thực phẩm khô',1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug='dac-san');
UPDATE categories SET is_active=1 WHERE slug='dac-san';

-- 3) Ảnh đại diện cho 2 tin đã có
UPDATE posts SET image='uploads/mang-kho.jpg' WHERE title='Măng khô Na Hang';
UPDATE posts SET image='uploads/lac-nhan.jpg' WHERE title='Lạc nhân (đậu phộng) phơi khô';

-- 4) Đổi tên các tin đã nạp ở bản trước để gom thành 1 sản phẩm
UPDATE posts SET title='Măng ngâm ớt',
  description='Măng tươi thái sợi, ngâm ớt chua cay giòn ngon, đóng hũ nhựa nhiều cỡ. Ăn kèm cơm, bún, làm gỏi; nhận bán sỉ và lẻ.'
  WHERE title='Măng ngâm ớt hũ lớn';
UPDATE posts SET title='Thịt gác bếp Tuyên Quang',
  description='Thịt gác bếp hun khói truyền thống, gồm thịt hun khói hút chân không và thịt khô xé sợi tẩm gia vị. Thơm mùi khói bếp củi, bảo quản được lâu.'
  WHERE title='Thịt hun khói hút chân không';

-- 5) Thêm tin mới (mỗi tin = 1 sản phẩm, có thể nhiều ảnh)
INSERT INTO posts (category_id,title,description,price,unit,province,seller_name,phone,image)
SELECT c.id,v.title,v.description,v.price,v.unit,'Tuyên Quang',v.seller,v.phone,v.image
FROM categories c
JOIN (
  SELECT 'dac-san' slug,'Thịt gác bếp Tuyên Quang' title,'Thịt gác bếp hun khói truyền thống, gồm thịt hun khói hút chân không và thịt khô xé sợi tẩm gia vị. Thơm mùi khói bếp củi, bảo quản được lâu.' description,320000 price,'kg' unit,'Anh Hưng' seller,'0912000501' phone,'uploads/thit-hun-khoi-hut-chan-khong.jpg' image
  UNION ALL SELECT 'dac-san','Lạp xưởng gác bếp','Lạp xưởng làm thủ công, hong khô trên gác bếp, thịt nạc mỡ vừa phải.',260000,'kg','Cô Thảo','0912000503','uploads/lap-xuong.jpg'
  UNION ALL SELECT 'dac-san','Nấm hương khô','Nấm hương sấy khô, mũ dày, thơm đậm. Dùng nấu canh, hầm, xào.',380000,'kg','Anh Đạt','0912000504','uploads/nam-huong-kho.jpg'
  UNION ALL SELECT 'dac-san','Măng ngâm ớt','Măng tươi thái sợi, ngâm ớt chua cay giòn ngon, đóng hũ nhựa nhiều cỡ. Ăn kèm cơm, bún, làm gỏi; nhận bán sỉ và lẻ.',60000,'hũ','Chị Mai','0912000505','uploads/mang-ngam-ot-hu-lon.jpg'
) v ON v.slug=c.slug
WHERE NOT EXISTS (SELECT 1 FROM posts p WHERE p.title=v.title);

-- 6) Bộ ảnh của từng sản phẩm (ảnh đầu tiên là ảnh đại diện)
DELETE FROM post_images WHERE post_id IN (SELECT id FROM posts WHERE title IN ('Măng ngâm ớt','Thịt gác bếp Tuyên Quang','Lạc nhân (đậu phộng) phơi khô'));
INSERT INTO post_images (post_id,image,sort_order)
SELECT p.id,v.image,v.so FROM posts p
JOIN (
  SELECT 'Măng ngâm ớt' t,'uploads/mang-ngam-ot-hu-lon.jpg' image,0 so
  UNION ALL SELECT 'Măng ngâm ớt','uploads/mang-ngam-hu-vuong.jpg',1
  UNION ALL SELECT 'Măng ngâm ớt','uploads/mang-ngam-ot-soi.jpg',2
  UNION ALL SELECT 'Thịt gác bếp Tuyên Quang','uploads/thit-hun-khoi-hut-chan-khong.jpg',0
  UNION ALL SELECT 'Thịt gác bếp Tuyên Quang','uploads/thit-kho-gac-bep.jpg',1
  UNION ALL SELECT 'Lạc nhân (đậu phộng) phơi khô','uploads/lac-nhan.jpg',0
  UNION ALL SELECT 'Lạc nhân (đậu phộng) phơi khô','uploads/lac-vo-lua-dong-tui.jpg',1
) v ON v.t=p.title;

-- 7) Xóa các tin trùng đã được gom vào sản phẩm chính (nếu có từ bản nạp trước)
DELETE FROM posts WHERE title IN ('Thịt khô gác bếp tẩm gia vị','Măng ngâm hũ vuông','Măng ngâm ớt sợi','Lạc vỏ lụa đóng túi');
