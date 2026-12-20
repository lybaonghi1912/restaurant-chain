<?php
declare(strict_types=1);

namespace Fbn\Reservations;

/** Read-only slot estimates; a request never assigns or reserves a table. */
trait BookingAvailability
{
    // Kiểm tra bàn theo sức chứa và khoảng giữ chỗ; hạn giữ không vượt giờ đóng cửa.
    private function hasAvailableBookingTable(string $branch, int $guests, \DateTimeImmutable $start): bool
    {
        // Match the generated hanGiuCho in migration 004_booking_opening_hours.
        $closingTime = new \DateTimeImmutable($start->format('Y-m-d').' '.self::CLOSE_TIME, $start->getTimezone());
        $holdUntil = min($start->modify('+15 minutes'), $closingTime);
        return $this->ban->danhSachPhuHop($branch, $guests, $start->format('Y-m-d H:i:s'), $holdUntil->format('Y-m-d H:i:s')) !== [];
    }

    /** Return up to three tentative, later times on the same day. */
    // Nếu khung giờ hết bàn, tìm tối đa ba giờ khả dụng muộn hơn trong cùng ngày.
    public function goiYKhungGio(string $branch, int $guests, \DateTimeImmutable $start): array
    {
        $closingTime = new \DateTimeImmutable($start->format('Y-m-d').' '.self::CLOSE_TIME, $start->getTimezone());
        $now = $this->now();
        $options = [];
        for ($minutes = 15; $minutes <= 120 && count($options) < 3; $minutes += 15) {
            $candidate = $start->modify('+'.$minutes.' minutes');
            if ($candidate >= $closingTime) {
                break;
            }
            if ($candidate > $now && $this->hasAvailableBookingTable($branch, $guests, $candidate)) {
                $options[] = $candidate->format('Y-m-d\TH:i');
            }
        }
        return $options;
    }

    /** Public estimate includes no table identifiers or details of other customers. */
    // Báo nhanh tình trạng còn bàn cho khách; không tạo đơn, không giữ bàn và không trả chi tiết khách khác.
    public function xemTinhTrangKhungGio(array $data): array
    {
        $branch = $this->text($data, 'maChiNhanh', 10, true);
        $guests = $this->guests($data);
        $start = $this->time($this->text($data, 'thoiGianDen', 16, true), 'thoiGianDen');
        $this->requireOpen($start);
        if ($start <= $this->now()) {
            throw new BookingError('VALIDATION_ERROR', 'Ngày giờ đến phải ở tương lai.', 422,
                ['thoiGianDen' => 'Chọn thời gian trong tương lai.']);
        }
        $this->branch($branch);
        $available = $this->hasAvailableBookingTable($branch, $guests, $start);
        return [
            'available' => $available,
            'message' => $available
                ? 'Hiện có bàn phù hợp. Bàn chỉ được giữ khi chi nhánh xác nhận yêu cầu.'
                : 'Khung giờ này hiện không còn bàn phù hợp. Vui lòng chọn giờ khác hoặc chi nhánh khác.',
            'alternatives' => $available ? [] : $this->goiYKhungGio($branch, $guests, $start),
        ];
    }

    /** Call while holding the branch lock, immediately before writing a request. */
    // Kiểm tra lại còn bàn ngay trước khi ghi đơn để dữ liệu gửi lên không dựa vào kết quả xem trước đã cũ.
    private function requireAvailableBookingSlot(string $branch, int $guests, \DateTimeImmutable $start): void
    {
        if ($this->hasAvailableBookingTable($branch, $guests, $start)) {
            return;
        }
        throw new BookingError('NO_AVAILABLE_TABLE', 'Khung giờ này hiện không còn bàn phù hợp.', 409,
            ['thoiGianDen' => 'Chọn giờ khác hoặc chi nhánh khác rồi thử lại.']);
    }
}
