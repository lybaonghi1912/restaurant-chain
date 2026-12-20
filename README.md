# F&B Nodes | Quản lý chuỗi nhà hàng

Đồ án nhóm môn **Phát triển ứng dụng (2026)**, mô phỏng vận hành nhà hàng nhiều chi nhánh. Dự án có các module đặt bàn, thực đơn, gọi món, bếp, kho, nhân sự và báo cáo. Phần **Đặt bàn** cho phép khách gửi yêu cầu và theo dõi trạng thái mà không cần tài khoản; nhân viên xử lý yêu cầu theo chi nhánh được phân quyền.

**PHP 8.3 · MySQL 8.4 · PDO · HTML/CSS/JavaScript · Apache/Laragon**

[Clone và chạy thử](#clone-và-chạy-thử) · [Phần tôi phụ trách](#phần-tôi-phụ-trách) · [Kiểm thử và tài liệu](#kiểm-thử-và-tài-liệu)

## Phần tôi phụ trách

**Lý Bảo Nghi · Module Đặt bàn.** Đây là đồ án nhóm; các module khác do các thành viên phụ trách.

- Phát triển sáu luồng: **đặt trực tuyến, đặt tại quầy, hủy, tra cứu, xác nhận và theo dõi trạng thái**.
- Xây dựng kiểm tra bàn trống và phạm vi chi nhánh. Yêu cầu trực tuyến ở trạng thái chờ chưa giữ bàn; khi xác nhận, hệ thống kiểm tra bàn và khung giờ trước khi ghi nhận để hạn chế đặt trùng.
- Viết đặc tả, sơ đồ tuần tự và **44 ca kiểm thử thủ công** cho sáu chức năng. Bộ kiểm thử tự động của module được lưu riêng.

**Luồng demo:** Khách gửi yêu cầu → **Chờ xác nhận** → Nhân viên kiểm tra bàn và xác nhận → Khách tra cứu lại trạng thái.

## Clone và chạy thử

**Chuẩn bị:** Git và Laragon có Apache, PHP 8.3 và MySQL 8.4. Nếu không dùng Git, chọn **Code → Download ZIP**, giải nén vào thư mục web của Laragon và đặt tên thư mục dự án là `restaurant-chain`.

1. Mở PowerShell và clone vào thư mục web của Laragon. Đổi `C:\laragon\www` nếu Laragon được cài ở nơi khác.

   ```powershell
   Set-Location C:\laragon\www
   git clone https://github.com/lybaonghi1912/restaurant-chain.git
   Set-Location restaurant-chain
   ```

2. Trong Laragon, chọn **Start All**. Mở **Laragon Terminal** tại thư mục dự án và chạy lệnh dưới đây trên **môi trường demo riêng**, không trỏ vào database đang dùng. Làm theo lời nhắc để tạo tài khoản demo. Nếu MySQL dùng cấu hình khác mặc định, xem [hướng dẫn database](README_DATABASE.md) trước khi chạy.

   ```sh
   php database/setup.php
   ```

3. Mở `http://localhost/restaurant-chain/login.php`. Chọn **Đặt bàn** để gửi yêu cầu mẫu, rồi vào **Theo dõi đặt bàn**. Đăng nhập bằng tài khoản nhân viên demo do bộ cài tạo để thử kiểm tra bàn và xác nhận.

Repo dùng dữ liệu mẫu cho mục đích học tập. Không cần đăng nhập hosting hay dùng mật khẩu và dữ liệu thật.

## Kiểm thử và tài liệu

| Muốn xem | Tài liệu |
| --- | --- |
| Phạm vi, đặc tả và ca kiểm thử của phần Đặt bàn | [Tài liệu cá nhân](docs/dat-ban-ca-nhan/README_BAI_CA_NHAN.md) |
| Mã nguồn tổ chức theo controller, model và view | [Module Đặt bàn](modules/dat-ban/) |
| Kiểm thử tự động: dữ liệu sai, phân quyền, xác nhận, đặt trùng và giờ mở cửa | [Hướng dẫn kiểm thử](tests/dat-ban/README.md) |
| Schema, dữ liệu mẫu và cấu hình MySQL | [Tài liệu cơ sở dữ liệu](README_DATABASE.md) |
| Vai trò người dùng | [Tài liệu phân quyền](docs/PHAN_QUYEN.md) |
| Lịch sử triển khai module | [Pull request #12](https://github.com/lybaonghi1912/restaurant-chain/pull/12) |

Thông tin tích hợp và tài liệu cho thành viên mới: [hướng dẫn dự án nhóm](docs/BAT_DAU_DU_AN_NHOM.md) · [README kỹ thuật trước khi biên tập](https://github.com/lybaonghi1912/restaurant-chain/blob/8ab9d9e77b7d4c5927350c3502cbc474e9b45f06/README.md).

<details>
<summary>Bản đối chiếu mã từ hosting</summary>

Nhánh [`sync/hosting-20261220`](https://github.com/lybaonghi1912/restaurant-chain/tree/sync/hosting-20261220) giữ phần thay đổi mã nguồn đã rà từ bản hosting. Bộ kiểm thử Đặt bàn chạy thành công trên nhánh này; các module khác chưa được kiểm thử đầy đủ. Nhánh không chứa bản xuất database hosting, cấu hình riêng hay mật khẩu.

</details>
