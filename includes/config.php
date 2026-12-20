<?php
/* =====================================================================
   config.php — global settings for PetCare Hub
   ---------------------------------------------------------------------
   Every page loads this file (through includes/init.php).
   If you move the project or change a rule, change it here only.
   ===================================================================== */

// Pakistan time zone, so "today" and slot times match the clinic clock.
date_default_timezone_set('Asia/Karachi');

define('APP_NAME', 'PetCare Hub');

// ----- Business rules from the SRS -----
define('SLOT_MINUTES', 30);          // BR-01: each appointment slot is 30 minutes
define('CHANGE_LIMIT_HOURS', 2);     // BR-04: cancel / reschedule allowed until 2 hours before

// ----- Security settings -----
define('SESSION_TIMEOUT', 30 * 60);  // Q-06: log out after 30 minutes of no activity
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024); // PC-14: photos up to 2 MB

// ----- E-mail (M7) -----
// XAMPP usually has no mail server, so real sending is OFF by default.
// Every e-mail is still written to data/mail_log.txt so you can show it in a demo.
// Set this to true only after configuring SMTP in php.ini.
define('MAIL_ENABLED', false);
define('MAIL_FROM', 'no-reply@petcarehub.local');

// ----- Folders -----
define('ROOT_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
define('DATA_PATH', ROOT_PATH . 'data' . DIRECTORY_SEPARATOR);
define('UPLOAD_PATH', ROOT_PATH . 'uploads' . DIRECTORY_SEPARATOR);

/* ---------------------------------------------------------------------
   BASE_URL
   Pages live in different folders (/, /owner, /vet, /admin, /api).
   BASE_URL is the relative path from the current page back to the
   project root: '' for index.php and '../' for owner/dashboard.php.
   This way the project works in any htdocs folder name.
   --------------------------------------------------------------------- */
$projectRoot = str_replace('\\', '/', (string) realpath(ROOT_PATH));
$scriptDir   = str_replace('\\', '/', (string) realpath(dirname($_SERVER['SCRIPT_FILENAME'] ?? __FILE__)));
$relative    = trim(substr($scriptDir, strlen($projectRoot)), '/');
define('BASE_URL', $relative === '' ? '' : str_repeat('../', substr_count($relative, '/') + 1));

// ----- Start the PHP session (not needed for command-line scripts) -----
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,   // JavaScript cannot read the session cookie
        'samesite' => 'Lax',  // extra protection against cross-site requests
    ]);
    session_name('PETCAREHUB');
    session_start();
}
