<?php
/* =====================================================================
   admin/clinic-profile.php — edit clinic information, services, logo (PC-07, PC-11)
   The clinic id always comes from the admin's session, never from the URL (BR-07).
   ===================================================================== */
require_once __DIR__ . '/../includes/init.php';
$user = require_role('clinic_admin');
$clinicId = (int) $user['clinic_id'];
$clinic = get_clinic($clinicId);

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $data = [
        'name'        => post('name'),
        'address'     => post('address'),
        'city'        => post('city'),
        'contact_no'  => post('contact_no'),
        'email'       => post('email'),
        'description' => post('description'),
        'services'    => array_values(array_filter(array_map('trim', explode(',', post('services'))))),
    ];
    if ($data['name'] === '' || mb_strlen($data['name']) > 100)       $errors[] = 'Please enter the clinic name (max 100 characters).';
    if ($data['address'] === '' || mb_strlen($data['address']) > 150) $errors[] = 'Please enter the address (max 150 characters).';
    if ($data['city'] === '' || mb_strlen($data['city']) > 50)        $errors[] = 'Please enter the city.';
    if (!valid_phone($data['contact_no']))                              $errors[] = 'Please enter a valid contact number.';
    if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'The clinic e-mail is not valid.';
    if (mb_strlen($data['description']) > 600)                         $errors[] = 'Description can be at most 600 characters.';

    if (!$errors) {
        $logo = upload_image('logo', 'clinics', $uploadError);
        if ($uploadError) $errors[] = $uploadError;
        elseif ($logo !== '') { delete_upload($clinic['logo']); $data['logo'] = $logo; }
    }
    if (!$errors) {
        db_update('clinics', 'clinic_id', $clinicId, $data);
        flash('success', 'Clinic profile updated.');
        redirect('admin/clinic-profile.php');
    }
}

$val = fn($k) => e($_SERVER['REQUEST_METHOD'] === 'POST' ? post($k) : ($clinic[$k] ?? ''));

$pageTitle = 'Clinic profile';
$layout = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div><h1>Clinic profile</h1><p>This information is shown on your public clinic page.</p></div>
    <div class="page-head-actions"><a class="btn btn-soft" href="<?= url('clinic-details.php?id=' . $clinicId) ?>"><?= icon('eye') ?> View public page</a></div>
</div>

<div class="dash-grid">
    <div class="card">
        <?php show_errors($errors); ?>
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="MAX_FILE_SIZE" value="<?= MAX_UPLOAD_BYTES ?>">
            <div class="upload-row mb-3">
                <?php if (has_image($clinic['logo'])): ?>
                    <img id="logoPreview" class="photo-preview" src="<?= e(image_url($clinic['logo'])) ?>" alt="Current clinic logo">
                <?php else: ?>
                    <img id="logoPreview" class="photo-preview" src="<?= url('assets/images/favicon.svg') ?>" alt="No logo yet">
                <?php endif; ?>
                <div class="form-group">
                    <label for="logo">Clinic logo <span class="hint">(JPG or PNG, max 2 MB)</span></label>
                    <input type="file" id="logo" name="logo" accept="image/jpeg,image/png" data-preview="#logoPreview">
                </div>
            </div>
            <div class="form-grid">
                <div class="form-group full"><label for="name">Clinic name <span class="req">*</span></label><input type="text" id="name" name="name" value="<?= $val('name') ?>" maxlength="100" required></div>
                <div class="form-group full"><label for="address">Address <span class="req">*</span></label><input type="text" id="address" name="address" value="<?= $val('address') ?>" maxlength="150" required></div>
                <div class="form-group"><label for="city">City <span class="req">*</span></label><input type="text" id="city" name="city" value="<?= $val('city') ?>" maxlength="50" required></div>
                <div class="form-group"><label for="contact_no">Contact number <span class="req">*</span></label><input type="tel" id="contact_no" name="contact_no" value="<?= $val('contact_no') ?>" required></div>
                <div class="form-group full"><label for="email">Clinic e-mail</label><input type="email" id="email" name="email" value="<?= $val('email') ?>"></div>
                <div class="form-group full">
                    <label for="services">Services <span class="hint">(separate with commas)</span></label>
                    <input type="text" id="services" name="services" value="<?= e($_SERVER['REQUEST_METHOD'] === 'POST' ? post('services') : implode(', ', $clinic['services'] ?? [])) ?>">
                </div>
                <div class="form-group full"><label for="description">Description</label><textarea id="description" name="description" maxlength="600"><?= $val('description') ?></textarea></div>
            </div>
            <div class="form-actions"><button class="btn btn-primary" type="submit"><?= icon('check') ?> Save clinic profile</button></div>
        </form>
    </div>

    <aside class="card">
        <h2 class="card-title">Clinic summary</h2>
        <dl class="info-list">
            <div><dt>Clinic ID</dt><dd>#<?= $clinicId ?></dd></div>
            <div><dt>Status</dt><dd><span class="badge badge-active"><?= e($clinic['status']) ?></span></dd></div>
            <div><dt>Opening hours</dt><dd><?= e(clinic_hours_text($clinic)) ?></dd></div>
            <div><dt>Registered</dt><dd><?= e(date('d M Y', strtotime($clinic['created_at']))) ?></dd></div>
        </dl>
        <a class="btn btn-soft btn-block mt-2" href="<?= url('admin/manage-slots.php') ?>"><?= icon('clock') ?> Change opening hours</a>
    </aside>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
