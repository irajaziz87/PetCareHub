<?php
/* =====================================================================
   sidebar.php — left menu of the dashboards (different for each role)
   ===================================================================== */
$menus = [
    'owner' => [
        ['owner/dashboard.php',        'Dashboard',        'grid'],
        ['owner/my-pets.php',          'My Pets',          'paw'],
        ['owner/book-appointment.php', 'Book Appointment', 'calendar-plus'],
        ['owner/appointments.php',     'My Appointments',  'calendar'],
        ['clinics.php',                'Find a Clinic',    'search'],
        ['notifications.php',          'Notifications',    'bell'],
        ['owner/profile.php',          'My Profile',       'user'],
    ],
    'vet' => [
        ['vet/dashboard.php',          'Dashboard',        'grid'],
        ['vet/schedule.php',           'My Schedule',      'calendar'],
        ['notifications.php',          'Notifications',    'bell'],
        ['vet/profile.php',            'My Profile',       'user'],
    ],
    'clinic_admin' => [
        ['admin/dashboard.php',        'Dashboard',        'grid'],
        ['admin/clinic-profile.php',   'Clinic Profile',   'building'],
        ['admin/manage-vets.php',      'Veterinarians',    'stethoscope'],
        ['admin/manage-slots.php',     'Hours & Slots',    'clock'],
        ['admin/appointments.php',     'Appointments',     'calendar'],
        ['admin/reports.php',          'Reports',          'chart'],
        ['notifications.php',          'Notifications',    'bell'],
        ['admin/profile.php',          'My Profile',       'user'],
    ],
];
$menu = $menus[current_role()] ?? [];

// Name of the clinic shown under the logo for vets and admins
$sidebarClinic = current_clinic_id() ? get_clinic(current_clinic_id()) : null;
?>
<aside class="sidebar" id="sidebar" aria-label="Dashboard menu">
    <div class="sidebar-head">
        <a class="brand brand-light" href="<?= url('index.php') ?>">
            <span class="brand-mark"><?= icon('paw') ?></span>
            <span class="brand-text">PetCare<span>Hub</span></span>
        </a>
        <button type="button" class="icon-btn sidebar-close" aria-label="Close menu" data-toggle-sidebar><?= icon('x') ?></button>
    </div>

    <?php if ($sidebarClinic): ?>
        <div class="sidebar-clinic">
            <span class="sidebar-clinic-label">Clinic</span>
            <strong><?= e($sidebarClinic['name']) ?></strong>
        </div>
    <?php endif; ?>

    <nav class="sidebar-nav">
        <?php foreach ($menu as [$path, $label, $iconName]): ?>
            <?php $isActive = $activePage === $path; ?>
            <a href="<?= url($path) ?>" class="<?= $isActive ? 'active' : '' ?>" <?= $isActive ? 'aria-current="page"' : '' ?>>
                <?= icon($iconName) ?><span><?= e($label) ?></span>
                <?php if ($path === 'notifications.php' && ($n = unread_count(current_user_id())) > 0): ?>
                    <span class="sidebar-count"><?= $n ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-foot">
        <a href="<?= url('index.php') ?>"><?= icon('home') ?><span>Back to website</span></a>
        <a href="<?= url('logout.php') ?>" class="sidebar-logout"><?= icon('logout') ?><span>Log out</span></a>
    </div>
</aside>
<div class="sidebar-backdrop" data-toggle-sidebar></div>
