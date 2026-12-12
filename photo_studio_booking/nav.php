<?php
function navLink($file, $label) {
    $active = (basename($_SERVER['SCRIPT_NAME']) === $file) ? ' class="active"' : '';
    return '<a href="' . $file . '"' . $active . '>' . $label . '</a>';
}
?>
<nav>
    <div class="nav-brand">Likhang Ala-ala <span>Self Photo Studio</span></div>
    <div class="nav-links">
        <?php if (isAdmin()): ?>
            <?= navLink('admin_dashboard.php', 'Dashboard') ?>
            <?= navLink('admin_bookings.php', 'Bookings') ?>
            <?= navLink('admin_payments.php', 'Payments') ?>
            <?= navLink('admin_schedule.php', 'Schedule') ?>
            <?= navLink('admin_packages.php', 'Packages') ?>
            <?= navLink('admin_addons.php', 'Add-ons') ?>
            <?= navLink('admin_customers.php', 'Customers') ?>
            <?= navLink('admin_reports.php', 'Reports') ?>
        <?php else: ?>
            <?= navLink('index.php', 'Packages') ?>
            <?php if (isLoggedIn()): ?>
                <?= navLink('book.php', 'Book a Session') ?>
                <?= navLink('my_bookings.php', 'My Bookings') ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <div class="nav-user">
        <?php if (isLoggedIn()): ?>
            <a href="profile.php" class="nav-name"><?= e($_SESSION['full_name']) ?></a>
            <a href="logout.php" class="nav-btn" onclick="return confirm('Log out of your account?');">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php" class="nav-btn">Register</a>
        <?php endif; ?>
    </div>
</nav>
