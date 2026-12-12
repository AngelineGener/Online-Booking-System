<?php
function getUserById($pdo, $id) {
    $s = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $s->execute([$id]);
    return $s->fetch();
}
function getUserByEmail($pdo, $email) {
    $s = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $s->execute([$email]);
    return $s->fetch();
}
function emailTakenByOther($pdo, $email, $userId) {
    $s = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND user_id <> ?");
    $s->execute([$email, $userId]);
    return $s->fetchColumn() > 0;
}
function createUser($pdo, $name, $email, $phone, $password, $role = 'customer') {
    $s = $pdo->prepare("INSERT INTO users (full_name, email, phone_number, password_hash, role) VALUES (?, ?, ?, ?, ?)");
    return $s->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT), $role]);
}
function updateProfile($pdo, $id, $name, $email, $phone) {
    $s = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone_number = ? WHERE user_id = ?");
    return $s->execute([$name, $email, $phone, $id]);
}
function updatePassword($pdo, $id, $password) {
    $s = $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
    return $s->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
}
function getAllCustomers($pdo) {
    return $pdo->query("SELECT u.*, COUNT(b.booking_id) AS total_bookings
                        FROM users u LEFT JOIN bookings b ON b.customer_id = u.user_id
                        WHERE u.role = 'customer'
                        GROUP BY u.user_id ORDER BY u.created_at DESC")->fetchAll();
}

function getPackages($pdo, $activeOnly = true) {
    $sql = "SELECT * FROM packages" . ($activeOnly ? " WHERE is_active = 1" : "") . " ORDER BY price";
    return $pdo->query($sql)->fetchAll();
}
function getPackageById($pdo, $id) {
    $s = $pdo->prepare("SELECT * FROM packages WHERE package_id = ?");
    $s->execute([$id]);
    return $s->fetch();
}
function savePackage($pdo, $d, $id = null) {
    $params = [$d['name'], $d['tier'], $d['min_pax'], $d['max_pax'], $d['price'],
               $d['shoot'], $d['selection'], $d['max_backdrops'], $d['is_active']];
    if ($id) {
        $s = $pdo->prepare("UPDATE packages SET name=?, tier=?, min_pax=?, max_pax=?, price=?,
                            shoot_duration_mins=?, selection_duration_mins=?, max_backdrops=?, is_active=?
                            WHERE package_id=?");
        $params[] = $id;
    } else {
        $s = $pdo->prepare("INSERT INTO packages (name, tier, min_pax, max_pax, price,
                            shoot_duration_mins, selection_duration_mins, max_backdrops, is_active)
                            VALUES (?,?,?,?,?,?,?,?,?)");
    }
    return $s->execute($params);
}
function setPackageActive($pdo, $id, $active) {
    $s = $pdo->prepare("UPDATE packages SET is_active = ? WHERE package_id = ?");
    return $s->execute([$active, $id]);
}

function getBackdrops($pdo, $availableOnly = false) {
    $sql = "SELECT * FROM backdrops" . ($availableOnly ? " WHERE is_available = 1" : "") . " ORDER BY backdrop_id";
    return $pdo->query($sql)->fetchAll();
}
function saveBackdrop($pdo, $name, $available, $id = null) {
    if ($id) {
        $s = $pdo->prepare("UPDATE backdrops SET color_name = ?, is_available = ? WHERE backdrop_id = ?");
        return $s->execute([$name, $available, $id]);
    }
    $s = $pdo->prepare("INSERT INTO backdrops (color_name, is_available) VALUES (?, ?)");
    return $s->execute([$name, $available]);
}

function getAddons($pdo, $activeOnly = true) {
    $sql = "SELECT * FROM addons" . ($activeOnly ? " WHERE is_active = 1" : "") . " ORDER BY addon_id";
    return $pdo->query($sql)->fetchAll();
}
function saveAddon($pdo, $d, $id = null) {
    $params = [$d['name'], $d['price'], $d['extra_minutes'], $d['extra_backdrops'], $d['is_active']];
    if ($id) {
        $s = $pdo->prepare("UPDATE addons SET name=?, price=?, extra_minutes=?, extra_backdrops=?, is_active=? WHERE addon_id=?");
        $params[] = $id;
    } else {
        $s = $pdo->prepare("INSERT INTO addons (name, price, extra_minutes, extra_backdrops, is_active) VALUES (?,?,?,?,?)");
    }
    return $s->execute($params);
}

function getBookingById($pdo, $id) {
    $s = $pdo->prepare("SELECT b.*, p.name AS package_name, p.tier,
                               COALESCE(u.full_name, b.walkin_name) AS customer_name,
                               u.email, u.phone_number
                        FROM bookings b
                        JOIN packages p ON b.package_id = p.package_id
                        LEFT JOIN users u ON b.customer_id = u.user_id
                        WHERE b.booking_id = ?");
    $s->execute([$id]);
    return $s->fetch();
}
function getBookingsByCustomer($pdo, $customerId) {
    $s = $pdo->prepare("SELECT b.*, p.name AS package_name, pay.payment_method, pay.payment_status
                        FROM bookings b
                        JOIN packages p ON b.package_id = p.package_id
                        LEFT JOIN payments pay ON pay.booking_id = b.booking_id
                        WHERE b.customer_id = ?
                        ORDER BY b.session_date DESC, b.start_time DESC");
    $s->execute([$customerId]);
    return $s->fetchAll();
}
function getAllBookings($pdo, $status = '', $date = '') {
    $sql = "SELECT b.*, p.name AS package_name,
                   COALESCE(u.full_name, b.walkin_name) AS customer_name,
                   pay.payment_status, pay.payment_method,
                   (SELECT COUNT(*) FROM notifications n
                     WHERE n.booking_id = b.booking_id
                       AND n.notification_type = 'reschedule_request' AND n.status = 'Pending') AS reschedule_requested
            FROM bookings b
            JOIN packages p ON b.package_id = p.package_id
            LEFT JOIN users u ON b.customer_id = u.user_id
            LEFT JOIN payments pay ON pay.booking_id = b.booking_id
            WHERE 1=1";
    $params = [];
    if ($status !== '') { $sql .= " AND b.booking_status = ?"; $params[] = $status; }
    if ($date !== '')   { $sql .= " AND b.session_date = ?";   $params[] = $date; }
    $sql .= " ORDER BY b.session_date DESC, b.start_time DESC";
    $s = $pdo->prepare($sql);
    $s->execute($params);
    return $s->fetchAll();
}
function getBookingBackdrops($pdo, $bookingId) {
    $s = $pdo->prepare("SELECT d.color_name FROM booking_backdrops bb
                        JOIN backdrops d ON bb.backdrop_id = d.backdrop_id WHERE bb.booking_id = ?");
    $s->execute([$bookingId]);
    return array_column($s->fetchAll(), 'color_name');
}
function getBookingAddons($pdo, $bookingId) {
    $s = $pdo->prepare("SELECT a.name, ba.quantity, ba.subtotal FROM booking_addons ba
                        JOIN addons a ON ba.addon_id = a.addon_id WHERE ba.booking_id = ?");
    $s->execute([$bookingId]);
    return $s->fetchAll();
}
function setBookingStatus($pdo, $id, $status) {
    $s = $pdo->prepare("UPDATE bookings SET booking_status = ? WHERE booking_id = ?");
    return $s->execute([$status, $id]);
}

function getPayments($pdo, $status = '') {
    $sql = "SELECT pay.*, b.session_date, b.start_time, b.booking_status,
                   COALESCE(u.full_name, b.walkin_name) AS customer_name,
                   CONCAT(v.full_name) AS verified_by_name
            FROM payments pay
            JOIN bookings b ON pay.booking_id = b.booking_id
            LEFT JOIN users u ON b.customer_id = u.user_id
            LEFT JOIN users v ON pay.verified_by = v.user_id";
    $params = [];
    if ($status !== '') { $sql .= " WHERE pay.payment_status = ?"; $params[] = $status; }
    $sql .= " ORDER BY pay.paid_at DESC";
    $s = $pdo->prepare($sql);
    $s->execute($params);
    return $s->fetchAll();
}
function setPaymentStatus($pdo, $paymentId, $status, $adminId) {
    $s = $pdo->prepare("UPDATE payments SET payment_status = ?, verified_by = ? WHERE payment_id = ?");
    return $s->execute([$status, $adminId, $paymentId]);
}

function addNotification($pdo, $bookingId, $type, $status = 'Sent') {
    $s = $pdo->prepare("INSERT INTO notifications (booking_id, notification_type, status) VALUES (?, ?, ?)");
    return $s->execute([$bookingId, $type, $status]);
}
function resolveRescheduleRequests($pdo, $bookingId) {
    $s = $pdo->prepare("UPDATE notifications SET status = 'Resolved'
                        WHERE booking_id = ? AND notification_type = 'reschedule_request'");
    return $s->execute([$bookingId]);
}
function getCustomerNotifications($pdo, $customerId, $limit = 10) {
    $s = $pdo->prepare("SELECT n.*, b.session_date, b.start_time FROM notifications n
                        JOIN bookings b ON n.booking_id = b.booking_id
                        WHERE b.customer_id = ? ORDER BY n.sent_at DESC, n.notification_id DESC LIMIT " . (int)$limit);
    $s->execute([$customerId]);
    return $s->fetchAll();
}
function notificationText($type) {
    $map = [
        'booking_confirmation' => 'Your booking was received. It will be confirmed once the studio approves it.',
        'booking_approved'     => 'Your booking was approved. See you at the studio!',
        'booking_rescheduled'  => 'Your session was rescheduled by the studio. Please check the new schedule.',
        'booking_cancelled'    => 'Your booking was cancelled.',
        'session_completed'    => 'Your session is marked as completed. Thank you!',
        'session_reminder'     => 'Reminder: you have a session coming up.',
        'reschedule_request'   => 'You asked the studio to reschedule this booking.',
    ];
    return $map[$type] ?? $type;
}

function getBlocks($pdo) {
    return $pdo->query("SELECT s.*, u.full_name AS admin_name FROM schedule_blocks s
                        JOIN users u ON s.admin_id = u.user_id
                        WHERE s.blocked_date >= CURDATE() ORDER BY s.blocked_date, s.start_time")->fetchAll();
}
function addBlock($pdo, $adminId, $date, $start, $end, $reason) {
    $s = $pdo->prepare("INSERT INTO schedule_blocks (admin_id, blocked_date, start_time, end_time, reason) VALUES (?,?,?,?,?)");
    return $s->execute([$adminId, $date, $start, $end, $reason]);
}
function deleteBlock($pdo, $id) {
    $s = $pdo->prepare("DELETE FROM schedule_blocks WHERE block_id = ?");
    return $s->execute([$id]);
}

function getReport($pdo, $from, $to) {
    $r = [];
    $q = function ($sql) use ($pdo, $from, $to) { $s = $pdo->prepare($sql); $s->execute([$from, $to]); return $s; };

    $r['online']    = (int)$q("SELECT COUNT(*) FROM bookings WHERE booking_type='online'  AND booking_status<>'Cancelled' AND session_date BETWEEN ? AND ?")->fetchColumn();
    $r['walkin']    = (int)$q("SELECT COUNT(*) FROM bookings WHERE booking_type='walk-in' AND booking_status<>'Cancelled' AND session_date BETWEEN ? AND ?")->fetchColumn();
    $r['cancelled'] = (int)$q("SELECT COUNT(*) FROM bookings WHERE booking_status='Cancelled' AND session_date BETWEEN ? AND ?")->fetchColumn();
    $r['revenue']   = (float)$q("SELECT COALESCE(SUM(pay.amount_paid),0) FROM payments pay JOIN bookings b ON pay.booking_id=b.booking_id
                                 WHERE pay.payment_status='Verified' AND b.session_date BETWEEN ? AND ?")->fetchColumn();
    $r['payment_status'] = $q("SELECT pay.payment_status, COUNT(*) AS total, COALESCE(SUM(pay.amount_paid),0) AS amount
                              FROM payments pay JOIN bookings b ON pay.booking_id=b.booking_id
                              WHERE b.session_date BETWEEN ? AND ? GROUP BY pay.payment_status")->fetchAll();
    $r['packages'] = $q("SELECT p.name, COUNT(*) AS total FROM bookings b JOIN packages p ON b.package_id=p.package_id
                         WHERE b.booking_status<>'Cancelled' AND b.session_date BETWEEN ? AND ?
                         GROUP BY p.package_id, p.name ORDER BY total DESC")->fetchAll();
    $r['addons'] = $q("SELECT a.name, SUM(ba.quantity) AS total FROM booking_addons ba
                       JOIN bookings b ON ba.booking_id=b.booking_id JOIN addons a ON ba.addon_id=a.addon_id
                       WHERE b.booking_status<>'Cancelled' AND b.session_date BETWEEN ? AND ?
                       GROUP BY a.addon_id, a.name ORDER BY total DESC")->fetchAll();
    $r['backdrops'] = $q("SELECT d.color_name, COUNT(*) AS total FROM booking_backdrops bb
                          JOIN bookings b ON bb.booking_id=b.booking_id JOIN backdrops d ON bb.backdrop_id=d.backdrop_id
                          WHERE b.booking_status<>'Cancelled' AND b.session_date BETWEEN ? AND ?
                          GROUP BY d.backdrop_id, d.color_name ORDER BY total DESC")->fetchAll();
    return $r;
}

function getPaymentByBooking($pdo, $bookingId) {
    $s = $pdo->prepare("SELECT pay.*, v.full_name AS verified_by_name FROM payments pay
                        LEFT JOIN users v ON pay.verified_by = v.user_id WHERE pay.booking_id = ?");
    $s->execute([$bookingId]);
    return $s->fetch();
}
