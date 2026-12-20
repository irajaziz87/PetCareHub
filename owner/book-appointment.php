<?php
/* =====================================================================
   owner/book-appointment.php — UC-6 Book Appointment (PC-18 … PC-22)
   Three modes:
     book-appointment.php                 -> new booking
     book-appointment.php?reschedule=ID   -> change date/time (UC-7, BR-04)
     book-appointment.php?confirmed=ID    -> booking confirmation
   Flow: choose clinic, vet, pet and date -> free slots are loaded with
   fetch() -> choose slot + reason -> server checks the slot AGAIN inside
   a file lock and saves (PC-20, BR-02).
   ===================================================================== */
require_once __DIR__ . '/../includes/init.php';
$user = require_role('owner');
$ownerId = (int) $user['user_id'];

/* ---------------- Confirmation view ---------------- */
$confirmedId = (int) get_param('confirmed');
if ($confirmedId) {
    $appt = get_appointment($confirmedId);
    if (!$appt || (int) $appt['owner_id'] !== $ownerId) access_denied();
    $clinic = get_clinic((int) $appt['clinic_id']);
    $vet = get_user((int) $appt['vet_id']);
    $pet = get_pet((int) $appt['pet_id']);

    $pageTitle = 'Appointment confirmed';
    $layout = 'dashboard';
    $activePage = 'owner/appointments.php';
    require __DIR__ . '/../includes/header.php'; ?>
    <div class="card confirm-card">
        <div class="confirm-icon"><?= icon('check') ?></div>
        <h1><?= get_param('rescheduled') ? 'Appointment rescheduled!' : 'Appointment booked!' ?></h1>
        <p class="text-muted">Your appointment is confirmed with status <?= status_badge($appt['status']) ?>. The veterinarian has been notified and a confirmation e-mail was sent to <?= e($user['email']) ?>.</p>
        <dl class="info-list">
            <div><dt>Booking number</dt><dd>#<?= (int) $appt['appointment_id'] ?></dd></div>
            <div><dt>Pet</dt><dd><?= e($pet['name'] ?? '') ?> (<?= e($pet['species'] ?? '') ?>)</dd></div>
            <div><dt>Clinic</dt><dd><?= e($clinic['name'] ?? '') ?></dd></div>
            <div><dt>Address</dt><dd><?= e(($clinic['address'] ?? '') . ', ' . ($clinic['city'] ?? '')) ?></dd></div>
            <div><dt>Veterinarian</dt><dd><?= e($vet['name'] ?? '') ?></dd></div>
            <div><dt>Date</dt><dd><?= e(format_date($appt['date'])) ?></dd></div>
            <div><dt>Time</dt><dd><?= e(slot_range($appt['time_slot'])) ?></dd></div>
            <div><dt>Reason</dt><dd><?= e($appt['reason']) ?></dd></div>
        </dl>
        <p class="hint"><?= icon('info') ?> You can reschedule or cancel online until <?= CHANGE_LIMIT_HOURS ?> hours before the appointment. Fees are paid at the clinic.</p>
        <div class="flex flex-wrap" style="justify-content:center">
            <a class="btn btn-primary" href="<?= url('owner/appointments.php') ?>"><?= icon('calendar') ?> My appointments</a>
            <a class="btn btn-ghost" href="<?= url('owner/dashboard.php') ?>">Back to dashboard</a>
        </div>
    </div>
    <?php require __DIR__ . '/../includes/footer.php';
    exit;
}

/* ---------------- Reschedule mode? ---------------- */
$rescheduleId = (int) (get_param('reschedule') ?: post('reschedule'));
$original = null;
if ($rescheduleId) {
    $original = get_appointment($rescheduleId);
    if (!$original || (int) $original['owner_id'] !== $ownerId) access_denied('You can only reschedule your own appointments.');
    if (!can_change_appointment($original)) {
        flash('error', 'This appointment can no longer be rescheduled. Changes are allowed only for booked appointments until ' . CHANGE_LIMIT_HOURS . ' hours before the visit.');
        redirect('owner/appointments.php');
    }
}

$pets = owner_pets($ownerId);
$clinics = active_clinics();
$clinicsById = index_by($clinics, 'clinic_id');

