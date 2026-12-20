<?php
/* =====================================================================
   admin/manage-vets.php — add, edit, deactivate veterinarians (PC-09)
   Vets are created by the clinic admin and always get THIS clinic's id.
   ?edit=ID opens the edit form. Deactivated vets cannot log in and
   cannot be booked, but their history is kept.
   ===================================================================== */
require_once __DIR__ . '/../includes/init.php';
$user = require_role('clinic_admin');
$clinicId = (int) $user['clinic_id'];
$clinic = get_clinic($clinicId);

/** Loads a vet and makes sure it belongs to this clinic (tenant isolation). */
function own_vet(int $id, int $clinicId): array
{
    $vet = get_user($id);
    if (!$vet || $vet['role'] !== 'vet') not_found('This veterinarian does not exist.');
    if ((int) $vet['clinic_id'] !== $clinicId) access_denied('This veterinarian belongs to another clinic.');
    return $vet;
}

$editVet = get_param('edit') !== '' ? own_vet((int) get_param('edit'), $clinicId) : null;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post('action');

    // ----- Activate / deactivate -----
    if ($action === 'toggle') {
        $vet = own_vet((int) post('vet_id'), $clinicId);
        $newStatus = $vet['status'] === 'active' ? 'inactive' : 'active';
        db_update('users', 'user_id', $vet['user_id'], ['status' => $newStatus]);
        $msg = $newStatus === 'inactive'
            ? "{$vet['name']} was deactivated. They can no longer log in or receive new bookings (existing bookings stay in the schedule)."
            : "{$vet['name']} is active again.";
        flash('success', $msg);
        redirect('admin/manage-vets.php');
    }

    // ----- Add or edit -----
    if ($action === 'save') {
        $vetId = (int) post('vet_id');
        $existing = $vetId ? own_vet($vetId, $clinicId) : null;
        $data = [
            'name'           => post('name'),
            'email'          => strtolower(post('email')),
            'phone'          => post('phone'),
            'specialization' => post('specialization'),
            'license_no'     => post('license_no'),
            'bio'            => post('bio'),
            'working_days'   => array_values(array_intersect(DAY_CODES, (array) ($_POST['working_days'] ?? []))),
        ];
        $password = (string) ($_POST['password'] ?? '');

        if ($data['name'] === '' || mb_strlen($data['name']) > 80)  $errors[] = 'Please enter the vet\'s name.';
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL))     $errors[] = 'Please enter a valid e-mail.';
        else {
            $other = find_user_by_email($data['email']);
            if ($other && (!$existing || (int) $other['user_id'] !== (int) $existing['user_id'])) $errors[] = 'This e-mail is already used by another account.';
        }
        if (!valid_phone($data['phone']))                           $errors[] = 'Please enter a valid phone number.';
        if ($data['specialization'] === '')                         $errors[] = 'Please enter the specialization.';
        if ($data['license_no'] === '')                             $errors[] = 'Please enter the license number.';
        if (!$data['working_days'])                                 $errors[] = 'Choose at least one working day.';
        if (!$existing && strlen($password) < 8)                    $errors[] = 'Set a password of at least 8 characters for the new vet.';
        if ($existing && $password !== '' && strlen($password) < 8) $errors[] = 'A new password must be at least 8 characters.';

        if (!$errors) {
            $photo = upload_image('photo', 'vets', $uploadError);
            if ($uploadError) $errors[] = $uploadError;
            elseif ($photo !== '') { if ($existing) delete_upload($existing['photo']); $data['photo'] = $photo; }
        }
        if (!$errors) {
            if ($password !== '') $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            if ($existing) {
                db_update('users', 'user_id', $existing['user_id'], $data);
                flash('success', "{$data['name']}'s details were updated.");
            } else {
                $newId = db_insert('users', 'user_id', $data + [
                    'clinic_id' => $clinicId, 'role' => 'vet', 'photo' => '', 'address' => '',
                    'status' => 'active', 'created_at' => now_string(), 'reset_token' => '', 'reset_expires' => '',
                ]);
                notify($newId, 'Welcome to ' . $clinic['name'], 'Your veterinarian account is ready. Your schedule and bookings appear on your dashboard.', 'vet/dashboard.php');
                flash('success', "{$data['name']} was added. They can log in with {$data['email']} and the password you set.");
            }
            redirect('admin/manage-vets.php');
        }
        $editVet = $existing; // keep the form open after an error
    }
}

$vets = clinic_vets($clinicId, false);
$showForm = $editVet || get_param('add') || ($errors && !$editVet);
$f = function (string $k) use ($editVet) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') return e(post($k));
    return e($editVet[$k] ?? '');
};
$formDays = $_SERVER['REQUEST_METHOD'] === 'POST' ? (array) ($_POST['working_days'] ?? []) : ($editVet['working_days'] ?? $clinic['working_days']);

