-- Dùng cho CSDL `nongsan` ĐÃ TẠO TRƯỚC ĐÓ: bỏ 2 mục và thêm tin mẫu.
USE nongsan;
DELETE FROM posts WHERE category_id IN (SELECT id FROM (SELECT id FROM categories WHERE slug IN ('thuy-hai-san','gia-cam')) t);
DELETE FROM categories WHERE slug IN ('thuy-hai-san','gia-cam');
INSERT INTO posts (category_id,title,description,price,unit,province,seller_name,phone) VALUES
((SELECT id FROM categories WHERE slug='rau-cu-qua'),'Dong riềng củ tươi Chiêm Hóa','Củ to, đào tại ruộng, bán sỉ lẻ. Phù hợp làm miến dong.',9000,'kg','Tuyên Quang','Anh Dũng','0912000101'),
((SELECT id FROM categories WHERE slug='rau-cu-qua'),'Măng khô Na Hang','Măng phơi khô tự nhiên, không chất bảo quản.',180000,'kg','Tuyên Quang','Chị Hoa','0912000102'),
((SELECT id FROM categories WHERE slug='rau-cu-qua'),'Gừng tươi củ già','Gừng trồng đồi, củ chắc, thơm cay.',35000,'kg','Tuyên Quang','Chú Tâm','0912000103'),
((SELECT id FROM categories WHERE slug='rau-cu-qua'),'Su su ngọn và quả','Hái trong ngày, giao theo đơn.',12000,'kg','Tuyên Quang','Cô Mai','0912000104'),
((SELECT id FROM categories WHERE slug='trai-cay'),'Cam sành Hàm Yên loại 1','Cam hái tại vườn, vỏ mỏng, mọng nước.',30000,'kg','Tuyên Quang','Chú Ba','0912000201'),
((SELECT id FROM categories WHERE slug='trai-cay'),'Cam sành Hàm Yên loại 2','Quả vừa, vị ngọt thanh, giá tốt cho khách mua sỉ.',20000,'kg','Tuyên Quang','Anh Quân','0912000202'),
((SELECT id FROM categories WHERE slug='trai-cay'),'Bưởi da xanh vườn nhà','Bưởi chín cây, múi hồng, ít hạt.',45000,'quả','Tuyên Quang','Chị Thu','0912000203'),
((SELECT id FROM categories WHERE slug='trai-cay'),'Hồng giòn Tuyên Quang','Hồng chín vàng, giòn ngọt, đóng thùng 10kg.',40000,'kg','Tuyên Quang','Anh Lâm','0912000204'),
((SELECT id FROM categories WHERE slug='lua-gao'),'Gạo nếp nương thơm dẻo','Gạo nếp trồng nương vùng cao, xay tại chỗ.',38000,'kg','Tuyên Quang','Bác Sinh','0912000301'),
((SELECT id FROM categories WHERE slug='lua-gao'),'Gạo tẻ đặc sản đóng túi 5kg','Gạo mới, cơm dẻo thơm, đóng túi tiện lợi.',22000,'kg','Tuyên Quang','Chị Liên','0912000302'),
((SELECT id FROM categories WHERE slug='lua-gao'),'Lạc nhân (đậu phộng) phơi khô','Lạc vụ mới, hạt chắc, đã bóc vỏ.',65000,'kg','Tuyên Quang','Anh Toàn','0912000303'),
((SELECT id FROM categories WHERE slug='lua-gao'),'Ngô nếp luộc, ngô hạt khô','Ngô nếp dẻo ngọt, có bán cả ngô hạt khô.',15000,'kg','Tuyên Quang','Cô Hạnh','0912000304'),
((SELECT id FROM categories WHERE slug='giong-cay'),'Cây giống cam sành ghép','Cây ghép cao 60-80cm, có bầu, giao tận nơi.',35000,'cây','Tuyên Quang','Vườn ươm Hàm Yên','0912000401'),
((SELECT id FROM categories WHERE slug='giong-cay'),'Cây giống chè Shan tuyết','Giống chè cổ thụ vùng cao, tỷ lệ sống cao.',8000,'cây','Tuyên Quang','Anh Vinh','0912000402'),
((SELECT id FROM categories WHERE slug='giong-cay'),'Cây giống bưởi da xanh','Cây ghép, cho quả sau 2-3 năm.',40000,'cây','Tuyên Quang','Chị Nga','0912000403'),
((SELECT id FROM categories WHERE slug='giong-cay'),'Hạt giống rau cải, su hào','Gói 50g, hạt tỷ lệ nảy mầm cao.',20000,'gói','Tuyên Quang','Cửa hàng Nông Phát','0912000404');
