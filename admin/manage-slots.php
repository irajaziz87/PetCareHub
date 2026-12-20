<?php
/* =====================================================================
   admin/manage-slots.php — working days, opening hours and slots (PC-10)
   1. Clinic working days and opening/closing time
   2. Blocked slots (holiday, meeting) for one vet or the whole clinic
   3. Slot preview for any vet and date
   Slot length is fixed at 30 minutes (BR-01).
   ===================================================================== */
require_once __DIR__ . '/../includes/init.php';
$user = require_role('clinic_admin');
$clinicId = (int) $user['clinic_id'];
$clinic = get_clinic($clinicId);
$vets = clinic_vets($clinicId);
$vetsById = index_by(clinic_vets($clinicId, false), 'user_id');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post('action');

    // ----- 1. Opening hours -----
    if ($action === 'hours') {
        $days  = array_values(array_intersect(DAY_CODES, (array) ($_POST['working_days'] ?? [])));
        $open  = post('open_time');
        $close = post('close_time');
        if (!$days) $errors[] = 'Choose at least one working day.';
        if (!in_array($open, all_half_hours(), true) || !in_array($close, all_half_hours(), true) || !generate_slots($open, $close)) {
            $errors[] = 'Closing time must be at least 30 minutes after opening time.';
        }
        if (!$errors) {
            $clinic['working_days'] = $days;
            $clinic['open_time'] = $open;
            $clinic['close_time'] = $close;
            db_update('clinics', 'clinic_id', $clinicId, [
                'working_days' => $days, 'open_time' => $open, 'close_time' => $close,
                'opening_hours' => clinic_hours_text($clinic),
            ]);
            flash('success', 'Opening hours saved. New bookings follow these hours; existing appointments are not changed.');
            redirect('admin/manage-slots.php');
        }
    }

    // ----- 2a. Block a slot or a whole day -----
    if ($action === 'block') {
        $date   = post('block_date');
        $time   = post('block_time');            // '' = whole day
        $vetId  = (int) post('block_vet');       // 0 = all vets
        $reason = post('block_reason');
        if (!is_valid_date($date) || $date < date('Y-m-d')) $errors[] = 'Choose today or a future date to block.';
        if ($time !== '' && !in_array($time, generate_slots($clinic['open_time'], $clinic['close_time']), true)) $errors[] = 'Choose a time inside the opening hours.';
        if ($vetId && !isset($vetsById[$vetId])) $errors[] = 'Choose a vet of your clinic.';
        if (mb_strlen($reason) > 80) $errors[] = 'Reason can be at most 80 characters.';
        if (!$errors) {
            $blocks = $clinic['blocked_slots'] ?? [];
            $blocks[] = ['block_id' => db_next_id($blocks, 'block_id'), 'vet_id' => $vetId, 'date' => $date, 'time' => $time, 'reason' => $reason];
            db_update('clinics', 'clinic_id', $clinicId, ['blocked_slots' => $blocks]);
            flash('success', 'The slot is now blocked and cannot be booked.');
            redirect('admin/manage-slots.php');
        }
    }

    // ----- 2b. Remove a block -----
    if ($action === 'unblock') {
        $blocks = array_values(array_filter($clinic['blocked_slots'] ?? [], fn($b) => (int) $b['block_id'] !== (int) post('block_id')));
        db_update('clinics', 'clinic_id', $clinicId, ['blocked_slots' => $blocks]);
        flash('success', 'The block was removed. The slot can be booked again.');
        redirect('admin/manage-slots.php');
    }
}

// ----- 3. Preview -----
$previewVet = $vetsById[(int) get_param('preview_vet')] ?? ($vets[0] ?? null);
$previewDate = is_valid_date(get_param('preview_date')) ? get_param('preview_date') : date('Y-m-d');
$preview = $previewVet ? get_day_slots($clinic, $previewVet, $previewDate, db_where('appointments', ['clinic_id' => $clinicId])) : null;

$upcomingBlocks = array_filter($clinic['blocked_slots'] ?? [], fn($b) => $b['date'] >= date('Y-m-d'));
usort($upcomingBlocks, fn($a, $b) => strcmp($a['date'] . $a['time'], $b['date'] . $b['time']));
$formDays = $_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'hours' ? (array) ($_POST['working_days'] ?? []) : $clinic['working_days'];

$pageTitle = 'Hours & slots';
$layout = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div><h1>Working hours &amp; slots</h1><p>Set when your clinic is open. Each appointment slot is <?= SLOT_MINUTES ?> minutes.</p></div>
</div>
<?php show_errors($errors); ?>