$pageTitle = 'Veterinarians';
$layout = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div><h1>Veterinarians</h1><p>Add your vets, set their working days, or deactivate vets who left.</p></div>
    <?php if (!$showForm): ?>
        <div class="page-head-actions"><a class="btn btn-primary" href="?add=1"><?= icon('plus') ?> Add veterinarian</a></div>
    <?php endif; ?>
</div>

<?php if ($showForm): ?>
    <div class="card mb-3">
        <div class="card-title"><h2><?= $editVet ? 'Edit ' . e($editVet['name']) : 'Add a veterinarian' ?></h2><a href="<?= url('admin/manage-vets.php') ?>">Close</a></div>
        <?php show_errors($errors); ?>
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="vet_id" value="<?= (int) ($editVet['user_id'] ?? 0) ?>">
            <input type="hidden" name="MAX_FILE_SIZE" value="<?= MAX_UPLOAD_BYTES ?>">
            <div class="form-grid">
                <div class="form-group"><label for="name">Full name <span class="req">*</span></label><input type="text" id="name" name="name" value="<?= $f('name') ?>" placeholder="Dr. …" required></div>
                <div class="form-group"><label for="email">Login e-mail <span class="req">*</span></label><input type="email" id="email" name="email" value="<?= $f('email') ?>" required></div>
                <div class="form-group"><label for="phone">Phone <span class="req">*</span></label><input type="tel" id="phone" name="phone" value="<?= $f('phone') ?>" required></div>
                <div class="form-group"><label for="specialization">Specialization <span class="req">*</span></label><input type="text" id="specialization" name="specialization" value="<?= $f('specialization') ?>" placeholder="e.g. Surgery" required></div>
                <div class="form-group"><label for="license_no">License number <span class="req">*</span></label><input type="text" id="license_no" name="license_no" value="<?= $f('license_no') ?>" required></div>
                <div class="form-group"><label for="photo">Photo <span class="hint">(JPG/PNG, max 2 MB)</span></label><input type="file" id="photo" name="photo" accept="image/jpeg,image/png"></div>
                <div class="form-group full">
                    <span class="label">Working days <span class="req">*</span></span>
                    <div class="check-group">
                        <?php foreach (DAY_CODES as $day): ?>
                            <label class="check-pill"><input type="checkbox" name="working_days[]" value="<?= $day ?>" <?= in_array($day, $formDays, true) ? 'checked' : '' ?>><span><?= $day ?></span></label>
                        <?php endforeach; ?>
                    </div>
                    <span class="hint">The vet can be booked only on days when both the clinic and the vet work.</span>
                </div>
                <div class="form-group full"><label for="bio">Short bio</label><textarea id="bio" name="bio" maxlength="400"><?= $f('bio') ?></textarea></div>
                <div class="full"><?= password_input('password', $editVet ? 'New password (leave empty to keep)' : 'Password', 'new-password', !$editVet, 'At least 8 characters.', $editVet ? 0 : 8) ?></div>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit"><?= icon('check') ?> <?= $editVet ? 'Save changes' : 'Add veterinarian' ?></button>
                <a class="btn btn-ghost" href="<?= url('admin/manage-vets.php') ?>">Cancel</a>
            </div>
        </form>
    </div>
<?php endif; ?>

<div class="card">
    <?php if ($vets): ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Veterinarian</th><th>Specialization</th><th>License</th><th>Working days</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($vets as $vet): ?>
                    <tr>
                        <td><div class="cell-user"><?= vet_avatar($vet) ?><div><strong><?= e($vet['name']) ?></strong><span><?= e($vet['email']) ?></span></div></div></td>
                        <td><?= e($vet['specialization']) ?></td>
                        <td><?= e($vet['license_no']) ?></td>
                        <td><?= e(days_text($vet['working_days'] ?? [])) ?></td>
                        <td><span class="badge badge-<?= e($vet['status']) ?>"><?= e(ucfirst($vet['status'])) ?></span></td>
                        <td>
                            <div class="actions">
                                <a class="btn btn-soft btn-xs" href="?edit=<?= (int) $vet['user_id'] ?>"><?= icon('edit') ?> Edit</a>
                                <form method="post" data-confirm="<?= $vet['status'] === 'active' ? 'Deactivate ' . e($vet['name']) . '? They will not be able to log in or receive bookings.' : 'Activate ' . e($vet['name']) . ' again?' ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="vet_id" value="<?= (int) $vet['user_id'] ?>">
                                    <?php if ($vet['status'] === 'active'): ?>
                                        <button class="btn btn-danger btn-xs" type="submit"><?= icon('power') ?> Deactivate</button>
                                    <?php else: ?>
                                        <button class="btn btn-outline btn-xs" type="submit"><?= icon('check') ?> Activate</button>
                                    <?php endif; ?>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon"><?= icon('stethoscope') ?></div>
            <h3>No veterinarians yet</h3>
            <p>Add your first vet so pet owners can start booking appointments.</p>
            <a class="btn btn-primary" href="?add=1"><?= icon('plus') ?> Add veterinarian</a>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
