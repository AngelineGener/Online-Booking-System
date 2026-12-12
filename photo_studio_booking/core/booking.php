<?php
function timeToMins($t) { $p = explode(':', $t); return ((int)$p[0]) * 60 + (int)$p[1]; }
function minsToTime($m) { return sprintf('%02d:%02d', intdiv($m, 60), $m % 60); }

function validateSessionDate($date, $mode = 'online') {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) return "Please choose a valid date.";
    if ($date < date('Y-m-d')) return "You cannot book a date that has already passed.";
    if ($mode === 'online' && $date > date('Y-m-d', strtotime('+' . MAX_ADVANCE_DAYS . ' days'))) {
        return "Online bookings can only be made up to " . MAX_ADVANCE_DAYS . " days ahead.";
    }
    return null;
}

function calculateBooking($pdo, $packageId, $addonQty) {
    $package = getPackageById($pdo, $packageId);
    if (!$package || !$package['is_active']) return null;

    $duration = (int)$package['shoot_duration_mins'] + (int)$package['selection_duration_mins'];
    $total    = (float)$package['price'];
    $limit    = (int)$package['max_backdrops'];
    $lines    = [];

    foreach (getAddons($pdo, true) as $a) {
        $q = min(20, max(0, (int)($addonQty[$a['addon_id']] ?? 0)));
        if ($q === 0) continue;
        $sub = (float)$a['price'] * $q;
        $total    += $sub;
        $duration += (int)$a['extra_minutes'] * $q;
        $limit    += (int)$a['extra_backdrops'] * $q;
        $lines[] = ['addon_id' => $a['addon_id'], 'name' => $a['name'], 'quantity' => $q, 'subtotal' => $sub];
    }
    return ['package' => $package, 'duration' => $duration, 'total' => $total, 'limit' => $limit, 'lines' => $lines];
}

function getAvailableSlots($pdo, $date, $duration, $closeTime, $skipPast = false, $excludeBookingId = null, $lock = false) {
    $busy = [];

    $sql = "SELECT start_time, end_time FROM bookings
            WHERE session_date = ? AND booking_status IN ('Pending','Approved','Completed')";
    $params = [$date];
    if ($excludeBookingId) { $sql .= " AND booking_id <> ?"; $params[] = $excludeBookingId; }
    if ($lock) { $sql .= " FOR UPDATE"; }
    $s = $pdo->prepare($sql);
    $s->execute($params);
    foreach ($s->fetchAll() as $row) {
        $busy[] = [timeToMins($row['start_time']), timeToMins($row['end_time'])];
    }

    $s = $pdo->prepare("SELECT start_time, end_time FROM schedule_blocks WHERE blocked_date = ?");
    $s->execute([$date]);
    foreach ($s->fetchAll() as $row) {
        $busy[] = [timeToMins($row['start_time']), timeToMins($row['end_time'])];
    }

    $open  = timeToMins(STUDIO_OPEN);
    $close = timeToMins($closeTime);
    $nowMins = (!$skipPast && $date === date('Y-m-d')) ? ((int)date('G') * 60 + (int)date('i')) : -1;

    $slots = [];
    for ($start = $open; $start + $duration <= $close; $start += SLOT_STEP_MINS) {
        if ($start <= $nowMins) continue;
        $end = $start + $duration;
        $clash = false;
        foreach ($busy as [$bs, $be]) {
            if ($start < $be && $end > $bs) { $clash = true; break; }
        }
        if (!$clash) $slots[] = minsToTime($start);
    }
    return $slots;
}

