<?php
require_once 'core/dbConfig.php';
require_once 'core/auth.php';
require_once 'core/models.php';
requireLogin();

$b = getBookingById($pdo, (int)($_GET['id'] ?? 0));
if (!$b || (!isAdmin() && (int)$b['customer_id'] !== (int)$_SESSION['user_id'])) {
    $_SESSION['error'] = "Booking not found.";
    header("Location: " . (isAdmin() ? "admin_bookings.php" : "my_bookings.php"));
    exit;
}

$backdrops = getBookingBackdrops($pdo, $b['booking_id']);
$addons    = getBookingAddons($pdo, $b['booking_id']);
$pay       = getPaymentByBooking($pdo, $b['booking_id']);
$addonTotal = array_sum(array_column($addons, 'subtotal'));
$baseTotal  = (float)$b['total_amount'] - $addonTotal;       // package price when it was booked
$backUrl = isAdmin() ? 'admin_bookings.php' : 'my_bookings.php';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Booking #<?= $b['booking_id'] ?> - Likhang Ala-ala Self Photo Studio</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <div class="page narrow-wide">
        <div class="hero">
            <h1>Booking #<?= $b['booking_id'] ?></h1>
            <p><?= statusBadge($b['booking_status']) ?> &nbsp; <?= e(ucfirst($b['booking_type'])) ?> session</p>
        </div>
        <?php showFlash(); ?>

        <div class="card-form">
            <dl class="details">
                <?php if (isAdmin()): ?>
                    <dt>Customer</dt><dd><?= e($b['customer_name']) ?><?= $b['email'] ? ' &middot; ' . e($b['email']) . ' &middot; ' . e($b['phone_number']) : '' ?></dd>
                <?php endif; ?>
                <dt>Package</dt><dd><?= e($b['package_name']) ?> (<?= e($b['tier']) ?>)</dd>
                <dt>Date</dt><dd><?= fmtDate($b['session_date']) ?></dd>
                <dt>Time</dt><dd><?= fmtTime($b['start_time']) ?> &ndash; <?= fmtTime($b['end_time']) ?></dd>
                <dt>Backdrops</dt><dd><?= $backdrops ? e(implode(', ', $backdrops)) : '&mdash;' ?></dd>
            </dl>
        </div>

        <h2>Cost breakdown</h2>
        <div class="table-wrap">
            <table>
                <tr><th>Item</th><th>Qty</th><th>Amount</th></tr>
                <tr><td><?= e($b['package_name']) ?> (<?= e($b['tier']) ?>)</td><td>1</td><td><?= money($baseTotal) ?></td></tr>
                <?php foreach ($addons as $a): ?>
                    <tr><td><?= e($a['name']) ?></td><td><?= (int)$a['quantity'] ?></td><td><?= money($a['subtotal']) ?></td></tr>
                <?php endforeach; ?>
                <tr class="new-row"><td colspan="2"><strong>Total</strong></td><td><strong><?= money($b['total_amount']) ?></strong></td></tr>
            </table>
        </div>

        <h2>Payment</h2>
        <div class="card-form">
            <?php if ($pay): ?>
            <dl class="details">
                <dt>Channel</dt><dd><?= e($pay['payment_method']) ?></dd>
                <dt>Reference no.</dt><dd><?= e($pay['reference_number']) ?: '&mdash;' ?></dd>
                <dt>Amount</dt><dd><?= money($pay['amount_paid']) ?></dd>
                <dt>Status</dt><dd><?= statusBadge($pay['payment_status']) ?><?= $pay['verified_by_name'] ? ' <small>verified by ' . e($pay['verified_by_name']) . '</small>' : '' ?></dd>
                <dt>Submitted</dt><dd><?= fmtDateTime($pay['paid_at']) ?></dd>
                <?php if ($pay['proof_image_url']): ?>
                    <dt>Proof</dt><dd><a href="<?= e($pay['proof_image_url']) ?>" target="_blank"><img class="thumb" src="<?= e($pay['proof_image_url']) ?>" alt="Payment proof"></a></dd>
                <?php endif; ?>
            </dl>
            <?php else: ?>No payment record.<?php endif; ?>
        </div>

        <p class="auth-switch"><a href="<?= $backUrl ?>">&larr; Back to bookings</a></p>
    </div>
</body>
</html>
