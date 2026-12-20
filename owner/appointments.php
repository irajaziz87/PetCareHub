<?php
/* =====================================================================
   owner/appointments.php — upcoming appointments, history, cancel (PC-21)
   BR-04: cancel / reschedule only until 2 hours before (T-06).
   ===================================================================== */
require_once __DIR__ . '/../includes/init.php';
$user = require_role('owner');
$ownerId = (int) $user['user_id'];

/* ----- Cancel an appointment ----- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'cancel') {
    verify_csrf();
    $id = (int) post('appointment_id');
    [$handle, $rows] = db_lock('appointments');
    $appt = null;
    foreach ($rows as $i => $row) {
        if ((int) $row['appointment_id'] === $id) { $appt = $row; $index = $i; }
    }

    if (!$appt || (int) $appt['owner_id'] !== $ownerId) {
        db_release($handle);
        access_denied('You can only cancel your own appointments.');
    } elseif ($appt['status'] !== 'Booked') {
        db_release($handle);
        flash('error', 'Only booked appointments can be cancelled.');
    } elseif (!can_change_appointment($appt)) {
        db_release($handle);
        flash('error', 'Cancellation refused: appointments can only be cancelled until ' . CHANGE_LIMIT_HOURS . ' hours before the visit. Please call the clinic directly.');
    } else {
        $rows[$index]['status'] = 'Cancelled';
        $rows[$index]['updated_at'] = now_string();
        db_commit($handle, $rows);

        $pet = get_pet((int) $appt['pet_id']);
        $when = format_date($appt['date']) . ' at ' . format_time($appt['time_slot']);
        notify($ownerId, 'Appointment cancelled', "Your appointment for {$pet['name']} on $when was cancelled.", 'owner/appointments.php');
        notify((int) $appt['vet_id'], 'Appointment cancelled', "{$pet['name']}'s appointment on $when was cancelled by the owner. The slot is free again.", 'vet/schedule.php');
        flash('success', 'The appointment was cancelled and the clinic has been informed.');
    }
    redirect('owner/appointments.php');
}

$tab = in_array(get_param('tab'), ['upcoming', 'history'], true) ? get_param('tab') : 'upcoming';
$all = db_where('appointments', ['owner_id' => $ownerId]);
$upcoming = [];
$history = [];
foreach ($all as $a) {
    if ($a['status'] === 'Booked' && $a['date'] >= date('Y-m-d')) $upcoming[] = $a;
    else $history[] = $a;
}
$list = $tab === 'upcoming' ? sort_appointments($upcoming) : sort_appointments($history, true);

$pets = index_by(owner_pets($ownerId, true), 'pet_id');
$clinics = index_by(db_all('clinics'), 'clinic_id');
$vets = index_by(db_where('users', ['role' => 'vet']), 'user_id');

$pageTitle = 'My appointments';
$layout = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div><h1>My appointments</h1><p>View, reschedule or cancel your visits. Changes are possible until <?= CHANGE_LIMIT_HOURS ?> hours before the appointment.</p></div>
    <div class="page-head-actions"><a class="btn btn-primary" href="<?= url('owner/book-appointment.php') ?>"><?= icon('calendar-plus') ?> Book appointment</a></div>
</div>

<nav class="tabs" aria-label="Appointment filter">
    <a href="?tab=upcoming" class="<?= $tab === 'upcoming' ? 'active' : '' ?>">Upcoming (<?= count($upcoming) ?>)</a>
    <a href="?tab=history" class="<?= $tab === 'history' ? 'active' : '' ?>">History (<?= count($history) ?>)</a>
</nav>

<?php if ($list): ?>
    <div class="appt-list">
        <?php foreach ($list as $a):
            $pet = $pets[$a['pet_id']] ?? null;
            $changeable = can_change_appointment($a); ?>
            <div class="appt-item">
                <div class="appt-date"><strong><?= date('d', strtotime($a['date'])) ?></strong><span><?= date('M', strtotime($a['date'])) ?></span></div>
                <?php if ($pet): ?><img class="appt-pet" src="<?= e(pet_photo_url($pet)) ?>" alt="Photo of <?= e($pet['name']) ?>"><?php endif; ?>
                <div class="appt-info">
                    <strong><?= e($pet['name'] ?? 'Pet') ?> – <?= e($a['reason']) ?></strong>
                    <p class="meta"><?= icon('clock') ?> <?= e(format_date($a['date'])) ?>, <?= e(slot_range($a['time_slot'])) ?></p>
                    <p class="meta"><?= icon('stethoscope') ?> <?= e($vets[$a['vet_id']]['name'] ?? '') ?> · <a href="<?= url('clinic-details.php?id=' . (int) $a['clinic_id']) ?>"><?= e($clinics[$a['clinic_id']]['name'] ?? '') ?></a></p>
                    <?php if ($a['status'] === 'Booked' && !$changeable): ?>
                        <p class="meta"><?= icon('lock') ?> Less than <?= CHANGE_LIMIT_HOURS ?> hours left – online changes are locked.</p>
                    <?php endif; ?>
                </div>
                <div class="appt-actions">
                    <?= status_badge($a['status']) ?>
                    <?php if ($a['status'] === 'Booked'): ?>
                        <?php if ($changeable): ?>
                            <a class="btn btn-soft btn-xs" href="<?= url('owner/book-appointment.php?reschedule=' . (int) $a['appointment_id']) ?>"><?= icon('refresh') ?> Reschedule</a>
                        <?php endif; ?>
                        <form method="post" data-confirm="Cancel this appointment for <?= e($pet['name'] ?? 'your pet') ?>?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="cancel">
                            <input type="hidden" name="appointment_id" value="<?= (int) $a['appointment_id'] ?>">
                            <button class="btn btn-danger btn-xs" type="submit"><?= icon('x') ?> Cancel</button>
                        </form>
                    <?php elseif ($a['status'] === 'Completed' && $pet): ?>
                        <a class="btn btn-ghost btn-xs" href="<?= url('owner/pet-history.php?id=' . (int) $pet['pet_id']) ?>"><?= icon('file') ?> Record</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="card empty-state empty-state-lg">
        <div class="empty-icon"><?= icon('calendar') ?></div>
        <h3><?= $tab === 'upcoming' ? 'No upcoming appointments' : 'No past appointments yet' ?></h3>
        <p><?= $tab === 'upcoming' ? 'Book a visit with one of our partner clinics.' : 'Completed, cancelled and missed visits will appear here.' ?></p>
        <a class="btn btn-primary" href="<?= url('owner/book-appointment.php') ?>"><?= icon('calendar-plus') ?> Book appointment</a>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
