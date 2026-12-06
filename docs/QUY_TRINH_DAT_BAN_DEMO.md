# Đặt bàn: quy tắc và quy trình demo

1. **Kiểm tra sức chứa trước khi đặt:** Chọn chi nhánh, giờ đến, số khách. Hết bàn phù hợp thì web không tạo yêu cầu, có thể gợi ý giờ khác. Còn bàn không có nghĩa là đã giữ bàn; chờ nhân viên gán và xác nhận.
2. **Chống trùng:** Hai khách khác nhau có thể gửi yêu cầu cùng giờ, nhưng chỉ một đơn được gán vào cùng bàn trong thời gian bị trùng. Web chặn yêu cầu trùng số điện thoại, chi nhánh và giờ nếu đơn cũ còn hiệu lực. Nếu cần hai bàn thật, khách liên hệ chi nhánh; không dùng chức năng tại quầy để đặt trước.
3. **Đơn chưa gán bàn:** Khách tra cứu bằng số điện thoại và mã đặt bàn, có thể tự đổi số khách hoặc hủy. Nhân viên thấy thay đổi, phải tải lại nếu phiên bản trên màn hình đã cũ.
4. **Đơn đã gán bàn:** Khách liên hệ chi nhánh. Nhân viên giữ bàn hiện tại nếu phù hợp, hoặc đổi sang bàn phù hợp khác trên cùng đơn. Chỉ hủy vì tăng số khách không đủ chỗ sau khi đã thống nhất với khách.
5. **Thông báo email:** Không bắt buộc. Hiện hỗ trợ thông báo khi xác nhận hoặc hủy bằng thao tác. Chế độ demo lưu bản thử, không gửi thật. Tự hết hạn vẫn xem trên trang tra cứu; việc gửi email thật cần cấu hình thư của máy chủ. Đơn vẫn có hiệu lực khi gửi mail lỗi.
6. **Nhân viên đổi giờ và số khách:** Khách đồng ý giờ mới rồi nhân viên sửa trên cùng mã. Kiểm tra số khách mới ở giờ mới. Đơn đang chờ vẫn chờ; đơn đã xác nhận chỉ bỏ chỗ cũ khi đã giữ được chỗ mới. Nếu giờ mới không phù hợp thì không lưu và không tự hủy đơn.
7. **Đến nhầm chi nhánh:** Kiểm tra chỗ tại chi nhánh khách đang đứng. Có chỗ và khách đồng ý thì tiếp nhận tại quầy; sau đó báo chi nhánh gốc để chi nhánh đó hủy đơn cũ. Nếu hết bàn thì cho khách chọn chờ hoặc quay về chi nhánh gốc nếu đơn còn hiệu lực. Không hủy đơn gốc khi khách chưa chọn ăn ở chỗ mới; không cho nhân viên sửa/hủy đơn chéo chi nhánh.

## Chạy bản thử

Cài mới: `php database/setup.php`. Máy thử đã có dữ liệu: `php database/migrate.php` để thêm migration 011, không cần nạp lại thực đơn.

Email mặc định ở chế độ thử `RESTAURANT_BOOKING_MAIL_MODE=capture`, dùng thư mục ngoài web (tùy chọn `RESTAURANT_BOOKING_MAIL_CAPTURE_DIR`). Khi muốn cho máy chủ gửi thật, cấu hình PHP mail transport, `RESTAURANT_BOOKING_MAIL_FROM` và `RESTAURANT_BOOKING_MAIL_MODE=mail`. Tắt bằng `off`. Hotline tra cứu lấy từ thông tin chi nhánh hoặc biến `RESTAURANT_BOOKING_HOTLINE_CN01` (tương tự cho các mã khác).
