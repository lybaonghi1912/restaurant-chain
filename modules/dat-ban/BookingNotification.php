<?php
declare(strict_types=1);

namespace Fbn\Reservations;

/**
 * Optional, best-effort mail for committed booking status changes.
 * Default mode "capture" writes a private demo receipt outside the web root.
 * Set RESTAURANT_BOOKING_MAIL_MODE=mail and RESTAURANT_BOOKING_MAIL_FROM
 * only on a host with working PHP mail delivery. Use mode "off" to disable.
 */
final class BookingNotification
{
    public const MAX_EMAIL_LENGTH = 254;

    // Email là tùy chọn; nếu khách nhập thì chỉ chấp nhận địa chỉ hợp lệ.
    public static function isValidEmail(string $email): bool
    {
        $trimmed = trim($email, " \t");
        return $trimmed === '' || (
            strlen($trimmed) <= self::MAX_EMAIL_LENGTH
            && !preg_match('/[\x00-\x1F\x7F]/', $trimmed)
            && filter_var($trimmed, FILTER_VALIDATE_EMAIL) !== false
        );
    }

    /**
     * Call only after a successful transition commit. True means accepted by
     * the selected transport, not necessarily delivered to a customer's inbox.
     *
     * @param null|callable(string,string,string): bool $sender To, subject, body.
     */
    // Chỉ tạo thông báo khi đơn Đã xác nhận hoặc Đã hủy; chọn gửi thật hoặc ghi bản thu thử theo cấu hình.
    public static function dispatch(
        ?string $email,
        string $status,
        string $bookingCode,
        string $branchName,
        string $arrivalTime,
        ?callable $sender = null,
        ?int $guestCount = null
    ): bool {
        $email = trim($email ?? '', " \t");
        $title = match ($status) {
            'CHO_XAC_NHAN' => 'Đã nhận yêu cầu đặt bàn – Chờ xác nhận',
            'DA_XAC_NHAN' => 'Đặt bàn đã được xác nhận',
            'DA_HUY' => 'Đặt bàn đã được hủy',
            default => null,
        };
        if ($title === null || $email === '' || !self::isValidEmail($email)) {
            return false;
        }

        $subject = '[F&B Nodes] ' . $title;
        $arrivalTime = preg_replace(
            '/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}:\d{2})(?::\d{2})?$/D',
            '$3/$2/$1 lúc $4 (giờ Việt Nam)',
            $arrivalTime
        ) ?? $arrivalTime;
        $body = $title . ".\n\n"
            . "Mã đặt bàn: $bookingCode\n"
            . "Chi nhánh: $branchName\n"
            . "Giờ đến: $arrivalTime\n\n"
            . "Bạn có thể kiểm tra lại trạng thái trên trang Theo dõi đặt bàn.\n";
        if ($status === 'CHO_XAC_NHAN') {
            $trackingUrl = trim((string) getenv('RESTAURANT_BOOKING_TRACKING_URL'));
            if (!filter_var($trackingUrl, FILTER_VALIDATE_URL) ||
                !in_array(parse_url($trackingUrl, PHP_URL_SCHEME), ['http', 'https'], true)) {
                $trackingUrl = 'https://fbnodes.free.nf/index.php?page=tracking';
            }
            $body = $title . ".\n\n"
                . "Yêu cầu này chưa được xác nhận và chưa giữ bàn.\n\n"
                . "Mã đặt bàn: $bookingCode\n"
                . "Chi nhánh: $branchName\n"
                . "Giờ đến: $arrivalTime\n"
                . ($guestCount !== null ? "Số khách: $guestCount\n" : '')
                . "\nTra cứu bằng mã đặt bàn và số điện thoại đã nhập:\n$trackingUrl\n";
        }

        try {
            if ($sender !== null) {
                if ($sender($email, $subject, $body) === true) {
                    return true;
                }
            } else {
                $mode = strtolower((string)(getenv('RESTAURANT_BOOKING_MAIL_MODE') ?: 'capture'));
                if ($mode === 'off') {
                    return false;
                }
                if ($mode === 'capture' && self::capture($status, $subject, $body)) {
                    return true;
                }
                if ($mode === 'smtp' && self::sendViaSmtp($email, $subject, $body)) {
                    return true;
                }
                if ($mode === 'mail' && self::sendViaPhp($email, $subject, $body)) {
                    return true;
                }
            }
        } catch (\Throwable) {
            // Delivery is separate from a booking that already committed.
        }

        error_log('F&B Nodes: booking notification transport failed.');
        return false;
    }

