<?php
/* =====================================================================
   clinics.php — browse and search clinics (M4: PC-15, PC-17)
   Filters: name/keyword, city, veterinarian specialization
   ===================================================================== */
require_once __DIR__ . '/includes/init.php';

$q              = get_param('q');
$city           = get_param('city');
$specialization = get_param('specialization');

$allClinics = active_clinics();
$cities = array_unique(array_column($allClinics, 'city'));
sort($cities);

// Every specialization offered by an active vet (for the dropdown)
$specializations = [];
foreach (db_where('users', ['role' => 'vet', 'status' => 'active']) as $v) {
    if ($v['specialization'] !== '') $specializations[$v['specialization']] = true;
}
$specializations = array_keys($specializations);
sort($specializations);

// Apply the filters
$results = [];
foreach ($allClinics as $clinic) {
    $vets = clinic_vets((int) $clinic['clinic_id']);

    if ($q !== '') {
        // search in the name, address and services
        $haystack = strtolower($clinic['name'] . ' ' . $clinic['address'] . ' ' . $clinic['city'] . ' ' . implode(' ', $clinic['services'] ?? []));
        if (strpos($haystack, strtolower($q)) === false) continue;
    }
    if ($city !== '' && strcasecmp($clinic['city'], $city) !== 0) continue;
    if ($specialization !== '') {
        $found = false;
        foreach ($vets as $v) {
            if ($v['specialization'] === $specialization) { $found = true; break; }
        }
        if (!$found) continue;
    }
    $results[] = ['clinic' => $clinic, 'vetCount' => count($vets)];
}

$pageTitle = 'Find a clinic';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb"><a href="<?= url('index.php') ?>">Home</a> <span>/</span> <span>Clinics</span></nav>
        <h1>Find a veterinary clinic</h1>
        <p>Search by clinic name or city and filter by the specialist you need.</p>
    </div>
</section>

<section class="section-sm">
    <div class="container">
        <form class="filter-bar" method="get" action="<?= url('clinics.php') ?>" role="search">
            <div class="form-group">
                <label for="q">Clinic name or service</label>
                <div class="input-icon"><?= icon('search') ?><input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="e.g. Green Valley, Dental Care"></div>
            </div>
            <div class="form-group">
                <label for="city">City</label>
                <select id="city" name="city">
                    <option value="">All cities</option>
                    <?php foreach ($cities as $c): ?>
                        <option value="<?= e($c) ?>" <?= $c === $city ? 'selected' : '' ?>><?= e($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="specialization">Vet specialization</label>
                <select id="specialization" name="specialization">
                    <option value="">Any specialization</option>
                    <?php foreach ($specializations as $s): ?>
                        <option value="<?= e($s) ?>" <?= $s === $specialization ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-primary" type="submit"><?= icon('filter') ?> Search</button>
        </form>

        <p class="result-count">
            Showing <strong><?= count($results) ?></strong> clinic<?= count($results) === 1 ? '' : 's' ?>
            <?php if ($q || $city || $specialization): ?>
                · <a href="<?= url('clinics.php') ?>">Clear filters</a>
            <?php endif; ?>
        </p>

        <?php if ($results): ?>
            <div class="grid grid-3">
                <?php foreach ($results as $r): ?>
                    <?= clinic_card($r['clinic'], $r['vetCount']) ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card empty-state">
                <div class="empty-icon"><?= icon('search') ?></div>
                <h3>No clinics match your search</h3>
                <p>Try a different name, choose another city or clear the filters.</p>
                <a class="btn btn-primary" href="<?= url('clinics.php') ?>">Show all clinics</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
