<?php
/* =====================================================================
   owner/edit-pet.php — edit one of the owner's own pets (PC-13, PC-14)
   ===================================================================== */
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/pet-form.php';
$user = require_role('owner');

$pet = get_pet((int) (get_param('id') ?: post('pet_id')));
if (!$pet || $pet['status'] !== 'active') {
    not_found('This pet does not exist.');
}
if ((int) $pet['owner_id'] !== (int) $user['user_id']) {
    access_denied('You can only edit your own pets.'); // server-side ownership check
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    [$data, $errors] = validate_pet_form();

    if (!$errors) {
        $photo = upload_image('photo', 'pets', $uploadError);
        if ($uploadError) {
            $errors[] = $uploadError;
        } elseif ($photo !== '') {
            delete_upload($pet['photo']);   // one photo per pet: the old one is replaced
            $data['photo'] = $photo;
        }
    }
    if (!$errors) {
        $data['updated_at'] = now_string();
        db_update('pets', 'pet_id', $pet['pet_id'], $data);
        flash('success', $data['name'] . "'s profile has been updated.");
        redirect('owner/my-pets.php');
    }
}

$pageTitle = 'Edit ' . $pet['name'];
$layout = 'dashboard';
$activePage = 'owner/my-pets.php';
require __DIR__ . '/../includes/header.php';
?>

<a class="back-link" href="<?= url('owner/my-pets.php') ?>"><?= icon('arrow-left') ?> Back to my pets</a>
<div class="page-head">
    <div><h1>Edit <?= e($pet['name']) ?></h1><p>Update the details or choose a new photo.</p></div>
    <div class="page-head-actions"><a class="btn btn-soft" href="<?= url('owner/pet-history.php?id=' . (int) $pet['pet_id']) ?>"><?= icon('file') ?> Medical history</a></div>
</div>

<div class="card" style="max-width:820px">
    <?php show_errors($errors); ?>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="MAX_FILE_SIZE" value="<?= MAX_UPLOAD_BYTES ?>">
        <input type="hidden" name="pet_id" value="<?= (int) $pet['pet_id'] ?>">
        <?php pet_form_fields($pet); ?>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit"><?= icon('check') ?> Save changes</button>
            <a class="btn btn-ghost" href="<?= url('owner/my-pets.php') ?>">Cancel</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
