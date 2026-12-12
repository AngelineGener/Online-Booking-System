<?php
require_once 'core/dbConfig.php';
require_once 'core/auth.php';
require_once 'core/models.php';
require_once 'core/booking.php';
requireAdmin();
$mode = 'walk-in';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Walk-in - Admin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <div class="page">
        <div class="hero"><h1>Add Walk-in Session</h1>
            <p>Studio hours 9:00 AM &ndash; <?= date('g:i A', strtotime(WALKIN_CLOSE)) ?>. Walk-ins share the same schedule as online bookings, so double-booking is prevented.</p></div>
        <?php showFlash(); ?>
        <?php include 'book_form.php'; ?>
        <p class="auth-switch"><a href="admin_bookings.php">&larr; Back to bookings</a></p>
    </div>
</body>
</html>
