<?php
/* =====================================================================
   index.php — Homepage (SRS 7.1: search bar, featured clinics, sign up / log in)
   ===================================================================== */
require_once __DIR__ . '/includes/init.php';

$clinics = active_clinics();
$allVets = [];
foreach ($clinics as $c) {
    foreach (clinic_vets((int) $c['clinic_id']) as $v) {
        $allVets[] = $v;
    }
}
$clinicsById = index_by($clinics, 'clinic_id');

// Numbers for the hero section
$cities = array_unique(array_column($clinics, 'city'));
sort($cities);
$completedVisits = count(db_where('appointments', ['status' => 'Completed']));

$pageTitle = 'Veterinary care made simple';
require __DIR__ . '/includes/header.php';
?>

<!-- ============ HERO ============ -->
<section class="hero">
    <div class="container hero-grid">
        <div>
            <span class="eyebrow"><?= icon('shield') ?> Trusted by clinics across Pakistan</span>
            <h1>Book the right vet for your pet in <span class="highlight">2 minutes</span></h1>
            <p class="hero-lead">Find a nearby veterinary clinic, see free time slots, book online and keep your pet's complete medical history in one secure place.</p>

            <form class="search-box" action="<?= url('clinics.php') ?>" method="get" role="search">
                <div class="input-icon">
                    <?= icon('search') ?>
                    <label for="heroSearch" class="visually-hidden">Clinic name</label>
                    <input type="search" id="heroSearch" name="q" placeholder="Clinic name or service">
                </div>
                <span class="divider"></span>
                <div class="input-icon">
                    <?= icon('map-pin') ?>
                    <label for="heroCity" class="visually-hidden">City</label>
                    <select id="heroCity" name="city">
                        <option value="">All cities</option>
                        <?php foreach ($cities as $city): ?>
                            <option value="<?= e($city) ?>"><?= e($city) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="btn btn-primary" type="submit"><?= icon('search') ?> Search</button>
            </form>

            <div class="hero-trust">
                <div><strong><?= count($clinics) ?>+</strong><span>Partner clinics</span></div>
                <div><strong><?= count($allVets) ?>+</strong><span>Qualified vets</span></div>
                <div><strong><?= count($cities) ?></strong><span>Cities</span></div>
                <div><strong><?= $completedVisits ?>+</strong><span>Visits recorded</span></div>
            </div>
        </div>

        <div class="hero-visual">
            <img class="hero-img-main" src="<?= url('assets/images/hero-golden-care.jpg') ?>" alt="A happy golden retriever being gently cared for by its owner">
            <img class="hero-img-small" src="<?= url('assets/images/hero-vet-cat.jpg') ?>" alt="A veterinarian examining a tabby cat">
            <div class="float-card float-card-top">
                <span class="float-icon"><?= icon('calendar') ?></span>
                <div><strong>Slot confirmed</strong>Today, 4:00 PM</div>
            </div>
            <div class="float-card float-card-mid">
                <span class="float-icon float-icon-accent"><?= icon('file') ?></span>
                <div><strong>Medical history</strong>Always with you</div>
            </div>
        </div>
    </div>
</section>

<!-- ============ PET CATEGORIES ============ -->
<section class="section section-white">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow"><?= icon('paw') ?> Every kind of companion</span>
            <h2>Care for every pet in your family</h2>
            <p>Our partner clinics treat dogs, cats, birds, rabbits and small pets, from the first vaccination to senior care.</p>
        </div>
        <div class="grid grid-4 grid-cats">
            <?php
            $categories = [
                ['Dogs', 'Puppies to seniors', 'cat-dogs.jpg', 'A corgi and a terrier running together on a path'],
                ['Cats', 'Gentle feline care', 'cat-cats.jpg', 'A black and white cat looking over a wooden fence'],
                ['Puppies & Kittens', 'First vaccinations', 'cat-puppies.jpg', 'A golden retriever puppy with a red collar'],
                ['Birds & Small Pets', 'Exotic specialists', 'cat-small-pets.jpg', 'A small hamster standing on a table'],
            ];
            foreach ($categories as [$title, $sub, $img, $alt]): ?>
                <a class="category-card" href="<?= url('veterinarians.php') ?>">
                    <img src="<?= url('assets/images/' . $img) ?>" alt="<?= e($alt) ?>" loading="lazy">
                    <span class="category-label"><strong><?= e($title) ?></strong><span><?= e($sub) ?></span></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ============ HOW IT WORKS ============ -->
