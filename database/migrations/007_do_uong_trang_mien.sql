-- SD-19/SD-20: bổ sung hai nhóm thực đơn Đồ uống và Tráng miệng cho chuỗi FBN.
-- Món ăn dùng chung maNhom/maMon với bảng MonAn nên không thêm bảng mới (giữ 30 bảng nghiệp vụ).
-- Toàn bộ câu lệnh là INSERT IGNORE: chạy lại không nhân đôi dữ liệu và không ghi đè
-- giá/ảnh/trạng thái mà quản lý đã sửa trên database đang vận hành.
-- Trên database trống, migration tự bảo đảm chuỗi FBN tồn tại trước khi gắn nhóm món;
-- seed.sql chạy sau đó bổ sung chi nhánh và bật bán món tại từng chi nhánh.

INSERT IGNORE INTO ChuoiNhaHang (maChuoi, tenChuoi) VALUES ('FBN','F&B Nodes');

INSERT IGNORE INTO NhomMon (maNhom, maChuoi, tenNhom, moTa) VALUES
('DO_UONG','FBN','Đồ uống','Cà phê, trà, nước ép, sinh tố và đồ uống giải khát'),
('TRANG_MIEN','FBN','Tráng miệng','Bánh, chè, kem và món ngọt dùng sau bữa ăn');

-- Nguyên liệu pha chế và làm bánh; dùng tiếp cho định mức NVL và nghiệp vụ kho.
INSERT IGNORE INTO NguyenVatLieu (maNVL, maChuoi, tenNVL, donViTinh) VALUES
('NVL009','FBN','Cà phê hạt rang','kg'),
('NVL010','FBN','Sữa đặc','kg'),
('NVL011','FBN','Trà đen','kg'),
('NVL012','FBN','Đào ngâm','kg'),
('NVL013','FBN','Sả tươi','kg'),
('NVL014','FBN','Chanh dây','kg'),
('NVL015','FBN','Sữa tươi','lit'),
('NVL016','FBN','Đường cát','kg'),
('NVL017','FBN','Trứng gà','quả'),
('NVL018','FBN','Bột flan','kg'),
('NVL019','FBN','Dừa xiêm','quả'),
('NVL020','FBN','Kem tươi','lit'),
('NVL021','FBN','Gạo nếp','kg'),
('NVL022','FBN','Xoài chín','kg');

-- 8 món đồ uống. Ảnh minh họa nội bộ dạng SVG (không phụ thuộc mạng khi demo Docker).
INSERT IGNORE INTO MonAn (maMon, maNhom, tenMon, donGia, hinhAnh, moTa) VALUES
('DU001','DO_UONG','Cà phê sữa đá',35000,'assets/images/menu/ca-phe-sua-da.svg','Cà phê phin đậm vị, sữa đặc và đá viên.'),
('DU002','DO_UONG','Bạc xỉu',42000,'assets/images/menu/bac-xiu.svg','Cà phê sữa nhiều sữa, vị nhẹ và thơm béo.'),
('DU003','DO_UONG','Trà đào cam sả',55000,'assets/images/menu/tra-dao-cam-sa.svg','Trà đen ủ lạnh, đào ngâm, cam vàng và sả tươi.'),
('DU004','DO_UONG','Trà sen vàng',49000,'assets/images/menu/tra-sen-vang.svg','Trà oolong, hạt sen bùi và củ sen giòn.'),
('DU005','DO_UONG','Nước ép cam tươi',59000,'assets/images/menu/nuoc-ep-cam.svg','Cam sành vắt tươi, không thêm đường.'),
('DU006','DO_UONG','Sinh tố bơ',65000,'assets/images/menu/sinh-to-bo.svg','Bơ sáp xay cùng sữa tươi và sữa đặc.'),
('DU007','DO_UONG','Soda chanh dây',55000,'assets/images/menu/soda-chanh-day.svg','Soda mát lạnh, chanh dây chua ngọt.'),
('DU008','DO_UONG','Nước dừa tươi',45000,'assets/images/menu/nuoc-dua-tuoi.svg','Dừa xiêm nguyên trái, rót tại bàn.');

-- 8 món tráng miệng.
INSERT IGNORE INTO MonAn (maMon, maNhom, tenMon, donGia, hinhAnh, moTa) VALUES
('TM001','TRANG_MIEN','Bánh flan trứng',35000,'assets/images/menu/banh-flan.svg','Flan trứng mềm mịn, caramel đắng nhẹ.'),
('TM002','TRANG_MIEN','Chè ba màu',35000,'assets/images/menu/che-ba-mau.svg','Đậu xanh, đậu đỏ, thạch lá dứa và nước cốt dừa.'),
('TM003','TRANG_MIEN','Chè khúc bạch',45000,'assets/images/menu/che-khuc-bach.svg','Thạch sữa mát, nhãn tươi và hạnh nhân rang.'),
('TM004','TRANG_MIEN','Kem dừa trái',55000,'assets/images/menu/kem-dua.svg','Kem dừa trong trái dừa xiêm, rắc đậu phộng.'),
('TM005','TRANG_MIEN','Panna cotta chanh dây',49000,'assets/images/menu/panna-cotta.svg','Kem sữa kiểu Ý mềm mịn, sốt chanh dây chua dịu.'),
('TM006','TRANG_MIEN','Bánh chuối nướng',45000,'assets/images/menu/banh-chuoi-nuong.svg','Chuối sứ nướng dừa, dùng kèm nước cốt dừa.'),
('TM007','TRANG_MIEN','Tàu hũ nước đường',35000,'assets/images/menu/tau-hu.svg','Tàu hũ mềm, nước đường gừng ấm.'),
('TM008','TRANG_MIEN','Xôi xoài',59000,'assets/images/menu/xoi-xoai.svg','Xôi nếp dẻo, xoài chín và nước cốt dừa mặn ngọt.');

-- Bật bán tại mọi chi nhánh thuộc chuỗi FBN đang hoạt động (bỏ qua chi nhánh đã ngừng).
INSERT IGNORE INTO ThucDonChiNhanh (maChiNhanh, maMon)
SELECT c.maChiNhanh, m.maMon
FROM ChiNhanh c
CROSS JOIN MonAn m
JOIN NhomMon n ON n.maNhom = m.maNhom
WHERE c.maChuoi = 'FBN'
  AND c.trangThai = 'HOAT_DONG'
  AND n.maNhom IN ('DO_UONG','TRANG_MIEN');

-- Định mức minh họa cho một số món pha chế/làm bánh, đủ để module Định mức NVL hiển thị.
INSERT IGNORE INTO DinhMucNVL (maMon, maNVL, dinhMuc) VALUES
('DU001','NVL009',0.018),
('DU001','NVL010',0.020),
('DU001','NVL016',0.008),
('DU003','NVL011',0.006),
('DU003','NVL012',0.050),
('DU003','NVL013',0.015),
('DU003','NVL016',0.020),
('DU008','NVL019',1.000),
('TM001','NVL017',0.100),
('TM001','NVL015',0.120),
('TM001','NVL016',0.050),
('TM008','NVL021',0.120),
('TM008','NVL022',0.150);

UPDATE MonAn
SET trangThaiDinhMuc = 'DA_CO'
WHERE maMon IN ('DU001','DU003','DU008','TM001','TM008')
  AND EXISTS (SELECT 1 FROM DinhMucNVL d WHERE d.maMon = MonAn.maMon);
