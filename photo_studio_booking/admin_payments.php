<?php
require_once 'core/dbConfig.php';
require_once 'core/auth.php';
require_once 'core/models.php';
require_once 'core/booking.php';
requireAdmin();

$status = $_GET['status'] ?? '';
if (!in_array($status, ['Pending', 'Verified', 'Rejected'], true)) $status = '';
$payments = getPayments($pdo, $status);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payments - Admin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <div class="page">
        <div class="toolbar"><h2>Payments</h2></div>
        <?php showFlash(); ?>
        <div class="tabs">
            <a href="admin_payments.php" class="<?= $status === '' ? 'active' : '' ?>">All</a>
            <?php foreach (['Pending', 'Verified', 'Rejected'] as $s): ?>
                <a href="admin_payments.php?status=<?= $s ?>" class="<?= $status === $s ? 'active' : '' ?>"><?= $s ?></a>
            <?php endforeach; ?>
        </div>
        <div class="table-wrap">
        <table>
            <tr><th>Booking</th><th>Customer</th><th>Session</th><th>Channel</th><th>Reference</th><th>Proof</th><th>Amount</th><th>Status</th><th>Action</th></tr>
            <?php foreach ($payments as $p): ?>
            <tr>
                <td>#<?= $p['booking_id'] ?><br><?= statusBadge($p['booking_status']) ?></td>
                <td><?= e($p['customer_name']) ?></td>
                <td><?= fmtDate($p['session_date']) ?><br><small><?= fmtTime($p['start_time']) ?></small></td>
                <td><?= e($p['payment_method']) ?></td>
                <td><?= e($p['reference_number']) ?: '&mdash;' ?></td>
                <td><?php if ($p['proof_image_url']): ?><a href="<?= e($p['proof_image_url']) ?>" target="_blank"><img class="thumb" src="<?= e($p['proof_image_url']) ?>" alt="Payment proof"></a><?php else: ?>&mdash;<?php endif; ?></td>
                <td><?= money($p['amount_paid']) ?></td>
                <td><?= statusBadge($p['payment_status']) ?><?php if ($p['verified_by_name']): ?><br><small>by <?= e($p['verified_by_name']) ?></small><?php endif; ?></td>
                <td class="actions">
                    <?php foreach (['Verified' => 'Verify', 'Rejected' => 'Reject', 'Pending' => 'Reset'] as $st => $label):
                        if ($p['payment_status'] === $st) continue; ?>
                        <form action="core/adminForms.php" method="POST" class="inline">
                            <input type="hidden" name="payment_id" value="<?= $p['payment_id'] ?>">
                            <input type="hidden" name="payment_status" value="<?= $st ?>">
                            <button type="submit" name="paymentAction" class="btn-small <?= $st === 'Rejected' ? 'btn-danger' : ($st === 'Pending' ? 'btn-light' : '') ?>"><?= $label ?></button>
                        </form>
                    <?php endforeach; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$payments): ?><tr><td colspan="9" class="empty">No payments found.</td></tr><?php endif; ?>
        </table>
        </div>
    </div>
</body>
</html>