<section class="section">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow"><?= icon('clock') ?> Simple as 1-2-3</span>
            <h2>How booking works</h2>
            <p>No more phone calls or paper files. Everything your pet needs is a few clicks away.</p>
        </div>
        <div class="grid grid-3 steps">
            <div class="card step-card feature-card">
                <div class="feature-icon"><?= icon('search') ?></div>
                <h3>Find a clinic</h3>
                <p>Search by clinic name or city, compare services and opening hours, and meet the veterinarians.</p>
            </div>
            <div class="card step-card feature-card">
                <div class="feature-icon"><?= icon('calendar-plus') ?></div>
                <h3>Pick a free slot</h3>
                <p>Choose your pet, a vet and a date. Only truly free 30-minute slots are shown, so there are no clashes.</p>
            </div>
            <div class="card step-card feature-card">
                <div class="feature-icon"><?= icon('file') ?></div>
                <h3>Keep the history</h3>
                <p>After the visit the vet adds the diagnosis and prescription to your pet's permanent medical history.</p>
            </div>
        </div>
    </div>
</section>

<!-- ============ FEATURED CLINICS ============ -->
<section class="section section-white">
    <div class="container">
        <div class="section-head-row">
            <div>
                <span class="eyebrow"><?= icon('building') ?> Featured clinics</span>
                <h2 class="mb-0">Top veterinary clinics near you</h2>
            </div>
            <a class="btn btn-outline" href="<?= url('clinics.php') ?>">View all clinics <?= icon('arrow-right') ?></a>
        </div>
        <?php if ($clinics): ?>
            <div class="grid grid-3">
                <?php foreach (array_slice($clinics, 0, 3) as $clinic): ?>
                    <?= clinic_card($clinic, count(clinic_vets((int) $clinic['clinic_id']))) ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card empty-state">
                <div class="empty-icon"><?= icon('building') ?></div>
                <h3>No clinics yet</h3>
                <p>Be the first clinic to join PetCare Hub.</p>
                <a class="btn btn-primary" href="<?= url('register-clinic.php') ?>">Register a clinic</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ============ SERVICES / FEATURES ============ -->
<section class="section">
    <div class="container split">
        <div>
            <img class="split-img" src="<?= url('assets/images/about-cat-dog.jpg') ?>" alt="A tabby cat and a puppy cuddling on the grass" loading="lazy">
        </div>
        <div>
            <span class="eyebrow"><?= icon('heart') ?> Why pet owners love us</span>
            <h2>One account for all your pets and all your clinics</h2>
            <p class="text-muted">Your PetCare Hub account is not tied to one clinic. Visit any partner clinic and your pet's history goes with you.</p>
            <ul class="check-list">
                <li><?= icon('check-circle') ?> <span><strong>Live slot availability</strong> – see exactly when your vet is free.</span></li>
                <li><?= icon('check-circle') ?> <span><strong>Reschedule or cancel online</strong> – up to 2 hours before the visit.</span></li>
                <li><?= icon('check-circle') ?> <span><strong>Permanent medical history</strong> – diagnoses, treatments and prescriptions, newest first.</span></li>
                <li><?= icon('check-circle') ?> <span><strong>Instant notifications</strong> – for bookings, changes and reminders.</span></li>
            </ul>
            <a class="btn btn-primary" href="<?= url('register.php') ?>">Create a free account <?= icon('arrow-right') ?></a>
        </div>
    </div>
</section>

<!-- ============ FEATURED VETS ============ -->
<section class="section section-white">
    <div class="container">
        <div class="section-head-row">
            <div>
                <span class="eyebrow"><?= icon('stethoscope') ?> Meet the experts</span>
                <h2 class="mb-0">Experienced veterinarians</h2>
            </div>
            <a class="btn btn-outline" href="<?= url('veterinarians.php') ?>">All veterinarians <?= icon('arrow-right') ?></a>
        </div>
        <div class="grid grid-4">
            <?php foreach (array_slice($allVets, 0, 4) as $vet): ?>
                <?= vet_card($vet, $clinicsById[$vet['clinic_id']] ?? null) ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ============ CTA FOR CLINICS ============ -->
<section class="section">
    <div class="container">
        <div class="cta-banner">
            <span class="eyebrow"><?= icon('building') ?> For veterinary clinics</span>
            <h2>Bring your clinic online in minutes</h2>
            <p>Manage veterinarians, opening hours, time slots and reports from one dashboard. Your clinic's data stays private to your team.</p>
            <div class="flex flex-wrap mt-3">
                <a class="btn btn-accent btn-lg" href="<?= url('register-clinic.php') ?>">Register your clinic</a>
                <a class="btn btn-light btn-lg" href="<?= url('about.php') ?>">Learn more</a>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
