<?php
function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function money($n) { return '₱' . number_format((float)$n, 2); }
function fmtDate($d) { return $d ? date('M d, Y', strtotime($d)) : '—'; }
function fmtTime($t) { return $t ? date('g:i A', strtotime($t)) : '—'; }
function fmtDateTime($d) { return $d ? date('M d, Y g:i A', strtotime($d)) : '—'; }
function statusBadge($s) { return '<span class="badge badge-' . strtolower(e($s)) . '">' . e($s) . '</span>'; }
function paxLabel($p) { return $p['min_pax'] == $p['max_pax'] ? $p['min_pax'] . ' pax' : $p['min_pax'] . '–' . $p['max_pax'] . ' pax'; }

function showFlash() {
    if (isset($_SESSION['success'])) {
        echo '<div class="alert alert-success">' . e($_SESSION['success']) . '</div>';
        unset($_SESSION['success']);
    }
    if (isset($_SESSION['error'])) {
        echo '<div class="alert alert-error">' . e($_SESSION['error']) . '</div>';
        unset($_SESSION['error']);
    }
}

function sessionUserIsValid($pdo) {
    if (!isset($_SESSION['user_id'])) return false;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetchColumn() > 0;
}

function isLoggedIn() { return isset($_SESSION['user_id']); }
function isAdmin()    { return ($_SESSION['role'] ?? '') === 'admin'; }

function requireLogin() {
    global $pdo;
    if (!sessionUserIsValid($pdo)) {
        $_SESSION = [];
        header("Location: login.php");
        exit;
    }
}
function requireCustomer() {
    requireLogin();
    if (isAdmin()) { header("Location: admin_dashboard.php"); exit; }
}
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) { header("Location: index.php"); exit; }
}
function redirectIfLoggedIn() {
    if (isLoggedIn()) {
        header("Location: " . (isAdmin() ? "admin_dashboard.php" : "index.php"));
        exit;
    }
}
