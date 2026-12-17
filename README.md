# F&B Nodes | Hệ thống quản lý chuỗi nhà hàng

Dự án nhóm môn Phát triển ứng dụng, mô phỏng hoạt động của một chuỗi nhà hàng nhiều chi nhánh. Khách có thể đặt bàn trực tuyến và theo dõi yêu cầu mà không cần tài khoản. Nhân viên tiếp nhận yêu cầu theo chi nhánh, kiểm tra bàn phù hợp và xác nhận hoặc hủy đặt bàn.

## Phần phụ trách của Lý Bảo Nghi

- Phụ trách module **Đặt bàn**: đặt trực tuyến, đặt tại quầy, hủy, tra cứu, xác nhận và theo dõi trạng thái.
- Xây dựng luồng kiểm tra bàn và phân quyền theo chi nhánh. Yêu cầu trực tuyến chờ xác nhận chưa giữ bàn; khi xác nhận, hệ thống kiểm tra bàn khả dụng trước khi ghi nhận để hạn chế trùng bàn.
- Chuẩn bị đặc tả, sơ đồ tuần tự và ca kiểm thử cho các luồng đặt bàn, gồm cả dữ liệu không hợp lệ và xung đột khi xác nhận bàn.

Đây là dự án nhóm. Các phần khác của hệ thống do các thành viên phụ trách.

## Công nghệ

PHP 8.3 · MySQL 8.4 · PDO · HTML/CSS/JavaScript · Apache/Laragon. Module đặt bàn tổ chức theo MVC (controller, model và view).

## Chạy thử trên máy

1. Đặt repository trong thư mục `www/restaurant-chain` của Laragon. Bật Apache và MySQL.
2. Mở terminal tại thư mục dự án và chạy:
   ```bash
   php database/setup.php
   ```
3. Chọn mật khẩu demo dùng riêng trên máy khi được hỏi. Mở `http://localhost/restaurant-chain/login.php`.
4. Thử luồng khách: chọn **Đặt bàn**, tạo yêu cầu rồi dùng **Theo dõi đặt bàn** để kiểm tra trạng thái. Để thử luồng nhân viên, đăng nhập bằng tài khoản phục vụ do bộ cài tạo, rồi vào **Quản lý đặt bàn** để xem và xử lý yêu cầu.

Dùng dữ liệu mẫu khi demo. Không đưa mật khẩu, cấu hình riêng hoặc bản sao dữ liệu thật lên GitHub.

## Xem thêm

- [Mô tả module, luồng demo và cấu trúc mã nguồn](docs/dat-ban-ca-nhan/README_BAI_CA_NHAN.md)
- [Hướng dẫn chạy bộ kiểm thử đặt bàn](tests/dat-ban/README.md)
- [Tài liệu cơ sở dữ liệu](README_DATABASE.md) và [phân quyền](docs/PHAN_QUYEN.md)
- [Pull request triển khai module đặt bàn](https://github.com/lybaonghi1912/restaurant-chain/pull/12)
