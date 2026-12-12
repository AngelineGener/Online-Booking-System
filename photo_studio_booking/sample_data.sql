DELETE FROM notifications;
DELETE FROM booking_addons;
DELETE FROM booking_backdrops;
DELETE FROM payments;
DELETE FROM schedule_blocks;
DELETE FROM bookings;
DELETE FROM addons;
DELETE FROM backdrops;
DELETE FROM packages;
DELETE FROM users;
ALTER TABLE notifications AUTO_INCREMENT = 1;
ALTER TABLE booking_addons AUTO_INCREMENT = 1;
ALTER TABLE booking_backdrops AUTO_INCREMENT = 1;
ALTER TABLE payments AUTO_INCREMENT = 1;
ALTER TABLE schedule_blocks AUTO_INCREMENT = 1;
ALTER TABLE bookings AUTO_INCREMENT = 1;
ALTER TABLE addons AUTO_INCREMENT = 1;
ALTER TABLE backdrops AUTO_INCREMENT = 1;
ALTER TABLE packages AUTO_INCREMENT = 1;
ALTER TABLE users AUTO_INCREMENT = 1;

INSERT INTO users (full_name, email, phone_number, password_hash, role) VALUES
('Riva (Studio Owner)', 'admin@likhangalaala.com',        '0917 123 4567', '$2y$10$vtWdHE7ugl6YLXKgC6z3AemtzG19dzd/eScw3elXMpH4XHruH2nAC', 'admin'),
('Aj Gener',            'aj.gener@example.com',           '0918 222 3344', '$2y$10$pHqIRlGELwruGAO/io7gKuVpoxK5AC4uXhMAJ5KWN70HsptkqqUHW',  'customer'),
('Justine Silvestre',   'justine.silvestre@example.com',  '0919 555 6677', '$2y$10$pHqIRlGELwruGAO/io7gKuVpoxK5AC4uXhMAJ5KWN70HsptkqqUHW',  'customer'),
('Eurey Calderon',      'eurey.calderon@example.com',     '0920 888 9900', '$2y$10$pHqIRlGELwruGAO/io7gKuVpoxK5AC4uXhMAJ5KWN70HsptkqqUHW',  'customer');

INSERT INTO packages (name, tier, min_pax, max_pax, price, shoot_duration_mins, selection_duration_mins, max_backdrops, is_active) VALUES
('Solo',         'Standard', 1, 1,  295.00, 15, 10, 1, 1),
('Solo',         'Premium',  1, 1,  495.00, 20, 10, 2, 1),
('Duo',          'Standard', 2, 2,  495.00, 15, 10, 1, 1),
('Duo',          'Premium',  2, 2,  795.00, 25, 10, 2, 1),
('3-5 pax',      'Standard', 3, 5, 1095.00, 30, 15, 2, 1),
('3-5 pax',      'Premium',  3, 5, 1495.00, 40, 15, 3, 1),
('Group 5-10',   'Standard', 5, 10, 1995.00, 45, 20, 3, 1),
('Group 5-10',   'Premium',  5, 10, 2695.00, 60, 20, 4, 1);

INSERT INTO backdrops (color_name, is_available) VALUES
('Beige', 1), ('Nutmeg', 1), ('Pink', 1), ('Blue', 1);

INSERT INTO addons (name, price, extra_minutes, extra_backdrops, is_active) VALUES
('Extra Time (15 min)',     100.00, 15, 0, 1),
('Extra Backdrop',           50.00,  0, 1, 1),
('Additional Person / Pet', 100.00,  0, 0, 1),
('Prints (per print)',       25.00,  0, 0, 1),
('Soft Copies',             100.00,  0, 0, 1),
('Cake',                    450.00,  0, 0, 1);

