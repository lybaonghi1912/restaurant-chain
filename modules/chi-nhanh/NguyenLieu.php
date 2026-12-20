<?php
declare(strict_types=1);
if (!defined('APP_ENTRY')) { http_response_code(404);exit; }

/** SD-17/18: nghiệp vụ nguyên liệu, theo cách tách Boundary/Control của nhóm. */
final class NguyenLieu
{
    public static function taoDieuChuyen(string $requestId,string $nvl,string $source,string $quantity,string $operation): array
    {
        return self::ghi(static fn(): array => ['maDieuChuyen'=>self::luuDieuChuyen($requestId,$nvl,$source,$quantity,$operation)],
            'Đã duyệt phiếu điều chuyển.', 'Chưa lưu được yêu cầu điều chuyển. Vui lòng thử lại.');
    }

    public static function duyetDieuChuyenCu(string $id): array
    {
        return self::ghi(static fn(): array => ['maDieuChuyen'=>self::luuDuyetCu($id)],
            'Đã duyệt phiếu điều chuyển.', 'Chưa duyệt được phiếu. Vui lòng thử lại.');
    }

    public static function taoNhapNCC(string $requestId,string $nvl,string $supplier,string $quantity,string $operation): array
    {
        return self::ghi(static fn(): array => ['maDonNhap'=>self::luuNhapNCC($requestId,$nvl,$supplier,$quantity,$operation)],
            'Đã lưu yêu cầu nhập nguyên liệu.', 'Chưa lưu được yêu cầu nhập nguyên liệu. Vui lòng thử lại.');
    }

    public static function huyPhieu(string $kind,string $id,string $reason,bool $confirmed): array
    {
        return self::ghi(static fn(): array => ['maYeuCau'=>self::luuHuy($kind,$id,$reason,$confirmed)],
            'Đã hủy phiếu.', 'Chưa hủy được phiếu. Vui lòng thử lại.');
    }

    public static function yeuCauChuChuoi(): array
    {
        $user=require_login();
        if ($user['maVaiTro']!=='CHU_CHUOI' || !can('transfer.approve')) { http_response_code(403);exit('Chỉ Chủ chuỗi được xử lý yêu cầu bổ sung nguyên liệu.'); }
        return $user;
    }

    // DECIMAL(18,3) được so sánh bằng số nguyên phần nghìn, không làm tròn float.
    public static function soLuongPhanNghin(string $value): int
    {
        if (!preg_match('/^(0|[1-9][0-9]{0,14})(?:\.([0-9]{1,3}))?$/D',$value,$m)) { throw new DomainException('Số lượng phải là số không âm, tối đa 3 chữ số thập phân; dùng dấu chấm để nhập phần lẻ.'); }
        return (int)$m[1]*1000+(int)str_pad($m[2] ?? '',3,'0');
    }

    public static function soLuongThapPhan(int $units): string
    {
        return intdiv($units,1000).'.'.str_pad((string)($units%1000),3,'0',STR_PAD_LEFT);
    }

    public static function danhSachYeuCau(): array
    {
        $scope=current_branch_id();
        $q=db()->prepare("SELECT y.maYeuCau,y.ngayTao,c.tenChiNhanh,p.lyDo
            FROM YeuCauNhapKho y JOIN ChiNhanh c ON c.maChiNhanh=y.maChiNhanh
            JOIN PhieuDeXuat p ON p.maPhieu=y.maPhieu
            WHERE y.trangThai='CHO_XU_LY' AND c.trangThai='HOAT_DONG' AND c.maChuoi='FBN'".
            ($scope!==null?' AND y.maChiNhanh=?':'').' ORDER BY y.ngayTao,y.maYeuCau');
        $q->execute($scope!==null?[$scope]:[]);return $q->fetchAll();
    }

