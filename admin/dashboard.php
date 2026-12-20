<?php
/* =====================================================================
   admin/dashboard.php — Clinic Admin dashboard (SRS 7.1)
   Every number is filtered by the admin's own clinic_id (BR-07).
   ===================================================================== */
require_once __DIR__ . '/../includes/init.php';
$user = require_role('clinic_admin');
$clinicId = (int) $user['clinic_id'];
$clinic = get_clinic($clinicId);

$appointments = db_where('appointments', ['clinic_id' => $clinicId]);
$vets = clinic_vets($clinicId, false);
$activeVets = array_filter($vets, fn($v) => $v['status'] === 'active');
$vetsById = index_by($vets, 'user_id');
$pets = index_by(db_all('pets'), 'pet_id');

$today = date('Y-m-d');
$counts = ['Booked' => 0, 'Completed' => 0, 'Cancelled' => 0, 'No-Show' => 0];
$todayCount = 0;
foreach ($appointments as $a) {
    $counts[$a['status']] = ($counts[$a['status']] ?? 0) + 1;
    if ($a['date'] === $today && $a['status'] !== 'Cancelled') $todayCount++;
}
$total = count($appointments);

// Bookings per day: 3 days ago to 6 days ahead (CSS bar chart)
$chart = [];
for ($i = -3; $i <= 6; $i++) {
    $chart[date('Y-m-d', strtotime("$i days"))] = 0;
}
foreach ($appointments as $a) {
    if (isset($chart[$a['date']]) && $a['status'] !== 'Cancelled') $chart[$a['date']]++;
}
$chartMax = max(1, max($chart));

$recent = array_slice(sort_appointments($appointments, true), 0, 6);

$pageTitle = 'Clinic dashboard';
$layout = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>

<section class="welcome">
    <div>
        <h1><?= e($clinic['name']) ?></h1>
        <p>Clinic ID #<?= $clinicId ?> · <?= e($clinic['city']) ?> · <?= e(clinic_hours_text($clinic)) ?></p>
        <div class="welcome-actions">
            <a class="btn btn-accent" href="<?= url('admin/manage-vets.php') ?>"><?= icon('plus') ?> Add veterinarian</a>
            <a class="btn btn-light" href="<?= url('admin/reports.php') ?>"><?= icon('chart') ?> View reports</a>
        </div>
    </div>
    <img class="welcome-img" src="<?= e(image_url($clinic['cover'] ?? '', 'assets/images/clinic-reception.jpg')) ?>" alt="Inside <?= e($clinic['name']) ?>">
</section>

<div class="stats">
    <div class="stat-card"><span class="stat-icon"><?= icon('stethoscope') ?></span><div><div class="stat-value"><?= count($activeVets) ?></div><div class="stat-label">Active veterinarians</div></div></div>
    <div class="stat-card"><span class="stat-icon blue"><?= icon('calendar') ?></span><div><div class="stat-value"><?= $total ?></div><div class="stat-label">Total appointments</div></div></div>
    <div class="stat-card"><span class="stat-icon orange"><?= icon('clock') ?></span><div><div class="stat-value"><?= $todayCount ?></div><div class="stat-label">Today's bookings</div></div></div>
    <div class="stat-card"><span class="stat-icon"><?= icon('check-circle') ?></span><div><div class="stat-value"><?= $counts['Completed'] ?></div><div class="stat-label">Completed</div></div></div>
    <div class="stat-card"><span class="stat-icon grey"><?= icon('x-circle') ?></span><div><div class="stat-value"><?= $counts['Cancelled'] ?></div><div class="stat-label">Cancelled</div></div></div>
</div>

<div class="dash-grid">
    <div class="stack">
        <div class="card">
            <div class="card-title"><h2>Bookings per day</h2><span class="text-muted small">Last 3 days → next 6 days</span></div>
            <div class="bar-chart" role="img" aria-label="Bar chart of bookings per day">
                <?php foreach ($chart as $day => $n): ?>
                    <div class="bar-col">
                        <span class="bar-value"><?= $n ?></span>
                        <div class="bar <?= $day === $today ? 'bar-today' : '' ?>" style="height: <?= round($n / $chartMax * 100) ?>%" title="<?= e(format_date($day)) ?>: <?= $n ?>"></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="bar-labels">
                <?php foreach (array_keys($chart) as $day): ?><span><?= $day === $today ? 'Today' : date('D d', strtotime($day)) ?></span><?php endforeach; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-title"><h2>Recent appointments</h2><a href="<?= url('admin/appointments.php') ?>">View all</a></div>
            <?php if ($recent): ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Date</th><th>Patient</th><th>Veterinarian</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($recent as $a): $pet = $pets[$a['pet_id']] ?? null; ?>
                            <tr>
                                <td><?= e(format_date($a['date'])) ?><br><span class="text-muted small"><?= e(format_time($a['time_slot'])) ?></span></td>
                                <td><div class="cell-user"><?php if ($pet): ?><img class="avatar avatar-sm" src="<?= e(pet_photo_url($pet)) ?>" alt=""><?php endif; ?><div><strong><?= e($pet['name'] ?? '') ?></strong><span><?= e($a['reason']) ?></span></div></div></td>
                                <td><?= e($vetsById[$a['vet_id']]['name'] ?? '') ?></td>
                                <td><?= status_badge($a['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state"><div class="empty-icon"><?= icon('calendar') ?></div><h3>No appointments yet</h3><p>Once pet owners book with your vets, they appear here.</p></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <h2 class="card-title">Appointment statistics</h2>
            <?php $colors = ['Booked' => '#3A86C1', 'Completed' => '#2E9B76', 'Cancelled' => '#9AA7A3', 'No-Show' => '#C2413A']; ?>
            <div class="stacked-bar" aria-hidden="true">
                <?php foreach ($counts as $status => $n): if ($total && $n): ?>
                    <span style="width: <?= round($n / $total * 100, 1) ?>%; background: <?= $colors[$status] ?>"></span>
                <?php endif; endforeach; ?>
            </div>
            <div class="hbar-list">
                <?php foreach ($counts as $status => $n): ?>
                    <div class="hbar-row">
                        <span><?= e($status) ?></span>
                        <div class="hbar-track"><div class="hbar-fill <?= strtolower(str_replace('-', '', $status)) ?>" style="width: <?= $total ? round($n / $total * 100) : 0 ?>%"></div></div>
                        <span><?= $n ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card">
            <h2 class="card-title">Quick actions</h2>
            <div class="notif-list">
                <a class="notif" href="<?= url('admin/manage-vets.php') ?>"><span class="notif-icon"><?= icon('stethoscope') ?></span><div><strong>Manage veterinarians</strong><p>Add, edit or deactivate vets</p></div></a>
                <a class="notif" href="<?= url('admin/manage-slots.php') ?>"><span class="notif-icon"><?= icon('clock') ?></span><div><strong>Hours &amp; slots</strong><p>Working days, opening hours, blocked slots</p></div></a>
                <a class="notif" href="<?= url('admin/clinic-profile.php') ?>"><span class="notif-icon"><?= icon('building') ?></span><div><strong>Clinic profile</strong><p>Contact details, services and logo</p></div></a>
                <a class="notif" href="<?= url('clinic-details.php?id=' . $clinicId) ?>"><span class="notif-icon"><?= icon('eye') ?></span><div><strong>View public page</strong><p>See your clinic as pet owners do</p></div></a>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
