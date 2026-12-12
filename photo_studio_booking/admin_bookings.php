<?php
require_once 'core/dbConfig.php';
require_once 'core/auth.php';
require_once 'core/models.php';
require_once 'core/booking.php';
requireAdmin();

$status = $_GET['status'] ?? '';
$date   = trim($_GET['date'] ?? '');
if (!in_array($status, ['Pending', 'Approved', 'Completed', 'Cancelled'], true)) $status = '';
$d = DateTime::createFromFormat('Y-m-d', $date);
if (!$d || $d->format('Y-m-d') !== $date) $date = '';
$bookings = getAllBookings($pdo, $status, $date);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bookings - Admin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <div class="page">
        <div class="toolbar"><h2>All Bookings</h2><a class="btn" href="admin_walkin.php">+ Add walk-in</a></div>
        <?php showFlash(); ?>

        <form class="filter-bar" method="GET">
            <select name="status">
                <option value="">All statuses</option>
                <?php foreach (['Pending', 'Approved', 'Completed', 'Cancelled'] as $s): ?>
                    <option <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
            <input type="date" name="date" value="<?= e($date) ?>">
            <button type="submit" class="btn-small">Filter</button>
            <?php if ($status || $date): ?><a href="admin_bookings.php" class="clear-link">Clear</a><?php endif; ?>
        </form>

        <div class="table-wrap">
        <table>
            <tr><th>#</th><th>Customer</th><th>Package</th><th>Date &amp; Time</th><th>Type</th><th>Total</th><th>Booking</th><th>Payment</th><th>Actions</th></tr>
            <?php foreach ($bookings as $b): ?>
            <tr>
                <td><?= $b['booking_id'] ?></td>
                <td><?= e($b['customer_name']) ?></td>
                <td><?= e($b['package_name']) ?></td>
                <td><?= fmtDate($b['session_date']) ?><br><small><?= fmtTime($b['start_time']) ?> &ndash; <?= fmtTime($b['end_time']) ?></small></td>
                <td><?= e(ucfirst($b['booking_type'])) ?></td>
                <td><?= money($b['total_amount']) ?></td>
                <td><?= statusBadge($b['booking_status']) ?>
                    <?php if ($b['reschedule_requested']): ?><br><span class="badge badge-pending">Reschedule requested</span><?php endif; ?></td>
                <td><?= statusBadge($b['payment_status']) ?></td>
                <td class="actions">
                    <a class="btn-small btn-light" href="booking_details.php?id=<?= $b['booking_id'] ?>">Details</a>
                    <?php foreach ([['approve', 'Approve', 'Pending', 'btn-small'], ['complete', 'Complete', 'Approved', 'btn-small']] as [$act, $label, $need, $cls]):
                        if ($b['booking_status'] !== $need) continue; ?>
                        <form action="core/adminForms.php" method="POST" class="inline">
                            <input type="hidden" name="booking_id" value="<?= $b['booking_id'] ?>">
                            <button type="submit" name="bookingAction" value="<?= $act ?>" class="<?= $cls ?>"><?= $label ?></button>
                        </form>
                    <?php endforeach; ?>
                    <?php if (in_array($b['booking_status'], ['Pending', 'Approved'])): ?>
                        <a class="btn-small btn-light" href="admin_reschedule.php?id=<?= $b['booking_id'] ?>">Reschedule</a>
                        <form action="core/adminForms.php" method="POST" class="inline" onsubmit="return confirm('Cancel this booking and release the time slot?');">
                            <input type="hidden" name="booking_id" value="<?= $b['booking_id'] ?>">
                            <button type="submit" name="bookingAction" value="cancel" class="btn-small btn-danger">Cancel</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$bookings): ?><tr><td colspan="9" class="empty">No bookings found.</td></tr><?php endif; ?>
        </table>
        </div>
    </div>
</body>
</html>