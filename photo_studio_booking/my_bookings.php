<?php
require_once 'core/dbConfig.php';
require_once 'core/auth.php';
require_once 'core/models.php';
requireCustomer();

$uid = (int)$_SESSION['user_id'];
$bookings = getBookingsByCustomer($pdo, $uid);
$notifications = getCustomerNotifications($pdo, $uid);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Bookings - Likhang Ala-ala Self Photo Studio</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <div class="page">
        <div class="hero">
            <h1>My Bookings</h1>
            <p>Track your reservations and payments.</p>
        </div>
        <?php showFlash(); ?>

        <div class="table-wrap">
        <table>
            <tr>
                <th>#</th><th>Package</th><th>Date</th><th>Time</th><th>Total</th>
                <th>Booking</th><th>Payment</th><th>Actions</th>
            </tr>
            <?php foreach ($bookings as $b):
                $canChange = in_array($b['booking_status'], ['Pending', 'Approved']) && $b['session_date'] >= date('Y-m-d'); ?>
            <tr>
                <td><?= $b['booking_id'] ?></td>
                <td><?= e($b['package_name']) ?></td>
                <td><?= fmtDate($b['session_date']) ?></td>
                <td><?= fmtTime($b['start_time']) ?> &ndash; <?= fmtTime($b['end_time']) ?></td>
                <td><?= money($b['total_amount']) ?></td>
                <td><?= statusBadge($b['booking_status']) ?></td>
                <td><?= e($b['payment_method']) ?><br><?= statusBadge($b['payment_status']) ?></td>
                <td class="actions">
                    <a class="btn-small btn-light" href="booking_details.php?id=<?= $b['booking_id'] ?>">Details</a>
                    <?php if ($canChange): ?>
                        <form action="core/handleForms.php" method="POST" class="inline" onsubmit="return confirm('Ask the studio to reschedule this booking?');">
                            <input type="hidden" name="booking_id" value="<?= $b['booking_id'] ?>">
                            <button type="submit" name="requestReschedule" class="btn-small btn-light">Request reschedule</button>
                        </form>
                        <form action="core/handleForms.php" method="POST" class="inline" onsubmit="return confirm('Cancel this booking?');">
                            <input type="hidden" name="booking_id" value="<?= $b['booking_id'] ?>">
                            <button type="submit" name="cancelBooking" class="btn-small btn-danger">Cancel</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$bookings): ?>
            <tr><td colspan="8" class="empty">No bookings yet. <a href="book.php">Book your first session</a>.</td></tr>
            <?php endif; ?>
        </table>
        </div>

        <h2>Notifications</h2>
        <div class="notice-list">
            <?php foreach ($notifications as $n): ?>
                <div class="notice">
                    <div><?= e(notificationText($n['notification_type'])) ?>
                        <small>(Booking #<?= $n['booking_id'] ?> &middot; <?= fmtDate($n['session_date']) ?>, <?= fmtTime($n['start_time']) ?>)</small></div>
                    <small><?= fmtDateTime($n['sent_at']) ?></small>
                </div>
            <?php endforeach; ?>
            <?php if (!$notifications): ?><div class="notice">No notifications yet.</div><?php endif; ?>
        </div>
    </div>
</body>
</html>