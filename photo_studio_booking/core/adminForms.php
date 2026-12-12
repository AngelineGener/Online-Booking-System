<?php
require_once 'dbConfig.php';
require_once 'auth.php';
require_once 'models.php';
require_once 'booking.php';

function go($page)        { header("Location: ../" . $page); exit; }
function fail($msg, $page) { $_SESSION['error'] = $msg; go($page); }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('admin_dashboard.php');
if (!sessionUserIsValid($pdo) || !isAdmin()) { go('login.php'); }
$uid = (int)$_SESSION['user_id'];

if (isset($_POST['bookingAction'])) {
    $b = getBookingById($pdo, (int)($_POST['booking_id'] ?? 0));
    if (!$b) fail("Booking not found.", 'admin_bookings.php');
    $action = $_POST['bookingAction'];

    if ($action === 'approve' && $b['booking_status'] === 'Pending') {
        setBookingStatus($pdo, $b['booking_id'], 'Approved');
        if ($b['customer_id']) addNotification($pdo, $b['booking_id'], 'booking_approved');
        $_SESSION['success'] = "Booking approved.";
    } elseif ($action === 'complete' && $b['booking_status'] === 'Approved') {
        setBookingStatus($pdo, $b['booking_id'], 'Completed');
        if ($b['customer_id']) addNotification($pdo, $b['booking_id'], 'session_completed');
        $_SESSION['success'] = "Booking marked as completed.";
    } elseif ($action === 'cancel' && in_array($b['booking_status'], ['Pending', 'Approved'])) {
        setBookingStatus($pdo, $b['booking_id'], 'Cancelled');   // slot is released automatically
        resolveRescheduleRequests($pdo, $b['booking_id']);
        if ($b['customer_id']) addNotification($pdo, $b['booking_id'], 'booking_cancelled');
        $_SESSION['success'] = "Booking cancelled and the time slot was released.";
    } else {
        $_SESSION['error'] = "That action is not allowed for a " . $b['booking_status'] . " booking.";
    }
    go('admin_bookings.php');
}

if (isset($_POST['rescheduleBooking'])) {
    $id = (int)($_POST['booking_id'] ?? 0);
    $err = rescheduleBooking($pdo, $id, trim($_POST['date'] ?? ''), trim($_POST['start_time'] ?? ''));
    if ($err) fail($err, 'admin_reschedule.php?id=' . $id . '&date=' . urlencode($_POST['date'] ?? ''));
    $_SESSION['success'] = "Booking rescheduled.";
    go('admin_bookings.php');
}

if (isset($_POST['createWalkin'])) {
    $addons = [];
    foreach ((array)($_POST['addons'] ?? []) as $k => $v) { $addons[(int)$k] = (int)$v; }
    $name = trim($_POST['walkin_name'] ?? '');
    $c = ['package_id' => (int)($_POST['package_id'] ?? 0), 'date' => trim($_POST['date'] ?? ''),
          'backdrops' => array_map('intval', (array)($_POST['backdrops'] ?? [])), 'addon_qty' => $addons];
    $back = 'admin_walkin.php?' . http_build_query(['package_id' => $c['package_id'], 'date' => $c['date'],
            'backdrops' => $c['backdrops'], 'addons' => $addons, 'walkin_name' => $name]);

    if ($name === '' || strlen($name) > 100) fail("Please enter the customer's name.", $back);

    $res = saveBooking($pdo, [
        'type' => 'walk-in', 'customer_id' => null, 'walkin_name' => $name,
        'package_id' => $c['package_id'], 'date' => $c['date'], 'start' => trim($_POST['start_time'] ?? ''),
        'backdrops' => $c['backdrops'], 'addon_qty' => $addons, 'status' => 'Approved',
        'payment' => ['method' => 'Cash', 'reference' => 'WALK-IN', 'proof' => null,
                      'status' => 'Verified', 'verified_by' => $uid],
    ]);
    if (!$res['ok']) fail($res['error'], $back);
    $_SESSION['success'] = "Walk-in session added to the schedule.";
    go('admin_bookings.php');
}

if (isset($_POST['paymentAction'])) {
    $status = $_POST['payment_status'] ?? '';
    if (!in_array($status, ['Pending', 'Verified', 'Rejected'], true)) fail("Invalid payment status.", 'admin_payments.php');
    setPaymentStatus($pdo, (int)($_POST['payment_id'] ?? 0), $status, $uid);
    $_SESSION['success'] = "Payment marked as " . $status . ".";
    go('admin_payments.php');
}

