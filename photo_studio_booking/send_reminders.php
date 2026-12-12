<?php
if (php_sapi_name() !== 'cli') { http_response_code(403); exit("Run this from the command line."); }

require_once __DIR__ . '/core/dbConfig.php';
require_once __DIR__ . '/core/models.php';

$tomorrow = date('Y-m-d', strtotime('+1 day'));
$s = $pdo->prepare("SELECT b.booking_id FROM bookings b
                    WHERE b.session_date = ? AND b.booking_status = 'Approved' AND b.customer_id IS NOT NULL
                      AND NOT EXISTS (SELECT 1 FROM notifications n
                                      WHERE n.booking_id = b.booking_id AND n.notification_type = 'session_reminder')");
$s->execute([$tomorrow]);
$count = 0;
foreach ($s->fetchAll() as $row) { addNotification($pdo, $row['booking_id'], 'session_reminder'); $count++; }
echo "Reminders created: $count\n";
