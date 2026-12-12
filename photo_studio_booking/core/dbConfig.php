<?php
session_start();
date_default_timezone_set('Asia/Manila');

$host   = "localhost";
$dbname = "photo_studio_booking_db";
$user   = "root";
$pass   = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

define('STUDIO_OPEN',      '09:00'); 
define('WALKIN_CLOSE',     '17:30');  
define('ONLINE_CLOSE',     '20:30');
define('SLOT_STEP_MINS',   15); 
define('MAX_ADVANCE_DAYS', 90);

$PAYMENT_METHODS = ['GCash', 'Maya', 'Bank Transfer'];
