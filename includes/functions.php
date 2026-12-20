<?php
/* =====================================================================
   functions.php — small helper functions used by many pages
   Sections:
     1. Output & forms (escaping, flash messages, CSRF)
     2. Dates & formatting
     3. Images & uploads
     4. Data helpers (clinics, vets, pets)
     5. Appointment slots & business rules
     6. Notifications & e-mail
   ===================================================================== */

/* =========================== 1. OUTPUT & FORMS ======================= */

/** Escapes text before printing it in HTML (Q-04 / T-09: stops XSS). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Builds a link relative to the project root, e.g. url('owner/my-pets.php'). */
function url(string $path = ''): string
{
    return BASE_URL . ltrim($path, '/');
}

/** Sends the browser to another page and stops the script. */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/** Reads a POST field as trimmed text. */
function post(string $key): string
{
    return trim((string) ($_POST[$key] ?? ''));
}

/** Reads a GET field as trimmed text. */
function get_param(string $key): string
{
    return trim((string) ($_GET[$key] ?? ''));
}

/** Returns the old value of a field after a failed form submit (so the user does not retype it). */
function old(string $key, string $default = ''): string
{
    return e($_POST[$key] ?? $default);
}

/** Stores a one-time message shown on the next page (success / error / info / warning). */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Prints and clears the flash messages. */
function show_flash(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    foreach ($_SESSION['flash'] as $f) {
        echo alert_box($f['type'], $f['message']);
    }
    unset($_SESSION['flash']);
}

/** Returns the HTML of a coloured message box. */
function alert_box(string $type, string $message): string
{
    $icons = ['success' => 'check-circle', 'error' => 'alert', 'warning' => 'alert', 'info' => 'info'];
    $icon  = $icons[$type] ?? 'info';
    return '<div class="alert alert-' . e($type) . '" role="alert">' . icon($icon) .
           '<div>' . e($message) . '</div>' .
           '<button type="button" class="alert-close" aria-label="Close message">&times;</button></div>';
}

/** Prints a list of validation errors in one box. */
function show_errors(array $errors): void
{
    if (!$errors) {
        return;
    }
    echo '<div class="alert alert-error" role="alert">' . icon('alert') . '<div>';
    if (count($errors) === 1) {
        echo e($errors[0]);
    } else {
        echo '<strong>Please fix the following:</strong><ul>';
        foreach ($errors as $err) {
            echo '<li>' . e($err) . '</li>';
        }
        echo '</ul>';
    }
    echo '</div></div>';
}

/* ----- CSRF protection -----
   Every important form contains a secret token stored in the session.
   A fake form on another website cannot know this token, so its
   request is rejected. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sent = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Security check failed (invalid form token). Please go back, refresh the page and try again.');
    }
}

/** Shows a friendly "Access denied" page and stops (used for tenant isolation, T-08). */
function access_denied(string $message = 'You do not have permission to view this page.'): void
{
    http_response_code(403);
    $pageTitle = 'Access denied';
    $layout = is_logged_in() ? 'dashboard' : 'public';
    require ROOT_PATH . 'includes/header.php';
    echo '<div class="empty-state empty-state-lg">' .
         '<div class="empty-icon empty-icon-danger">' . icon('lock') . '</div>' .
         '<h1>Access denied</h1><p>' . e($message) . '</p>' .
         '<a class="btn btn-primary" href="' . e(url(is_logged_in() ? dashboard_path(current_role()) : 'index.php')) . '">Go to my dashboard</a></div>';
    require ROOT_PATH . 'includes/footer.php';
    exit;
}

/** Shows a "not found" page and stops. */
function not_found(string $message = 'The page or item you are looking for does not exist.'): void
{
    http_response_code(404);
    $pageTitle = 'Not found';
    $layout = is_logged_in() && current_role() !== 'visitor' ? 'dashboard' : 'public';
    require ROOT_PATH . 'includes/header.php';
    echo '<div class="empty-state empty-state-lg' . ($layout === 'public' ? ' container section' : '') . '">' .
         '<div class="empty-icon">' . icon('search') . '</div>' .
         '<h1>Not found</h1><p>' . e($message) . '</p>' .
         '<a class="btn btn-primary" href="' . e(url('index.php')) . '">Back to home</a></div>';
    require ROOT_PATH . 'includes/footer.php';
    exit;
}

/** Only allows safe local redirect targets like "owner/book-appointment.php?clinic_id=2". */
function safe_next(string $next): string
{
    if ($next === '' || !preg_match('#^[a-z0-9_\-/]+\.php(\?[a-z0-9_=&\-]*)?$#i', $next) || strpos($next, '..') !== false) {
        return '';
    }
    return $next;
}

