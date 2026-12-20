<?php
/* =====================================================================
   owner/dashboard.php — Pet Owner dashboard (SRS 7.1)
   ===================================================================== */
require_once __DIR__ . '/../includes/init.php';
$user = require_role('owner');
$ownerId = (int) $user['user_id'];

send_due_reminders($ownerId); // PC-30: reminder one day before

$pets = owner_pets($ownerId);
$petsById = index_by(owner_pets($ownerId, true), 'pet_id');
$clinics = index_by(db_all('clinics'), 'clinic_id');
$vets = index_by(db_where('users', ['role' => 'vet']), 'user_id');

$myAppointments = db_where('appointments', ['owner_id' => $ownerId]);
$upcoming = [];
$completed = 0;
foreach ($myAppointments as $a) {
    if ($a['status'] === 'Booked' && appointment_time($a) >= strtotime('today')) $upcoming[] = $a;
    if ($a['status'] === 'Completed') $completed++;
}
$upcoming = sort_appointments($upcoming);

// Latest medical records of all my pets
$records = [];
foreach ($petsById as $pet) {
    foreach (pet_records((int) $pet['pet_id']) as $r) $records[] = $r;
}
usort($records, fn($a, $b) => strcmp($b['visit_date'], $a['visit_date']));

$notifications = user_notifications($ownerId, 5);

$pageTitle = 'Dashboard';
$layout = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>

<section class="welcome">
    <div>
        <h1><?= greeting() ?>, <?= e(explode(' ', $user['name'])[0]) ?>!</h1>
        <p><?= $upcoming ? 'Your next visit is on ' . e(format_date($upcoming[0]['date'])) . ' at ' . e(format_time($upcoming[0]['time_slot'])) . '.' : 'You have no upcoming appointments. Book a visit in under two minutes.' ?></p>
        <div class="welcome-actions">
            <a class="btn btn-accent" href="<?= url('owner/book-appointment.php') ?>"><?= icon('calendar-plus') ?> Book appointment</a>
            <a class="btn btn-light" href="<?= url('owner/add-pet.php') ?>"><?= icon('plus') ?> Add a pet</a>
        </div>
    </div>
    <img class="welcome-img" src="<?= url('assets/images/dashboard-dog-bed.jpg') ?>" alt="A happy dog resting in a cosy pet bed">
</section>

<div class="stats">
    <div class="stat-card"><span class="stat-icon"><?= icon('paw') ?></span><div><div class="stat-value"><?= count($pets) ?></div><div class="stat-label">My pets</div></div></div>
    <div class="stat-card"><span class="stat-icon blue"><?= icon('calendar') ?></span><div><div class="stat-value"><?= count($upcoming) ?></div><div class="stat-label">Upcoming appointments</div></div></div>
    <div class="stat-card"><span class="stat-icon orange"><?= icon('check-circle') ?></span><div><div class="stat-value"><?= $completed ?></div><div class="stat-label">Completed visits</div></div></div>
    <div class="stat-card"><span class="stat-icon grey"><?= icon('file') ?></span><div><div class="stat-value"><?= count($records) ?></div><div class="stat-label">Medical records</div></div></div>
</div>

<div class="dash-grid">
    <div class="stack">
        <div class="card">
            <div class="card-title"><h2>Upcoming appointments</h2><a href="<?= url('owner/appointments.php') ?>">View all</a></div>
            <?php if ($upcoming): ?>
                <div class="appt-list">
                    <?php foreach (array_slice($upcoming, 0, 4) as $a): $pet = $petsById[$a['pet_id']] ?? null; ?>
                        <div class="appt-item">
                            <div class="appt-date"><strong><?= date('d', strtotime($a['date'])) ?></strong><span><?= date('M', strtotime($a['date'])) ?></span></div>
                            <?php if ($pet): ?><img class="appt-pet" src="<?= e(pet_photo_url($pet)) ?>" alt="Photo of <?= e($pet['name']) ?>"><?php endif; ?>
                            <div class="appt-info">
                                <strong><?= e($pet['name'] ?? 'Pet') ?> · <?= e(format_time($a['time_slot'])) ?></strong>
                                <p class="meta"><?= icon('stethoscope') ?> <?= e($vets[$a['vet_id']]['name'] ?? '') ?> · <?= e($clinics[$a['clinic_id']]['name'] ?? '') ?></p>
                            </div>
                            <?= status_badge($a['status']) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon"><?= icon('calendar') ?></div>
                    <h3>No upcoming appointments</h3>
                    <p>Find a clinic and pick a free slot for your pet.</p>
                    <a class="btn btn-primary" href="<?= url('owner/book-appointment.php') ?>">Book now</a>
                </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-title"><h2>My pets</h2><a href="<?= url('owner/my-pets.php') ?>">Manage pets</a></div>
            <?php if ($pets): ?>
                <div class="mini-pets">
                    <?php foreach ($pets as $pet): ?>
                        <a class="mini-pet" href="<?= url('owner/pet-history.php?id=' . (int) $pet['pet_id']) ?>">
                            <img src="<?= e(pet_photo_url($pet)) ?>" alt="Photo of <?= e($pet['name']) ?>">
                            <strong><?= e($pet['name']) ?></strong>
                            <span><?= e($pet['species']) ?> · <?= e($pet['breed']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon"><?= icon('paw') ?></div>
                    <h3>No pets yet</h3>
                    <p>Add your first pet to start booking appointments.</p>
                    <a class="btn btn-primary" href="<?= url('owner/add-pet.php') ?>"><?= icon('plus') ?> Add a pet</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card-title"><h2>Recent medical history</h2></div>
            <?php if ($records): ?>
                <div class="notif-list">
                    <?php foreach (array_slice($records, 0, 4) as $r): $pet = $petsById[$r['pet_id']] ?? null; ?>
                        <a class="notif" href="<?= url('owner/pet-history.php?id=' . (int) $r['pet_id']) ?>">
                            <span class="notif-icon"><?= icon('file') ?></span>
                            <div><strong><?= e($pet['name'] ?? '') ?>: <?= e($r['diagnosis']) ?></strong><small><?= e(format_date($r['visit_date'])) ?></small></div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-muted mb-0">Medical records appear here after your vet visits.</p>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-title"><h2>Notifications</h2><a href="<?= url('notifications.php') ?>">See all</a></div>
            <?php if ($notifications): ?>
                <div class="notif-list">
                    <?php foreach ($notifications as $n): ?>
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
