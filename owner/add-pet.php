<?php
/* =====================================================================
   owner/add-pet.php — add a new pet (PC-12, PC-14, T-03)
   ===================================================================== */
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/pet-form.php';
$user = require_role('owner');

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    [$data, $errors] = validate_pet_form();

    $photo = '';
    if (!$errors) {
        $photo = upload_image('photo', 'pets', $uploadError);
        if ($uploadError) $errors[] = $uploadError;
    }
    if (!$errors) {
        db_insert('pets', 'pet_id', $data + [
            'owner_id'   => (int) $user['user_id'],
            'photo'      => (string) $photo,
            'status'     => 'active',
            'created_at' => now_string(),
        ]);
        flash('success', $data['name'] . ' has been added to your pets.');
        redirect('owner/dashboard.php');
    }
}

$pageTitle = 'Add a pet';
$layout = 'dashboard';
$activePage = 'owner/my-pets.php';
require __DIR__ . '/../includes/header.php';
?>

<a class="back-link" href="<?= url('owner/my-pets.php') ?>"><?= icon('arrow-left') ?> Back to my pets</a>
<div class="page-head">
    <div><h1>Add a pet</h1><p>Tell us about your companion. Fields marked * are required.</p></div>
</div>

<div class="card" style="max-width:820px">
    <?php show_errors($errors); ?>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="MAX_FILE_SIZE" value="<?= MAX_UPLOAD_BYTES ?>">
        <?php pet_form_fields([]); ?>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit"><?= icon('check') ?> Save pet</button>
            <a class="btn btn-ghost" href="<?= url('owner/my-pets.php') ?>">Cancel</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