/* =========================== 2. DATES ============================== */

function now_string(): string
{
    return date('Y-m-d H:i:s');
}

/** "2026-12-20" -> "Sun, 20 Dec 2026" */
function format_date(?string $date): string
{
    return $date ? date('D, d M Y', strtotime($date)) : '—';
}

/** "14:30" -> "2:30 PM" */
function format_time(?string $time): string
{
    return $time ? date('g:i A', strtotime('2000-01-01 ' . $time)) : '—';
}

/** "2:30 PM – 3:00 PM" for a 30-minute slot */
function slot_range(string $time): string
{
    $start = strtotime('2000-01-01 ' . $time);
    return date('g:i A', $start) . ' – ' . date('g:i A', $start + SLOT_MINUTES * 60);
}

/** Short "5 min ago" style text. */
function time_ago(string $datetime): string
{
    $seconds = time() - strtotime($datetime);
    if ($seconds < 60)     return 'just now';
    if ($seconds < 3600)   return floor($seconds / 60) . ' min ago';
    if ($seconds < 86400)  return floor($seconds / 3600) . ' h ago';
    if ($seconds < 604800) return floor($seconds / 86400) . ' d ago';
    return date('d M Y', strtotime($datetime));
}

/** Checks that a string is a real date in YYYY-MM-DD format. */
function is_valid_date(string $date): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

/** Greeting based on the time of day. */
function greeting(): string
{
    $h = (int) date('G');
    return $h < 12 ? 'Good morning' : ($h < 17 ? 'Good afternoon' : 'Good evening');
}

/** First letters of a name, used for avatar circles (e.g. "Ayesha Khan" -> "AK"). */
function initials(string $name): string
{
    $name  = preg_replace('/^Dr\.?\s+/i', '', trim($name));
    $parts = preg_split('/\s+/', $name);
    $text  = mb_substr($parts[0] ?? '', 0, 1) . mb_substr($parts[1] ?? '', 0, 1);
    return mb_strtoupper($text);
}

/* =========================== 3. IMAGES & UPLOADS ===================== */

/**
 * Returns a safe image URL from a stored path, or the fallback image.
 * File path validation: only files inside uploads/ or assets/images/
 * are accepted, and ".." (going up a folder) is never allowed.
 */
function image_url(?string $path, string $fallback = 'assets/images/pet-golden-puppy.jpg'): string
{
    return url(has_image($path) ? $path : $fallback);
}

/** True when the stored path points to a real image inside an allowed folder. */
function has_image(?string $path): bool
{
    $path = (string) $path;
    return $path !== ''
        && strpos($path, '..') === false
        && preg_match('#^(uploads/(pets|clinics|vets)|assets/images)/[a-zA-Z0-9_\-\.]+\.(jpe?g|png)$#', $path)
        && is_file(ROOT_PATH . $path);
}

/**
 * Validates and saves an uploaded JPG/PNG image (max 2 MB).
 * $folder is "pets", "clinics" or "vets".
 * Returns the stored relative path, '' when no file was chosen, or null on error.
 */
function upload_image(string $field, string $folder, ?string &$error): ?string
{
    $error = null;
    if (!in_array($folder, ['pets', 'clinics', 'vets'], true)) {
        $error = 'Invalid upload folder.';
        return null;
    }
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return ''; // no file selected – that is allowed (photos are optional)
    }
    $file = $_FILES[$field];

    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE || $file['size'] > MAX_UPLOAD_BYTES) {
        $error = 'The photo is too large. Maximum size is 2 MB.';
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        $error = 'The photo could not be uploaded. Please try again.';
        return null;
    }

    // Check the REAL file type from its content, not just the file name.
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
        $error = 'Only JPG and PNG images are allowed.';
        return null;
    }

    // Random file name: the user's original name is never used, so it cannot be abused.
    $name = $folder . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $target = UPLOAD_PATH . $folder . DIRECTORY_SEPARATOR . $name;
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        $error = 'The photo could not be saved on the server.';
        return null;
    }
    return 'uploads/' . $folder . '/' . $name;
}

/** Deletes an old uploaded photo when it is replaced (only inside the uploads folder). */
function delete_upload(?string $path): void
{
    if (!$path || strpos($path, 'uploads/') !== 0 || strpos($path, '..') !== false) {
        return;
    }
    $full = realpath(ROOT_PATH . $path);
    $uploads = realpath(UPLOAD_PATH);
    if ($full && $uploads && strpos($full, $uploads) === 0 && is_file($full)) {
        unlink($full);
    }
}

