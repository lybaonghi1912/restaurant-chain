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
-- 6 món từ seed.sql, 16 món từ migration 007; ảnh minh họa chọn lọc lại cho bản demo nhà hàng.
INSERT IGNORE INTO MonAn(maMon,maNhom,tenMon,donGia,hinhAnh) VALUES
('MA001','KHAI_VI','Gỏi cuốn tôm thịt',89000,'https://pos.nvncdn.com/867afd-52643/art/artCT/20230830_0n8HY7hQ.jpg'),
('MA002','KHAI_VI','Bò nướng lá lốt',149000,'https://i0.wp.com/beyondsweetandsavory.com/wp-content/uploads/2021/09/Vietnamese-grilled-beef-wrapped-in-betel-leaves-Vy-Tran-12-of-12-853x1280-1.jpg?resize=610,916&ssl=1'),
('MA003','MON_CHINH','Cá chẽm sốt chanh',249000,'https://oceanqueen.hk/cdn/shop/articles/ifish-hk-pan-seared_barramundi_fillet_with_tomato_cannellini_bean_ragout_and_wilt...-min-1-1500x750_31c2c4c6-86be-4736-a080-46e1bc24a076.jpg?v=1739714062&width=1100'),
('MA004','MON_CHINH','Bò lúc lắc',229000,'https://thewoksoflife.com/wp-content/uploads/2025/07/shaking-beef-12.jpg'),
('MA005','MON_CHINH','Cơm chiên hải sản',169000,'https://cdn2.fptshop.com.vn/unsafe/Cach_lam_com_rang_10_b99ddd452d.jpg'),
('MA006','MON_CHINH','Lẩu nấm đặc biệt',329000,'https://cdn-akamai.lkk.com/-/media/recipe-umami-mushroom-hotpot.jpg?bc=white&hash=CB05485A89B0F64805F2BEA68952D720&v=639170749773455144');
INSERT IGNORE INTO NguyenVatLieu(maNVL,maChuoi,tenNVL,donViTinh) VALUES ('NVL001','FBN','Thịt bò','kg'),('NVL002','FBN','Cá chẽm phi lê','kg'),('NVL003','FBN','Chanh vàng','kg'),('NVL004','FBN','Bơ lạt','kg'),('NVL005','FBN','Rau củ theo mùa','kg'),('NVL006','FBN','Muối biển','kg'),('NVL007','FBN','Dầu ăn','lit'),('NVL008','FBN','Nấm đùi gà','kg');
INSERT IGNORE INTO DinhMucNVL(maMon,maNVL,dinhMuc) VALUES ('MA003','NVL002',0.250),('MA003','NVL003',0.035),('MA003','NVL004',0.020),('MA003','NVL005',0.120);
UPDATE MonAn SET trangThaiDinhMuc='DA_CO' WHERE maMon='MA003' AND EXISTS (SELECT 1 FROM DinhMucNVL WHERE maMon='MA003');
UPDATE MonAn SET hinhAnh='https://images.squarespace-cdn.com/content/v1/5ea5f3913b0ccf06d0ec2563/1654204754856-JP0QO8UG4WACJIKOPQ45/TSO_Iced%2BVietnamese%2BCoffee_4x5%2B%281%29.jpg?format=2500w' WHERE maMon='DU001';
UPDATE MonAn SET hinhAnh='https://cdn2.fptshop.com.vn/unsafe/Uploads/images/tin-tuc/163075/Originals/bac-xiu-2.jpg' WHERE maMon='DU002';
UPDATE MonAn SET hinhAnh='https://theseasonshouse.com/wp-content/uploads/2025/01/Tra-Dao-Cam-Sa-scaled.jpg' WHERE maMon='DU003';
UPDATE MonAn SET hinhAnh='https://bizweb.dktcdn.net/100/004/714/files/tra-sen-vang-2.jpg?v=1616733570700' WHERE maMon='DU004';
UPDATE MonAn SET hinhAnh='https://www.ariete.store/media/images/product/herocontent/520/spremuta-arancia-da091d7ba6aa3dbe5ce3c122d0664267.jpeg' WHERE maMon='DU005';
UPDATE MonAn SET hinhAnh='https://hips.hearstapps.com/hmg-prod/images/20200625-sinh-to-bo-ehg-11211-1597677043.jpg' WHERE maMon='DU006';
UPDATE MonAn SET hinhAnh='https://www.einfachbacken.de/sites/einfachbacken.de/files/styles/1946_1460/public/2025-01/Maracuja%20Limonade%202.jpg?h=4521fff0&itok=5FWMm44j' WHERE maMon='DU007';
UPDATE MonAn SET hinhAnh='https://owa.bestprice.vn/images/articles/uploads/nhung-cong-dung-doc-va-la-cua-dua-ben-tre-5719d3b08286d.jpg' WHERE maMon='DU008';
UPDATE MonAn SET hinhAnh='https://i.pinimg.com/1200x/df/36/d9/df36d9ad5511a7257972828f428d8bf6.jpg' WHERE maMon='TM001';
UPDATE MonAn SET hinhAnh='https://statics.vinpearl.com/vietnamese-three-color-dessert-02_1703249494.jpg' WHERE maMon='TM002';
UPDATE MonAn SET hinhAnh='https://savourthepho.com/wp-content/uploads/2025/08/Che-khuc-bach-3.jpg' WHERE maMon='TM003';
UPDATE MonAn SET hinhAnh='https://bizweb.dktcdn.net/thumb/grande/100/424/895/products/kem-dua-cocoo-nen2.png?v=1620205359493' WHERE maMon='TM004';
UPDATE MonAn SET hinhAnh='https://www.fackelmann.fr/cdn/shop/articles/panna-cotta-aux-fruits-de-la-passion-fackelmann-france.jpg?v=1649847273' WHERE maMon='TM005';
UPDATE MonAn SET hinhAnh='https://photo.znews.vn/w660/Uploaded/tmuitg/2017_08_06/Banh_chuoi_nuong_1.jpg' WHERE maMon='TM006';
UPDATE MonAn SET hinhAnh='https://runawayrice.com/wp-content/uploads/2018/03/a-Tofu-Pudding-Ginger-Syrup-Dau-Hu-Nuoc-Dung.jpg' WHERE maMon='TM007';
UPDATE MonAn SET hinhAnh='https://thumb.wikimedia.org/wikipedia/commons/thumb/5/5d/Mango_sticy_rice_%283859549574%29.jpg/330px-Mango_sticy_rice_%283859549574%29.jpg' WHERE maMon='TM008';
INSERT IGNORE INTO ThucDonChiNhanh(maChiNhanh,maMon) SELECT c.maChiNhanh,m.maMon FROM ChiNhanh c CROSS JOIN MonAn m WHERE c.maChuoi='FBN';

