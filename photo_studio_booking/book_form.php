<?php
$isWalkin  = ($mode === 'walk-in');
$closeTime = $isWalkin ? WALKIN_CLOSE : ONLINE_CLOSE;

$packages  = getPackages($pdo);
$backdrops = getBackdrops($pdo, true);
$addons    = getAddons($pdo);

$pkgId  = (int)($_GET['package_id'] ?? 0);
$date   = trim($_GET['date'] ?? '');
$selBackdrops = array_map('intval', (array)($_GET['backdrops'] ?? []));
$qty = [];
foreach ((array)($_GET['addons'] ?? []) as $k => $v) { $qty[(int)$k] = max(0, (int)$v); }
$walkinName = trim($_GET['walkin_name'] ?? '');

$calc = null; $slots = []; $problem = null;
if ($pkgId && $date !== '') {
    $calc = calculateBooking($pdo, $pkgId, $qty);
    if (!$calc)                                         $problem = "That package is not available.";
    elseif ($err = validateSessionDate($date, $mode))   $problem = $err;
    elseif (!$selBackdrops)                             $problem = "Please choose at least one backdrop color.";
    elseif (count($selBackdrops) > $calc['limit'])      $problem = "This package allows up to " . $calc['limit'] . " backdrop color(s). Remove some or add an Extra Backdrop add-on.";
    else $slots = getAvailableSlots($pdo, $date, $calc['duration'], $closeTime, $isWalkin);
}
$maxDate = date('Y-m-d', strtotime('+' . MAX_ADVANCE_DAYS . ' days'));
?>

<h2>Step 1 &middot; Choose your session</h2>
<form class="card-form" method="GET" action="">
    <div class="form-grid">
        <?php if ($isWalkin): ?>
        <div class="field full">
            <label>Customer Name</label>
            <input type="text" name="walkin_name" maxlength="100" value="<?= e($walkinName) ?>" required>
        </div>
        <?php endif; ?>
        <div class="field">
            <label>Package</label>
            <select name="package_id" required>
                <option value="">-- Select package --</option>
                <?php foreach ($packages as $p): ?>
                    <option value="<?= $p['package_id'] ?>" <?= $pkgId == $p['package_id'] ? 'selected' : '' ?>>
                        <?= e($p['name']) ?> (<?= e($p['tier']) ?>, <?= paxLabel($p) ?>) &ndash; <?= money($p['price']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label>Date</label>
            <input type="date" name="date" min="<?= date('Y-m-d') ?>" <?= $isWalkin ? '' : 'max="' . $maxDate . '"' ?> value="<?= e($date) ?>" required>
        </div>
        <div class="field full">
            <label>Backdrop colors <small>(limit depends on your package)</small></label>
            <div class="chips">
                <?php foreach ($backdrops as $b): ?>
                    <label class="chip-check">
                        <input type="checkbox" name="backdrops[]" value="<?= $b['backdrop_id'] ?>" <?= in_array((int)$b['backdrop_id'], $selBackdrops, true) ? 'checked' : '' ?>>
                        <span><?= e($b['color_name']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="field full">
            <label>Add-ons <small>(optional)</small></label>
            <div class="addon-list">
                <?php foreach ($addons as $a): ?>
                    <div class="addon-row">
                        <span><?= e($a['name']) ?> <small>&ndash; <?= money($a['price']) ?></small></span>
                        <input type="number" name="addons[<?= $a['addon_id'] ?>]" min="0" max="20" value="<?= (int)($qty[$a['addon_id']] ?? 0) ?>">
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <button type="submit">Show available times</button>
</form>

<?php if ($problem): ?>
    <div class="alert alert-error"><?= e($problem) ?></div>
<?php elseif ($calc): ?>

<h2>Step 2 &middot; <?= $isWalkin ? 'Pick a time' : 'Pick a time and pay' ?></h2>

<div class="summary">
    <div><strong><?= e($calc['package']['name']) ?></strong> &middot; <?= e($calc['package']['tier']) ?></div>
    <div>Date: <strong><?= fmtDate($date) ?></strong> &middot; Session length: <strong><?= $calc['duration'] ?> minutes</strong></div>
    <?php foreach ($calc['lines'] as $l): ?>
        <div>+ <?= e($l['name']) ?> &times; <?= $l['quantity'] ?> &ndash; <?= money($l['subtotal']) ?></div>
    <?php endforeach; ?>
    <div class="summary-total">Total: <?= money($calc['total']) ?></div>
</div>

<?php if (!$slots): ?>
    <div class="alert alert-error">No available time slots for this package on <?= fmtDate($date) ?>. Please try another date.</div>
<?php else: ?>
<form class="card-form" method="POST" action="<?= $isWalkin ? 'core/adminForms.php' : 'core/handleForms.php' ?>" enctype="multipart/form-data">
    <input type="hidden" name="package_id" value="<?= $pkgId ?>">
    <input type="hidden" name="date" value="<?= e($date) ?>">
    <?php foreach ($selBackdrops as $bid): ?><input type="hidden" name="backdrops[]" value="<?= $bid ?>"><?php endforeach; ?>
    <?php foreach ($calc['lines'] as $l): ?><input type="hidden" name="addons[<?= $l['addon_id'] ?>]" value="<?= $l['quantity'] ?>"><?php endforeach; ?>
    <?php if ($isWalkin): ?><input type="hidden" name="walkin_name" value="<?= e($walkinName) ?>"><?php endif; ?>

    <div class="field">
        <label>Available time slots</label>
        <div class="slots">
            <?php foreach ($slots as $i => $s): ?>
                <label class="slot">
                    <input type="radio" name="start_time" value="<?= $s ?>" <?= $i === 0 ? 'required' : '' ?>>
                    <span><?= date('g:i A', strtotime($s)) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (!$isWalkin): ?>
    <div class="form-grid">
        <div class="field">
            <label>Payment channel</label>
            <select name="payment_method" required>
                <option value="">-- Select --</option>
                <?php foreach ($PAYMENT_METHODS as $m): ?><option><?= e($m) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label>Reference number</label>
            <input type="text" name="reference_number" maxlength="100" placeholder="Transaction / reference no.">
        </div>
        <div class="field full">
            <label>Payment proof <small>(screenshot, optional if you entered a reference number)</small></label>
            <input type="file" name="proof" accept="image/png, image/jpeg, image/gif, image/webp">
        </div>
    </div>
    <p class="note">Please send <strong><?= money($calc['total']) ?></strong> through your chosen channel, then enter the reference number or upload your proof. The studio will verify it.</p>
    <?php endif; ?>

    <button type="submit" name="<?= $isWalkin ? 'createWalkin' : 'createBooking' ?>" class="btn-block">
        <?= $isWalkin ? 'Add walk-in session' : 'Submit booking' ?>
    </button>
</form>
<?php endif; ?>
<?php endif; ?>
