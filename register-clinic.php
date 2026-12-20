<?php
/* =====================================================================
   register-clinic.php — a clinic joins PetCare Hub (PC-07, PC-08, PC-11)
   Creates a new clinic (tenant) with a unique clinic_id AND its admin account.
   ===================================================================== */
require_once __DIR__ . '/includes/init.php';
redirect_if_logged_in();

$errors = [];
$selectedDays = $_POST['working_days'] ?? ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
$openTime  = post('open_time') ?: '09:00';
$closeTime = post('close_time') ?: '17:00';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    // Clinic details
    $clinicName = post('clinic_name');
    $address    = post('address');
    $city       = post('city');
    $contact    = post('contact_no');
    $clinicMail = post('clinic_email');
    $services   = array_values(array_filter(array_map('trim', explode(',', post('services')))));
    $days       = array_values(array_intersect(DAY_CODES, (array) $selectedDays)); // only real day codes
    // Admin account
    $name     = post('name');
    $email    = post('email');
    $phone    = post('phone');
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm_password'] ?? '');

    if ($clinicName === '' || mb_strlen($clinicName) > 100) $errors[] = 'Please enter the clinic name (max 100 characters).';
    if ($address === '' || mb_strlen($address) > 150)       $errors[] = 'Please enter the clinic address (max 150 characters).';
    if ($city === '' || mb_strlen($city) > 50)              $errors[] = 'Please enter the city (max 50 characters).';
    if (!valid_phone($contact))                             $errors[] = 'Please enter a valid clinic contact number.';
    if ($clinicMail !== '' && !filter_var($clinicMail, FILTER_VALIDATE_EMAIL)) $errors[] = 'The clinic e-mail is not valid.';
    if (!$days)                                             $errors[] = 'Choose at least one working day.';
    if (!in_array($openTime, all_half_hours(), true) || !in_array($closeTime, all_half_hours(), true) || !generate_slots($openTime, $closeTime)) {
        $errors[] = 'Closing time must be at least 30 minutes after opening time.';
    }
    if ($name === '')                                       $errors[] = 'Please enter the administrator name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))         $errors[] = 'Please enter a valid administrator e-mail.';
    elseif (find_user_by_email($email))                     $errors[] = 'This e-mail is already registered. Please use another e-mail.';
    if (!valid_phone($phone))                               $errors[] = 'Please enter a valid administrator phone number.';
    if (strlen($password) < 8)                              $errors[] = 'Password must be at least 8 characters.';
    elseif ($password !== $confirm)                         $errors[] = 'The two passwords do not match.';

    // Optional logo (checked last so it is only saved when the rest is valid)
    $logo = '';
    if (!$errors) {
        $logo = upload_image('logo', 'clinics', $uploadError);
        if ($uploadError) $errors[] = $uploadError;
    }

    if (!$errors) {
        $clinic = [
            'name' => $clinicName, 'address' => $address, 'city' => $city, 'contact_no' => $contact,
            'email' => $clinicMail, 'description' => post('description'),
            'working_days' => $days, 'open_time' => $openTime, 'close_time' => $closeTime,
            'services' => $services, 'logo' => (string) $logo, 'cover' => 'assets/images/about-clinic.jpg',
            'status' => 'Active', 'blocked_slots' => [], 'created_at' => now_string(),
        ];
        $clinic['opening_hours'] = clinic_hours_text($clinic);
        $clinicId = db_insert('clinics', 'clinic_id', $clinic); // PC-08: unique clinic_id

        $adminId = db_insert('users', 'user_id', [
            'clinic_id' => $clinicId, 'name' => $name, 'email' => strtolower($email), 'phone' => $phone,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'role' => 'clinic_admin',
            'specialization' => '', 'license_no' => '', 'photo' => '', 'bio' => '', 'working_days' => [],
            'address' => '', 'status' => 'active', 'created_at' => now_string(), 'reset_token' => '', 'reset_expires' => '',
        ]);
        notify($adminId, 'Welcome to PetCare Hub', "Your clinic \"$clinicName\" is live (Clinic ID #$clinicId). Add veterinarians to start receiving bookings.", 'admin/manage-vets.php');
        login_user(get_user($adminId));
        flash('success', "Clinic registered successfully! Your clinic ID is #$clinicId. Next step: add your veterinarians.");
        redirect('admin/dashboard.php');
    }
}

$pageTitle = 'Register your clinic';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb"><a href="<?= url('index.php') ?>">Home</a> <span>/</span> <span>Register a clinic</span></nav>
        <h1>Register your veterinary clinic</h1>
        <p>Create your clinic space on PetCare Hub. You will become the clinic administrator and can then add vets, hours and slots.</p>
    </div>
