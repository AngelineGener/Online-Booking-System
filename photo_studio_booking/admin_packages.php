<?php
require_once 'core/dbConfig.php';
require_once 'core/auth.php';
require_once 'core/models.php';
require_once 'core/booking.php';
requireAdmin();

$packages = getPackages($pdo, false);
$editId = (int)($_GET['edit'] ?? 0);
$edit = $editId ? getPackageById($pdo, $editId) : null;
$v = fn($k, $default = '') => e($edit[$k] ?? $default);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Packages - Admin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <div class="page">
        <div class="hero"><h1>Packages</h1><p>Add, edit, or deactivate packages. Deactivated packages are hidden from customers.</p></div>
        <?php showFlash(); ?>

        <h2><?= $edit ? 'Edit package #' . $edit['package_id'] : 'Add a package' ?></h2>
        <form class="card-form" action="core/adminForms.php" method="POST">
            <input type="hidden" name="package_id" value="<?= $edit ? $edit['package_id'] : 0 ?>">
            <div class="form-grid">
                <div class="field">
                    <label>Package name</label>
                    <input type="text" name="name" maxlength="100" value="<?= $v('name') ?>" required>
                </div>
                <div class="field">
                    <label>Tier</label>
                    <select name="tier" required>
                        <?php foreach (['Standard', 'Premium'] as $t): ?>
                            <option <?= ($edit['tier'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Minimum people</label>
                    <input type="number" name="min_pax" min="1" value="<?= $v('min_pax', 1) ?>" required>
                </div>
                <div class="field">
                    <label>Maximum people</label>
                    <input type="number" name="max_pax" min="1" value="<?= $v('max_pax', 1) ?>" required>
                </div>
                <div class="field">
                    <label>Price</label>
                    <div class="peso-input"><span>₱</span><input type="number" step="0.01" min="0" name="price" value="<?= $v('price') ?>" required></div>
                </div>
                <div class="field">
                    <label>Maximum backdrops</label>
                    <input type="number" name="max_backdrops" min="1" value="<?= $v('max_backdrops', 1) ?>" required>
                </div>
                <div class="field">
                    <label>Shoot time (minutes)</label>
                    <input type="number" name="shoot" min="1" value="<?= $v('shoot_duration_mins') ?>" required>
                </div>
                <div class="field">
                    <label>Photo selection time (minutes)</label>
                    <input type="number" name="selection" min="0" value="<?= $v('selection_duration_mins') ?>" required>
                </div>
                <div class="field full">
                    <label class="check"><input type="checkbox" name="is_active" value="1" <?= !$edit || $edit['is_active'] ? 'checked' : '' ?>> Active (visible to customers)</label>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" name="savePackage"><?= $edit ? 'Save changes' : 'Add package' ?></button>
                <?php if ($edit): ?><a href="admin_packages.php">Cancel</a><?php endif; ?>
            </div>
        </form>

        <h2>All packages</h2>
        <div class="table-wrap">
        <table>
            <tr><th>#</th><th>Package</th><th>Tier</th><th>People</th><th>Price</th><th>Shoot</th><th>Selection</th><th>Backdrops</th><th>Status</th><th>Actions</th></tr>
            <?php foreach ($packages as $p): ?>
            <tr>
                <td><?= $p['package_id'] ?></td>
                <td><?= e($p['name']) ?></td>
                <td><?= e($p['tier']) ?></td>
                <td><?= paxLabel($p) ?></td>
                <td><?= money($p['price']) ?></td>
                <td><?= (int)$p['shoot_duration_mins'] ?> min</td>
                <td><?= (int)$p['selection_duration_mins'] ?> min</td>
                <td><?= (int)$p['max_backdrops'] ?></td>
                <td><?= statusBadge($p['is_active'] ? 'Active' : 'Inactive') ?></td>
                <td class="actions">
                    <a class="btn-small btn-light" href="admin_packages.php?edit=<?= $p['package_id'] ?>">Edit</a>
                    <form action="core/adminForms.php" method="POST" class="inline">
                        <input type="hidden" name="package_id" value="<?= $p['package_id'] ?>">
                        <input type="hidden" name="make_active" value="<?= $p['is_active'] ? 0 : 1 ?>">
                        <button type="submit" name="togglePackage" class="btn-small <?= $p['is_active'] ? 'btn-danger' : '' ?>"><?= $p['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
        </div>
    </div>
</body>
</html>