-- Bàn mẫu cho ba chi nhánh demo; không ghi đè bàn đã có.
INSERT IGNORE INTO Ban(maBan,maChiNhanh,soBan,tenBan,sucChua,khuVuc) VALUES ('C1-A01','CN01',1,'A01',4,'Trong nhà'),('C1-A02','CN01',2,'A02',2,'Trong nhà'),('C1-A03','CN01',3,'A03',4,'Trong nhà'),('C1-A04','CN01',4,'A04',6,'Trong nhà'),('C1-A05','CN01',5,'A05',4,'Trong nhà'),('C1-A06','CN01',6,'A06',4,'Trong nhà'),('C1-A07','CN01',7,'A07',6,'Trong nhà'),('C1-A08','CN01',8,'A08',2,'Trong nhà'),('C1-B01','CN01',9,'B01',4,'Ngoài trời'),('C1-B02','CN01',10,'B02',8,'Ngoài trời'),('C1-B03','CN01',11,'B03',4,'Ngoài trời'),('C1-B04','CN01',12,'B04',6,'Ngoài trời'),('C2-A01','CN02',1,'A01',4,'Trong nhà'),('C2-A02','CN02',2,'A02',2,'Trong nhà'),('C2-A03','CN02',3,'A03',4,'Trong nhà'),('C2-A04','CN02',4,'A04',6,'Trong nhà'),('C2-A05','CN02',5,'A05',4,'Trong nhà'),('C2-A06','CN02',6,'A06',4,'Trong nhà'),('C2-A07','CN02',7,'A07',6,'Trong nhà'),('C2-A08','CN02',8,'A08',2,'Trong nhà'),('C2-B01','CN02',9,'B01',4,'Ngoài trời'),('C2-B02','CN02',10,'B02',8,'Ngoài trời'),('C2-B03','CN02',11,'B03',4,'Ngoài trời'),('C2-B04','CN02',12,'B04',6,'Ngoài trời'),('C3-A01','CN03',1,'A01',4,'Trong nhà'),('C3-A02','CN03',2,'A02',2,'Trong nhà'),('C3-A03','CN03',3,'A03',4,'Trong nhà'),('C3-A04','CN03',4,'A04',6,'Trong nhà'),('C3-A05','CN03',5,'A05',4,'Trong nhà'),('C3-A06','CN03',6,'A06',4,'Trong nhà'),('C3-A07','CN03',7,'A07',6,'Trong nhà'),('C3-A08','CN03',8,'A08',2,'Trong nhà'),('C3-B01','CN03',9,'B01',4,'Ngoài trời'),('C3-B02','CN03',10,'B02',8,'Ngoài trời'),('C3-B03','CN03',11,'B03',4,'Ngoài trời'),('C3-B04','CN03',12,'B04',6,'Ngoài trời');

