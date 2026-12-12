<?php
require_once 'dbConfig.php';
require_once 'auth.php';
require_once 'models.php';
require_once 'booking.php';
require_once 'imageUpload.php';

function go($page)        { header("Location: ../" . $page); exit; }
function fail($msg, $page) { $_SESSION['error'] = $msg; go($page); }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('index.php');

if (isset($_POST['registerUser'])) {
    $name  = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone_number'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if ($name === '' || strlen($name) > 100)            fail("Please enter your full name.", 'register.php');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))     fail("Please enter a valid email address.", 'register.php');
    if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone))  fail("Please enter a valid mobile number.", 'register.php');
    if (strlen($pass) < 8)                              fail("Password must be at least 8 characters.", 'register.php');
    if ($pass !== ($_POST['confirm_password'] ?? ''))   fail("Passwords do not match.", 'register.php');
    if (getUserByEmail($pdo, $email))                   fail("That email is already registered.", 'register.php');

    createUser($pdo, $name, $email, $phone, $pass, 'customer');
    $_SESSION['success'] = "Account created! You can now log in.";
    go('login.php');
}

if (isset($_POST['loginUser'])) {
    $user = getUserByEmail($pdo, strtolower(trim($_POST['email'] ?? '')));
    if ($user && password_verify($_POST['password'] ?? '', $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']   = $user['user_id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role']      = $user['role'];
        go($user['role'] === 'admin' ? 'admin_dashboard.php' : 'index.php');
    }
    fail("Invalid email or password.", 'login.php');
}

if (!sessionUserIsValid($pdo)) { $_SESSION = []; go('login.php'); }
$uid = (int)$_SESSION['user_id'];

if (isset($_POST['updateProfile'])) {
    $name  = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone_number'] ?? '');

    if ($name === '' || strlen($name) > 100)            fail("Please enter your full name.", 'profile.php');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))     fail("Please enter a valid email address.", 'profile.php');
    if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone))  fail("Please enter a valid mobile number.", 'profile.php');
    if (emailTakenByOther($pdo, $email, $uid))          fail("That email is used by another account.", 'profile.php');

    updateProfile($pdo, $uid, $name, $email, $phone);
    $_SESSION['full_name'] = $name;
    $_SESSION['success'] = "Profile updated.";
    go('profile.php');
}

if (isset($_POST['changePassword'])) {
    $user = getUserById($pdo, $uid);
    if (!password_verify($_POST['current_password'] ?? '', $user['password_hash'])) fail("Your current password is incorrect.", 'profile.php');
    if (strlen($_POST['new_password'] ?? '') < 8)                                    fail("New password must be at least 8 characters.", 'profile.php');
    if (($_POST['new_password'] ?? '') !== ($_POST['confirm_password'] ?? ''))       fail("New passwords do not match.", 'profile.php');

    updatePassword($pdo, $uid, $_POST['new_password']);
    $_SESSION['success'] = "Password changed.";
    go('profile.php');
}

if (isAdmin()) go('admin_dashboard.php');

function bookingChoices() {
    $addons = [];
    foreach ((array)($_POST['addons'] ?? []) as $k => $v) { $addons[(int)$k] = (int)$v; }
    return [
        'package_id' => (int)($_POST['package_id'] ?? 0),
        'date'       => trim($_POST['date'] ?? ''),
        'backdrops'  => array_map('intval', (array)($_POST['backdrops'] ?? [])),
        'addon_qty'  => $addons,
    ];
}

if (isset($_POST['createBooking'])) {
    $c = bookingChoices();
    $back = 'book.php?' . http_build_query(['package_id' => $c['package_id'], 'date' => $c['date'],
                                            'backdrops' => $c['backdrops'], 'addons' => $c['addon_qty']]);

    $method = $_POST['payment_method'] ?? '';
    if (!in_array($method, $PAYMENT_METHODS, true)) fail("Please choose a payment channel.", $back);

    $ref = trim($_POST['reference_number'] ?? '');
    if (strlen($ref) > 100) fail("Reference number is too long.", $back);

    $up = uploadImage($_FILES['proof'] ?? null, 'payments', 'proof');
    if ($up['error']) fail($up['error'], $back);
    if ($ref === '' && !$up['path']) fail("Please enter a reference number or upload your payment proof.", $back);

    $res = saveBooking($pdo, [
        'type' => 'online', 'customer_id' => $uid, 'walkin_name' => '',
        'package_id' => $c['package_id'], 'date' => $c['date'], 'start' => trim($_POST['start_time'] ?? ''),
        'backdrops' => $c['backdrops'], 'addon_qty' => $c['addon_qty'], 'status' => 'Pending',
        'payment' => ['method' => $method, 'reference' => $ref, 'proof' => $up['path'],
                      'status' => 'Pending', 'verified_by' => null],
    ]);

    if (!$res['ok']) {
        deleteUploadedFile($up['path']);
        fail($res['error'], $back);
    }
    $_SESSION['success'] = "Booking submitted! The studio will verify your payment and confirm your session.";
    go('my_bookings.php');
}

if (isset($_POST['cancelBooking'])) {
    $b = getBookingById($pdo, (int)($_POST['booking_id'] ?? 0));
    if (!$b || (int)$b['customer_id'] !== $uid)                          fail("Booking not found.", 'my_bookings.php');
    if (!in_array($b['booking_status'], ['Pending', 'Approved']))         fail("This booking can no longer be cancelled.", 'my_bookings.php');
    if ($b['session_date'] < date('Y-m-d'))                               fail("Past sessions cannot be cancelled.", 'my_bookings.php');

    setBookingStatus($pdo, $b['booking_id'], 'Cancelled'); 
    addNotification($pdo, $b['booking_id'], 'booking_cancelled');
    $_SESSION['success'] = "Booking cancelled. The time slot was released.";
    go('my_bookings.php');
}

if (isset($_POST['requestReschedule'])) {
    $b = getBookingById($pdo, (int)($_POST['booking_id'] ?? 0));
    if (!$b || (int)$b['customer_id'] !== $uid)                          fail("Booking not found.", 'my_bookings.php');
    if (!in_array($b['booking_status'], ['Pending', 'Approved']))         fail("This booking cannot be rescheduled.", 'my_bookings.php');
    if ($b['session_date'] < date('Y-m-d'))                               fail("Past sessions cannot be rescheduled.", 'my_bookings.php');

    $s = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE booking_id = ? AND notification_type = 'reschedule_request' AND status = 'Pending'");
    $s->execute([$b['booking_id']]);
    if ($s->fetchColumn() == 0) addNotification($pdo, $b['booking_id'], 'reschedule_request', 'Pending');
    $_SESSION['success'] = "Reschedule request sent. The studio will contact you.";
    go('my_bookings.php');
}

go('index.php');
