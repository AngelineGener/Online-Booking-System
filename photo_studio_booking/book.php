<?php
require_once 'core/dbConfig.php';
require_once 'core/auth.php';
require_once 'core/models.php';
require_once 'core/booking.php';
requireCustomer();
$mode = 'online';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Book a Session - Likhang Ala-ala Self Photo Studio</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <div class="page narrow-wide">
        <div class="hero">
            <h1>Book a Session</h1>
            <p>Online reservations are open until <?= date('g:i A', strtotime(ONLINE_CLOSE)) ?> (your session must finish by then).</p>
        </div>
        <?php showFlash(); ?>
        <?php include 'book_form.php'; ?>
    </div>
</body>
</html>