// Vet list for JavaScript (only active vets of active clinics)
$vetData = [];
foreach ($clinics as $c) {
    foreach (clinic_vets((int) $c['clinic_id']) as $v) {
        $vetData[] = ['id' => (int) $v['user_id'], 'clinic_id' => (int) $c['clinic_id'], 'name' => $v['name'], 'specialization' => $v['specialization']];
    }
}

// Current selections (from the form, the URL, or the appointment being rescheduled)
$sel = [
    'clinic_id' => (int) ($original['clinic_id'] ?? (post('clinic_id') ?: get_param('clinic_id'))),
    'vet_id'    => (int) ($original['vet_id'] ?? (post('vet_id') ?: get_param('vet_id'))),
    'pet_id'    => (int) ($original['pet_id'] ?? (post('pet_id') ?: get_param('pet_id'))),
    'date'      => post('date') ?: ($original['date'] ?? ''),
    'time_slot' => post('time_slot'),
    'reason'    => post('reason') ?: ($original['reason'] ?? ''),
];

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $clinic = get_clinic($sel['clinic_id']);
    $vet    = get_user($sel['vet_id']);
    $pet    = get_pet($sel['pet_id']);

    if (!$clinic || $clinic['status'] !== 'Active')  $errors[] = 'Please choose a clinic.';
    if (!$vet || $vet['role'] !== 'vet' || $vet['status'] !== 'active' || !$clinic || (int) $vet['clinic_id'] !== (int) $clinic['clinic_id']) {
        $errors[] = 'Please choose a veterinarian of the selected clinic.';
    }
    // BR-03: an owner can only book for pets they own
    if (!$pet || (int) $pet['owner_id'] !== $ownerId || $pet['status'] !== 'active') $errors[] = 'Please choose one of your own pets.';
    if (!is_valid_date($sel['date']))                         $errors[] = 'Please choose a valid date.';
    if (!preg_match('/^\d{2}:\d{2}$/', $sel['time_slot']))   $errors[] = 'Please select a free time slot.';
    if ($sel['reason'] === '' || mb_strlen($sel['reason']) > 255) $errors[] = 'Please describe the reason for the visit (max 255 characters).';

    if (!$errors) {
        // Lock the appointments file: nobody else can book while we check and save.
        [$handle, $rows] = db_lock('appointments');

        if ($original) {
            // BR-04 is checked again at the moment of saving
            $current = null;
            foreach ($rows as $row) if ((int) $row['appointment_id'] === $rescheduleId) $current = $row;
            if (!$current || !can_change_appointment($current)) {
                db_release($handle);
                flash('error', 'Rescheduling is only allowed until ' . CHANGE_LIMIT_HOURS . ' hours before the appointment.');
                redirect('owner/appointments.php');
            }
        }

        // PC-20 / BR-02 / PC-22: is the slot still free, in the future and inside opening hours?
        $slotError = slot_error($clinic, $vet, $sel['date'], $sel['time_slot'], $rows, $rescheduleId);
        if ($slotError !== '') {
            db_release($handle);
            $errors[] = $slotError;   // UC-6 alternative flow 4a: "slot already booked"
            $sel['time_slot'] = '';
        } elseif ($original) {
            foreach ($rows as $i => $row) {
                if ((int) $row['appointment_id'] === $rescheduleId) {
                    $rows[$i]['date'] = $sel['date'];
                    $rows[$i]['time_slot'] = $sel['time_slot'];
                    $rows[$i]['reason'] = $sel['reason'];
                    $rows[$i]['reminder_sent'] = false;
                    $rows[$i]['rescheduled_from'] = $original['date'] . ' ' . $original['time_slot'];
                    $rows[$i]['updated_at'] = now_string();
                }
            }
            db_commit($handle, $rows);

            $when = format_date($sel['date']) . ' at ' . format_time($sel['time_slot']);
            notify($ownerId, 'Appointment rescheduled', "{$pet['name']}'s appointment with {$vet['name']} was moved to $when.", 'owner/appointments.php');
            notify((int) $vet['user_id'], 'Appointment rescheduled', "{$pet['name']} ({$pet['species']}) moved from " . format_date($original['date']) . ' ' . format_time($original['time_slot']) . " to $when.", 'vet/appointment-details.php?id=' . $rescheduleId);
            redirect('owner/book-appointment.php?confirmed=' . $rescheduleId . '&rescheduled=1');
        } else {
            $newId = db_next_id($rows, 'appointment_id');
            $rows[] = [
                'appointment_id' => $newId,
                'clinic_id'      => (int) $clinic['clinic_id'],
                'vet_id'         => (int) $vet['user_id'],
                'pet_id'         => (int) $pet['pet_id'],
                'owner_id'       => $ownerId,
                'date'           => $sel['date'],
                'time_slot'      => $sel['time_slot'],
                'reason'         => $sel['reason'],
                'status'         => 'Booked',
                'reminder_sent'  => false,
                'created_at'     => now_string(),
                'updated_at'     => now_string(),
            ];
            db_commit($handle, $rows);

            // UC-6 step 5: notify the vet and e-mail the owner (PC-28, PC-29)
            $when = format_date($sel['date']) . ' at ' . format_time($sel['time_slot']);
            notify($ownerId, 'Appointment booked', "{$pet['name']} is booked with {$vet['name']} at {$clinic['name']} on $when.", 'owner/appointments.php');
            notify((int) $vet['user_id'], 'New appointment assigned', "{$pet['name']} ({$pet['species']}) was booked with you on $when. Reason: {$sel['reason']}", 'vet/appointment-details.php?id=' . $newId);
            redirect('owner/book-appointment.php?confirmed=' . $newId);
        }
    }
}