if (isset($_POST['addBlock'])) {
    $date = trim($_POST['blocked_date'] ?? '');
    if (validateSessionDate($date, 'walk-in')) fail("Please choose a valid date (today or later).", 'admin_schedule.php');
    if (!empty($_POST['whole_day'])) {
        $start = '00:00'; $end = '23:59';
    } else {
        $start = trim($_POST['start_time'] ?? ''); $end = trim($_POST['end_time'] ?? '');
        if (!preg_match('/^\d{2}:\d{2}$/', $start) || !preg_match('/^\d{2}:\d{2}$/', $end) || $start >= $end) {
            fail("Please enter a valid start and end time (start must be before end).", 'admin_schedule.php');
        }
    }
    addBlock($pdo, $uid, $date, $start . ':00', $end . ':00', trim($_POST['reason'] ?? ''));
    $_SESSION['success'] = "Time blocked. Customers can no longer book it.";
    go('admin_schedule.php');
}
if (isset($_POST['deleteBlock'])) {
    deleteBlock($pdo, (int)($_POST['block_id'] ?? 0));
    $_SESSION['success'] = "Block removed.";
    go('admin_schedule.php');
}

if (isset($_POST['savePackage'])) {
    $id = (int)($_POST['package_id'] ?? 0) ?: null;
    $d = [
        'name' => trim($_POST['name'] ?? ''), 'tier' => $_POST['tier'] ?? '',
        'min_pax' => (int)($_POST['min_pax'] ?? 0), 'max_pax' => (int)($_POST['max_pax'] ?? 0),
        'price' => (float)($_POST['price'] ?? 0), 'shoot' => (int)($_POST['shoot'] ?? 0),
        'selection' => (int)($_POST['selection'] ?? 0), 'max_backdrops' => (int)($_POST['max_backdrops'] ?? 0),
        'is_active' => !empty($_POST['is_active']) ? 1 : 0,
    ];
    $page = 'admin_packages.php' . ($id ? '?edit=' . $id : '');
    if ($d['name'] === '' || strlen($d['name']) > 100)           fail("Please enter a package name.", $page);
    if (!in_array($d['tier'], ['Standard', 'Premium'], true))    fail("Choose Standard or Premium.", $page);
    if ($d['min_pax'] < 1 || $d['max_pax'] < $d['min_pax'])      fail("Check the number of people (min/max).", $page);
    if ($d['price'] < 0 || $d['shoot'] < 1 || $d['selection'] < 0 || $d['max_backdrops'] < 1) fail("Check the price, durations and backdrop limit.", $page);

    savePackage($pdo, $d, $id);
    $_SESSION['success'] = $id ? "Package updated." : "Package added.";
    go('admin_packages.php');
}
if (isset($_POST['togglePackage'])) {
    setPackageActive($pdo, (int)($_POST['package_id'] ?? 0), !empty($_POST['make_active']) ? 1 : 0);
    $_SESSION['success'] = "Package status updated.";
    go('admin_packages.php');
}

if (isset($_POST['saveAddon'])) {
    $id = (int)($_POST['addon_id'] ?? 0) ?: null;
    $d = ['name' => trim($_POST['name'] ?? ''), 'price' => (float)($_POST['price'] ?? 0),
          'extra_minutes' => max(0, (int)($_POST['extra_minutes'] ?? 0)),
          'extra_backdrops' => max(0, (int)($_POST['extra_backdrops'] ?? 0)),
          'is_active' => !empty($_POST['is_active']) ? 1 : 0];
    if ($d['name'] === '' || strlen($d['name']) > 100 || $d['price'] < 0) fail("Please enter a name and a valid price.", 'admin_addons.php');
    saveAddon($pdo, $d, $id);
    $_SESSION['success'] = $id ? "Add-on updated." : "Add-on added.";
    go('admin_addons.php');
}
if (isset($_POST['saveBackdrop'])) {
    $id = (int)($_POST['backdrop_id'] ?? 0) ?: null;
    $name = trim($_POST['color_name'] ?? '');
    if ($name === '' || strlen($name) > 50) fail("Please enter a color name.", 'admin_addons.php');
    saveBackdrop($pdo, $name, !empty($_POST['is_available']) ? 1 : 0, $id);
    $_SESSION['success'] = $id ? "Backdrop updated." : "Backdrop added.";
    go('admin_addons.php');
}

go('admin_dashboard.php');
