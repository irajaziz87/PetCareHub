<?php
/* =====================================================================
   navbar.php — top navigation of the public website
   ===================================================================== */
$navLinks = [
    'index.php'         => 'Home',
    'clinics.php'       => 'Find a Clinic',
    'veterinarians.php' => 'Veterinarians',
    'about.php'         => 'About',
];
?>
<header class="navbar">
    <div class="container navbar-inner">
        <a class="brand" href="<?= url('index.php') ?>" aria-label="PetCare Hub home">
            <span class="brand-mark"><?= icon('paw') ?></span>
            <span class="brand-text">PetCare<span>Hub</span></span>
        </a>

        <button type="button" class="icon-btn nav-toggle" aria-label="Open menu" aria-expanded="false" aria-controls="mainNav" data-toggle-nav>
            <?= icon('menu') ?>
        </button>

        <nav class="nav" id="mainNav" aria-label="Main navigation">
            <ul class="nav-links">
                <?php foreach ($navLinks as $path => $label): ?>
                    <?php $isActive = $activePage === $path || ($path === 'clinics.php' && $activePage === 'clinic-details.php'); ?>
                    <li><a href="<?= url($path) ?>" class="<?= $isActive ? 'active' : '' ?>" <?= $isActive ? 'aria-current="page"' : '' ?>><?= e($label) ?></a></li>
                <?php endforeach; ?>
            </ul>
            <div class="nav-actions">
                <?php if (is_logged_in() && current_user()): ?>
                    <a class="btn btn-ghost btn-sm" href="<?= url('logout.php') ?>"><?= icon('logout') ?> Log out</a>
                    <a class="btn btn-primary btn-sm" href="<?= url(dashboard_path(current_role())) ?>"><?= icon('grid') ?> My Dashboard</a>
                <?php else: ?>
                    <a class="btn btn-ghost btn-sm" href="<?= url('login.php') ?>">Log in</a>
                    <a class="btn btn-primary btn-sm" href="<?= url('register.php') ?>">Sign up free</a>
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>