INSERT INTO bookings (customer_id, walkin_name, package_id, booking_type, session_date, start_time, end_time, total_amount, booking_status, created_at) VALUES
(2, '',               1, 'online',  DATE_ADD(CURDATE(), INTERVAL 1 DAY),  '10:00:00', '10:25:00',  345.00, 'Approved',  DATE_SUB(NOW(), INTERVAL 2 DAY)),
(3, '',               4, 'online',  DATE_ADD(CURDATE(), INTERVAL 1 DAY),  '14:00:00', '14:50:00',  895.00, 'Pending',   DATE_SUB(NOW(), INTERVAL 1 DAY)),
(NULL, 'Kristine Lopez', 2, 'walk-in', CURDATE(),                        '11:00:00', '11:30:00',  495.00, 'Completed', DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(4, '',               5, 'online',  DATE_ADD(CURDATE(), INTERVAL 2 DAY),  '16:00:00', '16:45:00', 1145.00, 'Approved',  DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, '',               7, 'online',  DATE_ADD(CURDATE(), INTERVAL 5 DAY),  '13:00:00', '14:05:00', 2445.00, 'Pending',   DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(3, '',               1, 'online',  DATE_SUB(CURDATE(), INTERVAL 2 DAY),  '09:00:00', '09:25:00',  295.00, 'Completed', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(4, '',               3, 'online',  DATE_SUB(CURDATE(), INTERVAL 1 DAY),  '15:00:00', '15:25:00',  495.00, 'Cancelled', DATE_SUB(NOW(), INTERVAL 4 DAY));

INSERT INTO booking_backdrops (booking_id, backdrop_id) VALUES
(1,1), (2,3), (2,4), (3,2), (4,1), (4,2), (4,3), (5,1), (5,3), (5,4), (6,3), (7,4);

INSERT INTO booking_addons (booking_id, addon_id, quantity, subtotal) VALUES
(1, 4, 2,  50.00),
(2, 1, 1, 100.00),
(4, 2, 1,  50.00),
(5, 6, 1, 450.00);

INSERT INTO payments (booking_id, payment_method, reference_number, proof_image_url, amount_paid, payment_status, verified_by, paid_at) VALUES
(1, 'GCash',         'GC-100234', 'uploads/payments/sample_proof.svg',  345.00, 'Verified', 1,    DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 'Maya',          'MY-558120', 'uploads/payments/sample_proof.svg',  895.00, 'Pending',  NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, 'Cash',          'WALK-IN',   'uploads/payments/sample_proof.svg',  495.00, 'Verified', 1,    DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(4, 'Maya',          'MY-771903', 'uploads/payments/sample_proof.svg', 1145.00, 'Verified', 1,    DATE_SUB(NOW(), INTERVAL 2 DAY)),
(5, 'Bank Transfer', 'BT-77412',  'uploads/payments/sample_proof.svg', 2445.00, 'Pending',  NULL, DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(6, 'GCash',         'GC-099871', 'uploads/payments/sample_proof.svg',  295.00, 'Verified', 1,    DATE_SUB(NOW(), INTERVAL 6 DAY)),
(7, 'GCash',         'GC-100002', 'uploads/payments/sample_proof.svg',  495.00, 'Rejected', 1,    DATE_SUB(NOW(), INTERVAL 4 DAY));

INSERT INTO notifications (booking_id, notification_type, status, sent_at) VALUES
(1, 'booking_confirmation', 'Sent',    DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, 'booking_approved',     'Sent',    DATE_SUB(NOW(), INTERVAL 1 DAY)),
(2, 'booking_confirmation', 'Sent',    DATE_SUB(NOW(), INTERVAL 1 DAY)),
(4, 'booking_confirmation', 'Sent',    DATE_SUB(NOW(), INTERVAL 2 DAY)),
(4, 'booking_approved',     'Sent',    DATE_SUB(NOW(), INTERVAL 1 DAY)),
(5, 'booking_confirmation', 'Sent',    DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(5, 'reschedule_request',   'Pending', DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(6, 'booking_confirmation', 'Sent',    DATE_SUB(NOW(), INTERVAL 6 DAY)),
(6, 'session_completed',    'Sent',    DATE_SUB(NOW(), INTERVAL 2 DAY)),
(7, 'booking_confirmation', 'Sent',    DATE_SUB(NOW(), INTERVAL 4 DAY)),
(7, 'booking_cancelled',    'Sent',    DATE_SUB(NOW(), INTERVAL 3 DAY));

INSERT INTO schedule_blocks (admin_id, blocked_date, start_time, end_time, reason) VALUES
(1, DATE_ADD(CURDATE(), INTERVAL 10 DAY), '00:00:00', '23:59:00', 'Studio maintenance');