$selectedClinic = $clinicsById[$sel['clinic_id']] ?? null;
$petsById = index_by(owner_pets($ownerId, true), 'pet_id');

$pageTitle = $original ? 'Reschedule appointment' : 'Book an appointment';
$layout = 'dashboard';
$activePage = $original ? 'owner/appointments.php' : 'owner/book-appointment.php';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1><?= $original ? 'Reschedule appointment #' . (int) $original['appointment_id'] : 'Book an appointment' ?></h1>
        <p><?= $original ? 'Choose a new date and time. The clinic, vet and pet stay the same.' : 'Choose a clinic, a veterinarian, your pet and a free 30-minute slot.' ?></p>
    </div>
</div>

<?php if (!$pets && !$original): ?>
    <div class="card empty-state empty-state-lg">
        <div class="empty-icon"><?= icon('paw') ?></div>
        <h3>Add a pet first</h3>
        <p>You need at least one pet profile before you can book an appointment.</p>
        <a class="btn btn-primary" href="<?= url('owner/add-pet.php') ?>"><?= icon('plus') ?> Add a pet</a>
    </div>
<?php else: ?>
    <?php show_errors($errors); ?>
    <form id="bookingForm" method="post" class="dash-grid"
          data-slots-url="<?= url('api/slots.php') ?>"
          data-ignore="<?= (int) $rescheduleId ?>"
          data-selected-time="<?= e($sel['time_slot']) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="reschedule" value="<?= (int) $rescheduleId ?>">
        <script type="application/json" id="vetData"><?= json_encode($vetData, JSON_HEX_TAG | JSON_HEX_AMP) ?></script>

        <div class="stack">
            <div class="card">
                <h2 class="form-section-title mt-0"><?= icon('building') ?> 1. Clinic, vet and pet</h2>
                <?php if ($original): ?>
                    <?php $ov = get_user((int) $original['vet_id']); $op = $petsById[$original['pet_id']] ?? null; ?>
                    <input type="hidden" id="clinic_id" name="clinic_id" value="<?= (int) $original['clinic_id'] ?>" data-label="<?= e($selectedClinic['name'] ?? '') ?>">
                    <input type="hidden" id="vet_id" name="vet_id" value="<?= (int) $original['vet_id'] ?>" data-label="<?= e($ov['name'] ?? '') ?>">
                    <input type="hidden" id="pet_id" name="pet_id" value="<?= (int) $original['pet_id'] ?>" data-label="<?= e($op['name'] ?? '') ?>">
                    <dl class="info-list">
                        <div><dt>Clinic</dt><dd><?= e($selectedClinic['name'] ?? '') ?></dd></div>
                        <div><dt>Veterinarian</dt><dd><?= e($ov['name'] ?? '') ?></dd></div>
                        <div><dt>Pet</dt><dd><?= e($op['name'] ?? '') ?></dd></div>
                        <div><dt>Current time</dt><dd><?= e(format_date($original['date']) . ', ' . format_time($original['time_slot'])) ?></dd></div>
                    </dl>
                <?php else: ?>
                    <div class="form-grid">
                        <div class="form-group full">
                            <label for="clinic_id">Clinic <span class="req">*</span></label>
                            <select id="clinic_id" name="clinic_id" required>
                                <option value="">Choose a clinic</option>
                                <?php foreach ($clinics as $c): ?>
                                    <option value="<?= (int) $c['clinic_id'] ?>" <?= (int) $c['clinic_id'] === $sel['clinic_id'] ? 'selected' : '' ?>><?= e($c['name']) ?> – <?= e($c['city']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="vet_id">Veterinarian <span class="req">*</span></label>
                            <select id="vet_id" name="vet_id" required>
                                <option value="">Choose a veterinarian</option>
                                <?php foreach ($vetData as $v): if ($v['clinic_id'] !== $sel['clinic_id']) continue; ?>
                                    <option value="<?= $v['id'] ?>" <?= $v['id'] === $sel['vet_id'] ? 'selected' : '' ?>><?= e($v['name'] . ' – ' . $v['specialization']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="pet_id">Pet <span class="req">*</span></label>
                            <select id="pet_id" name="pet_id" required>
                                <option value="">Choose your pet</option>
                                <?php foreach ($pets as $p): ?>
                                    <option value="<?= (int) $p['pet_id'] ?>" <?= (int) $p['pet_id'] === $sel['pet_id'] ? 'selected' : '' ?>><?= e($p['name']) ?> (<?= e($p['species']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <?php if ($selectedClinic): ?>
                        <p class="hint mt-2"><?= icon('clock') ?> <?= e($selectedClinic['name']) ?> is open <?= e(clinic_hours_text($selectedClinic)) ?>.</p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="card">
                <h2 class="form-section-title mt-0"><?= icon('calendar') ?> 2. Date and free time slot</h2>
                <div class="form-group" style="max-width:280px">
                    <label for="date">Date <span class="req">*</span></label>
                    <input type="date" id="date" name="date" value="<?= e($sel['date']) ?>" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+90 days')) ?>" required>
                </div>
                <span class="label">Available slots (<?= SLOT_MINUTES ?> min each)</span>
                <div id="slotStatus" class="slot-status mt-1" aria-live="polite">Choose a clinic, a veterinarian and a date to see the free time slots.</div>
                <div id="slotGrid" class="slot-grid mt-1"></div>
                <div class="slot-legend"><span><i></i>Free</span><span><i class="sel"></i>Selected</span><span><i class="off"></i>Booked / unavailable</span></div>
                <noscript><p class="alert alert-warning">Please enable JavaScript to load the free time slots.</p></noscript>
            </div>

            <div class="card">
                <h2 class="form-section-title mt-0"><?= icon('note') ?> 3. Reason for the visit</h2>
                <div class="form-group mb-0">
                    <label for="reason">Reason <span class="req">*</span></label>
                    <textarea id="reason" name="reason" maxlength="255" required placeholder="e.g. Annual vaccination, limping, skin problem…"><?= e($sel['reason']) ?></textarea>
                </div>
            </div>
        </div>

        <aside class="card sticky-card">
            <h2 class="card-title">Booking summary</h2>
            <dl class="info-list">
                <div><dt>Clinic</dt><dd id="sumClinic">—</dd></div>
                <div><dt>Vet</dt><dd id="sumVet">—</dd></div>
                <div><dt>Pet</dt><dd id="sumPet">—</dd></div>
                <div><dt>Date</dt><dd id="sumDate">—</dd></div>
                <div><dt>Time</dt><dd id="sumTime">—</dd></div>
            </dl>
            <button class="btn btn-primary btn-block btn-lg mt-2" type="submit"><?= icon('check') ?> <?= $original ? 'Confirm new time' : 'Confirm booking' ?></button>
            <p class="hint mt-2"><?= icon('info') ?> You can cancel or reschedule until <?= CHANGE_LIMIT_HOURS ?> hours before the visit.</p>
            <?php if ($original): ?><a class="btn btn-ghost btn-block" href="<?= url('owner/appointments.php') ?>">Keep current time</a><?php endif; ?>
        </aside>
    </form>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
