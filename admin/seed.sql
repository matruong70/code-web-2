INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Su su Lâm Bình','Su su trồng vùng núi, quả non giòn ngọt.
- Dùng luộc, xào tỏi hoặc nấu canh
- Thu hái theo đơn, giao trong ngày',12000,'kg','Lâm Bình, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 3 HOUR),c.id,1
FROM categories c WHERE c.slug='rau-cu-qua' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Su su Lâm Bình');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Cải mèo Na Hang','Cải mèo trồng vùng cao, lá dày, vị đậm.
- Ngon nhất khi luộc hoặc xào tỏi
- Bán theo bó hoặc theo cân',25000,'kg','Na Hang, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 6 HOUR),c.id,1
FROM categories c WHERE c.slug='rau-cu-qua' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Cải mèo Na Hang');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Bí đỏ Chiêm Hóa','Bí đỏ ruột vàng, bở và ngọt.
- Nấu canh, hầm xương, làm chè
- Bảo quản được nhiều tuần nơi thoáng mát',15000,'kg','Chiêm Hóa, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 9 HOUR),c.id,1
FROM categories c WHERE c.slug='rau-cu-qua' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Bí đỏ Chiêm Hóa');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Khoai sọ Yên Sơn','Khoai sọ củ to, bở, thơm.
- Nấu canh sườn hoặc canh cua
- Củ chọn lọc, đóng bao theo cân',30000,'kg','Yên Sơn, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 12 HOUR),c.id,1
FROM categories c WHERE c.slug='rau-cu-qua' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Khoai sọ Yên Sơn');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Củ mài (khoai mài) Sơn Dương','Củ mài trồng trên đất đồi, thịt trắng dẻo.
- Hầm xương, nấu cháo, nấu chè
- Rửa sạch hoặc để nguyên đất theo yêu cầu',45000,'kg','Sơn Dương, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 15 HOUR),c.id,1
FROM categories c WHERE c.slug='rau-cu-qua' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Củ mài (khoai mài) Sơn Dương');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Gừng Hàm Yên','Gừng củ chắc, cay thơm.
- Dùng nấu ăn, pha trà, làm mứt
- Bán lẻ và bán sỉ',40000,'kg','Hàm Yên, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 18 HOUR),c.id,1
FROM categories c WHERE c.slug='rau-cu-qua' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Gừng Hàm Yên');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Nghệ vàng Yên Sơn','Nghệ củ vàng đậm, nhiều tinh dầu.
- Dùng nấu ăn, xay bột, làm mặt nạ
- Có thể phơi sấy theo đơn',25000,'kg','Yên Sơn, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 21 HOUR),c.id,1
FROM categories c WHERE c.slug='rau-cu-qua' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Nghệ vàng Yên Sơn');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Măng tươi Na Hang','Măng rừng tươi, thu hái theo mùa.
- Cần luộc kỹ, ngâm nước trước khi chế biến
- Giao nhanh để giữ độ tươi',35000,'kg','Na Hang, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 24 HOUR),c.id,1
FROM categories c WHERE c.slug='rau-cu-qua' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Măng tươi Na Hang');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Dưa leo Sơn Dương','Dưa leo giòn, ít hạt, trồng theo vụ.
- Ăn sống, làm salad, muối chua',18000,'kg','Sơn Dương, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 27 HOUR),c.id,1
FROM categories c WHERE c.slug='rau-cu-qua' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Dưa leo Sơn Dương');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Ớt chỉ thiên Chiêm Hóa','Ớt chỉ thiên cay nồng, quả nhỏ.
- Dùng tươi hoặc phơi khô, xay bột
- Đóng gói túi 0,5 kg và 1 kg',60000,'kg','Chiêm Hóa, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 30 HOUR),c.id,1
FROM categories c WHERE c.slug='rau-cu-qua' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Ớt chỉ thiên Chiêm Hóa');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Cam sành Hàm Yên','Cam sành vỏ dày, múi mọng, vị ngọt thanh.
- Quả được chọn theo cỡ
- Đóng thùng 10 kg, có thể gửi đi tỉnh',30000,'kg','Hàm Yên, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 33 HOUR),c.id,1
FROM categories c WHERE c.slug='trai-cay' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Cam sành Hàm Yên');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Cam sành Hàm Yên loại quà biếu','Quả đẹp, đều, chọn lọc kỹ.
- Đóng hộp quà, phù hợp biếu tặng
- Nhận đặt số lượng lớn dịp lễ Tết',55000,'kg','Hàm Yên, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 36 HOUR),c.id,1
FROM categories c WHERE c.slug='trai-cay' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Cam sành Hàm Yên loại quà biếu');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Bưởi da xanh Sơn Dương','Bưởi da xanh múi hồng, ít hạt.
- Ăn trực tiếp hoặc làm gỏi
- Bán theo quả, hỏi trọng lượng khi đặt',40000,'kg','Sơn Dương, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 39 HOUR),c.id,1
FROM categories c WHERE c.slug='trai-cay' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Bưởi da xanh Sơn Dương');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Quýt Chiêm Hóa','Quýt vỏ mỏng, dễ bóc, vị ngọt.
- Thu hoạch theo mùa
- Đóng thùng hoặc lưới',35000,'kg','Chiêm Hóa, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 42 HOUR),c.id,1
FROM categories c WHERE c.slug='trai-cay' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Quýt Chiêm Hóa');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Hồng giòn Yên Sơn','Hồng giòn ăn liền, ngọt, ít chát.
- Bảo quản ngăn mát để giữ độ giòn',45000,'kg','Yên Sơn, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 45 HOUR),c.id,1
FROM categories c WHERE c.slug='trai-cay' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Hồng giòn Yên Sơn');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Mận hậu Na Hang','Mận chín cây, vị chua ngọt hài hòa.
- Ăn tươi hoặc ngâm, làm siro
- Hàng theo mùa, nên đặt trước',50000,'kg','Na Hang, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 48 HOUR),c.id,1
FROM categories c WHERE c.slug='trai-cay' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Mận hậu Na Hang');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Na (mãng cầu) Chiêm Hóa','Na mắt to, thịt dày, ít hạt.
- Ăn khi chín mềm
- Đóng hộp xốp để hạn chế dập',70000,'kg','Chiêm Hóa, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 51 HOUR),c.id,1
FROM categories c WHERE c.slug='trai-cay' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Na (mãng cầu) Chiêm Hóa');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Dưa hấu Yên Sơn','Dưa hấu ruột đỏ, ngọt mát.
- Bán theo quả hoặc theo xe',15000,'kg','Yên Sơn, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 54 HOUR),c.id,1
FROM categories c WHERE c.slug='trai-cay' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Dưa hấu Yên Sơn');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Chuối tiêu Hàm Yên','Chuối tiêu chín cây, thơm, ngọt.
- Bán theo nải, giao trong ngày',20000,'kg','Hàm Yên, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 57 HOUR),c.id,1
FROM categories c WHERE c.slug='trai-cay' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Chuối tiêu Hàm Yên');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Lê vàng Sơn Dương','Lê giòn, nhiều nước, vị ngọt dịu.
- Ăn tươi hoặc nấu nước giải nhiệt',38000,'kg','Sơn Dương, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 60 HOUR),c.id,1
FROM categories c WHERE c.slug='trai-cay' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Lê vàng Sơn Dương');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Gạo nếp nương Na Hang','Nếp nương vùng cao, hạt tròn, thơm dẻo.
- Dùng đồ xôi, nấu chè, gói bánh
- Đóng túi 1 kg, 5 kg',38000,'kg','Na Hang, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 63 HOUR),c.id,1
FROM categories c WHERE c.slug='lua-gao' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Gạo nếp nương Na Hang');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Gạo tám thơm Chiêm Hóa','Gạo tám thơm, cơm dẻo và mềm.
- Xay xát theo đơn để gạo luôn mới',25000,'kg','Chiêm Hóa, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 66 HOUR),c.id,1
FROM categories c WHERE c.slug='lua-gao' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Gạo tám thơm Chiêm Hóa');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Nếp cẩm Hàm Yên','Nếp cẩm màu tím sẫm, thơm.
- Nấu xôi, chè, ủ rượu cẩm
- Đóng túi hút chân không',55000,'kg','Hàm Yên, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 69 HOUR),c.id,1
FROM categories c WHERE c.slug='lua-gao' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Nếp cẩm Hàm Yên');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Gạo lứt đỏ Yên Sơn','Gạo lứt đỏ giữ nguyên lớp cám.
- Ngâm 4-6 giờ trước khi nấu
- Phù hợp người ăn kiêng',42000,'kg','Yên Sơn, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 72 HOUR),c.id,1
FROM categories c WHERE c.slug='lua-gao' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Gạo lứt đỏ Yên Sơn');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Gạo lứt tím than','Gạo lứt tím, hạt dài, dẻo nhẹ.
- Nấu cơm, nấu cháo hoặc trộn gạo trắng',48000,'kg','Sơn Dương, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 75 HOUR),c.id,1
FROM categories c WHERE c.slug='lua-gao' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Gạo lứt tím than');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Gạo tẻ nương','Gạo tẻ trồng nương, hạt nhỏ, cơm đậm vị.
- Đóng túi theo cân',32000,'kg','Na Hang, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 78 HOUR),c.id,1
FROM categories c WHERE c.slug='lua-gao' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Gạo tẻ nương');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Ngô nếp Lâm Bình','Ngô nếp hạt dẻo, ngọt thơm.
- Luộc, nướng hoặc nấu chè
- Có loại ngô khô để xay bột',20000,'kg','Lâm Bình, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 81 HOUR),c.id,1
FROM categories c WHERE c.slug='lua-gao' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Ngô nếp Lâm Bình');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Đậu xanh Yên Sơn','Đậu xanh hạt chắc, ít sâu mọt.
- Nấu chè, làm bánh, ủ giá',45000,'kg','Yên Sơn, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 84 HOUR),c.id,1
FROM categories c WHERE c.slug='lua-gao' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Đậu xanh Yên Sơn');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Đậu đen xanh lòng Hàm Yên','Đậu đen xanh lòng, hạt nhỏ.
- Nấu nước, nấu chè, nấu xôi',50000,'kg','Hàm Yên, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 87 HOUR),c.id,1
FROM categories c WHERE c.slug='lua-gao' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Đậu đen xanh lòng Hàm Yên');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Lạc (đậu phộng) Chiêm Hóa','Lạc vỏ mỏng, hạt chắc, nhiều dầu.
- Bán lạc vỏ hoặc lạc nhân
- Phơi khô, đóng túi',55000,'kg','Chiêm Hóa, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 90 HOUR),c.id,1
FROM categories c WHERE c.slug='lua-gao' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Lạc (đậu phộng) Chiêm Hóa');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Chè Shan tuyết Na Hang','Chè Shan tuyết cây cổ thụ vùng cao, nước vàng, hậu ngọt.
- Đóng gói 100 g, 250 g, 500 g
- Hái và sao thủ công',250000,'kg','Na Hang, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 93 HOUR),c.id,1
FROM categories c WHERE c.slug='dac-san' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Chè Shan tuyết Na Hang');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Lạp xưởng gác bếp','Lạp xưởng làm từ thịt ngon, hun khói gác bếp.
- Cần chế biến chín trước khi ăn
- Hút chân không, bảo quản ngăn mát',320000,'kg','Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 96 HOUR),c.id,1
FROM categories c WHERE c.slug='dac-san' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Lạp xưởng gác bếp');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Thịt trâu gác bếp','Thịt trâu tẩm gia vị vùng núi, hun khói chậm.
- Ăn kèm chẩm chéo
- Đóng gói theo cân, hỏi hạn dùng khi đặt',650000,'kg','Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 99 HOUR),c.id,1
FROM categories c WHERE c.slug='dac-san' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Thịt trâu gác bếp');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Măng khô Na Hang','Măng rừng phơi khô.
- Ngâm nở và luộc kỹ trước khi nấu
- Nấu canh, hầm chân giò',280000,'kg','Na Hang, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 102 HOUR),c.id,1
FROM categories c WHERE c.slug='dac-san' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Măng khô Na Hang');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Mộc nhĩ rừng khô','Mộc nhĩ phơi khô, dày, giòn.
- Ngâm nước ấm trước khi dùng
- Dùng xào, nấu súp, làm nem',350000,'kg','Lâm Bình, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 105 HOUR),c.id,1
FROM categories c WHERE c.slug='dac-san' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Mộc nhĩ rừng khô');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Nấm hương khô','Nấm hương sấy khô, thơm đậm.
- Ngâm nở, nấu canh hoặc kho',420000,'kg','Hàm Yên, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 108 HOUR),c.id,1
FROM categories c WHERE c.slug='dac-san' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Nấm hương khô');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Mật ong rừng','Mật ong khai thác từ vùng rừng núi.
- Chai 500 ml
- Không dùng cho trẻ dưới 1 tuổi',450000,'chai','Na Hang, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 111 HOUR),c.id,1
FROM categories c WHERE c.slug='dac-san' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Mật ong rừng');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Hạt dổi rừng','Hạt dổi thơm, dùng làm gia vị nướng, ướp thịt.
- Đóng gói 100 g, 200 g',600000,'kg','Lâm Bình, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 114 HOUR),c.id,1
FROM categories c WHERE c.slug='dac-san' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Hạt dổi rừng');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Bánh gai Tuyên Quang','Bánh gai nhân đậu xanh, lá gai thơm.
- Hộp 10 chiếc
- Nên dùng trong vài ngày',90000,'hộp','Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 117 HOUR),c.id,1
FROM categories c WHERE c.slug='dac-san' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Bánh gai Tuyên Quang');

INSERT INTO posts(title,description,price,unit,province,seller_name,phone,image,created_at,category_id,status)
SELECT 'Thịt chua Chiêm Hóa','Thịt chua ủ men truyền thống, vị chua nhẹ.
- Cần chế biến chín
- Hũ 500 g, 1 kg',180000,'kg','Chiêm Hóa, Tuyên Quang','Nông Sản Tuyên Quang','0349110733','',DATE_SUB(NOW(), INTERVAL 120 HOUR),c.id,1
FROM categories c WHERE c.slug='dac-san' AND NOT EXISTS (SELECT 1 FROM posts x WHERE x.title='Thịt chua Chiêm Hóa');
