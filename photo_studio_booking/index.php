<?php
require_once 'core/dbConfig.php';
require_once 'core/auth.php';
require_once 'core/models.php';

if (isAdmin()) { header("Location: admin_dashboard.php"); exit; }

$packages  = getPackages($pdo);
$addons    = getAddons($pdo);
$backdrops = getBackdrops($pdo, true);
$tiers = ['Standard' => [], 'Premium' => []];
foreach ($packages as $p) { $tiers[$p['tier']][] = $p; }
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Likhang Ala-ala Self Photo Studio Bookings</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <div class="page">
        <div class="hero">
            <h1>Likhang Ala-ala Self Photo Studio by Riva</h1>
            <p>Styled sets, free props, a vanity mirror and chairs. Take your own photos, your way.</p>
            <a class="btn" href="<?= isLoggedIn() ? 'book.php' : 'login.php' ?>">Book a Session</a>
        </div>

        <?php showFlash(); ?>

        <?php foreach ($tiers as $tier => $list): if (!$list) continue; ?>
            <h2><?= e($tier) ?> Packages</h2>
            <div class="grid">
                <?php foreach ($list as $p): ?>
                <div class="card">
                    <div class="card-tag"><?= paxLabel($p) ?></div>
                    <h3><?= e($p['name']) ?></h3>
                    <div class="price"><?= money($p['price']) ?></div>
                    <ul class="facts">
                        <li><strong><?= (int)$p['shoot_duration_mins'] ?> min</strong> shoot time</li>
                        <li><strong><?= (int)$p['selection_duration_mins'] ?> min</strong> photo selection</li>
                        <li>Up to <strong><?= (int)$p['max_backdrops'] ?></strong> backdrop(s)</li>
                    </ul>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>

        <h2>Add-ons</h2>
        <div class="table-wrap">
            <table>
                <tr><th>Add-on</th><th>Rate</th><th>Notes</th></tr>
                <?php foreach ($addons as $a): ?>
                <tr>
                    <td><?= e($a['name']) ?></td>
                    <td><?= money($a['price']) ?></td>
                    <td>
                        <?php if ($a['extra_minutes']): ?>Adds <?= (int)$a['extra_minutes'] ?> min to your session<?php endif; ?>
                        <?php if ($a['extra_backdrops']): ?>Adds <?= (int)$a['extra_backdrops'] ?> backdrop choice<?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <h2>Backdrop Colors</h2>
        <div class="chips">
            <?php foreach ($backdrops as $b): ?><span class="chip"><?= e($b['color_name']) ?></span><?php endforeach; ?>
        </div>

        <p class="note">Online reservations: sessions must finish by <?= date('g:i A', strtotime(ONLINE_CLOSE)) ?>. Walk-ins are accepted 9:00 AM &ndash; <?= date('g:i A', strtotime(WALKIN_CLOSE)) ?>.</p>
    </div>
</body>
</html>
