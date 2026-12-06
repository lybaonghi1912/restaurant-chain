# Thực đơn mẫu khi cài mới

Cài mới từ `main` bằng `php database/setup.php` tự có 22 món và ảnh minh họa đã duyệt. Không cần thêm `--catalog=project-food-php` hoặc nhập SQL tay. Xem [các bước cài trên Laragon](BAT_DAU_DU_AN_NHOM.md).

Danh sách gồm 2 khai vị, 4 món chính, 8 đồ uống và 8 tráng miệng theo [Project-Food-PHP](https://github.com/penduricha/Project-Food-PHP/tree/b43e3d27654aa50a613616695bc1e972a120d6bb). Nguồn các ảnh minh họa được lưu trong `database/seed_project_food_php.sql`. Ảnh liên kết ngoài cần kết nối mạng; khi vận hành thật, thay bằng ảnh nhà hàng sở hữu hoặc được cấp phép.

Với máy đã có dữ liệu, kéo `main` và chạy `php database/migrate.php` để áp dụng migration còn thiếu. Chạy lại setup không nạp đè danh mục và không đổi mật khẩu đã có. Nếu muốn xem đúng danh mục mẫu trên máy đã có dữ liệu, dùng MySQL thử riêng thay vì xóa hoặc nhập đè database.
