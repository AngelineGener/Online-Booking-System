<?php
require_once 'core/dbConfig.php';
require_once 'core/auth.php';
require_once 'core/models.php';
require_once 'core/booking.php';
requireAdmin();

$blocks = getBlocks($pdo);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Schedule - Admin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <div class="page">
        <div class="hero"><h1>Schedule &amp; Slots</h1>
            <p>Studio hours: 9:00 AM &ndash; <?= date('g:i A', strtotime(WALKIN_CLOSE)) ?> for walk-ins, until <?= date('g:i A', strtotime(ONLINE_CLOSE)) ?> for online reservations.
            Time slots are generated from each package's session length. Block dates or times for maintenance, holidays or private events.</p></div>
        <?php showFlash(); ?>

        <h2>Block a date or time</h2>
        <form class="card-form" action="core/adminForms.php" method="POST">
            <div class="form-grid">
                <div class="field">
                    <label>Date</label>
                    <input type="date" name="blocked_date" min="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="field">
                    <label>Reason (optional)</label>
                    <input type="text" name="reason" maxlength="255" placeholder="Holiday, maintenance, private event...">
                </div>
                <div class="field">
                    <label>From</label>
                    <input type="time" name="start_time" value="09:00">
                </div>
                <div class="field">
                    <label>Until</label>
                    <input type="time" name="end_time" value="20:30">
                </div>
                <div class="field full">
                    <label class="check"><input type="checkbox" name="whole_day" value="1"> Block the whole day</label>
                </div>
            </div>
            <button type="submit" name="addBlock" class="btn-block">Block time</button>
        </form>

        <h2>Upcoming blocked times</h2>
        <div class="table-wrap">
        <table>
            <tr><th>Date</th><th>Time</th><th>Reason</th><th>Added by</th><th>Action</th></tr>
            <?php foreach ($blocks as $b): ?>
            <tr>
                <td><?= fmtDate($b['blocked_date']) ?></td>
                <td><?= $b['start_time'] === '00:00:00' && $b['end_time'] === '23:59:00' ? 'Whole day' : fmtTime($b['start_time']) . ' – ' . fmtTime($b['end_time']) ?></td>
                <td><?= e($b['reason']) ?: '&mdash;' ?></td>
                <td><?= e($b['admin_name']) ?></td>
                <td>
                    <form action="core/adminForms.php" method="POST" class="inline" onsubmit="return confirm('Remove this block?');">
                        <input type="hidden" name="block_id" value="<?= $b['block_id'] ?>">
                        <button type="submit" name="deleteBlock" class="btn-small btn-danger">Remove</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$blocks): ?><tr><td colspan="5" class="empty">Nothing blocked.</td></tr><?php endif; ?>
        </table>
        </div>
    </div>
</body>
</html>
