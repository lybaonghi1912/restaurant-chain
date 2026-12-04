<?php
declare(strict_types=1);
if (!defined('APP_ENTRY')) { http_response_code(404); exit; }

/** Lỗi nghiệp vụ theo mẫu NhanSuLoi/DinhMucLoi của nhóm. */
final class ChiNhanhLoi extends RuntimeException
{
    public function __construct(public readonly string $ma, string $thongBao)
    {
        parent::__construct($thongBao);
    }
}

/**
 * ChiNhanh — SD-13–16, theo cách tách Control/Boundary của phần nhân sự.
 * Dùng db(), require_permission() và transaction chung; không tạo PDO riêng.
 * Phương thức ghi trả ['ok', 'code', 'message', 'data'] theo hợp đồng của nhóm.
 * Các câu SQL, kiểm tra liên kết và thứ tự khóa giữ từ bản đã triển khai.
 */
final class ChiNhanh
{
    public static function them(array $duLieu): array
    {
        require_permission('branches.manage');
        $duLieu += ['tenChiNhanh'=>'','diaChi'=>'','soDienThoai'=>'','soBan'=>'1','sucChua'=>'4'];
        return self::ghi(
            static fn(): array => ['maChiNhanh'=>self::luuMoi($duLieu)],
            'Thêm chi nhánh thành công.',
            'Chưa lưu được chi nhánh. Vui lòng thử lại.'
        );
    }

    public static function sua(string $maChiNhanh, array $duLieu): array
    {
        require_permission('branches.manage');
        $duLieu += ['tenChiNhanh'=>'','diaChi'=>'','soDienThoai'=>'','maQuanLy'=>'','soBan'=>'1','sucChua'=>'4'];
        return self::ghi(static function() use ($maChiNhanh,$duLieu): array {
            self::luuCapNhat($maChiNhanh,$duLieu);
            return ['maChiNhanh'=>$maChiNhanh];
        }, 'Cập nhật chi nhánh thành công.', 'Chưa lưu được thay đổi. Vui lòng thử lại.');
    }

    public static function ngungHoatDong(string $maChiNhanh): array
    {
        require_permission('branches.manage');
        $ketQua=self::ghi(
            static fn(): array => ['maChiNhanh'=>$maChiNhanh,'daThayDoi'=>self::luuNgungHoatDong($maChiNhanh)],
            'Chi nhánh đã ngừng hoạt động.',
            'Chưa thể ngừng hoạt động chi nhánh. Vui lòng thử lại.'
        );
        if ($ketQua['ok'] && !$ketQua['data']['daThayDoi']) {
            $ketQua['message']='Chi nhánh này đã ngừng hoạt động trước đó.';
        }
        return $ketQua;
    }

