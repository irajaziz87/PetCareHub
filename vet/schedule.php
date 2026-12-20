<?php
/* =====================================================================
   vet/schedule.php — today + next 7 days, grouped by day (PC-23)
   ?view=past shows the last 30 days.
   ===================================================================== */
require_once __DIR__ . '/../includes/init.php';
$user = require_role('vet');
$vetId = (int) $user['user_id'];
$view = get_param('view') === 'past' ? 'past' : 'week';

$mine = db_where('appointments', ['vet_id' => $vetId, 'clinic_id' => $user['clinic_id']]);
$recordAppts = array_flip(array_column(db_where('medical_records', ['vet_id' => $vetId]), 'appointment_id'));
$clinic = get_clinic((int) $user['clinic_id']);

// Build the list of days to show
$days = [];
if ($view === 'week') {
    for ($i = 0; $i <= 7; $i++) $days[] = date('Y-m-d', strtotime("+$i days"));
} else {
    for ($i = 1; $i <= 30; $i++) $days[] = date('Y-m-d', strtotime("-$i days"));
}
$byDay = array_fill_keys($days, []);
foreach (sort_appointments($mine) as $a) {
    if (isset($byDay[$a['date']])) $byDay[$a['date']][] = $a;
}
if ($view === 'past') $byDay = array_filter($byDay); // past view: only days with visits

$pets = index_by(db_all('pets'), 'pet_id');
$owners = index_by(db_where('users', ['role' => 'owner']), 'user_id');

$pageTitle = 'My schedule';
$layout = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div><h1>My schedule</h1><p><?= $view === 'week' ? 'Today and the next 7 days.' : 'Appointments of the last 30 days.' ?> Working days: <?= e(days_text($user['working_days'] ?? [])) ?>.</p></div>
</div>

<nav class="tabs" aria-label="Schedule view">
    <a href="?view=week" class="<?= $view === 'week' ? 'active' : '' ?>">Next 7 days</a>
    <a href="?view=past" class="<?= $view === 'past' ? 'active' : '' ?>">Past 30 days</a>
</nav>

<?php if (!$byDay): ?>
    <div class="card empty-state"><div class="empty-icon"><?= icon('calendar') ?></div><h3>No appointments in this period</h3></div>
<?php endif; ?>

<?php foreach ($byDay as $day => $list):
    $code = day_code($day);
    $working = in_array($code, $clinic['working_days'] ?? [], true) && in_array($code, $user['working_days'] ?? [], true); ?>
    <section class="day-group">
        <h2 class="day-group-title">
            <?= e(format_date($day)) ?>
            <?php if ($day === date('Y-m-d')): ?><span class="badge badge-accent">Today</span><?php endif; ?>
            <span class="badge badge-mint"><?= count($list) ?> appointment<?= count($list) === 1 ? '' : 's' ?></span>
        </h2>
        <?php if ($list): ?>
            <div class="appt-list">
                <?php foreach ($list as $a): $pet = $pets[$a['pet_id']] ?? null; ?>
                    <div class="appt-item">
                        <div class="appt-time"><?= e(format_time($a['time_slot'])) ?></div>
                        <?php if ($pet): ?><img class="appt-pet" src="<?= e(pet_photo_url($pet)) ?>" alt="Photo of <?= e($pet['name']) ?>"><?php endif; ?>
                        <div class="appt-info">
                            <strong><?= e($pet['name'] ?? '') ?> <span class="text-muted small">(<?= e($pet['species'] ?? '') ?>)</span></strong>
                            <p class="meta"><?= icon('note') ?> <?= e($a['reason']) ?> · <?= icon('user') ?> <?= e($owners[$a['owner_id']]['name'] ?? '') ?></p>
                        </div>
                        <div class="appt-actions"><?= status_badge($a['status']) ?><?= vet_actions($a, isset($recordAppts[$a['appointment_id']]), 'vet/schedule.php?view=' . $view) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-muted small"><?= $working ? 'No appointments booked yet.' : 'Day off.' ?></p>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
