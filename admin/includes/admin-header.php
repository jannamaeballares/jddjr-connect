
<?php
$adminName = $_SESSION['user_name'] ?? 'Administrator';
$adminFirstName = explode(' ', trim($adminName))[0];
$activePage = $activePage ?? 'dashboard';
$pageTitle = $pageTitle ?? 'Admin Dashboard';

$baseUrl = '/jddjr-connect';

$adminMenu = [
    'dashboard' => ['Dashboard', 'grid', 'dashboard.php'],
    'applications' => ['Applications', 'file', 'applications.php'],
    'appointments' => ['Appointments', 'calendar', 'appointments.php'],
    'clients' => ['Clients', 'users', 'clients.php'],
    'documents' => ['Documents', 'folder', 'documents.php'],
    'billing' => ['Billing', 'card', 'billing.php'],
    'inquiries' => ['Inquiries', 'message', 'inquiries.php'],
    'services' => ['Services', 'briefcase', 'services.php'],
    'testimonials' => ['Testimonials', 'star', 'testimonials.php'],
    'reports' => ['Reports', 'chart', 'reports.php'],
    'profile' => ['My Profile', 'user', 'profile.php']
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?> | JDDJR Connect</title>

    <link rel="stylesheet"
          href="<?= $baseUrl ?>/public/assets/css/client-dashboard.css">

    <link rel="stylesheet"
          href="<?= $baseUrl ?>/public/assets/css/admin-dashboard.css">
</head>

<body>

<svg xmlns="http://www.w3.org/2000/svg" style="display:none">

    <symbol id="icon-grid" viewBox="0 0 24 24">
        <rect x="3" y="3" width="7" height="7" rx="1"/>
        <rect x="14" y="3" width="7" height="7" rx="1"/>
        <rect x="3" y="14" width="7" height="7" rx="1"/>
        <rect x="14" y="14" width="7" height="7" rx="1"/>
    </symbol>

    <symbol id="icon-file" viewBox="0 0 24 24">
        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
        <path d="M14 2v6h6M8 13h8M8 17h8"/>
    </symbol>

    <symbol id="icon-calendar" viewBox="0 0 24 24">
        <rect x="3" y="4" width="18" height="17" rx="2"/>
        <path d="M16 2v4M8 2v4M3 10h18"/>
    </symbol>

    <symbol id="icon-folder" viewBox="0 0 24 24">
        <path d="M3 6a2 2 0 0 1 2-2h5l2 3h7a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
    </symbol>

    <symbol id="icon-card" viewBox="0 0 24 24">
        <rect x="2" y="4" width="20" height="16" rx="2"/>
        <path d="M2 10h20"/>
    </symbol>

    <symbol id="icon-star" viewBox="0 0 24 24">
        <path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9z"/>
    </symbol>

    <symbol id="icon-bell" viewBox="0 0 24 24">
        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
        <path d="M10 21h4"/>
    </symbol>

    <symbol id="icon-user" viewBox="0 0 24 24">
        <circle cx="12" cy="8" r="4"/>
        <path d="M4 21a8 8 0 0 1 16 0"/>
    </symbol>

    <symbol id="icon-users" viewBox="0 0 24 24">
        <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
        <circle cx="10" cy="7" r="4"/>
        <path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
    </symbol>

    <symbol id="icon-message" viewBox="0 0 24 24">
        <path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8z"/>
    </symbol>

    <symbol id="icon-briefcase" viewBox="0 0 24 24">
        <rect x="3" y="7" width="18" height="14" rx="2"/>
        <path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18"/>
    </symbol>

    <symbol id="icon-chart" viewBox="0 0 24 24">
        <path d="M3 3v18h18"/>
        <path d="m7 14 4-4 4 3 6-7"/>
    </symbol>

    <symbol id="icon-moon" viewBox="0 0 24 24">
        <path d="M20 15.5A8.5 8.5 0 0 1 8.5 4 8.5 8.5 0 1 0 20 15.5z"/>
    </symbol>

    <symbol id="icon-logout" viewBox="0 0 24 24">
        <path d="M10 17l5-5-5-5M15 12H3"/>
        <path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>
    </symbol>

</svg>

<div class="dashboard-layout">

    <aside class="sidebar">

        <div class="sidebar-brand">
            <div class="brand-icon">J</div>
            <span>JDDJR <strong>Connect</strong></span>
        </div>

        <div class="admin-sidebar-label">ADMINISTRATION</div>

        <nav class="sidebar-menu">

            <?php foreach ($adminMenu as $key => $item): ?>

                <a href="<?= $item[2] ?>"
                   class="menu-link <?= $activePage === $key ? 'active' : '' ?>">

                    <svg>
                        <use href="#icon-<?= $item[1] ?>"/>
                    </svg>

                    <span><?= e($item[0]) ?></span>

                </a>

            <?php endforeach; ?>

        </nav>

        <div class="sidebar-bottom">
            <a href="<?= $baseUrl ?>/app/auth/logout.php"
               class="menu-link logout-link">

                <svg><use href="#icon-logout"/></svg>
                <span>Sign Out</span>

            </a>
        </div>

    </aside>

    <main class="main-content">

        <header class="topbar">

            <div class="page-heading">
                <?= e($pageTitle) ?>
            </div>

            <div class="topbar-actions">

                <span id="currentDate" class="current-date"></span>

                <button class="icon-button"
                        id="themeToggle"
                        type="button"
                        aria-label="Toggle dark mode">

                    <svg><use href="#icon-moon"/></svg>

                </button>

                <button class="icon-button"
                        type="button"
                        aria-label="Notifications">

                    <svg><use href="#icon-bell"/></svg>

                </button>

                <a href="profile.php" class="profile-menu">

                    <div class="profile-avatar">
                        <?= strtoupper(substr($adminFirstName, 0, 1)) ?>
                    </div>

                    <span><?= e($adminName) ?></span>

                    <span class="dropdown-arrow">⌄</span>

                </a>

            </div>

        </header>
