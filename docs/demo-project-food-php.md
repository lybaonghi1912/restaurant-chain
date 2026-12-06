# Demo theo Project-Food-PHP

Tùy chọn này dùng 22 món mẫu của [penduricha/Project-Food-PHP](https://github.com/penduricha/Project-Food-PHP/tree/b43e3d27654aa50a613616695bc1e972a120d6bb): 2 khai vị, 4 món chính, 8 đồ uống và 8 tráng miệng. Nó giữ nguyên mã, nhóm, tên và giá từ bản tham chiếu; ảnh minh họa được chọn lại cho đúng món, đồng thời giữ chức năng và dữ liệu nền của F&B Nodes (chi nhánh, bàn, định mức mẫu). Ảnh là liên kết minh họa từ bên ngoài, có ghi nguồn trong `database/seed_project_food_php.sql`; khi demo cần kết nối mạng. Khi vận hành thật, thay bằng ảnh nhà hàng sở hữu hoặc được cấp phép.

Dùng **một bản clone riêng** không có `config/database.php` và **một máy chủ MySQL thử riêng** chưa có database `restaurant_chain_scope_v2`. Kiểm tra host/port thử trước khi chạy, cấu hình `RESTAURANT_SETUP_HOST`, `RESTAURANT_SETUP_PORT`, `RESTAURANT_SETUP_USER` và `RESTAURANT_SETUP_PASSWORD` theo máy thử. Sau đó chạy:

```sh
php database/setup.php --catalog=project-food-php
```

Không dùng tùy chọn này để đổi dữ liệu của bản đang chạy. Thiết lập mặc định không thay đổi; muốn thử lại tùy chọn này hãy dùng bản clone và máy chủ thử mới.
