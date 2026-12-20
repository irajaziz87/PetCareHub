<?php
/* =====================================================================
   about.php — About PetCare Hub (problem, solution, roles, multi-tenancy)
   ===================================================================== */
require_once __DIR__ . '/includes/init.php';
$pageTitle = 'About';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb"><a href="<?= url('index.php') ?>">Home</a> <span>/</span> <span>About</span></nav>
        <h1>About PetCare Hub</h1>
        <p>One website shared by many veterinary clinics, built so that pet owners and vets spend less time on phone calls and paper files, and more time on care.</p>
    </div>
</section>

<section class="section">
    <div class="container split">
        <div>
            <span class="eyebrow"><?= icon('alert') ?> The problem</span>
            <h2>Phone bookings, clashes and lost paper files</h2>
            <p class="text-muted">Most small veterinary clinics still book appointments by phone and keep treatment history on paper. Pet owners cannot see free time slots, appointments clash, and a pet's medical history is lost when the owner changes clinic or loses the file.</p>
            <span class="eyebrow mt-2"><?= icon('check-circle') ?> Our solution</span>
            <h2>A shared, secure platform</h2>
            <p class="text-muted">Each clinic (a <strong>tenant</strong>) manages its own veterinarians, time slots, appointments and medical records. Pet owners use a single account to keep pet profiles, find a clinic, book a slot online and view their pet's complete medical history.</p>
        </div>
        <div>
            <img class="split-img" src="<?= url('assets/images/about-clinic.jpg') ?>" alt="A bright, modern clinic treatment room" loading="lazy">
        </div>
    </div>
</section>

<section class="section section-white">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow"><?= icon('users') ?> Built for everyone</span>
            <h2>What each user can do</h2>
        </div>
        <div class="grid grid-4">
            <div class="card feature-card">
                <div class="feature-icon"><?= icon('search') ?></div>
                <h3>Visitors</h3>
                <p>Browse and search clinics by name or city, view clinic pages and veterinarians, then sign up in seconds.</p>
            </div>
            <div class="card feature-card">
                <div class="feature-icon"><?= icon('paw') ?></div>
                <h3>Pet owners</h3>
                <p>Add pets with photos, book, reschedule or cancel visits, and see every pet's medical history, newest first.</p>
            </div>
            <div class="card feature-card">
                <div class="feature-icon"><?= icon('stethoscope') ?></div>
                <h3>Veterinarians</h3>
                <p>See today's and the next seven days' schedule, mark visits Completed or No-Show and write medical records.</p>
            </div>
            <div class="card feature-card">
                <div class="feature-icon"><?= icon('building') ?></div>
                <h3>Clinic admins</h3>
                <p>Register the clinic, manage vets, opening hours and slots, follow appointments and print clinic reports.</p>
            </div>
        </div>
    </div>
</section>

<section class="section" id="how-it-works">
    <div class="container split">
        <div>
            <img class="split-img" src="<?= url('assets/images/clinic-exam-room.jpg') ?>" alt="A clean examination room in a partner clinic" loading="lazy">
        </div>
        <div>
            <span class="eyebrow"><?= icon('shield') ?> Multi-tenant by design</span>
            <h2>Every clinic's data stays private</h2>
            <p class="text-muted">Every clinic gets a unique <strong>clinic ID</strong>. Veterinarians, clinic admins and appointments carry this ID, and every page checks it on the server. One clinic can never open another clinic's appointments or reports.</p>
            <ul class="check-list">
                <li><?= icon('check-circle') ?> <span>Passwords are stored only as secure hashes.</span></li>
                <li><?= icon('check-circle') ?> <span>A vet can have only one appointment per 30-minute slot.</span></li>
                <li><?= icon('check-circle') ?> <span>Medical records are never deleted; corrections are added as notes.</span></li>
                <li><?= icon('check-circle') ?> <span>Automatic logout after 30 minutes without activity.</span></li>
            </ul>
            <div class="flex flex-wrap">
                <a class="btn btn-primary" href="<?= url('register.php') ?>">I'm a pet owner</a>
                <a class="btn btn-outline" href="<?= url('register-clinic.php') ?>">I run a clinic</a>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
