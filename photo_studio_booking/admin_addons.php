<?php
require_once 'core/dbConfig.php';
require_once 'core/auth.php';
require_once 'core/models.php';
require_once 'core/booking.php';
requireAdmin();

$addons = getAddons($pdo, false);
$backdrops = getBackdrops($pdo, false);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add-ons - Admin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <div class="page">
        <div class="hero"><h1>Add-ons &amp; Backdrops</h1>
            <p>"Extra minutes" lengthens the session. "Extra backdrops" raises the backdrop limit. Leave both at 0 for ordinary add-ons.</p></div>
        <?php showFlash(); ?>

        <h2>Add-ons</h2>
        <div class="table-wrap">
        <table>
            <tr><th>Name</th><th>Price</th><th>Extra minutes</th><th>Extra backdrops</th><th>Active</th><th></th></tr>
            <?php foreach ($addons as $a): $f = 'addon-' . $a['addon_id']; ?>
            <tr>
                <td>
                    <form id="<?= $f ?>" action="core/adminForms.php" method="POST"><input type="hidden" name="addon_id" value="<?= $a['addon_id'] ?>"></form>
                    <input form="<?= $f ?>" type="text" name="name" maxlength="100" value="<?= e($a['name']) ?>" required>
                </td>
                <td><input form="<?= $f ?>" type="number" step="0.01" min="0" name="price" value="<?= e($a['price']) ?>" required></td>
                <td><input form="<?= $f ?>" type="number" min="0" name="extra_minutes" value="<?= (int)$a['extra_minutes'] ?>"></td>
                <td><input form="<?= $f ?>" type="number" min="0" name="extra_backdrops" value="<?= (int)$a['extra_backdrops'] ?>"></td>
                <td><input form="<?= $f ?>" type="checkbox" name="is_active" value="1" <?= $a['is_active'] ? 'checked' : '' ?>></td>
                <td><button form="<?= $f ?>" type="submit" name="saveAddon" class="btn-small">Save</button></td>
            </tr>
            <?php endforeach; ?>
            <tr class="new-row">
                <td>
                    <form id="addon-new" action="core/adminForms.php" method="POST"></form>
                    <input form="addon-new" type="text" name="name" maxlength="100" placeholder="New add-on name" required>
                </td>
                <td><input form="addon-new" type="number" step="0.01" min="0" name="price" placeholder="Price" required></td>
                <td><input form="addon-new" type="number" min="0" name="extra_minutes" value="0"></td>
                <td><input form="addon-new" type="number" min="0" name="extra_backdrops" value="0"></td>
                <td><input form="addon-new" type="checkbox" name="is_active" value="1" checked></td>
                <td><button form="addon-new" type="submit" name="saveAddon" class="btn-small">Add</button></td>
            </tr>
        </table>
        </div>

        <h2>Backdrop colors</h2>
        <div class="table-wrap">
        <table>
            <tr><th>Color</th><th>Available</th><th></th></tr>
            <?php foreach ($backdrops as $b): $f = 'backdrop-' . $b['backdrop_id']; ?>
            <tr>
                <td>
                    <form id="<?= $f ?>" action="core/adminForms.php" method="POST"><input type="hidden" name="backdrop_id" value="<?= $b['backdrop_id'] ?>"></form>
                    <input form="<?= $f ?>" type="text" name="color_name" maxlength="50" value="<?= e($b['color_name']) ?>" required>
                </td>
                <td><input form="<?= $f ?>" type="checkbox" name="is_available" value="1" <?= $b['is_available'] ? 'checked' : '' ?>></td>
                <td><button form="<?= $f ?>" type="submit" name="saveBackdrop" class="btn-small">Save</button></td>
            </tr>
            <?php endforeach; ?>
            <tr class="new-row">
                <td>
                    <form id="backdrop-new" action="core/adminForms.php" method="POST"></form>
                    <input form="backdrop-new" type="text" name="color_name" maxlength="50" placeholder="New color" required>
                </td>
                <td><input form="backdrop-new" type="checkbox" name="is_available" value="1" checked></td>
                <td><button form="backdrop-new" type="submit" name="saveBackdrop" class="btn-small">Add</button></td>
            </tr>
        </table>
        </div>
    </div>
</body>
</html>
