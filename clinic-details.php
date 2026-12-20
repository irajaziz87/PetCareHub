<?php
/* =====================================================================
   clinic-details.php — one clinic's public page (PC-16)
   Shows address, opening hours, services, vets and a Book button.
   ===================================================================== */
require_once __DIR__ . '/includes/init.php';

$clinic = get_clinic((int) get_param('id'));
if (!$clinic || $clinic['status'] !== 'Active') {
    not_found('This clinic does not exist or is no longer active.');
}
$vets = clinic_vets((int) $clinic['clinic_id']);
$bookUrl = url('owner/book-appointment.php?clinic_id=' . (int) $clinic['clinic_id']);
$today = date('D');

$pageTitle = $clinic['name'];
$activePage = 'clinics.php';
require __DIR__ . '/includes/header.php';
?>

<div class="clinic-cover">
    <img src="<?= e(image_url($clinic['cover'] ?? '', 'assets/images/clinic-reception.jpg')) ?>" alt="Inside <?= e($clinic['name']) ?>">
</div>

<section class="clinic-header">
    <div class="container">
        <div class="card clinic-header-card">
            <?= clinic_logo($clinic) ?>
            <div class="clinic-header-info">
                <nav class="breadcrumb text-muted" aria-label="Breadcrumb">
                    <a href="<?= url('clinics.php') ?>" style="color:var(--primary)">Clinics</a> <span>/</span> <span><?= e($clinic['city']) ?></span>
                </nav>
                <h1><?= e($clinic['name']) ?></h1>
                <div class="flex flex-wrap">
                    <span class="meta mb-0"><?= icon('map-pin') ?> <?= e($clinic['address']) ?>, <?= e($clinic['city']) ?></span>
                    <span class="meta mb-0"><?= icon('phone') ?> <?= e($clinic['contact_no']) ?></span>
                </div>
            </div>
            <?php if (current_role() === 'owner' || !is_logged_in()): ?>
                <a class="btn btn-primary btn-lg" href="<?= e($bookUrl) ?>"><?= icon('calendar-plus') ?> Book appointment</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section-sm">
    <div class="container detail-layout">
        <div class="stack">
            <div class="card">
                <h2 class="card-title">About the clinic</h2>
                <p class="text-muted mb-0"><?= nl2br(e($clinic['description'] ?: 'This clinic has not added a description yet.')) ?></p>
            </div>

            <div class="card">
                <h2 class="card-title">Services</h2>
                <?php if (!empty($clinic['services'])): ?>
                    <div class="service-list">
                        <?php foreach ($clinic['services'] as $service): ?>
                            <div class="service-item"><?= icon(service_icon($service)) ?> <?= e($service) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted">No services listed yet.</p>
                <?php endif; ?>
            </div>

            <div>
                <h2>Our veterinarians</h2>
                <?php if ($vets): ?>
                    <div class="grid grid-3">
                        <?php foreach ($vets as $vet): ?>
                            <?= vet_card($vet, null) ?>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="card empty-state">
                        <div class="empty-icon"><?= icon('stethoscope') ?></div>
                        <h3>No veterinarians listed yet</h3>
                        <p>This clinic is still setting up its team. Please check back soon.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <aside class="stack sticky-card">
            <div class="card">
                <h2 class="card-title">Opening hours</h2>
                <table class="hours-table">
                    <?php foreach (DAY_CODES as $day): ?>
                        <?php $open = in_array($day, $clinic['working_days'] ?? [], true); ?>
                        <tr class="<?= $day === $today ? 'today' : '' ?>">
                            <td><?= e(date('l', strtotime("next $day"))) ?><?= $day === $today ? ' (today)' : '' ?></td>
                            <td class="<?= $open ? '' : 'closed' ?>"><?= $open ? e(format_time($clinic['open_time']) . ' – ' . format_time($clinic['close_time'])) : 'Closed' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
                <p class="hint mt-2"><?= icon('clock') ?> Each appointment slot is <?= SLOT_MINUTES ?> minutes.</p>
            </div>
            <div class="card">
                <h2 class="card-title">Contact</h2>
                <dl class="info-list">
                    <div><dt>Phone</dt><dd><?= e($clinic['contact_no']) ?></dd></div>
                    <?php if (!empty($clinic['email'])): ?><div><dt>E-mail</dt><dd><?= e($clinic['email']) ?></dd></div><?php endif; ?>
                    <div><dt>City</dt><dd><?= e($clinic['city']) ?></dd></div>
                    <div><dt>Veterinarians</dt><dd><?= count($vets) ?></dd></div>
                </dl>
                <?php if (current_role() === 'owner' || !is_logged_in()): ?>
                    <a class="btn btn-primary btn-block mt-2" href="<?= e($bookUrl) ?>"><?= icon('calendar-plus') ?> Book appointment</a>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
