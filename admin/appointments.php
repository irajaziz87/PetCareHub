<?php
/* =====================================================================
   admin/appointments.php — all appointments of THIS clinic, with filters
   ===================================================================== */
require_once __DIR__ . '/../includes/init.php';
$user = require_role('clinic_admin');
$clinicId = (int) $user['clinic_id'];

$from   = is_valid_date(get_param('from')) ? get_param('from') : date('Y-m-d', strtotime('-30 days'));
$to     = is_valid_date(get_param('to')) ? get_param('to') : date('Y-m-d', strtotime('+30 days'));
$vetId  = (int) get_param('vet');
$status = get_param('status');

$vets = index_by(clinic_vets($clinicId, false), 'user_id');
$pets = index_by(db_all('pets'), 'pet_id');
$owners = index_by(db_where('users', ['role' => 'owner']), 'user_id');

$list = [];
foreach (db_where('appointments', ['clinic_id' => $clinicId]) as $a) {   // BR-07: own clinic only
    if ($a['date'] < $from || $a['date'] > $to) continue;
    if ($vetId && (int) $a['vet_id'] !== $vetId) continue;
    if ($status !== '' && $a['status'] !== $status) continue;
    $list[] = $a;
}
$list = sort_appointments($list, true);

$pageTitle = 'Appointments';
$layout = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div><h1>Appointments</h1><p><?= count($list) ?> appointment<?= count($list) === 1 ? '' : 's' ?> from <?= e(format_date($from)) ?> to <?= e(format_date($to)) ?>.</p></div>
    <div class="page-head-actions"><a class="btn btn-soft" href="<?= url('admin/reports.php?from=' . $from . '&to=' . $to) ?>"><?= icon('chart') ?> Report for this period</a></div>
</div>

<form method="get" class="card toolbar">
    <div class="form-group"><label for="from">From</label><input type="date" id="from" name="from" value="<?= e($from) ?>"></div>
    <div class="form-group"><label for="to">To</label><input type="date" id="to" name="to" value="<?= e($to) ?>"></div>
    <div class="form-group">
        <label for="vet">Veterinarian</label>
        <select id="vet" name="vet">
            <option value="0">All vets</option>
            <?php foreach ($vets as $v): ?><option value="<?= (int) $v['user_id'] ?>" <?= (int) $v['user_id'] === $vetId ? 'selected' : '' ?>><?= e($v['name']) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">All statuses</option>
            <?php foreach (['Booked', 'Completed', 'Cancelled', 'No-Show'] as $s): ?><option <?= $s === $status ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
        </select>
    </div>
    <button class="btn btn-primary" type="submit"><?= icon('filter') ?> Filter</button>
</form>

<div class="card mt-2">
    <?php if ($list): ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>#</th><th>Date &amp; time</th><th>Patient</th><th>Owner</th><th>Veterinarian</th><th>Reason</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($list as $a): $pet = $pets[$a['pet_id']] ?? null; $owner = $owners[$a['owner_id']] ?? null; ?>
                    <tr>
                        <td><?= (int) $a['appointment_id'] ?></td>
                        <td><?= e(format_date($a['date'])) ?><br><span class="text-muted small"><?= e(slot_range($a['time_slot'])) ?></span></td>
                        <td><div class="cell-user"><?php if ($pet): ?><img class="avatar avatar-sm" src="<?= e(pet_photo_url($pet)) ?>" alt=""><?php endif; ?><div><strong><?= e($pet['name'] ?? '') ?></strong><span><?= e($pet['species'] ?? '') ?></span></div></div></td>
                        <td><?= e($owner['name'] ?? '') ?><br><span class="text-muted small"><?= e($owner['phone'] ?? '') ?></span></td>
                        <td><?= e($vets[$a['vet_id']]['name'] ?? '') ?></td>
                        <td><?= e($a['reason']) ?></td>
                        <td><?= status_badge($a['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state"><div class="empty-icon"><?= icon('calendar') ?></div><h3>No appointments found</h3><p>Try a wider date range or remove filters.</p></div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
