<?php
/* =====================================================================
   vet/dashboard.php — Veterinarian dashboard (PC-23, PC-24, SRS 7.1)
   Only this vet's appointments in this vet's clinic are loaded (BR-07).
   ===================================================================== */
require_once __DIR__ . '/../includes/init.php';
$user = require_role('vet');
$vetId = (int) $user['user_id'];

$mine = db_where('appointments', ['vet_id' => $vetId, 'clinic_id' => $user['clinic_id']]);
$recordAppts = array_flip(array_column(db_where('medical_records', ['vet_id' => $vetId]), 'appointment_id'));

$today = date('Y-m-d');
$weekEnd = date('Y-m-d', strtotime('+7 days'));
$todayList = $week = $needsRecord = [];
$completed = $pending = 0;
foreach ($mine as $a) {
    if ($a['date'] === $today && $a['status'] !== 'Cancelled') $todayList[] = $a;
    if ($a['date'] > $today && $a['date'] <= $weekEnd && $a['status'] === 'Booked') $week[] = $a;
    if ($a['status'] === 'Completed') {
        $completed++;
        if (!isset($recordAppts[$a['appointment_id']])) $needsRecord[] = $a;
    }
    if ($a['status'] === 'Booked' && $a['date'] <= $today) $pending++; // waiting for Completed / No-Show
}
$todayList = sort_appointments($todayList);
$week = sort_appointments($week);
$needsRecord = sort_appointments($needsRecord, true);

$pets = index_by(db_all('pets'), 'pet_id');
$owners = index_by(db_where('users', ['role' => 'owner']), 'user_id');

$pageTitle = 'Vet dashboard';
$layout = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>

<section class="welcome">
    <div>
        <h1><?= greeting() ?>, <?= e($user['name']) ?></h1>
        <p>You have <strong><?= count($todayList) ?></strong> appointment<?= count($todayList) === 1 ? '' : 's' ?> today and <strong><?= count($week) ?></strong> in the next 7 days.</p>
        <div class="welcome-actions">
            <a class="btn btn-accent" href="<?= url('vet/schedule.php') ?>"><?= icon('calendar') ?> Open my schedule</a>
        </div>
    </div>
    <img class="welcome-img" src="<?= url('assets/images/hero-vet-cat.jpg') ?>" alt="A veterinarian gently examining a cat">
</section>

<div class="stats">
    <div class="stat-card"><span class="stat-icon"><?= icon('calendar') ?></span><div><div class="stat-value"><?= count($todayList) ?></div><div class="stat-label">Today's appointments</div></div></div>
    <div class="stat-card"><span class="stat-icon blue"><?= icon('clock') ?></span><div><div class="stat-value"><?= count($week) ?></div><div class="stat-label">Upcoming (7 days)</div></div></div>
    <div class="stat-card"><span class="stat-icon orange"><?= icon('check-circle') ?></span><div><div class="stat-value"><?= $completed ?></div><div class="stat-label">Completed</div></div></div>
    <div class="stat-card"><span class="stat-icon red"><?= icon('alert') ?></span><div><div class="stat-value"><?= $pending ?></div><div class="stat-label">Pending outcome</div></div></div>
</div>

<div class="dash-grid">
    <div class="stack">
        <div class="card">
            <div class="card-title"><h2>Today's appointments</h2><span class="badge badge-mint"><?= e(format_date($today)) ?></span></div>
            <?php if ($todayList): ?>
                <div class="appt-list">
                    <?php foreach ($todayList as $a): $pet = $pets[$a['pet_id']] ?? null; ?>
                        <div class="appt-item">
                            <div class="appt-time"><?= e(format_time($a['time_slot'])) ?></div>
                            <?php if ($pet): ?><img class="appt-pet" src="<?= e(pet_photo_url($pet)) ?>" alt="Photo of <?= e($pet['name']) ?>"><?php endif; ?>
                            <div class="appt-info">
                                <strong><?= e($pet['name'] ?? '') ?> <span class="text-muted small">(<?= e(($pet['species'] ?? '') . ', ' . ($pet['breed'] ?? '')) ?>)</span></strong>
                                <p class="meta"><?= icon('note') ?> <?= e($a['reason']) ?></p>
                                <p class="meta"><?= icon('user') ?> <?= e($owners[$a['owner_id']]['name'] ?? '') ?> · <?= e($owners[$a['owner_id']]['phone'] ?? '') ?></p>
                            </div>
                            <div class="appt-actions"><?= status_badge($a['status']) ?><?= vet_actions($a, isset($recordAppts[$a['appointment_id']]), 'vet/dashboard.php') ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon"><?= icon('calendar') ?></div>
                    <h3>No appointments today</h3>
                    <p>Enjoy a lighter day. New bookings will appear here automatically.</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-title"><h2>Next 7 days</h2><a href="<?= url('vet/schedule.php') ?>">Full schedule</a></div>
            <?php if ($week): ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Date</th><th>Time</th><th>Patient</th><th>Reason</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach (array_slice($week, 0, 8) as $a): $pet = $pets[$a['pet_id']] ?? null; ?>
                            <tr>
                                <td><?= e(format_date($a['date'])) ?></td>
                                <td><?= e(format_time($a['time_slot'])) ?></td>
                                <td><div class="cell-user"><?php if ($pet): ?><img class="avatar avatar-sm" src="<?= e(pet_photo_url($pet)) ?>" alt=""><?php endif; ?><div><strong><?= e($pet['name'] ?? '') ?></strong><span><?= e($pet['species'] ?? '') ?></span></div></div></td>
                                <td><?= e($a['reason']) ?></td>
                                <td><a class="btn btn-ghost btn-xs" href="<?= url('vet/appointment-details.php?id=' . (int) $a['appointment_id']) ?>">Details</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted mb-0">No bookings in the next 7 days yet.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card-title"><h2>Quick: add medical record</h2></div>
            <?php if ($needsRecord): ?>
                <p class="text-muted small">Completed visits that still need a record.</p>
                <div class="notif-list">
                    <?php foreach (array_slice($needsRecord, 0, 5) as $a): $pet = $pets[$a['pet_id']] ?? null; ?>
                        <a class="notif" href="<?= url('vet/add-medical-record.php?appointment_id=' . (int) $a['appointment_id']) ?>">
                            <span class="notif-icon"><?= icon('plus') ?></span>
                            <div><strong><?= e($pet['name'] ?? '') ?></strong><p><?= e($a['reason']) ?></p><small><?= e(format_date($a['date'])) ?></small></div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state" style="padding:20px">
                    <div class="empty-icon"><?= icon('check') ?></div>
                    <p class="mb-0">All completed visits have medical records.</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-title"><h2>Notifications</h2><a href="<?= url('notifications.php') ?>">See all</a></div>
            <?php $notes = user_notifications($vetId, 4); ?>
            <?php if ($notes): ?>
                <div class="notif-list">
                    <?php foreach ($notes as $n): ?>
                        <a class="notif <?= empty($n['is_read']) ? 'unread' : '' ?>" href="<?= url('notifications.php?open=' . (int) $n['notification_id']) ?>">
                            <span class="notif-icon"><?= icon('bell') ?></span>
                            <div><strong><?= e($n['title']) ?></strong><p><?= e($n['message']) ?></p><small><?= e(time_ago($n['created_at'])) ?></small></div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-muted mb-0">No notifications yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
