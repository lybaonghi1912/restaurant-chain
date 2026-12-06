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
    public static function dispatch(
        ?string $email,
        string $status,
        string $bookingCode,
        string $branchName,
        string $arrivalTime,
        ?callable $sender = null
    ): bool {
        $email = trim($email ?? '', " \t");
        $title = match ($status) {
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
