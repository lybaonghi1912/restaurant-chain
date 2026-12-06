# Đặt bàn: quy tắc và quy trình demo

1. **Kiểm tra sức chứa trước khi đặt:** Chọn chi nhánh, giờ đến, số khách. Hết bàn phù hợp thì web không tạo yêu cầu, có thể gợi ý giờ khác. Còn bàn không có nghĩa là đã giữ bàn; chờ nhân viên gán và xác nhận.
2. **Chống trùng:** Hai khách khác nhau có thể gửi yêu cầu cùng giờ, nhưng chỉ một đơn được gán vào cùng bàn trong thời gian bị trùng. Web chặn yêu cầu trùng số điện thoại, chi nhánh và giờ nếu đơn cũ còn hiệu lực. Nếu cần hai bàn thật, khách liên hệ chi nhánh; không dùng chức năng tại quầy để đặt trước.
3. **Đơn chưa gán bàn:** Khách tra cứu bằng số điện thoại và mã đặt bàn, có thể tự đổi số khách hoặc hủy. Nhân viên thấy thay đổi, phải tải lại nếu phiên bản trên màn hình đã cũ.
4. **Đơn đã gán bàn:** Khách liên hệ chi nhánh. Nhân viên giữ bàn hiện tại nếu phù hợp, hoặc đổi sang bàn phù hợp khác trên cùng đơn. Nếu không còn bàn phù hợp, giữ nguyên đơn. Khi khách yêu cầu hủy, dùng nút Hủy đặt bàn và ghi lý do.
5. **Thông báo email:** Không bắt buộc. Hiện hỗ trợ thông báo khi xác nhận hoặc hủy bằng thao tác. Chế độ demo lưu bản thử, không gửi thật. Tự hết hạn vẫn xem trên trang tra cứu; việc gửi email thật cần cấu hình thư của máy chủ. Đơn vẫn có hiệu lực khi gửi mail lỗi.
6. **Nhân viên đổi giờ và số khách:** Khách đồng ý giờ mới rồi nhân viên sửa trên cùng mã. Kiểm tra số khách mới ở giờ mới. Đơn đang chờ vẫn chờ; đơn đã xác nhận chỉ bỏ chỗ cũ khi đã giữ được chỗ mới. Nếu giờ mới không phù hợp thì không lưu và không tự hủy đơn.
7. **Đến nhầm chi nhánh:** Kiểm tra chỗ tại chi nhánh khách đang đứng. Có chỗ và khách đồng ý thì tiếp nhận tại quầy; sau đó báo chi nhánh gốc để chi nhánh đó hủy đơn cũ. Nếu hết bàn thì cho khách chọn chờ hoặc quay về chi nhánh gốc nếu đơn còn hiệu lực. Không hủy đơn gốc khi khách chưa chọn ăn ở chỗ mới; không cho nhân viên sửa/hủy đơn chéo chi nhánh.

## Chạy bản thử

Cài mới: `php database/setup.php`. Máy thử đã có dữ liệu: `php database/migrate.php` để thêm migration 011, không cần nạp lại thực đơn.

Email mặc định ở chế độ thử `RESTAURANT_BOOKING_MAIL_MODE=capture`, dùng thư mục ngoài web (tùy chọn `RESTAURANT_BOOKING_MAIL_CAPTURE_DIR`). Khi muốn cho máy chủ gửi thật, cấu hình PHP mail transport, `RESTAURANT_BOOKING_MAIL_FROM` và `RESTAURANT_BOOKING_MAIL_MODE=mail`. Tắt bằng `off`. Hotline tra cứu lấy từ thông tin chi nhánh hoặc biến `RESTAURANT_BOOKING_HOTLINE_CN01` (tương tự cho các mã khác).

## Gửi email thật qua SMTP

Dùng PHP có extension cURL hỗ trợ SMTP/TLS và bộ chứng chỉ CA hợp lệ. Thiết lập biến môi trường ở máy chủ (không điền mật khẩu vào Git):

| Biến | Ví dụ / ý nghĩa |
|---|---|
| `RESTAURANT_BOOKING_MAIL_MODE` | `smtp` (gửi thật), `capture` (giả lập), `off` (tắt). Chế độ `mail` vẫn dùng email sẵn có của máy chủ. |
| `RESTAURANT_BOOKING_MAIL_FROM` | Địa chỉ gửi đã được nhà cung cấp cho phép. |
| `RESTAURANT_BOOKING_SMTP_HOST` | Ví dụ `smtp.gmail.com`. |
| `RESTAURANT_BOOKING_SMTP_PORT` | `465` dùng TLS ngay khi kết nối; `587` bắt buộc STARTTLS. |
| `RESTAURANT_BOOKING_SMTP_USER` | Tài khoản SMTP. Với Gmail demo dùng địa chỉ Gmail gửi. |
| `RESTAURANT_BOOKING_SMTP_PASSWORD` | Bí mật do máy chủ cung cấp. Với Gmail demo dùng mật khẩu ứng dụng, không dùng mật khẩu đăng nhập. |
| `RESTAURANT_BOOKING_MAIL_TEST_RECIPIENT` | Chỉ cho gửi tới đúng một địa chỉ test; nên đặt khi trình diễn. Không tự gửi bù thông báo cũ. |

Để demo, dùng Gmail riêng và [mật khẩu ứng dụng Google](https://support.google.com/accounts/answer/185833) nếu tài khoản có hỗ trợ. Dùng đơn thử mới, điền đúng email nhận test, xác nhận rồi hủy. Kiểm tra hộp thư đến và thư rác; cần thấy hai email đúng mã đơn. Máy chủ SMTP nhận thư không đảm bảo thư đã vào hộp thư, nên phải kiểm tra việc nhận thực tế. Nếu SMTP lỗi, việc xác nhận/hủy đã lưu vẫn không bị đảo ngược.

Kiểm thử cục bộ bằng máy chủ SMTP thử nghiệm; không gửi đến khách thật khi kiểm thử.

Chay test SMTP cuc bo tu thu muc du an: `python tests/dat-ban/smtp-local.py php . openssl`.

Đặt hotline chung bằng biến `RESTAURANT_BOOKING_SUPPORT_PHONE` hoặc file cục bộ `config/booking.local.php` trả về chuỗi số điện thoại. Cấu hình hotline chung được ưu tiên trên các màn hình liên hệ của Đặt bàn; khi chưa cấu hình, đơn đã xác nhận vẫn có thể dùng hotline riêng của chi nhánh.
