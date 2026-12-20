<?php
/* =====================================================================
   owner/my-pets.php — list of the owner's pets + remove a pet (PC-13)
   Removing is a "soft delete": the pet is hidden, but its medical
   history stays (BR-06) and future bookings for it are cancelled.
   ===================================================================== */
require_once __DIR__ . '/../includes/init.php';
$user = require_role('owner');
$ownerId = (int) $user['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'remove') {
    verify_csrf();
    $pet = get_pet((int) post('pet_id'));
    // PC-13: owners can remove ONLY their own pets
    if (!$pet || (int) $pet['owner_id'] !== $ownerId || $pet['status'] !== 'active') {
        access_denied('You can only remove your own pets.');
    }
    db_update('pets', 'pet_id', $pet['pet_id'], ['status' => 'removed', 'removed_at' => now_string()]);

    // Cancel this pet's future booked appointments so the vets' slots become free again
    [$handle, $rows] = db_lock('appointments');
    $cancelled = [];
    foreach ($rows as $i => $a) {
        if ((int) $a['pet_id'] === (int) $pet['pet_id'] && $a['status'] === 'Booked' && appointment_time($a) > time()) {
            $rows[$i]['status'] = 'Cancelled';
            $rows[$i]['updated_at'] = now_string();
            $cancelled[] = $a;
        }
    }
    db_commit($handle, $rows);
    foreach ($cancelled as $a) {
        notify((int) $a['vet_id'], 'Appointment cancelled', "The appointment for {$pet['name']} on " . format_date($a['date']) . ' at ' . format_time($a['time_slot']) . ' was cancelled (pet removed by owner).', 'vet/schedule.php');
    }
    flash('success', "{$pet['name']} was removed from your pets." . ($cancelled ? ' ' . count($cancelled) . ' upcoming appointment(s) were cancelled.' : ''));
    redirect('owner/my-pets.php');
}

$pets = owner_pets($ownerId);

$pageTitle = 'My pets';
$layout = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>My pets</h1>
        <p>Manage your pets' profiles, photos and medical history.</p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-primary" href="<?= url('owner/add-pet.php') ?>"><?= icon('plus') ?> Add a pet</a>
    </div>
</div>

<?php if ($pets): ?>
    <div class="grid grid-auto">
        <?php foreach ($pets as $pet): ?>
            <div>
                <?= pet_card($pet) ?>
                <form method="post" class="mt-1" data-confirm="Remove <?= e($pet['name']) ?>? Its medical history is kept, but future appointments will be cancelled.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="pet_id" value="<?= (int) $pet['pet_id'] ?>">
                    <button type="submit" class="btn btn-danger btn-xs"><?= icon('trash') ?> Remove <?= e($pet['name']) ?></button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="card empty-state empty-state-lg">
        <div class="empty-icon"><?= icon('paw') ?></div>
        <h3>You haven't added any pets yet</h3>
        <p>Add your dog, cat, bird or any other companion to book appointments and keep their medical history.</p>
        <a class="btn btn-primary" href="<?= url('owner/add-pet.php') ?>"><?= icon('plus') ?> Add your first pet</a>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
