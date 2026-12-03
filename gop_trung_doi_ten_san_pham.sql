-- DỌN SẢN PHẨM: gộp mặt hàng trùng + bỏ địa danh khỏi tên sản phẩm (chạy nhiều lần không sao)
-- Cách chạy: phpMyAdmin -> tab Import -> chọn file này -> Import (file tự trỏ đúng CSDL `nongsan`).
-- Khi trùng, giữ tin đã có ảnh và xóa tin mới thêm chưa có ảnh:
--   * Nếp: giữ "Gạo nếp nương thơm dẻo"; xóa "Gạo nếp Khẩu Láng Na Hang", "Nếp cái hoa vàng Chiêm Hóa"
--   * Thịt gác bếp: giữ "Thịt gác bếp" (đổi từ "Thịt gác bếp Tuyên Quang"); xóa "Thịt trâu gác bếp Chiêm Hóa"
--   * Bưởi: giữ "Bưởi da xanh vườn nhà"; xóa "Bưởi Soi Hà Yên Sơn" (bỏ địa danh thì trùng tên với bưởi)

-- 1) Xóa các tin trùng
DELETE FROM nongsan.posts WHERE title IN ('Bưởi Soi Hà Yên Sơn','Gạo nếp Khẩu Láng Na Hang','Nếp cái hoa vàng Chiêm Hóa','Thịt trâu gác bếp Chiêm Hóa');

-- 2) Đổi tên: chỉ ghi tên sản phẩm, không kèm địa danh
UPDATE nongsan.posts SET title='Dong riềng củ tươi' WHERE title='Dong riềng củ tươi Chiêm Hóa';
UPDATE nongsan.posts SET title='Cam sành' WHERE title='Cam sành Hàm Yên';
UPDATE nongsan.posts SET title='Hồng giòn' WHERE title='Hồng giòn Tuyên Quang';
UPDATE nongsan.posts SET title='Thịt gác bếp' WHERE title='Thịt gác bếp Tuyên Quang';
UPDATE nongsan.posts SET title='Măng khô' WHERE title='Măng khô Na Hang';
UPDATE nongsan.posts SET title='Ổi lê' WHERE title='Ổi lê Tứ Quận';
UPDATE nongsan.posts SET title='Na dai' WHERE title='Na dai Lực Hành';
UPDATE nongsan.posts SET title='Măng tươi' WHERE title='Măng tươi vùng núi';
UPDATE nongsan.posts SET title='Đậu đen xanh lòng' WHERE title='Đậu đen xanh lòng Chiêm Hóa';
UPDATE nongsan.posts SET title='Chè Shan tuyết' WHERE title='Chè Shan tuyết Na Hang';
UPDATE nongsan.posts SET title='Miến dong' WHERE title='Miến dong Hợp Thành';

-- 3) Dòng "xuất xứ" của các sản phẩm mới cũng chỉ ghi Tuyên Quang cho thống nhất
UPDATE nongsan.posts SET province='Tuyên Quang' WHERE phone LIKE '09120006%';

-- Kiểm tra: danh sách sản phẩm đang bán theo từng danh mục
SELECT c.name AS danh_muc, p.title AS san_pham, p.price AS gia, p.unit AS don_vi
FROM nongsan.posts p JOIN nongsan.categories c ON c.id=p.category_id
WHERE p.status=1 AND c.is_active=1 ORDER BY c.id, p.title;