    private static function sendViaPhp(string $to, string $subject, string $body): bool
    {
        $from = trim((string)getenv('RESTAURANT_BOOKING_MAIL_FROM'), " \t");
        if ($from === '' || !self::isValidEmail($from) || !function_exists('mail')) {
            return false;
        }
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        return @mail($to, $encodedSubject, $body, [
            'From' => $from,
            'MIME-Version' => '1.0',
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Transfer-Encoding' => '8bit',
        ]);
    }


    // Dùng cấu hình máy chủ thư từ biến môi trường; khi có địa chỉ thử, chỉ gửi đến hộp thư đã chỉ định.
    private static function sendViaSmtp(string $to, string $subject, string $body): bool
    {
        $from = trim((string)getenv('RESTAURANT_BOOKING_MAIL_FROM'));
        $user = trim((string)getenv('RESTAURANT_BOOKING_SMTP_USER'));
        $password = (string)getenv('RESTAURANT_BOOKING_SMTP_PASSWORD');
        $host = trim((string)getenv('RESTAURANT_BOOKING_SMTP_HOST'));
        $port = filter_var(getenv('RESTAURANT_BOOKING_SMTP_PORT') ?: '465', FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 65535]]);
        $onlyTo = trim((string)getenv('RESTAURANT_BOOKING_MAIL_TEST_RECIPIENT'));
        if (!function_exists('curl_init') || $from === '' || !self::isValidEmail($from)
            || $user === '' || $password === '' || !$port
            || !preg_match('/\A[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?\z/i', $host)
            || ($onlyTo !== '' && strcasecmp($onlyTo, $to) !== 0)) {
            return false;
        }
        $message = 'Date: ' . gmdate('D, d M Y H:i:s') . " +0000\r\n"
            . "From: F&B Nodes <$from>\r\n"
            . "To: <$to>\r\n"
            . 'Subject: =?UTF-8?B?' . base64_encode($subject) . "?=\r\n"
            . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($body), 76, "\r\n");
        $stream = fopen('php://temp', 'w+b');
        if ($stream === false) {
            return false;
        }
        try {
            fwrite($stream, $message);
            rewind($stream);
            // Port 465 uses implicit TLS; port 587 must upgrade before credentials are sent.
            $scheme = $port === 587 ? 'smtp' : 'smtps';
            $curl = curl_init("$scheme://$host:$port");
            curl_setopt_array($curl, [
                CURLOPT_PROTOCOLS => CURLPROTO_SMTP | CURLPROTO_SMTPS,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USE_SSL => CURLUSESSL_ALL,
                CURLOPT_USERNAME => $user,
                CURLOPT_PASSWORD => $password,
                CURLOPT_MAIL_FROM => "<$from>",
                CURLOPT_MAIL_RCPT => ["<$to>"],
                CURLOPT_INFILE => $stream,
                CURLOPT_INFILESIZE => strlen($message),
                CURLOPT_UPLOAD => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_TIMEOUT => 8,
            ]);
            return curl_exec($curl) !== false && (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE) === 250;
        } finally {
            fclose($stream);
        }
    }

    // Lưu bản thu thử ngoài thư mục công khai; không ghi số điện thoại hoặc địa chỉ người nhận vào bản thu.
    private static function capture(string $status, string $subject, string $body): bool
    {
        $configuredDir = getenv('RESTAURANT_BOOKING_MAIL_CAPTURE_DIR') ?: sys_get_temp_dir();
        $dir = realpath($configuredDir);
        if ($dir === false || !is_dir($dir) || !is_writable($dir)) {
            return false;
        }

        // Don't expose booking references or other mail content under an HTTP path.
        foreach ([dirname(__DIR__, 2), $_SERVER['DOCUMENT_ROOT'] ?? ''] as $root) {
            $publicRoot = $root !== '' ? realpath($root) : false;
            if ($publicRoot !== false && self::isWithin($dir, $publicRoot)) {
                return false;
            }
        }

        // Demo receipts deliberately omit recipient address and phone number.
        $receipt = json_encode([
            'capturedAt' => gmdate(DATE_ATOM),
            'status' => $status,
            'subject' => $subject,
            'body' => $body,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $file = @tempnam($dir, 'fbn-booking-mail-');
        if ($file === false) {
            return false;
        }
        if (dirname($file) !== $dir || @file_put_contents($file, $receipt . "\n", LOCK_EX) === false) {
            @unlink($file);
            return false;
        }
        return true;
    }

    private static function isWithin(string $path, string $root): bool
    {
        $path = rtrim(str_replace('\\', '/', $path), '/');
        $root = rtrim(str_replace('\\', '/', $root), '/');
        if (DIRECTORY_SEPARATOR === '\\') {
            $path = strtolower($path);
            $root = strtolower($root);
        }
        return $path === $root || str_starts_with($path . '/', $root . '/');
    }
}