    public static function chiTietYeuCau(string $id): ?array
    {
        $q=db()->prepare("SELECT y.*,c.tenChiNhanh,c.trangThai AS trangThaiChiNhanh,c.viDo,c.kinhDo,c.diaChi,p.lyDo
            FROM YeuCauNhapKho y JOIN ChiNhanh c ON c.maChiNhanh=y.maChiNhanh JOIN PhieuDeXuat p ON p.maPhieu=y.maPhieu
            WHERE y.maYeuCau=? AND c.maChuoi='FBN'");$q->execute([$id]);return $q->fetch() ?: null;
    }

    public static function nguyenLieuYeuCau(string $id): array
    {
        $q=db()->prepare("SELECT ct.maNVL,n.tenNVL,n.donViTinh,n.trangThai,ct.soLuong,
            COALESCE(a.daPhanBo,0)+COALESCE(b.daPhanBo,0) AS daPhanBo,
            GREATEST(ct.soLuong-COALESCE(a.daPhanBo,0)-COALESCE(b.daPhanBo,0),0) AS conThieu
            FROM YeuCauNhapKho y JOIN ChiTietDeXuat ct ON ct.maPhieu=y.maPhieu JOIN NguyenVatLieu n ON n.maNVL=ct.maNVL
            LEFT JOIN (SELECT t.maNVL,SUM(t.soLuongYeuCau) AS daPhanBo FROM DieuChuyenKho d
                JOIN ChiTietDieuChuyenKho t ON t.maDieuChuyen=d.maDieuChuyen
                WHERE d.maYeuCau=? AND d.trangThai IN ('CHO_XAC_NHAN_NGUON','DA_DUYET') GROUP BY t.maNVL) a ON a.maNVL=ct.maNVL
            LEFT JOIN (SELECT t.maNVL,SUM(t.soLuong) AS daPhanBo FROM DonNhapNCC d
                JOIN ChiTietDonNhapNCC t ON t.maDonNhap=d.maDonNhap WHERE d.maYeuCau=? AND d.trangThai='CHO_NHAP_HANG' GROUP BY t.maNVL) b ON b.maNVL=ct.maNVL
            WHERE y.maYeuCau=? ORDER BY ct.maNVL");$q->execute([$id,$id,$id]);return $q->fetchAll();
    }

    public static function nguonChiNhanh(array $request,string $nvl): array
    {
        $q=db()->prepare("SELECT s.*,COALESCE(a.camKet,0) AS camKet,
            GREATEST(s.tonConHan-COALESCE(a.camKet,0),0) AS khaDung FROM
            (SELECT c.maChiNhanh,c.tenChiNhanh,c.viDo,c.kinhDo,c.diaChi,SUM(l.soLuongTon) AS tonConHan,MIN(l.hanSuDung) AS hanGanNhat
             FROM TonKhoTheoLo l JOIN ChiNhanh c ON c.maChiNhanh=l.maChiNhanh
             WHERE l.maNVL=? AND c.maChiNhanh<>? AND c.maChuoi='FBN' AND c.trangThai='HOAT_DONG'
               AND l.trangThai='HOAT_DONG' AND l.hanSuDung>=CURRENT_DATE AND l.soLuongTon>0
             GROUP BY c.maChiNhanh,c.tenChiNhanh,c.viDo,c.kinhDo,c.diaChi) s
            LEFT JOIN (SELECT d.maChiNhanhNguon,SUM(t.soLuongYeuCau) AS camKet FROM DieuChuyenKho d
                JOIN ChiTietDieuChuyenKho t ON t.maDieuChuyen=d.maDieuChuyen
                WHERE t.maNVL=? AND d.trangThai='DA_DUYET' GROUP BY d.maChiNhanhNguon) a ON a.maChiNhanhNguon=s.maChiNhanh
            WHERE s.tonConHan>COALESCE(a.camKet,0) ORDER BY s.tenChiNhanh,s.maChiNhanh");
        $q->execute([$nvl,$request['maChiNhanh'],$nvl]);$rows=$q->fetchAll();
        foreach ($rows as &$row) {
            $row['khoangCach']=null;
            if ($request['viDo']!==null && $request['kinhDo']!==null && $row['viDo']!==null && $row['kinhDo']!==null) {
                $lat1=deg2rad((float)$request['viDo']);$lat2=deg2rad((float)$row['viDo']);
                $a=sin(($lat2-$lat1)/2)**2+cos($lat1)*cos($lat2)*sin(deg2rad((float)$row['kinhDo']-(float)$request['kinhDo'])/2)**2;
                $row['khoangCach']=round(6371*2*asin(sqrt(max(0,min(1,$a)))),1);
            }
        }unset($row);return $rows;
    }

    public static function lichSuDieuChuyen(?string $maYeuCau = null): array
    {
        $scope=current_branch_id();
        $q=db()->prepare("SELECT d.maDieuChuyen,d.maYeuCau,d.ngayTao,d.trangThai,d.lyDoTuChoi,d.maNguoiXacNhanNguon,d.ngayXacNhanNguon,d.maNguoiHuy,d.thoiGianHuy,d.lyDoHuy,h.hoTen AS nguoiHuy,v.hoTen AS nguoiDuyet,s.tenChiNhanh AS tenNguon,r.tenChiNhanh AS tenNhan,
            n.tenNVL,n.donViTinh,t.soLuongYeuCau FROM DieuChuyenKho d
            JOIN ChiNhanh s ON s.maChiNhanh=d.maChiNhanhNguon JOIN ChiNhanh r ON r.maChiNhanh=d.maChiNhanhNhan
            LEFT JOIN NhanVien v ON v.maNhanVien=d.maNguoiXacNhanNguon
            LEFT JOIN NhanVien h ON h.maNhanVien=d.maNguoiHuy
            JOIN ChiTietDieuChuyenKho t ON t.maDieuChuyen=d.maDieuChuyen JOIN NguyenVatLieu n ON n.maNVL=t.maNVL
            WHERE r.maChuoi='FBN'".($scope!==null?' AND d.maChiNhanhNhan=?':'').($maYeuCau!==null?' AND d.maYeuCau=?':'').' ORDER BY (d.trangThai=\'CHO_XAC_NHAN_NGUON\') DESC,d.ngayTao DESC,d.maDieuChuyen,t.maNVL'.($maYeuCau===null?' LIMIT 30':''));
        $params = $scope !== null ? [$scope] : [];
        if ($maYeuCau !== null) {
            $params[] = $maYeuCau;
        }
        $q->execute($params);return $q->fetchAll();
    }

    private static function kiemTraDuLieuPhuongAn(
        string $requestId,
        string $nvl,
        string $maNguon,
        string $quantity,
        string $operation
    ): int
    {
        if ($requestId === '' || strlen($requestId) > 20 ||
            $nvl === '' || strlen($nvl) > 10 ||
            $maNguon === '' || strlen($maNguon) > 10) {
            throw new DomainException('Mã yêu cầu, nguyên liệu hoặc nguồn cung không hợp lệ.');
        }
        if (!preg_match('/^[a-f0-9]{18}$/D', $operation)) {
            throw new DomainException('Mã thao tác không hợp lệ. Vui lòng mở lại biểu mẫu.');
        }
        $units = self::soLuongPhanNghin($quantity);
        if ($units <= 0) {
            throw new DomainException('Số lượng phải lớn hơn 0.');
        }
        return $units;
    }

    // Cả hai phương án và thao tác hủy đều khóa yêu cầu trước khi tính lượng còn thiếu.
    private static function khoaYeuCau(PDO $pdo, string $requestId): array
    {
        $query = $pdo->prepare('SELECT * FROM YeuCauNhapKho WHERE maYeuCau = ? FOR UPDATE');
        $query->execute([$requestId]);
        $request = $query->fetch();
        if (!$request) {
            throw new DomainException('Không tìm thấy yêu cầu bổ sung.');
        }
        return $request;
    }

    private static function kiemTraNguyenLieu(PDO $pdo, string $requestId, string $nvl, int $units): void
    {
        $query = $pdo->prepare('SELECT trangThai, maChuoi FROM NguyenVatLieu WHERE maNVL = ? FOR UPDATE');
        $query->execute([$nvl]);
        $material = $query->fetch();
        if (!$material || $material['trangThai'] !== 'HOAT_DONG' || $material['maChuoi'] !== 'FBN') {
            throw new DomainException('Nguyên liệu không tồn tại hoặc đã ngừng sử dụng.');
        }

        foreach (self::nguyenLieuYeuCau($requestId) as $line) {
            if ($line['maNVL'] !== $nvl) {
                continue;
            }
            if ($units > self::soLuongPhanNghin($line['conThieu'])) {
                throw new DomainException('Số lượng vượt phần còn thiếu của yêu cầu. Vui lòng tải lại thông tin.');
            }
            return;
        }
        throw new DomainException('Nguyên liệu không thuộc yêu cầu bổ sung này.');
    }

    private static function capNhatTrangThaiYeuCau(PDO $pdo, string $requestId): void
    {
        $status = 'DA_LAP_PHUONG_AN';
        foreach (self::nguyenLieuYeuCau($requestId) as $line) {
            if (self::soLuongPhanNghin($line['conThieu']) > 0) {
                $status = 'CHO_XU_LY';
                break;
            }
        }
        $query = $pdo->prepare('UPDATE YeuCauNhapKho SET trangThai = ? WHERE maYeuCau = ?');
        $query->execute([$status, $requestId]);
    }

    private static function luuDieuChuyen(string $requestId, string $nvl, string $source, string $quantity, string $operation): string
    {
        $user = self::yeuCauChuChuoi();
        $units = self::kiemTraDuLieuPhuongAn($requestId, $nvl, $source, $quantity, $operation);
        $id = 'DC' . $operation;
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $request = self::khoaYeuCau($pdo, $requestId);
            // Nếu gửi lại cùng biểu mẫu và cùng dữ liệu, trả về phiếu đã lưu.
            $timPhieu = $pdo->prepare(
                'SELECT d.maYeuCau, d.maChiNhanhNguon, d.trangThai, t.maNVL, t.soLuongYeuCau
                 FROM DieuChuyenKho d
                 JOIN ChiTietDieuChuyenKho t ON t.maDieuChuyen = d.maDieuChuyen
                 WHERE d.maDieuChuyen = ?'
            );
            $timPhieu->execute([$id]);
            $phieuDaLuu = $timPhieu->fetch();
            if ($phieuDaLuu) {
                if ($phieuDaLuu['trangThai'] !== 'DA_DUYET') {
                    throw new DomainException('Phiếu của thao tác này chưa được duyệt hoặc đã bị hủy. Vui lòng xem lịch sử.');
                }
                $cungDuLieu = $phieuDaLuu['maYeuCau'] === $requestId
                    && $phieuDaLuu['maChiNhanhNguon'] === $source
                    && $phieuDaLuu['maNVL'] === $nvl
                    && self::soLuongPhanNghin($phieuDaLuu['soLuongYeuCau']) === $units;
                if (!$cungDuLieu) {
                    throw new DomainException('Thao tác này đã được sử dụng. Vui lòng mở lại biểu mẫu.');
                }
                $pdo->commit();
                return $id;
            }

            if ($request['maChiNhanh'] === $source) {
                throw new DomainException('Chi nhánh cung cấp phải khác chi nhánh nhận.');
            }
            $docChiNhanh = $pdo->prepare(
                'SELECT maChiNhanh, trangThai, maChuoi FROM ChiNhanh
                 WHERE maChiNhanh IN (?, ?) ORDER BY maChiNhanh FOR UPDATE'
            );
            $docChiNhanh->execute([$request['maChiNhanh'], $source]);
            $haiChiNhanh = $docChiNhanh->fetchAll();
            if (count($haiChiNhanh) !== 2) {
                throw new DomainException('Chi nhánh cung cấp hoặc chi nhánh nhận không tồn tại.');
            }
            foreach ($haiChiNhanh as $chiNhanh) {
                if ($chiNhanh['maChuoi'] !== 'FBN' || $chiNhanh['trangThai'] !== 'HOAT_DONG') {
                    throw new DomainException('Chi nhánh cung cấp và chi nhánh nhận phải đang hoạt động trong chuỗi.');
                }
            }
            self::kiemTraNguyenLieu($pdo, $requestId, $nvl, $units);
            // Khóa các lô trước phiếu điều chuyển để tính tồn còn hạn trừ lượng đã duyệt.
            $loKho = $pdo->prepare(
                'SELECT soLuongTon, trangThai, (hanSuDung >= CURRENT_DATE) AS conHan
                 FROM TonKhoTheoLo WHERE maChiNhanh = ? AND maNVL = ?
                 ORDER BY maChiNhanh, maLo FOR UPDATE'
            );
            $loKho->execute([$source, $nvl]);
            $tonConHan = 0;
            foreach ($loKho->fetchAll() as $lot) {
                if ($lot['trangThai'] === 'HOAT_DONG' && (int)$lot['conHan'] === 1) {
                    $tonConHan += self::soLuongPhanNghin($lot['soLuongTon']);
                }
            }

            $phieuDaDuyet = $pdo->prepare(
                "SELECT t.soLuongYeuCau
                 FROM DieuChuyenKho d
                 JOIN ChiTietDieuChuyenKho t ON t.maDieuChuyen = d.maDieuChuyen
                 WHERE d.maChiNhanhNguon = ? AND t.maNVL = ? AND d.trangThai = 'DA_DUYET'
                 ORDER BY d.maDieuChuyen FOR UPDATE"
            );
            $phieuDaDuyet->execute([$source, $nvl]);
            $daCamKet = 0;
            foreach ($phieuDaDuyet->fetchAll() as $line) {
                $daCamKet += self::soLuongPhanNghin($line['soLuongYeuCau']);
            }
            if ($units > max(0, $tonConHan - $daCamKet)) {
                throw new DomainException('Chi nhánh cung cấp không đủ tồn kho còn hạn có thể điều chuyển.');
            }

            $deXuat = $pdo->prepare('SELECT lyDo FROM PhieuDeXuat WHERE maPhieu = ?');
            $deXuat->execute([$request['maPhieu']]);
            $reason = $deXuat->fetchColumn();
            $maChuChuoi = $user['maNhanVien'];
            $phieu = $pdo->prepare(
                "INSERT INTO DieuChuyenKho
                 (maDieuChuyen, maYeuCau, maChiNhanhNhan, maChiNhanhNguon, maNguoiTao, lyDo,
                  trangThai, maNguoiXacNhanNguon, ngayXacNhanNguon)
                 VALUES (?, ?, ?, ?, ?, ?, 'DA_DUYET', ?, NOW())"
            );
            $phieu->execute([$id, $requestId, $request['maChiNhanh'], $source, $maChuChuoi, $reason, $maChuChuoi]);
            $chiTiet = $pdo->prepare(
                'INSERT INTO ChiTietDieuChuyenKho (maDieuChuyen, maNVL, soLuongYeuCau) VALUES (?, ?, ?)'
            );
            $chiTiet->execute([$id, $nvl, self::soLuongThapPhan($units)]);
            self::capNhatTrangThaiYeuCau($pdo, $requestId);
            $pdo->commit();
            return $id;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }
    }

    private static function luuDuyetCu(string $id): string
    {
        $user=self::yeuCauChuChuoi();
        if (!preg_match('/^[A-Za-z0-9]{1,20}$/D',$id)) { throw new DomainException('Mã phiếu không hợp lệ.'); }
        $pdo=db();$q=$pdo->prepare('SELECT * FROM DieuChuyenKho WHERE maDieuChuyen=?');$q->execute([$id]);$initial=$q->fetch();
        if (!$initial) { throw new DomainException('Không tìm thấy phiếu điều chuyển.'); }
        $pdo->beginTransaction();
        try {
            $q=$pdo->prepare('SELECT * FROM YeuCauNhapKho WHERE maYeuCau=? FOR UPDATE');$q->execute([$initial['maYeuCau']]);$request=$q->fetch();
            if (!$request || $request['maChiNhanh']!==$initial['maChiNhanhNhan']) { throw new DomainException('Yêu cầu gốc không còn phù hợp.'); }
            $q=$pdo->prepare('SELECT maChiNhanh,trangThai,maChuoi FROM ChiNhanh WHERE maChiNhanh IN (?,?) ORDER BY maChiNhanh FOR UPDATE');$q->execute([$initial['maChiNhanhNguon'],$initial['maChiNhanhNhan']]);$branches=$q->fetchAll();
            if (count($branches)!==2) { throw new DomainException('Chi nhánh cung cấp hoặc nhận không còn tồn tại.'); }
            foreach ($branches as $b) { if ($b['trangThai']!=='HOAT_DONG' || $b['maChuoi']!=='FBN') { throw new DomainException('Hai chi nhánh phải đang hoạt động trong chuỗi.'); } }
            $q=$pdo->prepare('SELECT * FROM ChiTietDieuChuyenKho WHERE maDieuChuyen=? ORDER BY maNVL');$q->execute([$id]);$details=$q->fetchAll();
            if (!$details) { throw new DomainException('Phiếu chưa có nguyên liệu.'); }
            $stock=[];
            foreach ($details as $line) {
                $q=$pdo->prepare('SELECT trangThai,maChuoi FROM NguyenVatLieu WHERE maNVL=? FOR UPDATE');$q->execute([$line['maNVL']]);$m=$q->fetch();
                if (!$m || $m['trangThai']!=='HOAT_DONG' || $m['maChuoi']!=='FBN') { throw new DomainException('Nguyên liệu đã ngừng sử dụng hoặc không thuộc chuỗi.'); }
                $q=$pdo->prepare('SELECT soLuongTon,trangThai,(hanSuDung>=CURRENT_DATE) AS conHan FROM TonKhoTheoLo WHERE maChiNhanh=? AND maNVL=? ORDER BY maChiNhanh,maLo FOR UPDATE');$q->execute([$initial['maChiNhanhNguon'],$line['maNVL']]);$total=0;
                foreach ($q->fetchAll() as $lot) { if ($lot['trangThai']==='HOAT_DONG' && (int)$lot['conHan']===1) { $total+=self::soLuongPhanNghin($lot['soLuongTon']); } }
                $stock[$line['maNVL']]=$total;
            }
            $q=$pdo->prepare('SELECT * FROM DieuChuyenKho WHERE maDieuChuyen=? FOR UPDATE');$q->execute([$id]);$current=$q->fetch();
            if (!$current || $current['maYeuCau']!==$initial['maYeuCau'] || $current['maChiNhanhNguon']!==$initial['maChiNhanhNguon'] || $current['maChiNhanhNhan']!==$initial['maChiNhanhNhan']) { throw new DomainException('Phiếu đã thay đổi. Vui lòng tải lại.'); }
            if ($current['trangThai']==='DA_DUYET') { $pdo->commit();return $id; }
            if ($current['trangThai']!=='CHO_XAC_NHAN_NGUON') { throw new DomainException('Chỉ được duyệt phiếu còn chờ xác nhận.'); }
            $lines=[];foreach (self::nguyenLieuYeuCau($initial['maYeuCau']) as $line) { $lines[$line['maNVL']]=$line; }
            foreach ($details as $line) {
                $m=$line['maNVL'];$amount=self::soLuongPhanNghin($line['soLuongYeuCau']);
                if ($amount<=0 || !isset($lines[$m]) || self::soLuongPhanNghin($lines[$m]['daPhanBo'])>self::soLuongPhanNghin($lines[$m]['soLuong'])) { throw new DomainException('Lượng điều chuyển không phù hợp với yêu cầu gốc.'); }
                $q=$pdo->prepare("SELECT t.soLuongYeuCau FROM DieuChuyenKho d JOIN ChiTietDieuChuyenKho t ON t.maDieuChuyen=d.maDieuChuyen WHERE d.maChiNhanhNguon=? AND t.maNVL=? AND d.trangThai IN ('DA_DUYET') ORDER BY d.maDieuChuyen FOR UPDATE");$q->execute([$initial['maChiNhanhNguon'],$m]);$committed=0;
                foreach ($q->fetchAll() as $row) { $committed+=self::soLuongPhanNghin($row['soLuongYeuCau']); }
                if ($amount>max(0,$stock[$m]-$committed)) { throw new DomainException('Chi nhánh cung cấp không đủ tồn còn hạn để duyệt phiếu.'); }
            }
            $pdo->prepare("UPDATE DieuChuyenKho SET trangThai='DA_DUYET',maNguoiXacNhanNguon=?,ngayXacNhanNguon=NOW() WHERE maDieuChuyen=? AND trangThai='CHO_XAC_NHAN_NGUON'")->execute([$user['maNhanVien'],$id]);
            self::capNhatTrangThaiYeuCau($pdo, $initial['maYeuCau']);
            $pdo->commit();return $id;
        } catch (Throwable $error) { if ($pdo->inTransaction()) { $pdo->rollBack(); }throw $error; }
    }

    // Yêu cầu nhập từ nhà cung cấp.
    public static function nhaCungCap(string $nvl): array
    {
        $q=db()->prepare("SELECT n.maNCC,n.tenNCC,n.soDienThoai,n.email,n.diaChi FROM NhaCungCap n
            JOIN NhaCungCapNguyenLieu m ON m.maNCC=n.maNCC
            WHERE m.maNVL=? AND n.trangThai='HOAT_DONG' AND m.trangThai='HOAT_DONG' ORDER BY n.tenNCC,n.maNCC");
        $q->execute([$nvl]);return $q->fetchAll();
    }

    public static function lichSuNhapNCC(?string $maYeuCau = null): array
    {
        $scope=current_branch_id();
        $q=db()->prepare("SELECT d.maDonNhap,d.maYeuCau,d.ngayTao,d.trangThai,d.maNguoiHuy,d.thoiGianHuy,d.lyDoHuy,h.hoTen AS nguoiHuy,n.tenNCC,c.tenChiNhanh,
            v.tenNVL,v.donViTinh,t.soLuong FROM DonNhapNCC d
            LEFT JOIN NhanVien h ON h.maNhanVien=d.maNguoiHuy
            JOIN NhaCungCap n ON n.maNCC=d.maNCC JOIN ChiNhanh c ON c.maChiNhanh=d.maChiNhanh
            JOIN ChiTietDonNhapNCC t ON t.maDonNhap=d.maDonNhap JOIN NguyenVatLieu v ON v.maNVL=t.maNVL
            WHERE c.maChuoi='FBN'".($scope!==null?' AND d.maChiNhanh=?':'').($maYeuCau!==null?' AND d.maYeuCau=?':'').' ORDER BY d.ngayTao DESC,d.maDonNhap,t.maNVL'.($maYeuCau===null?' LIMIT 30':''));
        $params = $scope !== null ? [$scope] : [];
        if ($maYeuCau !== null) {
            $params[] = $maYeuCau;
        }
        $q->execute($params);return $q->fetchAll();
    }

    private static function luuNhapNCC(string $requestId, string $nvl, string $supplier, string $quantity, string $operation): string
    {
        $user = self::yeuCauChuChuoi();
        $units = self::kiemTraDuLieuPhuongAn($requestId, $nvl, $supplier, $quantity, $operation);
        $id = 'DN' . $operation;
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $request = self::khoaYeuCau($pdo, $requestId);
            $timPhieu = $pdo->prepare(
                'SELECT d.maYeuCau, d.maNCC, d.trangThai, t.maNVL, t.soLuong
                 FROM DonNhapNCC d
                 JOIN ChiTietDonNhapNCC t ON t.maDonNhap = d.maDonNhap
                 WHERE d.maDonNhap = ?'
            );
            $timPhieu->execute([$id]);
            $phieuDaLuu = $timPhieu->fetch();
            if ($phieuDaLuu) {
                if ($phieuDaLuu['trangThai'] !== 'CHO_NHAP_HANG') {
                    throw new DomainException('Phiếu của thao tác này đã hủy. Vui lòng mở lại biểu mẫu để lập phiếu mới.');
                }
                $cungDuLieu = $phieuDaLuu['maYeuCau'] === $requestId
                    && $phieuDaLuu['maNCC'] === $supplier
                    && $phieuDaLuu['maNVL'] === $nvl
                    && self::soLuongPhanNghin($phieuDaLuu['soLuong']) === $units;
                if (!$cungDuLieu) {
                    throw new DomainException('Thao tác này đã được sử dụng. Vui lòng mở lại biểu mẫu.');
                }
                $pdo->commit();
                return $id;
            }

            $docChiNhanhNhan = $pdo->prepare('SELECT trangThai, maChuoi FROM ChiNhanh WHERE maChiNhanh = ? FOR UPDATE');
            $docChiNhanhNhan->execute([$request['maChiNhanh']]);
            $chiNhanhNhan = $docChiNhanhNhan->fetch();
            if (!$chiNhanhNhan || $chiNhanhNhan['maChuoi'] !== 'FBN' || $chiNhanhNhan['trangThai'] !== 'HOAT_DONG') {
                throw new DomainException('Chi nhánh nhận không tồn tại hoặc đã ngừng hoạt động.');
            }
            self::kiemTraNguyenLieu($pdo, $requestId, $nvl, $units);
            $nhaCungCap = $pdo->prepare('SELECT trangThai FROM NhaCungCap WHERE maNCC = ? FOR UPDATE');
            $nhaCungCap->execute([$supplier]);
            if ($nhaCungCap->fetchColumn() !== 'HOAT_DONG') {
                throw new DomainException('Nhà cung cấp không tồn tại hoặc đã ngừng hoạt động.');
            }

            $nguonNguyenLieu = $pdo->prepare(
                'SELECT trangThai FROM NhaCungCapNguyenLieu WHERE maNCC = ? AND maNVL = ? FOR UPDATE'
            );
            $nguonNguyenLieu->execute([$supplier, $nvl]);
            if ($nguonNguyenLieu->fetchColumn() !== 'HOAT_DONG') {
                throw new DomainException('Nhà cung cấp không cung cấp nguyên liệu này hoặc đã ngừng cung cấp.');
            }

            $deXuat = $pdo->prepare('SELECT lyDo FROM PhieuDeXuat WHERE maPhieu = ?');
            $deXuat->execute([$request['maPhieu']]);
            $reason = $deXuat->fetchColumn();
            $phieu = $pdo->prepare(
                "INSERT INTO DonNhapNCC
                 (maDonNhap, maYeuCau, maChiNhanh, maNCC, maNguoiLap, ghiChu, trangThai)
                 VALUES (?, ?, ?, ?, ?, ?, 'CHO_NHAP_HANG')"
            );
            $phieu->execute([$id, $requestId, $request['maChiNhanh'], $supplier, $user['maNhanVien'], $reason]);
            $chiTiet = $pdo->prepare(
                'INSERT INTO ChiTietDonNhapNCC (maDonNhap, maNVL, soLuong) VALUES (?, ?, ?)'
            );
            $chiTiet->execute([$id, $nvl, self::soLuongThapPhan($units)]);
            self::capNhatTrangThaiYeuCau($pdo, $requestId);
            $pdo->commit();
            return $id;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }
    }


    // Hủy phương án đã lập.
    public static function loaiPhieu(string $kind): array
    {
        return match ($kind) {
            'transfer' => [
                'bang' => 'DieuChuyenKho',
                'cotMaPhieu' => 'maDieuChuyen',
                'cotChiNhanh' => 'maChiNhanhNhan',
                'trangThaiChoPhepHuy' => 'DA_DUYET',
                'tenPhieu' => 'phiếu điều chuyển',
            ],
            'supplier' => [
                'bang' => 'DonNhapNCC',
                'cotMaPhieu' => 'maDonNhap',
                'cotChiNhanh' => 'maChiNhanh',
                'trangThaiChoPhepHuy' => 'CHO_NHAP_HANG',
                'tenPhieu' => 'yêu cầu nhập từ nhà cung cấp',
            ],
            default=>throw new DomainException('Loại phiếu không hợp lệ.')
        };
    }

    public static function chiTietPhieu(string $kind, string $id): array
    {
        self::yeuCauChuChuoi();
        $loaiPhieu = self::loaiPhieu($kind);
        $table = $loaiPhieu['bang'];
        $key = $loaiPhieu['cotMaPhieu'];
        $branchKey = $loaiPhieu['cotChiNhanh'];
        if (!preg_match('/^[A-Za-z0-9]{1,20}$/D', $id)) {
            throw new DomainException('Mã phiếu không hợp lệ.');
        }
        $pdo = db();
        $docPhieu = $pdo->prepare("SELECT d.*,c.tenChiNhanh FROM $table d JOIN ChiNhanh c ON c.maChiNhanh=d.$branchKey WHERE d.$key=? AND c.maChuoi='FBN'");
        $docPhieu->execute([$id]);
        $phieu = $docPhieu->fetch();
        if (!$phieu) {
            throw new DomainException('Không tìm thấy phiếu trong chuỗi.');
        }
        if ($kind === 'transfer') {
            $sql='SELECT t.maNVL,n.tenNVL,n.donViTinh,t.soLuongYeuCau AS soLuong FROM ChiTietDieuChuyenKho t JOIN NguyenVatLieu n ON n.maNVL=t.maNVL WHERE t.maDieuChuyen=? ORDER BY t.maNVL';
        } else {
            $sql='SELECT t.maNVL,n.tenNVL,n.donViTinh,t.soLuong FROM ChiTietDonNhapNCC t JOIN NguyenVatLieu n ON n.maNVL=t.maNVL WHERE t.maDonNhap=? ORDER BY t.maNVL';
        }
        $docNguyenLieu = $pdo->prepare($sql);
        $docNguyenLieu->execute([$id]);
        $phieu['details'] = $docNguyenLieu->fetchAll();
        return $phieu;
    }

    // Module hiện chỉ lập phương án, chưa có xuất/nhận hàng gắn với mã phiếu.
    // Khi nhóm nối quy trình thực hiện kho, phải kiểm tra chứng từ thực hiện tại đây
    // trong cùng giao dịch; không suy diễn từ tổng tồn kho hay ngày giao dịch.
    private static function luuHuy(string $kind, string $id, string $reason, bool $confirmed): string
    {
        $user = self::yeuCauChuChuoi();
        $loaiPhieu = self::loaiPhieu($kind);
        $table = $loaiPhieu['bang'];
        $key = $loaiPhieu['cotMaPhieu'];
        $branchKey = $loaiPhieu['cotChiNhanh'];
        $allowed = $loaiPhieu['trangThaiChoPhepHuy'];
        $reason = trim($reason);
        if (!$confirmed) {
            throw new DomainException('Vui lòng xác nhận phiếu chưa xuất hoặc nhận hàng.');
        }
        if ($reason === '' || mb_strlen($reason, 'UTF-8') > 500) {
            throw new DomainException('Nhập lý do hủy từ 1 đến 500 ký tự.');
        }
        $initial = self::chiTietPhieu($kind, $id);
        $pdo = db();
        $pdo->beginTransaction();
        try {
            // Khóa cùng yêu cầu như hai luồng tạo: tính lại lượng phân bổ được tuần tự hóa.
            $request = self::khoaYeuCau($pdo, $initial['maYeuCau']);
            $maYeuCau = $request['maYeuCau'];
            $khoaPhieu = $pdo->prepare("SELECT * FROM $table WHERE $key=? FOR UPDATE");
            $khoaPhieu->execute([$id]);
            $current = $khoaPhieu->fetch();
            if (!$current || $current['maYeuCau'] !== $maYeuCau || $current[$branchKey] !== $request['maChiNhanh']) {
                throw new DomainException('Phiếu đã thay đổi. Vui lòng tải lại.');
            }
            if ($current['trangThai'] === 'DA_HUY') {
                $pdo->commit();
                return $maYeuCau;
            }
            if ($kind === 'transfer' && $current['trangThai'] === 'CHO_XAC_NHAN_NGUON') {
                $tuChoi = $pdo->prepare(
                    "UPDATE DieuChuyenKho SET trangThai='TU_CHOI', lyDoTuChoi=?,
                     maNguoiXacNhanNguon=?, ngayXacNhanNguon=NOW() WHERE maDieuChuyen=?"
                );
                $tuChoi->execute([$reason, $user['maNhanVien'], $id]);
                self::capNhatTrangThaiYeuCau($pdo, $maYeuCau);
                $pdo->commit();
                return $maYeuCau;
            }
            if ($current['trangThai'] !== $allowed) {
                throw new DomainException('Trạng thái hiện tại không cho phép hủy phiếu này.');
            }
            $capNhatPhieu = $pdo->prepare("UPDATE $table SET trangThai='DA_HUY',maNguoiHuy=?,thoiGianHuy=NOW(),lyDoHuy=? WHERE $key=? AND trangThai=?");
            $capNhatPhieu->execute([$user['maNhanVien'], $reason, $id, $allowed]);
            if ($capNhatPhieu->rowCount() !== 1) {
                throw new DomainException('Phiếu đã thay đổi. Vui lòng tải lại.');
            }
            self::capNhatTrangThaiYeuCau($pdo, $maYeuCau);
            $pdo->commit();
            return $maYeuCau;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }
    }

    private static function ghi(callable $congViec,string $thongBao,string $loiMayChu): array
    {
        try {
            return ['ok'=>true,'code'=>'OK','message'=>$thongBao,'data'=>$congViec()];
        } catch (DomainException $loi) {
            return ['ok'=>false,'code'=>'VALIDATION_ERROR','message'=>$loi->getMessage(),'data'=>[]];
        } catch (PDOException $loi) {
            error_log('FBN nguyen-lieu: '.$loi->getMessage());
            return ['ok'=>false,'code'=>'SERVER_ERROR','message'=>$loiMayChu,'data'=>[]];
        }
    }
}
