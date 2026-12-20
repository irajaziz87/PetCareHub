<?php
/* =====================================================================
   admin/reports.php — clinic reports (M8: PC-31, PC-32, PC-33)
   - appointments per day and per veterinarian
   - completed / cancelled / no-show counts
   - date-range filter and printable page (window.print)
   T-08: a link such as reports.php?clinic_id=2 opened by the admin of
   clinic 1 is refused by require_role() with "Access denied".
   ===================================================================== */
require_once __DIR__ . '/../includes/init.php';
$user = require_role('clinic_admin');
$clinicId = (int) $user['clinic_id'];
$clinic = get_clinic($clinicId);

$from = is_valid_date(get_param('from')) ? get_param('from') : date('Y-m-d', strtotime('-30 days'));
$to   = is_valid_date(get_param('to')) ? get_param('to') : date('Y-m-d', strtotime('+7 days'));
if ($from > $to) [$from, $to] = [$to, $from];

$statuses = ['Booked', 'Completed', 'Cancelled', 'No-Show'];
$summary = array_fill_keys($statuses, 0);
$perDay = [];
$perVet = [];
$vets = index_by(clinic_vets($clinicId, false), 'user_id');

foreach (db_where('appointments', ['clinic_id' => $clinicId]) as $a) {   // own clinic only (BR-07)
    if ($a['date'] < $from || $a['date'] > $to) continue;
    $summary[$a['status']]++;
    $perDay[$a['date']] = ($perDay[$a['date']] ?? 0) + 1;
    if (!isset($perVet[$a['vet_id']])) $perVet[$a['vet_id']] = array_fill_keys($statuses, 0);
    $perVet[$a['vet_id']][$a['status']]++;
}
ksort($perDay);
$total = array_sum($summary);
$finished = $summary['Completed'] + $summary['No-Show'];
$completionRate = $finished ? round($summary['Completed'] / $finished * 100) : 0;
$dayMax = $perDay ? max($perDay) : 1;
$vetMax = 1;
foreach ($perVet as $counts) $vetMax = max($vetMax, array_sum($counts));

$pageTitle = 'Reports';
$layout = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>

<div class="print-only">
    <h1><?= e($clinic['name']) ?> – Appointment report</h1>
    <p><?= e($clinic['address'] . ', ' . $clinic['city']) ?> · Period: <?= e(format_date($from)) ?> – <?= e(format_date($to)) ?> · Printed <?= date('d M Y, g:i A') ?></p>
</div>

<div class="page-head no-print">
    <div><h1>Clinic reports</h1><p>Workload and outcomes for <?= e($clinic['name']) ?>.</p></div>
    <div class="page-head-actions"><button type="button" class="btn btn-primary" data-print><?= icon('printer') ?> Print / save as PDF</button></div>
</div>

<form method="get" class="card toolbar no-print">
    <div class="form-group"><label for="from">From</label><input type="date" id="from" name="from" value="<?= e($from) ?>"></div>
    <div class="form-group"><label for="to">To</label><input type="date" id="to" name="to" value="<?= e($to) ?>"></div>
    <button class="btn btn-primary" type="submit"><?= icon('filter') ?> Apply</button>
    <a class="btn btn-ghost" href="?from=<?= date('Y-m-01') ?>&to=<?= date('Y-m-t') ?>">This month</a>
    <a class="btn btn-ghost" href="?from=<?= date('Y-m-d', strtotime('-7 days')) ?>&to=<?= date('Y-m-d') ?>">Last 7 days</a>
</form>

<div class="stats mt-3">
    <div class="stat-card"><span class="stat-icon blue"><?= icon('calendar') ?></span><div><div class="stat-value"><?= $total ?></div><div class="stat-label">Total appointments</div></div></div>
    <div class="stat-card"><span class="stat-icon"><?= icon('check-circle') ?></span><div><div class="stat-value"><?= $summary['Completed'] ?></div><div class="stat-label">Completed</div></div></div>
    <div class="stat-card"><span class="stat-icon grey"><?= icon('x-circle') ?></span><div><div class="stat-value"><?= $summary['Cancelled'] ?></div><div class="stat-label">Cancelled</div></div></div>
    <div class="stat-card"><span class="stat-icon red"><?= icon('alert') ?></span><div><div class="stat-value"><?= $summary['No-Show'] ?></div><div class="stat-label">No-Show</div></div></div>
    <div class="stat-card"><span class="stat-icon orange"><?= icon('activity') ?></span><div><div class="stat-value"><?= $completionRate ?>%</div><div class="stat-label">Attendance rate</div></div></div>
</div>

<?php if (!$total): ?>
    <div class="card empty-state"><div class="empty-icon"><?= icon('chart') ?></div><h3>No appointments in this period</h3><p>Choose a different date range.</p></div>
<?php else: ?>
<div class="stack">
    <div class="card">
        <h2 class="card-title">Appointments per veterinarian</h2>
        <div class="hbar-list mb-3">
            <?php foreach ($perVet as $vid => $counts): $n = array_sum($counts); ?>
                <div class="hbar-row">
                    <span><?= e($vets[$vid]['name'] ?? 'Vet #' . $vid) ?></span>
                    <div class="hbar-track"><div class="hbar-fill" style="width: <?= round($n / $vetMax * 100) ?>%"></div></div>
                    <span><?= $n ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Veterinarian</th><th>Booked</th><th>Completed</th><th>Cancelled</th><th>No-Show</th><th>Total</th></tr></thead>
                <tbody>
                <?php foreach ($perVet as $vid => $counts): ?>
                    <tr>
                        <td><strong><?= e($vets[$vid]['name'] ?? 'Vet #' . $vid) ?></strong><br><span class="text-muted small"><?= e($vets[$vid]['specialization'] ?? '') ?></span></td>
                        <?php foreach ($statuses as $s): ?><td><?= $counts[$s] ?></td><?php endforeach; ?>
                        <td><strong><?= array_sum($counts) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                <tr><td><strong>All vets</strong></td><?php foreach ($statuses as $s): ?><td><strong><?= $summary[$s] ?></strong></td><?php endforeach; ?><td><strong><?= $total ?></strong></td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h2 class="card-title">Appointments per day</h2>
        <div class="hbar-list mb-3">
            <?php foreach ($perDay as $day => $n): ?>
                <div class="hbar-row">
                    <span><?= e(date('D, d M', strtotime($day))) ?></span>
                    <div class="hbar-track"><div class="hbar-fill booked" style="width: <?= round($n / $dayMax * 100) ?>%"></div></div>
                    <span><?= $n ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
