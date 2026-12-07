<?php
declare(strict_types=1);
require_once __DIR__ . '/../../modules/dat-ban/BookingNotification.php';
use Fbn\Reservations\BookingNotification;

function verifyMail(bool $condition, string $label): void {
    if (!$condition) { fwrite(STDERR, "$label\n"); exit(1); }
}

putenv('RESTAURANT_BOOKING_TRACKING_URL=https://example.invalid/index.php?page=tracking');
$messages = [];
$sender = static function ($to, $subject, $body) use (&$messages): bool {
    $messages[] = [$to, $subject, $body];
    return true;
};
$send = static fn($status, $email = 'guest@example.invalid') =>
    BookingNotification::dispatch($email, $status, 'DBDEMO', 'Thảo Điền', '2026-12-09 19:00:00', $sender, 5);
verifyMail($send('CHO_XAC_NHAN'), 'Pending receipt not accepted');
[$to, $subject, $body] = $messages[0];
verifyMail(str_contains($subject, 'Chờ xác nhận'), 'Pending subject');
foreach (['DBDEMO', 'Thảo Điền', '19:00', 'Số khách: 5', 'chưa giữ bàn', 'https://example.invalid/index.php?page=tracking'] as $value) {
    verifyMail(str_contains($body, $value), "Missing: $value");
}
verifyMail(!$send('CHO_XAC_NHAN', null) && count($messages) === 1, 'Do not mail when email omitted');
verifyMail($send('DA_XAC_NHAN') && $send('DA_HUY'), 'Existing notifications still work');
verifyMail(str_contains($messages[1][1], 'đã được xác nhận') && str_contains($messages[2][1], 'đã được hủy'), 'Separate subjects');
echo "PASS: receipt payload, optional email, confirmation and cancellation subjects\n";
