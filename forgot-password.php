<?php
/* =====================================================================
   forgot-password.php — request a password reset link (PC-06)
   A random token is created, stored (hashed) with a 1-hour expiry and
   e-mailed. On XAMPP without a mail server the link is also shown on
   screen in DEVELOPMENT MODE so the feature can be demonstrated.
   ===================================================================== */
require_once __DIR__ . '/includes/init.php';
redirect_if_logged_in();

$errors = [];
$sent = false;
$devLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = post('email');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid e-mail address.';
    } else {
        $user = find_user_by_email($email);
        if ($user && $user['status'] === 'active') {
            $token = bin2hex(random_bytes(24));
            db_update('users', 'user_id', $user['user_id'], [
                'reset_token'   => hash('sha256', $token),          // only the hash is stored
                'reset_expires' => date('Y-m-d H:i:s', time() + 3600),
            ]);
            // Full link to reset-password.php on this server
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $folder = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
            $link   = $scheme . '://' . $_SERVER['HTTP_HOST'] . $folder . '/reset-password.php?token=' . $token;

            send_email($user['email'], 'Reset your PetCare Hub password',
                "Hello {$user['name']},\n\nClick the link below to choose a new password. The link is valid for 1 hour.\n\n$link\n\nIf you did not ask for this, you can ignore this e-mail.");
            if (!MAIL_ENABLED) {
                $devLink = $link;
            }
        }
        // Same message whether the e-mail exists or not (does not reveal who has an account)
        $sent = true;
    }
}

$pageTitle = 'Forgot password';
require __DIR__ . '/includes/header.php';
?>

<div class="auth-wrap">
    <div class="auth-visual">
        <img src="<?= url('assets/images/pet-golden.jpg') ?>" alt="A golden retriever holding a flower in its mouth">
        <div class="auth-visual-text">
            <h2>Don't worry, it happens</h2>
            <p>We'll help you get back to your pets in no time.</p>
        </div>
    </div>
    <div class="auth-form-side">
        <div class="auth-card">
            <h1>Forgot your password?</h1>
            <p class="lead">Enter your account e-mail and we will send you a link to reset your password.</p>

            <?php show_errors($errors); ?>
            <?php if ($sent): ?>
                <?= alert_box('success', 'If an account exists for that e-mail, a reset link has been sent. The link is valid for 1 hour.') ?>
                <?php if ($devLink): ?>
                    <div class="alert alert-warning"><?= icon('info') ?><div>
                        <strong>Development mode:</strong> e-mail sending is turned off on this computer, so here is the link that was written to <code>data/mail_log.txt</code>:<br>
                        <a href="<?= e($devLink) ?>">Open the password reset page</a>
                    </div></div>
                <?php endif; ?>
            <?php endif; ?>

            <form method="post" action="<?= url('forgot-password.php') ?>">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="email">E-mail address <span class="req">*</span></label>
                    <div class="input-icon"><?= icon('mail') ?><input type="email" id="email" name="email" value="<?= old('email') ?>" required></div>
                </div>
                <button class="btn btn-primary btn-block btn-lg" type="submit">Send reset link</button>
            </form>
            <p class="auth-switch"><a href="<?= url('login.php') ?>"><?= icon('arrow-left') ?> Back to log in</a></p>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
