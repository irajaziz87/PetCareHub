<?php
/* =====================================================================
   header.php — top of every page
   A page can set these variables BEFORE including this file:
     $pageTitle  – text in the browser tab
     $layout     – 'public' (website with top navbar) or 'dashboard' (sidebar layout)
     $activePage – which menu link to highlight, e.g. 'owner/my-pets.php'
   ===================================================================== */
$layout     = $layout ?? 'public';
$pageTitle  = $pageTitle ?? APP_NAME;
$scriptPath = ltrim(str_replace('\\', '/', substr((string) realpath($_SERVER['SCRIPT_FILENAME']), strlen((string) realpath(ROOT_PATH)))), '/');
$activePage = $activePage ?? $scriptPath;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= APP_NAME ?></title>
    <meta name="description" content="PetCare Hub – find veterinary clinics, book vet appointments online and keep your pet's medical history in one place.">
    <link rel="icon" type="image/svg+xml" href="<?= url('assets/images/favicon.svg') ?>">
    <!-- Google Font (falls back to system fonts when offline) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
    <?php if ($layout === 'dashboard'): ?>
        <link rel="stylesheet" href="<?= url('assets/css/dashboard.css') ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= url('assets/css/responsive.css') ?>">
</head>
<body class="layout-<?= e($layout) ?>">
<a class="skip-link" href="#main">Skip to main content</a>

<?php if ($layout === 'dashboard'): ?>
    <?php $me = current_user(); ?>
    <div class="dash">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <div class="dash-body">
            <header class="topbar">
                <button type="button" class="icon-btn sidebar-toggle" aria-label="Open menu" data-toggle-sidebar><?= icon('menu') ?></button>
                <div class="topbar-title">
                    <span class="topbar-portal"><?= e(ROLE_LABELS[current_role()] ?? '') ?> portal</span>
                    <span class="topbar-date"><?= date('l, d F Y') ?></span>
                </div>
                <div class="topbar-actions">
                    <?php $unread = unread_count(current_user_id()); ?>
                    <a class="icon-btn bell" href="<?= url('notifications.php') ?>" aria-label="Notifications (<?= $unread ?> unread)">
                        <?= icon('bell') ?>
                        <?php if ($unread > 0): ?><span class="bell-count"><?= $unread > 9 ? '9+' : $unread ?></span><?php endif; ?>
                    </a>
                    <div class="user-chip">
                        <?php if (!empty($me['photo'])): ?>
                            <img class="avatar avatar-sm" src="<?= e(image_url($me['photo'])) ?>" alt="">
                        <?php else: ?>
                            <span class="avatar avatar-sm avatar-initials"><?= e(initials($me['name'] ?? '')) ?></span>
                        <?php endif; ?>
                        <span class="user-chip-name"><?= e($me['name'] ?? '') ?></span>
                    </div>
                </div>
            </header>
            <main id="main" class="dash-main">
                <?php show_flash(); ?>
<?php else: ?>
    <?php require __DIR__ . '/navbar.php'; ?>
    <main id="main" class="public-main">
        <?php if (!empty($_SESSION['flash'])): ?>
            <div class="container flash-wrap"><?php show_flash(); ?></div>
        <?php endif; ?>
<?php endif; ?>