/* =========================== 4. DATA HELPERS ========================= */

const DAY_CODES = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

const SPECIES_LIST = ['Dog', 'Cat', 'Bird', 'Rabbit', 'Hamster', 'Fish', 'Other'];

const SERVICE_ICONS = [
    'vaccin' => 'syringe', 'surg' => 'activity', 'groom' => 'scissors', 'dental' => 'smile',
    'emergenc' => 'alert', 'check' => 'stethoscope', 'lab' => 'file', 'x-ray' => 'file',
    'nutrition' => 'heart', 'skin' => 'paw', 'board' => 'home', 'microchip' => 'shield',
];

function get_user(int $id): ?array      { return db_find('users', 'user_id', $id); }
function get_clinic(int $id): ?array    { return db_find('clinics', 'clinic_id', $id); }
function get_pet(int $id): ?array       { return db_find('pets', 'pet_id', $id); }
function get_appointment(int $id): ?array { return db_find('appointments', 'appointment_id', $id); }

/** Finds a user by e-mail (not case-sensitive). E-mails are unique (PC-02). */
function find_user_by_email(string $email): ?array
{
    foreach (db_all('users') as $u) {
        if (strcasecmp($u['email'], trim($email)) === 0) {
            return $u;
        }
    }
    return null;
}

/** Simple phone check: digits, spaces, + and - only, 7 to 20 characters. */
function valid_phone(string $phone): bool
{
    return (bool) preg_match('/^[0-9+\-\s]{7,20}$/', $phone);
}

/** All active clinics (visible to the public). */
function active_clinics(): array
{
    return db_where('clinics', ['status' => 'Active']);
}

/** Vets of one clinic. */
function clinic_vets(int $clinicId, bool $onlyActive = true): array
{
    $vets = [];
    foreach (db_where('users', ['role' => 'vet', 'clinic_id' => $clinicId]) as $u) {
        if (!$onlyActive || ($u['status'] ?? 'active') === 'active') {
            $vets[] = $u;
        }
    }
    return $vets;
}

/** Pets of one owner (removed pets are hidden unless $includeRemoved). */
function owner_pets(int $ownerId, bool $includeRemoved = false): array
{
    $pets = [];
    foreach (db_where('pets', ['owner_id' => $ownerId]) as $p) {
        if ($includeRemoved || ($p['status'] ?? 'active') === 'active') {
            $pets[] = $p;
        }
    }
    return $pets;
}

/** Turns an array of rows into [id => row] for fast lookups. */
function index_by(array $rows, string $field): array
{
    $result = [];
    foreach ($rows as $row) {
        $result[$row[$field]] = $row;
    }
    return $result;
}

/** "Mon–Sat, 09:00 AM – 06:00 PM" text built from working days and hours. */
function clinic_hours_text(array $clinic): string
{
    return days_text($clinic['working_days'] ?? []) . ', ' .
           format_time($clinic['open_time'] ?? '09:00') . ' – ' . format_time($clinic['close_time'] ?? '17:00');
}

/** Converts ['Mon','Tue','Wed'] to "Mon–Wed" and ['Mon','Wed'] to "Mon, Wed". */
function days_text(array $days): string
{
    $indexes = [];
    foreach ($days as $d) {
        $i = array_search($d, DAY_CODES, true);
        if ($i !== false) $indexes[] = $i;
    }
    sort($indexes);
    if (!$indexes) return 'Closed';
    if (count($indexes) === 7) return 'Every day';

    // group consecutive days into ranges
    $groups = [];
    $start = $prev = $indexes[0];
    foreach (array_slice($indexes, 1) as $i) {
        if ($i === $prev + 1) { $prev = $i; continue; }
        $groups[] = [$start, $prev];
        $start = $prev = $i;
    }
    $groups[] = [$start, $prev];

    $parts = [];
    foreach ($groups as [$a, $b]) {
        $parts[] = $a === $b ? DAY_CODES[$a] : ($b === $a + 1 ? DAY_CODES[$a] . ', ' . DAY_CODES[$b] : DAY_CODES[$a] . '–' . DAY_CODES[$b]);
    }
    return implode(', ', $parts);
}

/** Picks an icon for a clinic service name. */
function service_icon(string $service): string
{
    $s = strtolower($service);
    foreach (SERVICE_ICONS as $word => $icon) {
        if (strpos($s, $word) !== false) return $icon;
    }
    return 'check-circle';
}

/** Coloured status badge for appointments. */
function status_badge(string $status): string
{
    $class = strtolower(str_replace([' ', '-'], '', $status)); // "No-Show" -> "noshow"
    return '<span class="badge badge-' . e($class) . '">' . e($status) . '</span>';
}