function saveBooking($pdo, $o) {
    $fail = function ($msg) { return ['ok' => false, 'error' => $msg, 'booking_id' => null]; };
    $isWalkin = ($o['type'] === 'walk-in');

    $calc = calculateBooking($pdo, (int)$o['package_id'], $o['addon_qty']);
    if (!$calc) return $fail("That package is not available.");
    if ($err = validateSessionDate($o['date'], $o['type'])) return $fail($err);

    // Backdrops: at least one, within the limit, and all currently available
    $ids = array_values(array_unique(array_map('intval', $o['backdrops'])));
    if (count($ids) < 1) return $fail("Please choose at least one backdrop color.");
    if (count($ids) > $calc['limit']) return $fail("Your package allows up to " . $calc['limit'] . " backdrop color(s).");
    $validIds = array_column(getBackdrops($pdo, true), 'backdrop_id');
    foreach ($ids as $id) {
        if (!in_array($id, $validIds)) return $fail("One of the chosen backdrops is not available.");
    }

    if (!preg_match('/^\d{2}:\d{2}$/', $o['start'])) return $fail("Please choose a time slot.");
    $closeTime = $isWalkin ? WALKIN_CLOSE : ONLINE_CLOSE;

    try {
        $pdo->beginTransaction();

        $slots = getAvailableSlots($pdo, $o['date'], $calc['duration'], $closeTime, $isWalkin, null, true);
        if (!in_array($o['start'], $slots, true)) {
            $pdo->rollBack();
            return $fail("Sorry, that time slot is no longer available. Please choose another one.");
        }

        $startM = timeToMins($o['start']);
        $end = minsToTime($startM + $calc['duration']);

        $s = $pdo->prepare("INSERT INTO bookings (customer_id, walkin_name, package_id, booking_type, session_date,
                                                  start_time, end_time, total_amount, booking_status)
                            VALUES (?,?,?,?,?,?,?,?,?)");
        $s->execute([$o['customer_id'], $o['walkin_name'] ?? '', $calc['package']['package_id'], $o['type'],
                     $o['date'], $o['start'] . ':00', $end . ':00', $calc['total'], $o['status']]);
        $bookingId = (int)$pdo->lastInsertId();

        $s = $pdo->prepare("INSERT INTO booking_backdrops (booking_id, backdrop_id) VALUES (?, ?)");
        foreach ($ids as $id) { $s->execute([$bookingId, $id]); }

        $s = $pdo->prepare("INSERT INTO booking_addons (booking_id, addon_id, quantity, subtotal) VALUES (?,?,?,?)");
        foreach ($calc['lines'] as $line) {
            $s->execute([$bookingId, $line['addon_id'], $line['quantity'], $line['subtotal']]);
        }

        $pay = $o['payment'];
        $s = $pdo->prepare("INSERT INTO payments (booking_id, payment_method, reference_number, proof_image_url,
                                                  amount_paid, payment_status, verified_by)
                            VALUES (?,?,?,?,?,?,?)");
        $s->execute([$bookingId, $pay['method'], $pay['reference'], $pay['proof'], $calc['total'],
                     $pay['status'], $pay['verified_by']]);

        if (!$isWalkin) addNotification($pdo, $bookingId, 'booking_confirmation');

        $pdo->commit();
        return ['ok' => true, 'error' => null, 'booking_id' => $bookingId];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log("saveBooking failed: " . $e->getMessage());
        return $fail("Something went wrong while saving the booking. Please try again.");
    }
}

function rescheduleBooking($pdo, $bookingId, $date, $start) {
    $b = getBookingById($pdo, $bookingId);
    if (!$b || !in_array($b['booking_status'], ['Pending', 'Approved'])) {
        return "Only pending or approved bookings can be rescheduled.";
    }
    if ($err = validateSessionDate($date, 'walk-in')) return $err;
    if (!preg_match('/^\d{2}:\d{2}$/', $start)) return "Please choose a time slot.";

    $duration = timeToMins($b['end_time']) - timeToMins($b['start_time']);
    $close = $b['booking_type'] === 'walk-in' ? WALKIN_CLOSE : ONLINE_CLOSE;

    try {
        $pdo->beginTransaction();
        $slots = getAvailableSlots($pdo, $date, $duration, $close, true, $bookingId, true);
        if (!in_array($start, $slots, true)) {
            $pdo->rollBack();
            return "That time slot is not available.";
        }
        $end = minsToTime(timeToMins($start) + $duration);
        $s = $pdo->prepare("UPDATE bookings SET session_date = ?, start_time = ?, end_time = ? WHERE booking_id = ?");
        $s->execute([$date, $start . ':00', $end . ':00', $bookingId]);
        resolveRescheduleRequests($pdo, $bookingId);
        if ($b['customer_id']) addNotification($pdo, $bookingId, 'booking_rescheduled');
        $pdo->commit();
        return null;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log("reschedule failed: " . $e->getMessage());
        return "Could not reschedule the booking.";
    }
}
