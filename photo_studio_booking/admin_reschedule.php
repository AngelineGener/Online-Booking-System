<?php
require_once 'core/dbConfig.php';
require_once 'core/auth.php';
require_once 'core/models.php';
require_once 'core/booking.php';
requireAdmin();

$id = (int)($_GET['id'] ?? 0);
$b = getBookingById($pdo, $id);
if (!$b) { die("Booking not found."); }

$duration = timeToMins($b['end_time']) - timeToMins($b['start_time']);
$date = trim($_GET['date'] ?? $b['session_date']);
$close = $b['booking_type'] === 'walk-in' ? WALKIN_CLOSE : ONLINE_CLOSE;
$problem = validateSessionDate($date, 'walk-in');
$slots = $problem ? [] : getAvailableSlots($pdo, $date, $duration, $close, true, $id);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reschedule - Admin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <div class="page">
        <div class="hero"><h1>Reschedule Booking #<?= $b['booking_id'] ?></h1>
            <p><?= e($b['customer_name']) ?> &middot; <?= e($b['package_name']) ?> &middot; <?= $duration ?> minutes<br>
            Current: <?= fmtDate($b['session_date']) ?>, <?= fmtTime($b['start_time']) ?> &ndash; <?= fmtTime($b['end_time']) ?></p></div>
        <?php showFlash(); ?>

        <form class="card-form" method="GET">
            <input type="hidden" name="id" value="<?= $id ?>">
            <div class="field">
                <label>New date</label>
                <input type="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= e($date) ?>" required>
            </div>
            <button type="submit" class="btn-block">Show available times</button>
        </form>

        <?php if ($problem): ?><div class="alert alert-error"><?= e($problem) ?></div>
        <?php elseif (!$slots): ?><div class="alert alert-error">No available time slots on <?= fmtDate($date) ?>.</div>
        <?php else: ?>
        <form class="card-form" action="core/adminForms.php" method="POST">
            <input type="hidden" name="booking_id" value="<?= $id ?>">
            <input type="hidden" name="date" value="<?= e($date) ?>">
            <div class="field">
                <label>Available times on <?= fmtDate($date) ?></label>
                <div class="slots">
                    <?php foreach ($slots as $i => $s): ?>
                        <label class="slot"><input type="radio" name="start_time" value="<?= $s ?>" <?= $i === 0 ? 'required' : '' ?>><span><?= date('g:i A', strtotime($s)) ?></span></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <button type="submit" name="rescheduleBooking" class="btn-block">Save new schedule</button>
        </form>
        <?php endif; ?>
        <p class="auth-switch"><a href="admin_bookings.php">&larr; Back to bookings</a></p>
    </div>
</body>
</html>