<div class="dash-grid">
    <div class="stack">
        <div class="card">
            <h2 class="card-title">Opening hours</h2>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="hours">
                <div class="form-group">
                    <span class="label">Working days</span>
                    <div class="check-group">
                        <?php foreach (DAY_CODES as $day): ?>
                            <label class="check-pill"><input type="checkbox" name="working_days[]" value="<?= $day ?>" <?= in_array($day, $formDays, true) ? 'checked' : '' ?>><span><?= $day ?></span></label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="open_time">Opening time</label>
                        <select id="open_time" name="open_time">
                            <?php foreach (all_half_hours() as $t): ?><option value="<?= $t ?>" <?= $t === $clinic['open_time'] ? 'selected' : '' ?>><?= format_time($t) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="close_time">Closing time</label>
                        <select id="close_time" name="close_time">
                            <?php foreach (all_half_hours() as $t): ?><option value="<?= $t ?>" <?= $t === $clinic['close_time'] ? 'selected' : '' ?>><?= format_time($t) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="slot_len">Slot length</label>
                        <input type="text" id="slot_len" value="<?= SLOT_MINUTES ?> minutes (fixed by rule BR-01)" readonly>
                    </div>
                    <div class="form-group">
                        <span class="label">Slots per day</span>
                        <p class="mb-0" style="padding:11px 0"><strong><?= count(generate_slots($clinic['open_time'], $clinic['close_time'])) ?></strong> per vet</p>
                    </div>
                </div>
                <div class="form-actions"><button class="btn btn-primary" type="submit"><?= icon('check') ?> Save opening hours</button></div>
            </form>
        </div>

        <div class="card">
            <h2 class="card-title">Slot preview</h2>
            <?php if ($previewVet): ?>
                <form method="get" class="toolbar">
                    <div class="form-group">
                        <label for="preview_vet">Veterinarian</label>
                        <select id="preview_vet" name="preview_vet">
                            <?php foreach ($vets as $v): ?><option value="<?= (int) $v['user_id'] ?>" <?= (int) $v['user_id'] === (int) $previewVet['user_id'] ? 'selected' : '' ?>><?= e($v['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="preview_date">Date</label>
                        <input type="date" id="preview_date" name="preview_date" value="<?= e($previewDate) ?>" min="<?= date('Y-m-d') ?>">
                    </div>
                    <button class="btn btn-soft" type="submit"><?= icon('eye') ?> Show</button>
                </form>
                <?php if ($preview['message']): ?><div class="slot-status mb-2"><?= e($preview['message']) ?></div><?php endif; ?>
                <div class="slot-grid">
                    <?php foreach ($preview['slots'] as $s): ?>
                        <label class="slot"><input type="radio" disabled <?= $s['status'] !== 'free' ? '' : 'checked' ?>><span title="<?= e(ucfirst($s['status'])) ?>"><?= e($s['label']) ?></span></label>
                    <?php endforeach; ?>
                </div>
                <div class="slot-legend"><span><i class="sel"></i>Free</span><span><i class="off"></i>Booked / blocked / past</span></div>
            <?php else: ?>
                <p class="text-muted">Add an active veterinarian to preview slots. <a href="<?= url('admin/manage-vets.php?add=1') ?>">Add a vet</a></p>
            <?php endif; ?>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <h2 class="card-title">Block a slot or day</h2>
            <p class="text-muted small">Use for holidays, meetings or a vet's leave. Blocked slots cannot be booked.</p>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="block">
                <div class="form-group"><label for="block_date">Date</label><input type="date" id="block_date" name="block_date" min="<?= date('Y-m-d') ?>" required></div>
                <div class="form-group">
                    <label for="block_time">Time</label>
                    <select id="block_time" name="block_time">
                        <option value="">Whole day</option>
                        <?php foreach (generate_slots($clinic['open_time'], $clinic['close_time']) as $t): ?><option value="<?= $t ?>"><?= format_time($t) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="block_vet">Veterinarian</label>
                    <select id="block_vet" name="block_vet">
                        <option value="0">All vets (whole clinic)</option>
                        <?php foreach ($vets as $v): ?><option value="<?= (int) $v['user_id'] ?>"><?= e($v['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label for="block_reason">Reason</label><input type="text" id="block_reason" name="block_reason" maxlength="80" placeholder="e.g. Public holiday"></div>
                <button class="btn btn-primary btn-block" type="submit"><?= icon('lock') ?> Block</button>
            </form>
        </div>

        <div class="card">
            <h2 class="card-title">Upcoming blocks</h2>
            <?php if ($upcomingBlocks): ?>
                <div class="notif-list">
                    <?php foreach ($upcomingBlocks as $b): ?>
                        <div class="notif">
                            <span class="notif-icon"><?= icon('lock') ?></span>
                            <div style="flex:1">
                                <strong><?= e(format_date($b['date'])) ?> · <?= $b['time'] === '' ? 'Whole day' : e(format_time($b['time'])) ?></strong>
                                <p><?= (int) $b['vet_id'] ? e($vetsById[$b['vet_id']]['name'] ?? 'Vet') : 'All vets' ?><?= $b['reason'] ? ' – ' . e($b['reason']) : '' ?></p>
                            </div>
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="unblock">
                                <input type="hidden" name="block_id" value="<?= (int) $b['block_id'] ?>">
                                <button class="icon-btn" type="submit" aria-label="Remove this block"><?= icon('trash') ?></button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-muted mb-0">No blocked slots.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
