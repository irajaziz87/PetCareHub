<?php
/* =====================================================================
   auth.php — login state, roles and access control
   ---------------------------------------------------------------------
   Roles: owner, vet, clinic_admin (a visitor is simply not logged in).
   The session stores only the user id, role and clinic id. All checks
   happen here on the SERVER, never only by hiding buttons.
   ===================================================================== */

const ROLE_LABELS = ['owner' => 'Pet Owner', 'vet' => 'Veterinarian', 'clinic_admin' => 'Clinic Admin'];

/* ----- Q-06: automatic logout after 30 minutes without activity ----- */
if (PHP_SAPI !== 'cli' && !empty($_SESSION['user_id'])) {
    if (time() - ($_SESSION['last_activity'] ?? time()) > SESSION_TIMEOUT) {
        logout_user();
        flash('info', 'You were logged out after 30 minutes of inactivity. Please log in again.');
    } else {
        $_SESSION['last_activity'] = time();
    }
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function current_role(): string
{
    return $_SESSION['role'] ?? 'visitor';
}

function current_user_id(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

/** The clinic (tenant) of the logged-in vet or clinic admin. 0 for pet owners. */
function current_clinic_id(): int
{
    return (int) ($_SESSION['clinic_id'] ?? 0);
}

/** Fresh copy of the logged-in user from users.json (cached for this request). */
function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = is_logged_in() ? get_user(current_user_id()) : null;
    }
    return $user;
}

/** Dashboard page of each role. */
function dashboard_path(string $role): string
{
    $paths = ['owner' => 'owner/dashboard.php', 'vet' => 'vet/dashboard.php', 'clinic_admin' => 'admin/dashboard.php'];
    return $paths[$role] ?? 'index.php';
}

/** Saves the user in the session after a correct password. */
function login_user(array $user): void
{
    session_regenerate_id(true); // new session id = protection against session fixation
    $_SESSION['user_id']       = (int) $user['user_id'];
    $_SESSION['role']          = $user['role'];
    $_SESSION['clinic_id']     = (int) ($user['clinic_id'] ?? 0);
    $_SESSION['last_activity'] = time();
}

/** Logs out: removes all session data and switches to a brand-new session id. */
function logout_user(): void
{
    $_SESSION = [];
    session_regenerate_id(true); // true = delete the old session file
}

/**
 * Put this at the top of every protected page, e.g. require_role('owner').
 * - Not logged in      -> sent to the login page.
 * - Wrong role         -> "Access denied".
 * - Deactivated user   -> logged out.
 * - Tenant isolation (BR-07, T-08): if a vet or clinic admin opens a link
 *   that carries another clinic's clinic_id, access is denied.
 */
function require_role(string $role): array
{
    $user = require_login();

    if ($user['role'] !== $role) {
        access_denied('This page is only for ' . (ROLE_LABELS[$role] ?? $role) . ' accounts.');
    }

    if ($role === 'vet' || $role === 'clinic_admin') {
        $asked = $_GET['clinic_id'] ?? $_POST['clinic_id'] ?? null;
        if ($asked !== null && (int) $asked !== (int) $user['clinic_id']) {
            access_denied('You can only access information of your own clinic.');
        }
    }
    return $user;
}

/** Any logged-in, active user may continue; others are sent to the login page. */
function require_login(): array
{
    if (!is_logged_in()) {
        $next = ltrim(str_replace('\\', '/', substr(realpath($_SERVER['SCRIPT_FILENAME']), strlen(realpath(ROOT_PATH)))), '/');
        if (!empty($_SERVER['QUERY_STRING'])) {
            $next .= '?' . $_SERVER['QUERY_STRING'];
        }
        flash('info', 'Please log in to continue.');
        redirect('login.php?next=' . urlencode($next));
    }

    $user = current_user();
    if (!$user || ($user['status'] ?? 'active') !== 'active') {
        logout_user();
        flash('error', 'Your account is not active. Please contact your clinic.');
        redirect('login.php');
    }
    return $user;
}

/** Pages like login/register redirect logged-in users to their dashboard. */
function redirect_if_logged_in(): void
{
    if (is_logged_in() && current_user()) {
        redirect(dashboard_path(current_role()));
    }
}
