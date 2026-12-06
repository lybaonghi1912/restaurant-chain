-- Chạy sau schema.sql. Tài khoản và mật khẩu băm được tạo bởi setup.php (chỉ CLI).
INSERT IGNORE INTO ChuoiNhaHang (maChuoi, tenChuoi) VALUES ('FBN','F&B Nodes');
INSERT IGNORE INTO ChiNhanh (maChiNhanh,tenChiNhanh,maChuoi) VALUES
('CN01','Thảo Điền','FBN'),('CN02','Quận 1','FBN'),('CN03','Phú Mỹ Hưng','FBN');
INSERT IGNORE INTO VaiTro (maVaiTro,tenVaiTro) VALUES
('CHU_CHUOI','Chủ chuỗi'),('QUAN_LY','Quản lý chi nhánh'),
('PHUC_VU','Nhân viên phục vụ'),('BEP','Nhân viên bếp'),('KHO','Nhân viên kho');

-- Dữ liệu danh mục minh họa; không tạo doanh thu, lương hoặc lượng tồn giả.
INSERT IGNORE INTO CaLamViec(maCa,tenCa,thoiGianBatDau,thoiGianKetThuc,quaNgay) VALUES ('CA_SANG','Ca sáng','08:00:00','16:00:00',0),('CA_TOI','Ca tối','16:00:00','23:00:00',0),('CA_DEM','Ca đêm','22:00:00','06:00:00',1);
-- Hai nhóm Tráng miệng/Đồ uống và 16 món mẫu (DU001-DU008, TM001-TM008) được tạo bởi
-- migration 007_do_uong_trang_mien.sql, chạy trước seed này trong setup.php.
INSERT IGNORE INTO NhomMon(maNhom,maChuoi,tenNhom) VALUES ('KHAI_VI','FBN','Khai vị'),('MON_CHINH','FBN','Món chính'),('TRANG_MIEN','FBN','Tráng miệng'),('DO_UONG','FBN','Đồ uống');
-- Danh mục demo cố định theo penduricha/Project-Food-PHP @ b43e3d27654aa50a613616695bc1e972a120d6bb.
-- 6 món từ seed.sql, 16 món từ migration 007; ảnh 16 món lấy từ migration 008.
INSERT IGNORE INTO MonAn(maMon,maNhom,tenMon,donGia,hinhAnh) VALUES
('MA001','KHAI_VI','Gỏi cuốn tôm thịt',89000,'https://pos.nvncdn.com/867afd-52643/art/artCT/20230830_0n8HY7hQ.jpg'),
('MA002','KHAI_VI','Bò nướng lá lốt',149000,'https://i0.wp.com/beyondsweetandsavory.com/wp-content/uploads/2021/09/Vietnamese-grilled-beef-wrapped-in-betel-leaves-Vy-Tran-12-of-12-853x1280-1.jpg?resize=610,916&ssl=1'),
('MA003','MON_CHINH','Cá chẽm sốt chanh',249000,'https://img-global.cpcdn.com/recipes/572868ed33b0bef2/300x220cq80/ca-h%E1%BB%93i-s%E1%BB%91t-chanh-leo-recipe-main-photo.jpg'),
('MA004','MON_CHINH','Bò lúc lắc',229000,'https://thewoksoflife.com/wp-content/uploads/2025/07/shaking-beef-12.jpg'),
('MA005','MON_CHINH','Cơm chiên hải sản',169000,'https://cdn.tgdd.vn/2021/01/CookRecipe/Avatar/com-chien-hai-san-thumbnail-1.jpg'),
('MA006','MON_CHINH','Lẩu nấm đặc biệt',329000,'https://vietnamdiscovery.com/wp-content/uploads/2026/10/mushroom-hotpot-recipe-lau-nam-1-vd.jpg');
INSERT IGNORE INTO NguyenVatLieu(maNVL,maChuoi,tenNVL,donViTinh) VALUES ('NVL001','FBN','Thịt bò','kg'),('NVL002','FBN','Cá chẽm phi lê','kg'),('NVL003','FBN','Chanh vàng','kg'),('NVL004','FBN','Bơ lạt','kg'),('NVL005','FBN','Rau củ theo mùa','kg'),('NVL006','FBN','Muối biển','kg'),('NVL007','FBN','Dầu ăn','lit'),('NVL008','FBN','Nấm đùi gà','kg');
INSERT IGNORE INTO DinhMucNVL(maMon,maNVL,dinhMuc) VALUES ('MA003','NVL002',0.250),('MA003','NVL003',0.035),('MA003','NVL004',0.020),('MA003','NVL005',0.120);
UPDATE MonAn SET trangThaiDinhMuc='DA_CO' WHERE maMon='MA003' AND EXISTS (SELECT 1 FROM DinhMucNVL WHERE maMon='MA003');
UPDATE MonAn SET hinhAnh='https://thumb.wikimedia.org/wikipedia/commons/thumb/e/ec/Ca_Phe_Sua_Da.jpg/330px-Ca_Phe_Sua_Da.jpg' WHERE maMon='DU001';
UPDATE MonAn SET hinhAnh='https://thumb.wikimedia.org/wikipedia/commons/thumb/4/45/A_small_cup_of_coffee.JPG/330px-A_small_cup_of_coffee.JPG' WHERE maMon='DU002';
UPDATE MonAn SET hinhAnh='https://thumb.wikimedia.org/wikipedia/commons/thumb/6/6b/Peach_iced_tea_with_orange_slices.jpg/330px-Peach_iced_tea_with_orange_slices.jpg' WHERE maMon='DU003';
UPDATE MonAn SET hinhAnh='https://thumb.wikimedia.org/wikipedia/commons/thumb/b/b4/Tra_sen_-_Vietnamese_Lotus_Tea.JPG/330px-Tra_sen_-_Vietnamese_Lotus_Tea.JPG' WHERE maMon='DU004';
UPDATE MonAn SET hinhAnh='https://thumb.wikimedia.org/wikipedia/commons/thumb/6/67/Orange_juice_1_edit1.jpg/330px-Orange_juice_1_edit1.jpg' WHERE maMon='DU005';
UPDATE MonAn SET hinhAnh='https://thumb.wikimedia.org/wikipedia/commons/thumb/e/e8/Avocado_lamaw_%28Avocado_in_milk_and_sugar%2C_chilled_or_with_ice%29%2C_Philippines_04.jpg/330px-Avocado_lamaw_%28Avocado_in_milk_and_sugar%2C_chilled_or_with_ice%29%2C_Philippines_04.jpg' WHERE maMon='DU006';
UPDATE MonAn SET hinhAnh='https://thumb.wikimedia.org/wikipedia/commons/thumb/1/14/Cocktail_of_passion_fruit_juice_and_watermelon_juice_in_a_glass.jpg/330px-Cocktail_of_passion_fruit_juice_and_watermelon_juice_in_a_glass.jpg' WHERE maMon='DU007';
UPDATE MonAn SET hinhAnh='https://thumb.wikimedia.org/wikipedia/commons/thumb/c/ce/Tender_coconut_3.jpg/330px-Tender_coconut_3.jpg' WHERE maMon='DU008';
UPDATE MonAn SET hinhAnh='https://thumb.wikimedia.org/wikipedia/commons/thumb/4/43/Homemade_Flan.jpg/330px-Homemade_Flan.jpg' WHERE maMon='TM001';
UPDATE MonAn SET hinhAnh='https://thumb.wikimedia.org/wikipedia/commons/thumb/c/c3/Ch%C3%A8_b%C3%A0_ba.jpg/330px-Ch%C3%A8_b%C3%A0_ba.jpg' WHERE maMon='TM002';
UPDATE MonAn SET hinhAnh='https://thumb.wikimedia.org/wikipedia/commons/thumb/6/68/Ch%C3%A8_kh%C3%BAc_b%E1%BA%A1ch_%E1%BB%9F_qu%C3%A1n_Th%E1%BA%A3o_Vy_2020_09_06.jpg/330px-Ch%C3%A8_kh%C3%BAc_b%E1%BA%A1ch_%E1%BB%9F_qu%C3%A1n_Th%E1%BA%A3o_Vy_2020_09_06.jpg' WHERE maMon='TM003';
UPDATE MonAn SET hinhAnh='https://thumb.wikimedia.org/wikipedia/commons/thumb/9/90/Mint_and_coconut_ice_cream.jpg/330px-Mint_and_coconut_ice_cream.jpg' WHERE maMon='TM004';
UPDATE MonAn SET hinhAnh='https://thumb.wikimedia.org/wikipedia/commons/thumb/8/80/Panna_Cotta_with_cream_and_garnish.jpg/330px-Panna_Cotta_with_cream_and_garnish.jpg' WHERE maMon='TM005';
UPDATE MonAn SET hinhAnh='https://thumb.wikimedia.org/wikipedia/commons/thumb/2/2e/Banana_cake_slices.jpg/330px-Banana_cake_slices.jpg' WHERE maMon='TM006';
UPDATE MonAn SET hinhAnh='https://thumb.wikimedia.org/wikipedia/commons/thumb/1/13/Peanut_Douhua.jpg/330px-Peanut_Douhua.jpg' WHERE maMon='TM007';
UPDATE MonAn SET hinhAnh='https://thumb.wikimedia.org/wikipedia/commons/thumb/5/5d/Mango_sticy_rice_%283859549574%29.jpg/330px-Mango_sticy_rice_%283859549574%29.jpg' WHERE maMon='TM008';
INSERT IGNORE INTO ThucDonChiNhanh(maChiNhanh,maMon) SELECT c.maChiNhanh,m.maMon FROM ChiNhanh c CROSS JOIN MonAn m WHERE c.maChuoi='FBN';