-- Nguồn ảnh minh họa (liên kết ngoài, không đóng gói ảnh của bên thứ ba):
-- MA003: https://oceanqueen.hk/blogs/recipes/pan-seared-barramundi-fillet-with-tomato-cannellini-bean-ragout-and-wilted-spinach-in-lemon-butter-sauce
-- MA005: https://fptshop.com.vn/tin-tuc/for-gamers/cach-lam-com-rang-1-194536
-- MA006: https://usa.lkk.com/en/recipes/umami-mushroom-hotpot
-- DU002: https://fptshop.com.vn/tin-tuc/dien-may/bac-xiu-163075
-- DU005: https://www.ariete.net/en/product/electric-juicer-with-lever-positano-ariete-413
-- DU007: https://www.einfachbacken.de/rezepte/maracuja-limonade-einfach-selber-machen
-- DU008: https://www.bestprice.vn/blog/diem-den-8/ben-tre-279/nhung-cong-dung-doc-va-la-cua-dua-ben-tre_2-1615.html
-- TM002: https://vinpearl.com/en/vietnamese-three-color-dessert-a-delight-for-the-senses
-- TM004: https://kemduacondao.com/kem-dua-con-dao-1
-- TM005: https://www.fackelmann.fr/blogs/recettes/recette-panna-cotta-aux-fruits-de-la-passion
-- TM006: https://znews.vn/cach-lam-banh-chuoi-nuong-post769179.html
-- TM007: https://runawayrice.com/desserts/tofu-pudding-with-ginger-syrup/
-- DU006: https://www.delish.com/cooking/recipe-ideas/a33082111/sinh-to-bo-recipe/
-- TM001: https://github.com/lybaonghi1912/restaurant-chain/blob/ba1f1dd136f10da5bfad1d178ac412eaf45ae3fd/database/seed.sql
-- DU001: https://www.thespiceodyssey.com/drink/vietnamese-iced-coffee
-- DU003: https://theseasonshouse.com/san-pham/tran-chau-olong-sen/
-- DU004: https://www.beemart.vn/cach-lam-tra-sen-vang-chuan-vi-highland-coffee
-- TM003: https://savourthepho.com/che-khuc-bach-recipe/
