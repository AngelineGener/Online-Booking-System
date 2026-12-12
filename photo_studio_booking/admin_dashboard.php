<?php
require_once 'core/dbConfig.php';
require_once 'core/auth.php';
require_once 'core/models.php';
require_once 'core/booking.php';
requireAdmin();

$today = date('Y-m-d');
$count = function ($sql, $p = []) use ($pdo) { $s = $pdo->prepare($sql); $s->execute($p); return (int)$s->fetchColumn(); };
$todayCount   = $count("SELECT COUNT(*) FROM bookings WHERE session_date = ? AND booking_status IN ('Pending','Approved','Completed')", [$today]);
$pendingCount = $count("SELECT COUNT(*) FROM bookings WHERE booking_status = 'Pending'");
$payPending   = $count("SELECT COUNT(*) FROM payments pay JOIN bookings b ON pay.booking_id=b.booking_id WHERE pay.payment_status='Pending' AND b.booking_status<>'Cancelled'");
$weekCount    = $count("SELECT COUNT(*) FROM bookings WHERE session_date BETWEEN ? AND DATE_ADD(?, INTERVAL 7 DAY) AND booking_status IN ('Pending','Approved')", [$today, $today]);
$reschedCount = $count("SELECT COUNT(*) FROM notifications WHERE notification_type='reschedule_request' AND status='Pending'");
$todays = getAllBookings($pdo, '', $today);
usort($todays, fn($a, $b) => strcmp($a['start_time'], $b['start_time']));
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard - Admin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <div class="page">
        <div class="hero"><h1>Dashboard</h1><p><?= date('l, F j, Y') ?></p></div>
        <?php showFlash(); ?>

        <div class="stats">
            <div class="stat"><div class="num"><?= $todayCount ?></div><div>Sessions today</div></div>
            <div class="stat"><div class="num"><?= $weekCount ?></div><div>Upcoming (next 7 days)</div></div>
            <a class="stat link" href="admin_bookings.php?status=Pending"><div class="num"><?= $pendingCount ?></div><div>Bookings to approve</div></a>
            <a class="stat link" href="admin_payments.php?status=Pending"><div class="num"><?= $payPending ?></div><div>Payments to verify</div></a>
            <a class="stat link" href="admin_bookings.php"><div class="num"><?= $reschedCount ?></div><div>Reschedule requests</div></a>
        </div>

        <div class="toolbar"><h2>Today's Schedule</h2><a class="btn" href="admin_walkin.php">+ Add walk-in</a></div>
        <div class="table-wrap">
        <table>
            <tr><th>Time</th><th>Customer</th><th>Package</th><th>Type</th><th>Booking</th><th>Payment</th></tr>
            <?php foreach ($todays as $b): if ($b['booking_status'] === 'Cancelled') continue; ?>
            <tr>
                <td><?= fmtTime($b['start_time']) ?> &ndash; <?= fmtTime($b['end_time']) ?></td>
                <td><?= e($b['customer_name']) ?></td>
                <td><?= e($b['package_name']) ?></td>
                <td><?= e(ucfirst($b['booking_type'])) ?></td>
                <td><?= statusBadge($b['booking_status']) ?></td>
                <td><?= statusBadge($b['payment_status']) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$todays): ?><tr><td colspan="6" class="empty">No sessions today.</td></tr><?php endif; ?>
        </table>
        </div>
    </div>
</body>
</html>
