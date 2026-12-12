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
    <title>Login - Likhang Ala-ala Self Photo Studio</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <div class="page narrow">
        <div class="hero">
            <h1>Welcome back</h1>
            <p>Log in to book a session and see your bookings.</p>
        </div>
        <?php
        if (isset($_GET['loggedout'])) echo '<div class="alert alert-success">You have been logged out.</div>';
        showFlash();
        ?>
        <form class="card-form" action="core/handleForms.php" method="POST">
            <div class="field">
                <label>Email</label>
                <input type="email" name="email" required autofocus>
            </div>
            <div class="field">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit" name="loginUser" class="btn-block">Login</button>
        </form>
        <p class="auth-switch">No account yet? <a href="register.php">Register here</a></p>
    </div>
</body>
</html>
