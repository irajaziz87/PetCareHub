<?php
/* =====================================================================
   owner/pet-history.php — pet profile + full medical history, newest first (PC-26)
   Q-07: only the pet's owner can see this page.
   ===================================================================== */
require_once __DIR__ . '/../includes/init.php';
$user = require_role('owner');

$pet = get_pet((int) get_param('id'));
if (!$pet) not_found('This pet does not exist.');
if ((int) $pet['owner_id'] !== (int) $user['user_id']) access_denied('You can only view the history of your own pets.');

$records = pet_records((int) $pet['pet_id']);
$visits = db_where('appointments', ['pet_id' => $pet['pet_id']]);
$upcoming = array_filter($visits, fn($a) => $a['status'] === 'Booked' && appointment_time($a) >= time());

$pageTitle = $pet['name'] . ' – history';
$layout = 'dashboard';
$activePage = 'owner/my-pets.php';
require __DIR__ . '/../includes/header.php';
?>

<a class="back-link" href="<?= url('owner/my-pets.php') ?>"><?= icon('arrow-left') ?> Back to my pets</a>

<div class="pet-profile">
    <aside class="card">
        <img class="pet-profile-photo" src="<?= e(pet_photo_url($pet)) ?>" alt="Photo of <?= e($pet['name']) ?>">
        <h1 style="font-size:1.6rem; word-break:break-word"><?= e($pet['name']) ?></h1>
        <?php if ($pet['status'] !== 'active'): ?><span class="badge badge-inactive">Removed</span><?php endif; ?>
        <dl class="info-list">
            <div><dt>Species</dt><dd><?= e($pet['species']) ?></dd></div>
            <div><dt>Breed</dt><dd><?= e($pet['breed'] ?: '—') ?></dd></div>
            <div><dt>Gender</dt><dd><?= e($pet['gender']) ?></dd></div>
            <div><dt>Age</dt><dd><?= e($pet['age']) ?> years</dd></div>
            <div><dt>Weight</dt><dd><?= e($pet['weight']) ?> kg</dd></div>
            <div><dt>Total visits</dt><dd><?= count(array_filter($visits, fn($a) => $a['status'] === 'Completed')) ?></dd></div>
            <div><dt>Upcoming</dt><dd><?= count($upcoming) ?></dd></div>
        </dl>
        <?php if ($pet['status'] === 'active'): ?>
            <div class="flex flex-wrap mt-2">
                <a class="btn btn-primary btn-sm" href="<?= url('owner/book-appointment.php?pet_id=' . (int) $pet['pet_id']) ?>"><?= icon('calendar-plus') ?> Book visit</a>
                <a class="btn btn-ghost btn-sm" href="<?= url('owner/edit-pet.php?id=' . (int) $pet['pet_id']) ?>"><?= icon('edit') ?> Edit</a>
            </div>
        <?php endif; ?>
    </aside>

    <section>
        <div class="page-head">
            <div><h2 class="mb-0">Medical history</h2><p>All records from every clinic, newest first. Records can never be deleted.</p></div>
        </div>
        <?php if ($records): ?>
            <div class="timeline">
                <?php foreach ($records as $r): ?>
                    <?= record_card($r) ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card empty-state">
                <div class="empty-icon"><?= icon('file') ?></div>
                <h3>No medical records yet</h3>
                <p>After a completed visit, the vet's diagnosis, treatment and prescription will appear here.</p>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