/* ====================== 5. SLOTS & BUSINESS RULES ==================== */

/** Short day code for a date, e.g. "2026-12-21" -> "Mon". */
function day_code(string $date): string
{
    return date('D', strtotime($date));
}

/** All 30-minute start times between opening and closing time (BR-01). */
function generate_slots(string $open, string $close): array
{
    $slots = [];
    $time  = strtotime('2000-01-01 ' . $open);
    $end   = strtotime('2000-01-01 ' . $close);
    while ($time + SLOT_MINUTES * 60 <= $end) {
        $slots[] = date('H:i', $time);
        $time += SLOT_MINUTES * 60;
    }
    return $slots;
}

/** Every half-hour from 00:00 to 23:30 (used in the opening-hours dropdowns). */
function all_half_hours(): array
{
    $times = [];
    for ($m = 0; $m < 24 * 60; $m += 30) {
        $times[] = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
    }
    return $times;
}

/**
 * Works out all slots for one vet on one date and whether each is free.
 * Returns ['message' => text when the day is closed, 'slots' => [['time' => '09:00', 'status' => 'free'], ...]]
 * status can be: free, booked, past, blocked.
 * $ignoreId lets a rescheduled appointment ignore its own old slot.
 */
function get_day_slots(array $clinic, array $vet, string $date, array $appointments, int $ignoreId = 0): array
{
    $result = ['message' => '', 'slots' => []];

    if (!is_valid_date($date)) {
        $result['message'] = 'Please choose a valid date.';
        return $result;
    }
    if ($date < date('Y-m-d')) {
        $result['message'] = 'Appointments cannot be booked for a past date.';
        return $result;
    }
    $day = day_code($date);
    if (!in_array($day, $clinic['working_days'] ?? [], true)) {
        $result['message'] = 'The clinic is closed on ' . date('l', strtotime($date)) . 's. Please choose another date.';
        return $result;
    }
    if (!in_array($day, $vet['working_days'] ?? DAY_CODES, true)) {
        $result['message'] = $vet['name'] . ' does not work on ' . date('l', strtotime($date)) . 's. Please choose another date or vet.';
        return $result;
    }

    // Slots blocked by the clinic admin (holidays, meetings, breaks)
    $blocked = [];
    foreach ($clinic['blocked_slots'] ?? [] as $b) {
        $forThisVet = (int) $b['vet_id'] === 0 || (int) $b['vet_id'] === (int) $vet['user_id'];
        if ($b['date'] === $date && $forThisVet) {
            if ($b['time'] === '') {
                $result['message'] = 'Not available on this date' . ($b['reason'] ? ' (' . $b['reason'] . ')' : '') . '. Please choose another date.';
                return $result;
            }
            $blocked[$b['time']] = true;
        }
    }

    // Slots already taken by this vet (BR-02). Cancelled appointments free the slot again.
    $taken = [];
    foreach ($appointments as $a) {
        if ((int) $a['vet_id'] === (int) $vet['user_id'] && $a['date'] === $date
            && $a['status'] !== 'Cancelled' && (int) $a['appointment_id'] !== $ignoreId) {
            $taken[$a['time_slot']] = true;
        }
    }

    foreach (generate_slots($clinic['open_time'], $clinic['close_time']) as $time) {
        if (isset($blocked[$time]))                    $status = 'blocked';
        elseif (isset($taken[$time]))                  $status = 'booked';
        elseif (strtotime("$date $time") <= time())    $status = 'past';
        else                                           $status = 'free';
        $result['slots'][] = ['time' => $time, 'label' => format_time($time), 'status' => $status];
    }

    $hasFree = false;
    foreach ($result['slots'] as $s) {
        if ($s['status'] === 'free') { $hasFree = true; break; }
    }
    if (!$hasFree) {
        $result['message'] = 'No free slots are left on this date. Please choose another date.';
    }
    return $result;
}

/**
 * Server-side check of one slot before saving (PC-20, PC-22, BR-02).
 * Returns '' when the slot can be booked, otherwise an error message.
 */
function slot_error(array $clinic, array $vet, string $date, string $time, array $appointments, int $ignoreId = 0): string
{
    $day = get_day_slots($clinic, $vet, $date, $appointments, $ignoreId);
    foreach ($day['slots'] as $slot) {
        if ($slot['time'] === $time) {
            switch ($slot['status']) {
                case 'free':    return '';
                case 'booked':  return 'Sorry, this slot is already booked. Please choose another time.';
                case 'past':    return 'This time has already passed. Please choose a later slot.';
                default:        return 'This time slot is not available.';
            }
        }
    }
    if (!$day['slots'] && $day['message']) {
        return $day['message'];
    }
    return 'The selected time is outside the clinic opening hours.';
}