-- Bàn mẫu cho ba chi nhánh demo; không ghi đè bàn đã có.
INSERT IGNORE INTO Ban(maBan,maChiNhanh,soBan,tenBan,sucChua,khuVuc) VALUES ('C1-A01','CN01',1,'A01',4,'Trong nhà'),('C1-A02','CN01',2,'A02',2,'Trong nhà'),('C1-A03','CN01',3,'A03',4,'Trong nhà'),('C1-A04','CN01',4,'A04',6,'Trong nhà'),('C1-A05','CN01',5,'A05',4,'Trong nhà'),('C1-A06','CN01',6,'A06',4,'Trong nhà'),('C1-A07','CN01',7,'A07',6,'Trong nhà'),('C1-A08','CN01',8,'A08',2,'Trong nhà'),('C1-B01','CN01',9,'B01',4,'Ngoài trời'),('C1-B02','CN01',10,'B02',8,'Ngoài trời'),('C1-B03','CN01',11,'B03',4,'Ngoài trời'),('C1-B04','CN01',12,'B04',6,'Ngoài trời'),('C2-A01','CN02',1,'A01',4,'Trong nhà'),('C2-A02','CN02',2,'A02',2,'Trong nhà'),('C2-A03','CN02',3,'A03',4,'Trong nhà'),('C2-A04','CN02',4,'A04',6,'Trong nhà'),('C2-A05','CN02',5,'A05',4,'Trong nhà'),('C2-A06','CN02',6,'A06',4,'Trong nhà'),('C2-A07','CN02',7,'A07',6,'Trong nhà'),('C2-A08','CN02',8,'A08',2,'Trong nhà'),('C2-B01','CN02',9,'B01',4,'Ngoài trời'),('C2-B02','CN02',10,'B02',8,'Ngoài trời'),('C2-B03','CN02',11,'B03',4,'Ngoài trời'),('C2-B04','CN02',12,'B04',6,'Ngoài trời'),('C3-A01','CN03',1,'A01',4,'Trong nhà'),('C3-A02','CN03',2,'A02',2,'Trong nhà'),('C3-A03','CN03',3,'A03',4,'Trong nhà'),('C3-A04','CN03',4,'A04',6,'Trong nhà'),('C3-A05','CN03',5,'A05',4,'Trong nhà'),('C3-A06','CN03',6,'A06',4,'Trong nhà'),('C3-A07','CN03',7,'A07',6,'Trong nhà'),('C3-A08','CN03',8,'A08',2,'Trong nhà'),('C3-B01','CN03',9,'B01',4,'Ngoài trời'),('C3-B02','CN03',10,'B02',8,'Ngoài trời'),('C3-B03','CN03',11,'B03',4,'Ngoài trời'),('C3-B04','CN03',12,'B04',6,'Ngoài trời');
