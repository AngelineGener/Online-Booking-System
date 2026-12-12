<?php
require_once 'core/dbConfig.php';
require_once 'core/auth.php';
redirectIfLoggedIn();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register - Likhang Ala-ala Self Photo Studio</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <div class="page narrow">
        <div class="hero">
            <h1>Create an account</h1>
            <p>Register once, then book sessions anytime.</p>
        </div>
        <?php showFlash(); ?>
        <form class="card-form" action="core/handleForms.php" method="POST">
            <div class="form-grid">
                <div class="field full">
                    <label>Full Name</label>
                    <input type="text" name="full_name" maxlength="100" required>
                </div>
                <div class="field">
                    <label>Email</label>
                    <input type="email" name="email" maxlength="100" required>
                </div>
                <div class="field">
                    <label>Mobile Number</label>
                    <input type="text" name="phone_number" maxlength="20" placeholder="09XX XXX XXXX" required>
                </div>
                <div class="field">
                    <label>Password</label>
                    <input type="password" name="password" minlength="8" required>
                </div>
                <div class="field">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" minlength="8" required>
                </div>
            </div>
            <button type="submit" name="registerUser" class="btn-block">Register</button>
        </form>
        <p class="auth-switch">Already have an account? <a href="login.php">Login here</a></p>
    </div>
</body>
</html>
