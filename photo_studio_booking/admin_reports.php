<?php
require_once 'core/dbConfig.php';
require_once 'core/auth.php';
require_once 'core/models.php';
require_once 'core/booking.php';
requireAdmin();

$period = $_GET['period'] ?? 'daily';
if (!in_array($period, ['daily', 'weekly', 'monthly'], true)) $period = 'daily';
$d = DateTime::createFromFormat('Y-m-d', $_GET['date'] ?? '');
$date = ($d && $d->format('Y-m-d') === ($_GET['date'] ?? '')) ? $d->format('Y-m-d') : date('Y-m-d');

$ts = strtotime($date);
if ($period === 'daily')       { $from = $to = $date;                                   $label = date('F j, Y', $ts); }
elseif ($period === 'weekly')  { $from = date('Y-m-d', strtotime('monday this week', $ts));
                                 $to = date('Y-m-d', strtotime('sunday this week', $ts));
                                 $label = date('M j', strtotime($from)) . ' – ' . date('M j, Y', strtotime($to)); }
else                           { $from = date('Y-m-01', $ts); $to = date('Y-m-t', $ts); $label = date('F Y', $ts); }

$r = getReport($pdo, $from, $to);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reports - Admin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <div class="page">
        <div class="hero"><h1>Reports</h1><p><?= ucfirst($period) ?> summary &middot; <?= e($label) ?></p></div>

        <form class="filter-bar" method="GET">
            <select name="period">
                <?php foreach (['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly'] as $k => $name): ?>
                    <option value="<?= $k ?>" <?= $period === $k ? 'selected' : '' ?>><?= $name ?></option>
                <?php endforeach; ?>
            </select>
            <input type="date" name="date" value="<?= e($date) ?>">
            <button type="submit" class="btn-small">View report</button>
        </form>

        <div class="stats">
            <div class="stat"><div class="num"><?= $r['online'] + $r['walkin'] ?></div><div>Total bookings</div></div>
            <div class="stat"><div class="num"><?= $r['online'] ?></div><div>Online</div></div>
            <div class="stat"><div class="num"><?= $r['walkin'] ?></div><div>Walk-in</div></div>
            <div class="stat"><div class="num"><?= $r['cancelled'] ?></div><div>Cancelled</div></div>
            <div class="stat"><div class="num money"><?= money($r['revenue']) ?></div><div>Verified revenue</div></div>
        </div>

        <div class="two-col">
            <div>
                <h2>Payment statuses</h2>
                <div class="table-wrap"><table>
                    <tr><th>Status</th><th>Payments</th><th>Amount</th></tr>
                    <?php foreach ($r['payment_status'] as $row): ?>
                        <tr><td><?= statusBadge($row['payment_status']) ?></td><td><?= $row['total'] ?></td><td><?= money($row['amount']) ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (!$r['payment_status']): ?><tr><td colspan="3" class="empty">No payments.</td></tr><?php endif; ?>
                </table></div>
            </div>
            <div>
                <h2>Most availed packages</h2>
                <div class="table-wrap"><table>
                    <tr><th>Package</th><th>Bookings</th></tr>
                    <?php foreach ($r['packages'] as $row): ?><tr><td><?= e($row['name']) ?></td><td><?= $row['total'] ?></td></tr><?php endforeach; ?>
                    <?php if (!$r['packages']): ?><tr><td colspan="2" class="empty">No bookings.</td></tr><?php endif; ?>
                </table></div>
            </div>
            <div>
                <h2>Most availed add-ons</h2>
                <div class="table-wrap"><table>
                    <tr><th>Add-on</th><th>Quantity</th></tr>
                    <?php foreach ($r['addons'] as $row): ?><tr><td><?= e($row['name']) ?></td><td><?= $row['total'] ?></td></tr><?php endforeach; ?>
                    <?php if (!$r['addons']): ?><tr><td colspan="2" class="empty">No add-ons.</td></tr><?php endif; ?>
                </table></div>
            </div>
            <div>
                <h2>Backdrop colors used</h2>
                <div class="table-wrap"><table>
                    <tr><th>Color</th><th>Times chosen</th></tr>
                    <?php foreach ($r['backdrops'] as $row): ?><tr><td><?= e($row['color_name']) ?></td><td><?= $row['total'] ?></td></tr><?php endforeach; ?>
                    <?php if (!$r['backdrops']): ?><tr><td colspan="2" class="empty">No backdrops.</td></tr><?php endif; ?>
                </table></div>
            </div>
        </div>
    </div>
</body>
</html>