</section>

<section class="section-sm">
    <div class="container">
        <div class="card auth-card auth-card-wide" style="margin:-40px auto 0; position:relative">
            <?php show_errors($errors); ?>

            <form method="post" action="<?= url('register-clinic.php') ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="MAX_FILE_SIZE" value="<?= MAX_UPLOAD_BYTES ?>">

                <h2 class="form-section-title"><?= icon('building') ?> Clinic details</h2>
                <div class="form-grid">
                    <div class="form-group full">
                        <label for="clinic_name">Clinic name <span class="req">*</span></label>
                        <input type="text" id="clinic_name" name="clinic_name" value="<?= old('clinic_name') ?>" maxlength="100" required>
                    </div>
                    <div class="form-group full">
                        <label for="address">Address <span class="req">*</span></label>
                        <input type="text" id="address" name="address" value="<?= old('address') ?>" maxlength="150" required>
                    </div>
                    <div class="form-group">
                        <label for="city">City <span class="req">*</span></label>
                        <input type="text" id="city" name="city" value="<?= old('city') ?>" maxlength="50" placeholder="e.g. Faisalabad" required>
                    </div>
                    <div class="form-group">
                        <label for="contact_no">Contact number <span class="req">*</span></label>
                        <input type="tel" id="contact_no" name="contact_no" value="<?= old('contact_no') ?>" placeholder="041-1234567" required>
                    </div>
                    <div class="form-group">
                        <label for="clinic_email">Clinic e-mail</label>
                        <input type="email" id="clinic_email" name="clinic_email" value="<?= old('clinic_email') ?>">
                    </div>
                    <div class="form-group">
                        <label for="logo">Clinic logo (JPG/PNG, max 2 MB)</label>
                        <input type="file" id="logo" name="logo" accept="image/jpeg,image/png">
                    </div>
                    <div class="form-group full">
                        <label for="services">Services <span class="hint">(separate with commas)</span></label>
                        <input type="text" id="services" name="services" value="<?= old('services', 'General Check-ups, Vaccinations') ?>" placeholder="Vaccinations, Surgery, Dental Care">
                    </div>
                    <div class="form-group full">
                        <label for="description">Short description</label>
                        <textarea id="description" name="description" maxlength="600" placeholder="Tell pet owners what makes your clinic special"><?= old('description') ?></textarea>
                    </div>
                </div>

                <h2 class="form-section-title"><?= icon('clock') ?> Opening hours</h2>
                <div class="form-group">
                    <span class="label">Working days <span class="req">*</span></span>
                    <div class="check-group">
                        <?php foreach (DAY_CODES as $day): ?>
                            <label class="check-pill"><input type="checkbox" name="working_days[]" value="<?= $day ?>" <?= in_array($day, (array) $selectedDays, true) ? 'checked' : '' ?>><span><?= $day ?></span></label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="open_time">Opening time</label>
                        <select id="open_time" name="open_time">
                            <?php foreach (all_half_hours() as $t): ?><option value="<?= $t ?>" <?= $t === $openTime ? 'selected' : '' ?>><?= format_time($t) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="close_time">Closing time</label>
                        <select id="close_time" name="close_time">
                            <?php foreach (all_half_hours() as $t): ?><option value="<?= $t ?>" <?= $t === $closeTime ? 'selected' : '' ?>><?= format_time($t) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <p class="hint mt-1"><?= icon('info') ?> Appointment slots are <?= SLOT_MINUTES ?> minutes long. You can change hours later.</p>

                <h2 class="form-section-title"><?= icon('user') ?> Administrator account</h2>
                <div class="form-grid">
                    <div class="form-group full">
                        <label for="name">Your full name <span class="req">*</span></label>
                        <input type="text" id="name" name="name" value="<?= old('name') ?>" maxlength="80" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Login e-mail <span class="req">*</span></label>
                        <input type="email" id="email" name="email" value="<?= old('email') ?>" autocomplete="email" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone <span class="req">*</span></label>
                        <input type="tel" id="phone" name="phone" value="<?= old('phone') ?>" required>
                    </div>
                    <div><?= password_input('password', 'Password', 'new-password', true, 'At least 8 characters.', 8) ?></div>
                    <div><?= password_input('confirm_password', 'Confirm password', 'new-password', true, '', 8) ?></div>
                </div>

                <div class="form-actions">
                    <button class="btn btn-primary btn-lg" type="submit"><?= icon('check') ?> Register clinic</button>
                    <a class="btn btn-ghost" href="<?= url('login.php') ?>">Already registered? Log in</a>
                </div>
            </form>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
