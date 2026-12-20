<?php
/* =====================================================================
   login.php — log in for all roles (PC-04, T-02)
   After a correct password the user goes to the dashboard of their role.
   ===================================================================== */
require_once __DIR__ . '/includes/init.php';
redirect_if_logged_in();

$errors = [];
$next = safe_next(get_param('next') ?: post('next'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email    = post('email');
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $errors[] = 'Please enter your e-mail and password.';
    } else {
        $user = find_user_by_email($email);

        // password_verify() compares the typed password with the stored hash
        if (!$user || !password_verify($password, $user['password_hash'])) {
            $errors[] = 'Incorrect e-mail or password. Please try again.';
        } elseif (($user['status'] ?? 'active') !== 'active') {
            $errors[] = 'This account has been deactivated. Please contact your clinic administrator.';
        } else {
            login_user($user);
            flash('success', 'Welcome back, ' . $user['name'] . '!');
            // Owners may return to the page they wanted (e.g. booking); staff always go to their dashboard
            if ($next !== '' && $user['role'] === 'owner' && strpos($next, 'owner/') === 0) {
                redirect($next);
            }
            redirect(dashboard_path($user['role']));
        }
    }
}

$pageTitle = 'Log in';
require __DIR__ . '/includes/header.php';
?>

<div class="auth-wrap">
    <div class="auth-visual">
        <img src="<?= url('assets/images/auth-frenchie.jpg') ?>" alt="A French bulldog wearing a yellow hoodie">
        <div class="auth-visual-text">
            <h2>Welcome back to PetCare Hub</h2>
            <p>Your pets' appointments, vets and medical history – all in one place.</p>
        </div>
    </div>

    <div class="auth-form-side">
        <div class="auth-card">
            <h1>Log in</h1>
            <p class="lead">Pet owners, veterinarians and clinic admins all log in here.</p>

            <?php show_errors($errors); ?>

            <form method="post" action="<?= url('login.php') ?>" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="next" value="<?= e($next) ?>">
                <div class="form-group">
                    <label for="email">E-mail address <span class="req">*</span></label>
                    <div class="input-icon"><?= icon('mail') ?><input type="email" id="email" name="email" value="<?= old('email') ?>" autocomplete="email" required></div>
                </div>
                <?= password_input('password', 'Password') ?>
                <div class="flex space-between mb-2">
                    <span></span>
                    <a class="small" href="<?= url('forgot-password.php') ?>">Forgot password?</a>
                </div>
                <button class="btn btn-primary btn-block btn-lg" type="submit"><?= icon('login') ?> Log in</button>
            </form>

            <p class="auth-switch">New here? <a href="<?= url('register.php') ?>">Create a pet owner account</a> · <a href="<?= url('register-clinic.php') ?>">Register a clinic</a></p>

            <!-- DEVELOPMENT ONLY: remove this box before putting the site online -->
            <div class="demo-box">
                <strong><?= icon('info') ?> Demo accounts (development only)</strong>
                <div class="demo-grid">
                    <span>Pet owner:</span> <button type="button" class="demo-fill" data-email="ayesha@petcarehub.test" data-password="Owner@123">ayesha@petcarehub.test / Owner@123</button>
                    <span>Veterinarian:</span> <button type="button" class="demo-fill" data-email="usman@petcarehub.test" data-password="Vet@123">usman@petcarehub.test / Vet@123</button>
                    <span>Clinic admin:</span> <button type="button" class="demo-fill" data-email="admin.greenvalley@petcarehub.test" data-password="Admin@123">admin.greenvalley@petcarehub.test / Admin@123</button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
