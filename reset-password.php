<?php
/* =====================================================================
   reset-password.php — choose a new password with a valid reset token
   ===================================================================== */
require_once __DIR__ . '/includes/init.php';
redirect_if_logged_in();

$token = get_param('token') ?: post('token');
$user = null;
if (preg_match('/^[a-f0-9]{48}$/', $token)) {
    $hash = hash('sha256', $token);
    foreach (db_all('users') as $u) {
        if (!empty($u['reset_token']) && hash_equals($u['reset_token'], $hash) && strtotime($u['reset_expires']) > time()) {
            $user = $u;
            break;
        }
    }
}

$errors = [];
if ($user && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm_password'] ?? '');
    if (strlen($password) < 8)       $errors[] = 'Password must be at least 8 characters.';
    elseif ($password !== $confirm)  $errors[] = 'The two passwords do not match.';

    if (!$errors) {
        db_update('users', 'user_id', $user['user_id'], [
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'reset_token'   => '',   // a link can be used only once
            'reset_expires' => '',
        ]);
        flash('success', 'Your password has been changed. You can now log in.');
        redirect('login.php');
    }
}

$pageTitle = 'Reset password';
require __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="card auth-card" style="margin:0 auto">
            <?php if (!$user): ?>
                <div class="empty-state">
                    <div class="empty-icon empty-icon-danger"><?= icon('lock') ?></div>
                    <h1>Link not valid</h1>
                    <p>This password reset link is invalid, has already been used or has expired (links work for 1 hour).</p>
                    <a class="btn btn-primary" href="<?= url('forgot-password.php') ?>">Request a new link</a>
                </div>
            <?php else: ?>
                <h1>Choose a new password</h1>
                <p class="lead">For <?= e($user['email']) ?></p>
                <?php show_errors($errors); ?>
                <form method="post" action="<?= url('reset-password.php') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="token" value="<?= e($token) ?>">
                    <?= password_input('password', 'New password', 'new-password', true, 'At least 8 characters.', 8) ?>
                    <?= password_input('confirm_password', 'Confirm new password', 'new-password', true, '', 8) ?>
                    <button class="btn btn-primary btn-block btn-lg" type="submit">Save new password</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
