# Demo theo Project-Food-PHP

Tùy chọn này dùng 22 món mẫu của [penduricha/Project-Food-PHP](https://github.com/penduricha/Project-Food-PHP/tree/b43e3d27654aa50a613616695bc1e972a120d6bb): 2 khai vị, 4 món chính, 8 đồ uống và 8 tráng miệng. Nó giữ nguyên mã, nhóm, tên, giá và đường dẫn ảnh từ bản tham chiếu, đồng thời giữ chức năng và dữ liệu nền của F&B Nodes (chi nhánh, bàn, định mức mẫu). Ảnh được tải từ nguồn gốc nên phụ thuộc vào mạng và máy chủ ảnh.

Dùng **một bản clone riêng** không có `config/database.php` và **một máy chủ MySQL thử riêng** chưa có database `restaurant_chain_scope_v2`. Kiểm tra host/port thử trước khi chạy, cấu hình `RESTAURANT_SETUP_HOST`, `RESTAURANT_SETUP_PORT`, `RESTAURANT_SETUP_USER` và `RESTAURANT_SETUP_PASSWORD` theo máy thử. Sau đó chạy:

```sh
php database/setup.php --catalog=project-food-php
```

Không dùng tùy chọn này để đổi dữ liệu của bản đang chạy. Thiết lập mặc định không thay đổi; muốn thử lại tùy chọn này hãy dùng bản clone và máy chủ thử mới.
