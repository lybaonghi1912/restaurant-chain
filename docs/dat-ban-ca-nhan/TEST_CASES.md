# Test case sáu chức năng đặt bàn

Bộ kiểm thử nộp nằm trong [Test_case_6_chuc_nang_hoan_chinh.docx](Test_case_6_chuc_nang_hoan_chinh.docx), gồm 44 ca có dữ liệu test, kết quả mong muốn, kết quả thực tế và đánh giá.

Các ca đã có minh chứng được giữ theo thời điểm thực hiện. Các ca còn thiếu được kiểm thử bổ sung ngày 01/11/2026. Trường hợp không có bàn trống tại quầy được kiểm tra qua controller và phần kết xuất view trong giao dịch hoàn tác, có ghi rõ trong kết quả thực tế.

Không dùng số lượng ca tự động để thay cho số lượng ca trong file Word. Bộ test kỹ thuật tại `tests/dat-ban/` dùng database tạm riêng.

## Cập nhật DB01 khi dùng bản có email tiếp nhận

- Nhập email thử hợp lệ rồi gửi yêu cầu online. Đơn lưu ở trạng thái `CHO_XAC_NHAN`, chưa gán bàn. Email **Đã nhận yêu cầu đặt bàn – Chờ xác nhận** chứa mã, chi nhánh, giờ, số khách và đường dẫn tra cứu; nội dung nói rõ chưa giữ bàn. Ở bước này chưa có email xác nhận.
- Để trống email: đơn vẫn lưu và màn hình vẫn hiện mã. Nếu gửi lại biểu mẫu cũ hoặc yêu cầu trùng bị chặn, không tạo thêm đơn hay thư tiếp nhận.
- Xác nhận hoặc hủy vẫn có thư riêng. Nếu kênh gửi lỗi, đơn và mã không mất. Chỉ đánh dấu Pass cho ca nhận email thật sau khi kiểm tra hộp thư trên môi trường đem chấm.
- `RESTAURANT_BOOKING_TRACKING_URL` (tùy chọn) đặt đường dẫn tra cứu công khai nếu triển khai dưới tên miền khác.
