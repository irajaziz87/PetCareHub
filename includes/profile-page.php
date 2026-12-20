<?php
/* =====================================================================
   profile-page.php — "My Profile" page shared by all roles (PC-05)
   Used by owner/profile.php, vet/profile.php and admin/profile.php:
       $user = require_role('owner');
       require __DIR__ . '/../includes/profile-page.php';
   Lets the user change name, e-mail, phone (and address for owners)
   and change the password (current password required).
   ===================================================================== */
$errors = [];
$passwordErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (post('action') === 'profile') {
        $name  = post('name');
        $email = post('email');
        $phone = post('phone');
        if ($name === '' || mb_strlen($name) > 80)        $errors[] = 'Please enter your name (max 80 characters).';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))   $errors[] = 'Please enter a valid e-mail.';
        else {
            $other = find_user_by_email($email);
            if ($other && (int) $other['user_id'] !== (int) $user['user_id']) $errors[] = 'This e-mail is already used by another account.';
        }
        if (!valid_phone($phone))                         $errors[] = 'Please enter a valid phone number.';

        if (!$errors) {
            $changes = ['name' => $name, 'email' => strtolower($email), 'phone' => $phone];
            if ($user['role'] === 'owner') $changes['address'] = post('address');
            db_update('users', 'user_id', $user['user_id'], $changes);
            flash('success', 'Your profile has been updated.');
            redirect(dirname(dashboard_path($user['role'])) . '/profile.php');
        }
    }

    if (post('action') === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new     = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        if (!password_verify($current, $user['password_hash'])) $passwordErrors[] = 'Your current password is not correct.';
        if (strlen($new) < 8)                                    $passwordErrors[] = 'The new password must be at least 8 characters.';
        elseif ($new !== $confirm)                               $passwordErrors[] = 'The two new passwords do not match.';

        if (!$passwordErrors) {
            db_update('users', 'user_id', $user['user_id'], ['password_hash' => password_hash($new, PASSWORD_DEFAULT)]);
            flash('success', 'Your password has been changed.');
            redirect(dirname(dashboard_path($user['role'])) . '/profile.php');
        }
    }
}

$isProfilePost = post('action') === 'profile';
$val = fn($k) => e($isProfilePost ? post($k) : ($user[$k] ?? ''));
$clinic = $user['clinic_id'] ? get_clinic((int) $user['clinic_id']) : null;

$pageTitle = 'My profile';
$layout = 'dashboard';
require ROOT_PATH . 'includes/header.php';
?>

<div class="page-head">
    <div><h1>My profile</h1><p>Keep your contact details up to date.</p></div>
</div>

<div class="dash-grid">
    <div class="stack">
        <div class="card">
            <h2 class="card-title">Personal details</h2>
            <?php show_errors($errors); ?>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="profile">
                <div class="form-grid">
                    <div class="form-group full">
                        <label for="name">Full name <span class="req">*</span></label>
                        <input type="text" id="name" name="name" value="<?= $val('name') ?>" maxlength="80" required>
                    </div>
                    <div class="form-group">
                        <label for="email">E-mail <span class="req">*</span></label>
                        <input type="email" id="email" name="email" value="<?= $val('email') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone <span class="req">*</span></label>
                        <input type="tel" id="phone" name="phone" value="<?= $val('phone') ?>" required>
                    </div>
                    <?php if ($user['role'] === 'owner'): ?>
                        <div class="form-group full">
                            <label for="address">Address</label>
                            <input type="text" id="address" name="address" value="<?= $val('address') ?>" maxlength="150">
                        </div>
                    <?php endif; ?>
                </div>
                <div class="form-actions"><button class="btn btn-primary" type="submit"><?= icon('check') ?> Save details</button></div>
            </form>
        </div>

        <div class="card">
            <h2 class="card-title">Change password</h2>
            <?php show_errors($passwordErrors); ?>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="password">
                <?= password_input('current_password', 'Current password', 'current-password') ?>
                <div class="form-grid">
                    <div><?= password_input('new_password', 'New password', 'new-password', true, 'At least 8 characters.', 8) ?></div>
                    <div><?= password_input('confirm_password', 'Confirm new password', 'new-password', true, '', 8) ?></div>
                </div>
                <div class="form-actions"><button class="btn btn-primary" type="submit"><?= icon('lock') ?> Change password</button></div>
            </form>
        </div>
    </div>

    <aside class="card">
        <div class="text-center">
            <?php if (has_image($user['photo'] ?? '')): ?>
                <img class="avatar avatar-lg" style="margin:0 auto 12px; width:96px; height:96px" src="<?= e(image_url($user['photo'])) ?>" alt="Your photo">
            <?php else: ?>
                <span class="avatar avatar-lg avatar-initials" style="margin:0 auto 12px; display:flex; font-size:1.6rem; width:96px; height:96px"><?= e(initials($user['name'])) ?></span>
            <?php endif; ?>
            <h3 class="mb-0"><?= e($user['name']) ?></h3>
            <span class="badge badge-mint mt-1"><?= e(ROLE_LABELS[$user['role']]) ?></span>
        </div>
        <dl class="info-list mt-2">
            <?php if ($clinic): ?><div><dt>Clinic</dt><dd><?= e($clinic['name']) ?> (#<?= (int) $clinic['clinic_id'] ?>)</dd></div><?php endif; ?>
            <?php if ($user['role'] === 'vet'): ?>
                <div><dt>Specialization</dt><dd><?= e($user['specialization']) ?></dd></div>
                <div><dt>License no.</dt><dd><?= e($user['license_no']) ?></dd></div>
                <div><dt>Working days</dt><dd><?= e(days_text($user['working_days'] ?? [])) ?></dd></div>
            <?php endif; ?>
            <div><dt>Member since</dt><dd><?= e(date('M Y', strtotime($user['created_at']))) ?></dd></div>
        </dl>
        <?php if ($user['role'] === 'vet'): ?>
            <p class="hint mt-2"><?= icon('info') ?> Specialization, license and working days are managed by your clinic admin.</p>
        <?php endif; ?>
    </aside>
</div>

<?php require ROOT_PATH . 'includes/footer.php'; ?>