/** Timestamp of an appointment's start. */
function appointment_time(array $a): int
{
    return strtotime($a['date'] . ' ' . $a['time_slot']);
}

/** BR-04: Booked appointments may be changed only until 2 hours before they start. */
function can_change_appointment(array $a): bool
{
    return $a['status'] === 'Booked' && appointment_time($a) - time() >= CHANGE_LIMIT_HOURS * 3600;
}

/** Sorts appointments by date and time (oldest first, or newest first with $desc). */
function sort_appointments(array $list, bool $desc = false): array
{
    usort($list, function ($a, $b) use ($desc) {
        $cmp = appointment_time($a) <=> appointment_time($b);
        return $desc ? -$cmp : $cmp;
    });
    return $list;
}

/** Medical records of a pet, newest first (PC-26). Optional clinic filter for vets (Q-07). */
function pet_records(int $petId, int $clinicId = 0): array
{
    $records = [];
    foreach (db_where('medical_records', ['pet_id' => $petId]) as $r) {
        if ($clinicId === 0 || (int) $r['clinic_id'] === $clinicId) {
            $records[] = $r;
        }
    }
    usort($records, fn($a, $b) => strcmp($b['visit_date'] . $b['created_at'], $a['visit_date'] . $a['created_at']));
    return $records;
}

/* ====================== 6. NOTIFICATIONS & E-MAIL ==================== */

/** Saves an in-website notification and also sends (or logs) an e-mail. */
function notify(int $userId, string $title, string $message, string $link = ''): void
{
    db_insert('notifications', 'notification_id', [
        'user_id'    => $userId,
        'title'      => $title,
        'message'    => $message,
        'link'       => $link,
        'is_read'    => false,
        'created_at' => now_string(),
    ]);

    $user = get_user($userId);
    if ($user) {
        send_email($user['email'], $title . ' – ' . APP_NAME, "Hello {$user['name']},\n\n{$message}\n\n– " . APP_NAME);
    }
}

/**
 * Sends an e-mail with PHP mail() when MAIL_ENABLED is true.
 * It ALWAYS writes the e-mail to data/mail_log.txt, so the feature can be
 * demonstrated on XAMPP even without a mail server.
 */
function send_email(string $to, string $subject, string $body): bool
{
    $sent = false;
    if (MAIL_ENABLED) {
        $headers = 'From: ' . MAIL_FROM . "\r\nContent-Type: text/plain; charset=UTF-8";
        $sent = @mail($to, $subject, $body, $headers);
    }
    $log = "==== " . now_string() . ' | ' . ($sent ? 'SENT' : 'LOGGED (mail disabled)') . " ====\n" .
           "To: $to\nSubject: $subject\n\n$body\n\n";
    file_put_contents(DATA_PATH . 'mail_log.txt', $log, FILE_APPEND | LOCK_EX);
    return $sent;
}

/** Unread notification count for the bell icon. */
function unread_count(int $userId): int
{
    $count = 0;
    foreach (db_where('notifications', ['user_id' => $userId]) as $n) {
        if (empty($n['is_read'])) $count++;
    }
    return $count;
}

/** Latest notifications of a user, newest first. */
function user_notifications(int $userId, int $limit = 0): array
{
    $list = db_where('notifications', ['user_id' => $userId]);
    usort($list, fn($a, $b) => strcmp($b['created_at'], $a['created_at']) ?: $b['notification_id'] <=> $a['notification_id']);
    return $limit ? array_slice($list, 0, $limit) : $list;
}

/**
 * PC-30 (Could have): reminder one day before the appointment.
 * Called when the owner opens the dashboard; each appointment gets only one reminder.
 */
function send_due_reminders(int $ownerId): void
{
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    foreach (db_where('appointments', ['owner_id' => $ownerId, 'status' => 'Booked', 'date' => $tomorrow]) as $a) {
        if (empty($a['reminder_sent'])) {
            $pet = get_pet((int) $a['pet_id']);
            $clinic = get_clinic((int) $a['clinic_id']);
            notify($ownerId, 'Appointment reminder',
                'Reminder: ' . ($pet['name'] ?? 'your pet') . ' has an appointment tomorrow at ' .
                format_time($a['time_slot']) . ' at ' . ($clinic['name'] ?? 'the clinic') . '.', 'owner/appointments.php');
            db_update('appointments', 'appointment_id', $a['appointment_id'], ['reminder_sent' => true]);
        }
    }
}
