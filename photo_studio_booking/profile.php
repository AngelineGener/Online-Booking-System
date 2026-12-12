<?php
require_once 'core/dbConfig.php';
require_once 'core/auth.php';
require_once 'core/models.php';
requireLogin();

$me = getUserById($pdo, (int)$_SESSION['user_id']);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Profile - Likhang Ala-ala Self Photo Studio</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <div class="page narrow">
        <div class="hero">
            <h1>My Profile</h1>
            <p><?= isAdmin() ? 'Administrator account' : 'Update your contact details' ?></p>
        </div>
        <?php showFlash(); ?>

        <h2>Contact Details</h2>
        <form class="card-form" action="core/handleForms.php" method="POST">
            <div class="form-grid">
                <div class="field full">
                    <label>Full Name</label>
                    <input type="text" name="full_name" maxlength="100" value="<?= e($me['full_name']) ?>" required>
                </div>
                <div class="field">
                    <label>Email</label>
                    <input type="email" name="email" maxlength="100" value="<?= e($me['email']) ?>" required>
                </div>
                <div class="field">
                    <label>Mobile Number</label>
                    <input type="text" name="phone_number" maxlength="20" value="<?= e($me['phone_number']) ?>" required>
                </div>
            </div>
            <button type="submit" name="updateProfile" class="btn-block">Save Changes</button>
        </form>

        <h2>Change Password</h2>
        <form class="card-form" action="core/handleForms.php" method="POST">
            <div class="form-grid">
                <div class="field full">
                    <label>Current Password</label>
                    <input type="password" name="current_password" required>
                </div>
                <div class="field">
                    <label>New Password</label>
                    <input type="password" name="new_password" minlength="8" required>
                </div>
                <div class="field">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" minlength="8" required>
                </div>
            </div>
            <button type="submit" name="changePassword" class="btn-block">Change Password</button>
        </form>
    </div>
</body>
</html>
