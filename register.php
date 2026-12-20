<?php
/* =====================================================================
   register.php — pet owner sign-up (PC-01, PC-02, PC-03, T-01)
   ===================================================================== */
require_once __DIR__ . '/includes/init.php';
redirect_if_logged_in();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name     = post('name');
    $email    = post('email');
    $phone    = post('phone');
    $address  = post('address');
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm_password'] ?? '');

    // ----- Validation -----
    if ($name === '' || mb_strlen($name) > 80)              $errors[] = 'Please enter your full name (max 80 characters).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))         $errors[] = 'Please enter a valid e-mail address.';
    elseif (find_user_by_email($email))                     $errors[] = 'This e-mail is already registered. Please log in or use another e-mail.'; // T-01
    if (!valid_phone($phone))                               $errors[] = 'Please enter a valid phone number (e.g. 0300-1234567).';
    if (strlen($password) < 8)                              $errors[] = 'Password must be at least 8 characters.';
    elseif ($password !== $confirm)                         $errors[] = 'The two passwords do not match.';

    if (!$errors) {
        $id = db_insert('users', 'user_id', [
            'clinic_id'     => null,           // pet owners do not belong to a clinic
            'name'          => $name,
            'email'         => strtolower($email),
            'phone'         => $phone,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT), // PC-03: never store plain text
            'role'          => 'owner',
            'specialization'=> '', 'license_no' => '', 'photo' => '', 'bio' => '', 'working_days' => [],
            'address'       => $address,
            'status'        => 'active',
            'created_at'    => now_string(),
            'reset_token'   => '', 'reset_expires' => '',
        ]);
        notify($id, 'Welcome to PetCare Hub', 'Your account is ready. Add your first pet to start booking appointments.', 'owner/add-pet.php');
        login_user(get_user($id));
        flash('success', 'Your account has been created. Welcome to PetCare Hub!');
        redirect('owner/dashboard.php');
    }
}

$pageTitle = 'Create an account';
require __DIR__ . '/includes/header.php';
?>

<div class="auth-wrap">
    <div class="auth-visual">
        <img src="<?= url('assets/images/auth-kitten.jpg') ?>" alt="A playful kitten reaching up with its paw">
        <div class="auth-visual-text">
            <h2>Give your pet the care it deserves</h2>
            <p>Free for pet owners. Book appointments at any partner clinic with one account.</p>
        </div>
    </div>

    <div class="auth-form-side">
        <div class="auth-card">
            <h1>Create your account</h1>
            <p class="lead">Sign up as a pet owner. Takes less than a minute.</p>

            <?php show_errors($errors); ?>

            <form method="post" action="<?= url('register.php') ?>">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-group full">
                        <label for="name">Full name <span class="req">*</span></label>
                        <div class="input-icon"><?= icon('user') ?><input type="text" id="name" name="name" value="<?= old('name') ?>" maxlength="80" autocomplete="name" required></div>
                    </div>
                    <div class="form-group">
                        <label for="email">E-mail <span class="req">*</span></label>
                        <input type="email" id="email" name="email" value="<?= old('email') ?>" autocomplete="email" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone <span class="req">*</span></label>
                        <input type="tel" id="phone" name="phone" value="<?= old('phone') ?>" placeholder="0300-1234567" autocomplete="tel" required>
                    </div>
                    <div class="form-group full">
                        <label for="address">Address / area <span class="hint">(optional)</span></label>
                        <input type="text" id="address" name="address" value="<?= old('address') ?>" maxlength="150" autocomplete="street-address">
                    </div>
                    <div class="full"><?= password_input('password', 'Password', 'new-password', true, 'At least 8 characters.', 8) ?></div>
                    <div class="full"><?= password_input('confirm_password', 'Confirm password', 'new-password', true, '', 8) ?></div>
                </div>
                <button class="btn btn-primary btn-block btn-lg mt-2" type="submit">Create account</button>
            </form>

            <p class="auth-switch">Already have an account? <a href="<?= url('login.php') ?>">Log in</a><br>
                Run a veterinary clinic? <a href="<?= url('register-clinic.php') ?>">Register your clinic</a></p>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
