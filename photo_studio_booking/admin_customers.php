<?php
require_once 'core/dbConfig.php';
require_once 'core/auth.php';
require_once 'core/models.php';
require_once 'core/booking.php';
requireAdmin();
$customers = getAllCustomers($pdo);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Customers - Admin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <div class="page">
        <div class="hero"><h1>Registered Customers</h1><p><?= count($customers) ?> account(s)</p></div>
        <div class="table-wrap">
        <table>
            <tr><th>#</th><th>Name</th><th>Email</th><th>Mobile</th><th>Bookings</th><th>Registered</th></tr>
            <?php foreach ($customers as $c): ?>
            <tr>
                <td><?= $c['user_id'] ?></td>
                <td><?= e($c['full_name']) ?></td>
                <td><?= e($c['email']) ?></td>
                <td><?= e($c['phone_number']) ?></td>
                <td><?= (int)$c['total_bookings'] ?></td>
                <td><?= fmtDate($c['created_at']) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$customers): ?><tr><td colspan="6" class="empty">No customers yet.</td></tr><?php endif; ?>
        </table>
        </div>
    </div>
</body>
</html>