    // SD-14: dữ liệu chỉ đọc, dùng kết nối PDO chung của dự án.
    public static function danhSach(): array
    {
        require_permission('branches.view');
        return db()->query('SELECT c.maChiNhanh,c.tenChiNhanh,c.diaChi,c.soDienThoai,c.trangThai,
            n.hoTen AS tenQuanLy,
            (SELECT COUNT(*) FROM Ban b WHERE b.maChiNhanh=c.maChiNhanh) AS soBan
            FROM ChiNhanh c LEFT JOIN NhanVien n ON n.maNhanVien=c.maQuanLy
            ORDER BY c.maChiNhanh')->fetchAll();
    }

    public static function chiTiet(string $maChiNhanh): ?array
    {
        require_permission('branches.view');
        $query=db()->prepare('SELECT c.maChiNhanh,c.tenChiNhanh,c.diaChi,c.soDienThoai,c.trangThai,c.maQuanLy,
            n.hoTen AS tenQuanLy,n.soDienThoai AS dienThoaiQuanLy,
            (SELECT COUNT(*) FROM Ban b WHERE b.maChiNhanh=c.maChiNhanh) AS soBan,
            (SELECT COUNT(*) FROM Ban b WHERE b.maChiNhanh=c.maChiNhanh AND b.trangThai<>\'NGUNG\') AS soBanSuDung
            FROM ChiNhanh c LEFT JOIN NhanVien n ON n.maNhanVien=c.maQuanLy
            WHERE c.maChiNhanh=?');
        $query->execute([$maChiNhanh]);
        $branch=$query->fetch();
        if (!$branch) { return null; }
        $menu = db()->prepare(
            "SELECT m.maMon, m.tenMon, COALESCE(t.giaBan, m.donGia) AS giaBan,
                    t.trangThai, m.trangThai AS trangThaiMon
             FROM ThucDonChiNhanh t JOIN MonAn m ON m.maMon = t.maMon
             WHERE t.maChiNhanh = ? ORDER BY m.tenMon, m.maMon"
        );
        $menu->execute([$maChiNhanh]);
        $branch['thucDon'] = $menu->fetchAll();
        return $branch;
    }

    public static function danhSachMon(): array
    {
        require_permission('branches.manage');
        return db()->query("SELECT m.maMon,m.tenMon,m.donGia FROM MonAn m JOIN NhomMon n ON n.maNhom=m.maNhom WHERE m.trangThai='HOAT_DONG' AND n.maChuoi='FBN' ORDER BY m.tenMon,m.maMon")->fetchAll();
    }

    public static function thucDonSua(string $id): array
    {
        require_permission('branches.manage');
        $q=db()->prepare("SELECT m.maMon,m.tenMon,m.donGia,m.trangThai FROM MonAn m JOIN NhomMon n ON n.maNhom=m.maNhom
            LEFT JOIN ThucDonChiNhanh t ON t.maMon=m.maMon AND t.maChiNhanh=?
            WHERE n.maChuoi='FBN' AND (m.trangThai='HOAT_DONG' OR t.trangThai='DANG_BAN') ORDER BY m.tenMon,m.maMon");
        $q->execute([$id]);return $q->fetchAll();
    }

    // Thêm và Cập nhật dùng chung các quy tắc kiểm tra thông tin chi nhánh.
    private static function kiemTraThongTin(array $input): array
    {
        $name = trim($input['tenChiNhanh']);
        $address = trim($input['diaChi']);
        $phone = trim($input['soDienThoai']);
        $tables = filter_var($input['soBan'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 100],
        ]);
        $capacity = filter_var($input['sucChua'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 20],
        ]);

        if ($name === '' || mb_strlen($name) > 100) {
            throw new ChiNhanhLoi('VALIDATION_ERROR', 'Tên chi nhánh phải có từ 1 đến 100 ký tự.');
        }
        if ($address === '' || mb_strlen($address) > 255) {
            throw new ChiNhanhLoi('VALIDATION_ERROR', 'Địa chỉ phải có từ 1 đến 255 ký tự.');
        }
        if (!preg_match('/^0[0-9]{9,10}$/D', $phone)) {
            throw new ChiNhanhLoi('VALIDATION_ERROR', 'Số điện thoại phải gồm 10 hoặc 11 chữ số và bắt đầu bằng 0.');
        }
        if ($tables === false || $capacity === false) {
            throw new ChiNhanhLoi('VALIDATION_ERROR', 'Số bàn phải từ 1 đến 100 và sức chứa phải từ 1 đến 20 người.');
        }

        return [$name, $address, $phone, $tables, $capacity];
    }

    private static function luuMoi(array $input): string
    {
        [$tenChiNhanh, $diaChi, $soDienThoai, $soBan, $sucChua] = self::kiemTraThongTin($input);
        $menu = self::docThucDon($input, false);
        $pdo = db();
        $pdo->beginTransaction();
        try {
            // Khóa chuỗi để hai người không thể tạo cùng một tên chi nhánh đồng thời.
            $maChuoi = $pdo->query("SELECT maChuoi FROM ChuoiNhaHang WHERE maChuoi = 'FBN' FOR UPDATE")->fetchColumn();
            if ($maChuoi === false) {
                throw new ChiNhanhLoi('VALIDATION_ERROR', 'Chưa có thông tin chuỗi nhà hàng FBN.');
            }

            $kiemTraTrungTen = $pdo->prepare(
                'SELECT maChiNhanh FROM ChiNhanh WHERE maChuoi = ? AND TRIM(tenChiNhanh) = ? LIMIT 1'
            );
            $kiemTraTrungTen->execute([$maChuoi, $tenChiNhanh]);
            if ($kiemTraTrungTen->fetchColumn() !== false) {
                throw new ChiNhanhLoi('CONFLICT', 'Tên chi nhánh đã tồn tại trong chuỗi. Vui lòng nhập tên khác.');
            }

            $maChiNhanh = 'CN' . strtoupper(bin2hex(random_bytes(4)));
            $themChiNhanh = $pdo->prepare(
                "INSERT INTO ChiNhanh (maChiNhanh, tenChiNhanh, diaChi, soDienThoai, maChuoi, trangThai)
                 VALUES (?, ?, ?, ?, ?, 'HOAT_DONG')"
            );
            $themChiNhanh->execute([$maChiNhanh, $tenChiNhanh, $diaChi, $soDienThoai, $maChuoi]);

            $themBan = $pdo->prepare('INSERT INTO Ban (maBan, maChiNhanh, soBan, tenBan, sucChua) VALUES (?, ?, ?, ?, ?)');
            for ($soThuTu = 1; $soThuTu <= $soBan; $soThuTu++) {
                $maBan = 'B' . strtoupper(bin2hex(random_bytes(4)));
                $themBan->execute([$maBan, $maChiNhanh, $soThuTu, 'Bàn ' . $soThuTu, $sucChua]);
            }

            self::capNhatThucDon($pdo, $maChiNhanh, $menu);
            $pdo->commit();
            return $maChiNhanh;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }
    }

    public static function danhSachQuanLy(string $id): array
    {
        require_permission('branches.manage');
        $query = db()->prepare(
            "SELECT maNhanVien, hoTen
             FROM NhanVien
             WHERE maChiNhanh = ? AND maVaiTro = 'QUAN_LY' AND trangThai = 'DANG_LAM'
             ORDER BY hoTen"
        );
        $query->execute([$id]);
        return $query->fetchAll();
    }

    private static function luuCapNhat(string $maChiNhanh, array $input): void
    {
        [$tenChiNhanh, $diaChi, $soDienThoai, $soBanMoi, $sucChua] = self::kiemTraThongTin($input);
        $menu = self::docThucDon($input, true);
        $maQuanLy = $input['maQuanLy'] === '' ? null : $input['maQuanLy'];
        $pdo = db();
        $pdo->beginTransaction();
        try {
            // Use the same chain lock as creation before checking for duplicate branch names.
            $pdo->query("SELECT maChuoi FROM ChuoiNhaHang WHERE maChuoi = 'FBN' FOR UPDATE")->fetchColumn();
            $chiNhanh = self::khoaChiNhanh($pdo, $maChiNhanh);
            if ($chiNhanh['trangThai'] !== 'HOAT_DONG') {
                throw new ChiNhanhLoi('CONFLICT', 'Chi nhánh đã ngừng hoạt động, không thể cập nhật.');
            }

            $kiemTraTrungTen = $pdo->prepare(
                'SELECT maChiNhanh FROM ChiNhanh WHERE maChuoi = ? AND TRIM(tenChiNhanh) = ? AND maChiNhanh <> ? LIMIT 1'
            );
            $kiemTraTrungTen->execute([$chiNhanh['maChuoi'], $tenChiNhanh, $maChiNhanh]);
            if ($kiemTraTrungTen->fetchColumn() !== false) {
                throw new ChiNhanhLoi('CONFLICT', 'Tên chi nhánh đã tồn tại ở chi nhánh khác.');
            }

            if ($maQuanLy !== null) {
                $kiemTraQuanLy = $pdo->prepare(
                    "SELECT maNhanVien
                     FROM NhanVien
                     WHERE maNhanVien = ? AND maChiNhanh = ?
                       AND maVaiTro = 'QUAN_LY' AND trangThai = 'DANG_LAM'
                     FOR UPDATE"
                );
                $kiemTraQuanLy->execute([$maQuanLy, $maChiNhanh]);
                if ($kiemTraQuanLy->fetchColumn() === false) {
                    throw new ChiNhanhLoi('VALIDATION_ERROR', 'Quản lý phải là nhân viên quản lý đang làm tại chính chi nhánh này.');
                }
            }

            self::capNhatSoBan($pdo, $maChiNhanh, $soBanMoi, $sucChua);
            $capNhat = $pdo->prepare(
                'UPDATE ChiNhanh
                 SET tenChiNhanh = ?, diaChi = ?, soDienThoai = ?, maQuanLy = ?
                 WHERE maChiNhanh = ?'
            );
            $capNhat->execute([$tenChiNhanh, $diaChi, $soDienThoai, $maQuanLy, $maChiNhanh]);
            if ($menu !== null) {
                self::capNhatThucDon($pdo, $maChiNhanh, $menu);
            }
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }
    }

    // null means a profile-only update; an explicit empty list pauses all assigned dishes.
    private static function capNhatThucDon(PDO $pdo, string $maChiNhanh, array $menu): void
    {
        if (count($menu) > 1000) {
            throw new ChiNhanhLoi('VALIDATION_ERROR', 'Danh sách món ăn không hợp lệ.');
        }
        foreach ($menu as $id) {
            if (!is_string($id) || $id === '' || strlen($id) > 10) {
                throw new ChiNhanhLoi('VALIDATION_ERROR', 'Món ăn được chọn không hợp lệ.');
            }
        }
        $menu = array_values(array_unique($menu));
        if ($menu) {
            // Lock catalog rows before branch-menu rows, as catalog maintenance does.
            $marks = implode(',', array_fill(0, count($menu), '?'));
            $valid = $pdo->prepare(
                "SELECT m.maMon, m.trangThai FROM MonAn m JOIN NhomMon n ON n.maNhom = m.maNhom
                 WHERE n.maChuoi = 'FBN' AND m.maMon IN ($marks) ORDER BY m.maMon FOR UPDATE"
            );
            $valid->execute($menu);
            $catalog = $valid->fetchAll(PDO::FETCH_KEY_PAIR);
        } else {
            $catalog = [];
        }

        $rows = $pdo->prepare('SELECT maMon, trangThai FROM ThucDonChiNhanh WHERE maChiNhanh = ? ORDER BY maMon FOR UPDATE');
        $rows->execute([$maChiNhanh]);
        $current = $rows->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach ($menu as $dish) {
            if (!isset($catalog[$dish]) ||
                ($catalog[$dish] !== 'HOAT_DONG' && ($current[$dish] ?? '') !== 'DANG_BAN')) {
                throw new ChiNhanhLoi('CONFLICT', 'Có món ăn không còn hoạt động. Vui lòng chọn lại thực đơn.');
            }
        }

        $selected = array_fill_keys($menu, true);
        $pause = $pdo->prepare("UPDATE ThucDonChiNhanh SET trangThai = 'TAM_NGUNG' WHERE maChiNhanh = ? AND maMon = ?");
        foreach ($current as $dish => $state) {
            if ($state === 'DANG_BAN' && !isset($selected[$dish])) {
                $pause->execute([$maChiNhanh, $dish]);
            }
        }
        $activate = $pdo->prepare(
            "INSERT INTO ThucDonChiNhanh (maChiNhanh, maMon, trangThai) VALUES (?, ?, 'DANG_BAN')
             ON DUPLICATE KEY UPDATE trangThai = 'DANG_BAN'"
        );
        foreach ($menu as $dish) {
            if (($current[$dish] ?? '') !== 'DANG_BAN') {
                // Do not change giaBan. Reactivated rows retain their branch override.
                $activate->execute([$maChiNhanh, $dish]);
            }
        }
    }

    private static function docThucDon(array $input, bool $choPhepBoQua): ?array
    {
        $menu = array_key_exists('menu', $input) ? $input['menu'] : ($choPhepBoQua ? null : []);
        if ($menu === null && $choPhepBoQua) {
            return null;
        }
        if (!is_array($menu)) {
            throw new ChiNhanhLoi('VALIDATION_ERROR', 'Danh sách món ăn không hợp lệ.');
        }
        return $menu;
    }

    private static function capNhatSoBan(PDO $pdo, string $maChiNhanh, int $soBanMoi, int $sucChua): void
    {
        $docBan = $pdo->prepare(
            'SELECT maBan, soBan, trangThai FROM Ban WHERE maChiNhanh = ? ORDER BY soBan FOR UPDATE'
        );
        $docBan->execute([$maChiNhanh]);
        $danhSachBan = $docBan->fetchAll();
        $banDangSuDung = array_filter($danhSachBan, static fn(array $ban): bool => $ban['trangThai'] !== 'NGUNG');
        $soBanHienTai = count($banDangSuDung);

        if ($soBanMoi < $soBanHienTai) {
            $soBanCanNgung = $soBanHienTai - $soBanMoi;
            $banCoTheNgung = [];
            $kiemTraDatBan = $pdo->prepare(
                "SELECT maDatBan FROM DatBan
                 WHERE maBan = ? AND trangThai IN ('DA_XAC_NHAN', 'DANG_PHUC_VU')
                   AND (trangThai = 'DANG_PHUC_VU' OR thoiGianKetThucDuKien > NOW())
                 FOR UPDATE"
            );
            $kiemTraDon = $pdo->prepare(
                "SELECT maDon FROM DonGoiMon WHERE maBan = ? AND trangThai = 'DANG_PHUC_VU' FOR UPDATE"
            );

            // Ưu tiên ngừng bàn có số thứ tự lớn. Chỉ ngừng bàn trống, không có đơn hoặc lịch đặt.
            foreach (array_reverse($banDangSuDung) as $ban) {
                if ($ban['trangThai'] !== 'TRONG') {
                    continue;
                }
                $kiemTraDatBan->execute([$ban['maBan']]);
                $coLichDat = $kiemTraDatBan->fetchAll();
                $kiemTraDon->execute([$ban['maBan']]);
                $coDonDangMo = $kiemTraDon->fetchAll();
                if (!$coLichDat && !$coDonDangMo) {
                    $banCoTheNgung[] = $ban['maBan'];
                }
                if (count($banCoTheNgung) === $soBanCanNgung) {
                    break;
                }
            }

            if (count($banCoTheNgung) < $soBanCanNgung) {
                throw new ChiNhanhLoi('CONFLICT', 'Không thể giảm số bàn: có bàn đang phục vụ hoặc có lịch đặt còn hiệu lực.');
            }
            $ngungBan = $pdo->prepare("UPDATE Ban SET trangThai = 'NGUNG' WHERE maBan = ? AND maChiNhanh = ?");
            foreach ($banCoTheNgung as $maBan) {
                $ngungBan->execute([$maBan, $maChiNhanh]);
            }
            return;
        }

        if ($soBanMoi === $soBanHienTai) {
            return;
        }

        // Khi tăng, dùng lại bàn đã ngừng trước. Chỉ tạo mới nếu vẫn thiếu.
        $soBanCanThem = $soBanMoi - $soBanHienTai;
        $moLaiBan = $pdo->prepare("UPDATE Ban SET trangThai = 'TRONG' WHERE maBan = ? AND maChiNhanh = ?");
        foreach ($danhSachBan as $ban) {
            if ($ban['trangThai'] === 'NGUNG' && $soBanCanThem > 0) {
                $moLaiBan->execute([$ban['maBan'], $maChiNhanh]);
                $soBanCanThem--;
            }
        }

        $soThuTu = $danhSachBan ? max(array_column($danhSachBan, 'soBan')) + 1 : 1;
        $themBan = $pdo->prepare('INSERT INTO Ban (maBan, maChiNhanh, soBan, tenBan, sucChua) VALUES (?, ?, ?, ?, ?)');
        while ($soBanCanThem > 0) {
            $maBan = 'B' . strtoupper(bin2hex(random_bytes(4)));
            $themBan->execute([$maBan, $maChiNhanh, $soThuTu, 'Bàn ' . $soThuTu, $sucChua]);
            $soThuTu++;
            $soBanCanThem--;
        }
    }

    private static function khoaChiNhanh(PDO $pdo, string $maChiNhanh): array
    {
        // Cập nhật và ngừng hoạt động khóa theo cùng thứ tự: chuỗi rồi đến chi nhánh.
        $pdo->query("SELECT maChuoi FROM ChuoiNhaHang WHERE maChuoi = 'FBN' FOR UPDATE")->fetchColumn();
        $docChiNhanh = $pdo->prepare(
            'SELECT maChiNhanh, maChuoi, trangThai FROM ChiNhanh WHERE maChiNhanh = ? FOR UPDATE'
        );
        $docChiNhanh->execute([$maChiNhanh]);
        $chiNhanh = $docChiNhanh->fetch();
        if (!$chiNhanh || $chiNhanh['maChuoi'] !== 'FBN') {
            throw new ChiNhanhLoi('NOT_FOUND', 'Không tìm thấy chi nhánh.');
        }
        return $chiNhanh;
    }

    private static function luuNgungHoatDong(string $maChiNhanh): bool
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $chiNhanh = self::khoaChiNhanh($pdo, $maChiNhanh);
            if ($chiNhanh['trangThai'] === 'NGUNG') {
                $pdo->commit();
                return false;
            }

            // Khóa bàn trước đơn/lịch đặt như hợp đồng R02/R04.
            $khoaBan = $pdo->prepare('SELECT maBan FROM Ban WHERE maChiNhanh = ? ORDER BY maBan FOR UPDATE');
            $khoaBan->execute([$maChiNhanh]);
            $khoaBan->fetchAll();

            $kiemTraNhanVien = $pdo->prepare(
                "SELECT maNhanVien FROM NhanVien WHERE maChiNhanh = ? AND trangThai = 'DANG_LAM' FOR UPDATE"
            );
            $kiemTraNhanVien->execute([$maChiNhanh]);
            if ($kiemTraNhanVien->fetchAll()) {
                throw new ChiNhanhLoi('CONFLICT', 'Chưa thể ngừng hoạt động: chi nhánh còn nhân viên đang làm việc.');
            }

            $kiemTraDonHang = $pdo->prepare(
                "SELECT maDon FROM DonGoiMon WHERE maChiNhanh = ? AND trangThai = 'DANG_PHUC_VU' FOR UPDATE"
            );
            $kiemTraDonHang->execute([$maChiNhanh]);
            if ($kiemTraDonHang->fetchAll()) {
                throw new ChiNhanhLoi('CONFLICT', 'Chưa thể ngừng hoạt động: chi nhánh còn đơn hàng chưa hoàn tất.');
            }

            $kiemTraLichDat = $pdo->prepare(
                "SELECT maDatBan FROM DatBan
                 WHERE maChiNhanh = ? AND (
                     trangThai = 'DANG_PHUC_VU'
                     OR (trangThai IN ('CHO_XAC_NHAN', 'DA_XAC_NHAN')
                         AND COALESCE(thoiGianKetThucDuKien, thoiGianDen) >= NOW())
                 )
                 FOR UPDATE"
            );
            $kiemTraLichDat->execute([$maChiNhanh]);
            if ($kiemTraLichDat->fetchAll()) {
                throw new ChiNhanhLoi('CONFLICT', 'Chưa thể ngừng hoạt động: chi nhánh còn yêu cầu đặt bàn hoặc lịch đặt còn hiệu lực.');
            }

            // These plans remain open until resolved; do not silently cancel them.
            $donNCC = $pdo->prepare(
                "SELECT maDonNhap FROM DonNhapNCC WHERE maChiNhanh = ?
                 AND trangThai = 'CHO_NHAP_HANG' ORDER BY maDonNhap LIMIT 1 FOR UPDATE"
            );
            $donNCC->execute([$maChiNhanh]);
            if (($maDon = $donNCC->fetchColumn()) !== false) {
                throw new ChiNhanhLoi('CONFLICT', 'Chưa thể ngừng hoạt động: đơn nhà cung cấp ' . $maDon . ' đang chờ nhập hàng.');
            }
            $dieuChuyen = $pdo->prepare(
                "SELECT maDieuChuyen FROM DieuChuyenKho
                 WHERE (maChiNhanhNguon = ? OR maChiNhanhNhan = ?)
                   AND trangThai IN ('CHO_XAC_NHAN_NGUON', 'DA_DUYET')
                 ORDER BY maDieuChuyen LIMIT 1 FOR UPDATE"
            );
            $dieuChuyen->execute([$maChiNhanh, $maChiNhanh]);
            if (($maPhieu = $dieuChuyen->fetchColumn()) !== false) {
                throw new ChiNhanhLoi('CONFLICT', 'Chưa thể ngừng hoạt động: phiếu điều chuyển ' . $maPhieu . ' chưa xử lý xong.');
            }

            $ngungChiNhanh = $pdo->prepare(
                "UPDATE ChiNhanh SET trangThai = 'NGUNG' WHERE maChiNhanh = ? AND trangThai = 'HOAT_DONG'"
            );
            $ngungChiNhanh->execute([$maChiNhanh]);
            $pdo->commit();
            return true;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }
    }

    // Các phương thức nghiệp vụ ở trên giữ transaction và rollback của từng thao tác.
    private static function ghi(callable $congViec, string $thongBao, string $loiMayChu): array
    {
        try {
            return self::ketQua(true,'OK',$thongBao,$congViec());
        } catch (ChiNhanhLoi $loi) {
            return self::ketQua(false,$loi->ma,$loi->getMessage());
        } catch (Throwable $loi) {
            error_log('FBN chi-nhanh: '.$loi->getMessage());
            return self::ketQua(false,'SERVER_ERROR',$loiMayChu);
        }
    }

    private static function ketQua(bool $ok, string $code, string $message, array $data = []): array
    {
        return ['ok'=>$ok,'code'=>$code,'message'=>$message,'data'=>$data];
    }
}
