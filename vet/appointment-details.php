<?php
/* =====================================================================
   vet/appointment-details.php — one appointment + mark Completed / No-Show
   (PC-24). A vet may open only their own appointments in their own
   clinic (BR-07). Q-07: earlier records shown are from this clinic only.
   ===================================================================== */
require_once __DIR__ . '/../includes/init.php';
$user = require_role('vet');

$appt = get_appointment((int) get_param('id'));
if (!$appt) not_found('This appointment does not exist.');
if ((int) $appt['clinic_id'] !== (int) $user['clinic_id'] || (int) $appt['vet_id'] !== (int) $user['user_id']) {
    access_denied('This appointment belongs to another veterinarian or clinic.');
}

/* ----- Change status ----- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $newStatus = post('status');
    $return = safe_next(post('return')) ?: 'vet/appointment-details.php?id=' . (int) $appt['appointment_id'];

    if (!in_array($newStatus, ['Completed', 'No-Show'], true)) {
        flash('error', 'Unknown status.');
    } elseif ($appt['status'] !== 'Booked') {
        flash('error', 'Only booked appointments can be marked as Completed or No-Show.');
    } elseif ($appt['date'] > date('Y-m-d')) {
        flash('error', 'A future appointment cannot be marked yet.');
    } else {
        db_update('appointments', 'appointment_id', $appt['appointment_id'], ['status' => $newStatus, 'updated_at' => now_string()]);
        $pet = get_pet((int) $appt['pet_id']);
        if ($newStatus === 'Completed') {
            notify((int) $appt['owner_id'], 'Visit completed', "{$pet['name']}'s visit with {$user['name']} on " . format_date($appt['date']) . ' is completed.', 'owner/pet-history.php?id=' . (int) $pet['pet_id']);
            flash('success', 'Marked as Completed. You can now add the medical record.');
            redirect('vet/add-medical-record.php?appointment_id=' . (int) $appt['appointment_id']);
        }
        notify((int) $appt['owner_id'], 'Missed appointment', "{$pet['name']}'s appointment on " . format_date($appt['date']) . ' at ' . format_time($appt['time_slot']) . ' was marked as No-Show.', 'owner/appointments.php?tab=history');
        flash('success', 'Marked as No-Show.');
    }
    redirect($return);
}

$pet = get_pet((int) $appt['pet_id']);
$owner = get_user((int) $appt['owner_id']);
$clinicRecords = pet_records((int) $appt['pet_id'], (int) $user['clinic_id']);
$thisRecord = null;
foreach ($clinicRecords as $r) if ((int) $r['appointment_id'] === (int) $appt['appointment_id']) $thisRecord = $r;

$pageTitle = 'Appointment #' . $appt['appointment_id'];
$layout = 'dashboard';
$activePage = 'vet/schedule.php';
require __DIR__ . '/../includes/header.php';
?>

<a class="back-link" href="<?= url('vet/schedule.php') ?>"><?= icon('arrow-left') ?> Back to schedule</a>
<div class="page-head">
    <div>
        <h1>Appointment #<?= (int) $appt['appointment_id'] ?> <?= status_badge($appt['status']) ?></h1>
        <p><?= e(format_date($appt['date'])) ?>, <?= e(slot_range($appt['time_slot'])) ?></p>
    </div>
    <div class="page-head-actions"><?= vet_actions($appt, (bool) $thisRecord, 'vet/appointment-details.php?id=' . (int) $appt['appointment_id']) ?></div>
</div>

<div class="dash-grid">
    <div class="stack">
        <div class="card">
            <h2 class="card-title">Visit details</h2>
            <dl class="info-list">
                <div><dt>Reason</dt><dd><?= e($appt['reason']) ?></dd></div>
                <div><dt>Booked on</dt><dd><?= e(date('d M Y, g:i A', strtotime($appt['created_at']))) ?></dd></div>
                <?php if (!empty($appt['rescheduled_from'])): ?><div><dt>Rescheduled from</dt><dd><?= e($appt['rescheduled_from']) ?></dd></div><?php endif; ?>
                <div><dt>Status</dt><dd><?= status_badge($appt['status']) ?></dd></div>
            </dl>
        </div>

        <div>
            <h2>Medical history at this clinic</h2>
            <?php if ($clinicRecords): ?>
                <div class="timeline">
                    <?php foreach ($clinicRecords as $r) echo record_card($r, false); ?>
                </div>
                <?php if ($thisRecord): ?>
                    <a class="btn btn-soft mt-2" href="<?= url('vet/add-medical-record.php?appointment_id=' . (int) $appt['appointment_id']) ?>"><?= icon('note') ?> Add a correction note</a>
                <?php endif; ?>
            <?php else: ?>
                <div class="card empty-state"><div class="empty-icon"><?= icon('file') ?></div><h3>No records yet</h3><p>This is the first visit recorded at your clinic.</p></div>
            <?php endif; ?>
        </div>
    </div>

    <aside class="stack">
        <div class="card">
            <img class="pet-profile-photo" src="<?= e(pet_photo_url($pet)) ?>" alt="Photo of <?= e($pet['name']) ?>">
            <h2 style="word-break:break-word"><?= e($pet['name']) ?></h2>
            <dl class="info-list">
                <div><dt>Species</dt><dd><?= e($pet['species']) ?></dd></div>
                <div><dt>Breed</dt><dd><?= e($pet['breed'] ?: '—') ?></dd></div>
                <div><dt>Gender</dt><dd><?= e($pet['gender']) ?></dd></div>
                <div><dt>Age</dt><dd><?= e($pet['age']) ?> years</dd></div>
                <div><dt>Weight</dt><dd><?= e($pet['weight']) ?> kg</dd></div>
            </dl>
        </div>
        <div class="card">
            <h2 class="card-title">Owner</h2>
            <dl class="info-list">
                <div><dt>Name</dt><dd><?= e($owner['name'] ?? '') ?></dd></div>
                <div><dt>Phone</dt><dd><?= e($owner['phone'] ?? '') ?></dd></div>
                <div><dt>E-mail</dt><dd><?= e($owner['email'] ?? '') ?></dd></div>
            </dl>
        </div>
    </aside>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
