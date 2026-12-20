<?php
/* =====================================================================
   veterinarians.php — browse vets, filter by specialization (PC-17)
   ===================================================================== */
require_once __DIR__ . '/includes/init.php';

$q              = get_param('q');
$specialization = get_param('specialization');
$city           = get_param('city');

$clinics = index_by(active_clinics(), 'clinic_id');
$cities = array_unique(array_column($clinics, 'city'));
sort($cities);

$vets = [];
$specializations = [];
foreach (db_where('users', ['role' => 'vet', 'status' => 'active']) as $vet) {
    $clinic = $clinics[$vet['clinic_id']] ?? null;
    if (!$clinic) continue; // vet of an inactive clinic
    $specializations[$vet['specialization']] = true;

    if ($q !== '' && stripos($vet['name'] . ' ' . $clinic['name'], $q) === false) continue;
    if ($specialization !== '' && $vet['specialization'] !== $specialization) continue;
    if ($city !== '' && strcasecmp($clinic['city'], $city) !== 0) continue;
    $vets[] = $vet;
}
$specializations = array_keys($specializations);
sort($specializations);

$pageTitle = 'Veterinarians';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb"><a href="<?= url('index.php') ?>">Home</a> <span>/</span> <span>Veterinarians</span></nav>
        <h1>Our veterinarians</h1>
        <p>Qualified, licensed vets from every partner clinic. Filter by specialization to find the right expert.</p>
    </div>
</section>

<section class="section-sm">
    <div class="container">
        <form class="filter-bar" method="get" action="<?= url('veterinarians.php') ?>" role="search">
            <div class="form-group">
                <label for="q">Vet or clinic name</label>
                <div class="input-icon"><?= icon('search') ?><input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="e.g. Dr. Fatima"></div>
            </div>
            <div class="form-group">
                <label for="specialization">Specialization</label>
                <select id="specialization" name="specialization">
                    <option value="">All specializations</option>
                    <?php foreach ($specializations as $s): ?>
                        <option value="<?= e($s) ?>" <?= $s === $specialization ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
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
            <button class="btn btn-primary" type="submit"><?= icon('filter') ?> Filter</button>
        </form>

        <p class="result-count">
            Showing <strong><?= count($vets) ?></strong> veterinarian<?= count($vets) === 1 ? '' : 's' ?>
            <?php if ($q || $specialization || $city): ?> · <a href="<?= url('veterinarians.php') ?>">Clear filters</a><?php endif; ?>
        </p>

        <?php if ($vets): ?>
            <div class="grid grid-4">
                <?php foreach ($vets as $vet): ?>
                    <?= vet_card($vet, $clinics[$vet['clinic_id']]) ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card empty-state">
                <div class="empty-icon"><?= icon('stethoscope') ?></div>
                <h3>No veterinarians found</h3>
                <p>Try another specialization or clear the filters.</p>
                <a class="btn btn-primary" href="<?= url('veterinarians.php') ?>">Show all veterinarians</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
