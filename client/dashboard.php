
<?php
require_once __DIR__ . '/../app/includes/auth.php';

require_role('client');

$userName = $_SESSION['user_name'] ?? 'Client';
$firstName = explode(' ', trim($userName))[0];
$baseUrl = '/jddjr-connect';

$summaryCards = [
    [
        'label' => 'Active Applications',
        'value' => 0,
        'icon' => 'file',
        'color' => 'blue'
    ],
    [
        'label' => 'Pending Requirements',
        'value' => 0,
        'icon' => 'folder',
        'color' => 'orange'
    ],
    [
        'label' => 'Upcoming Appointments',
        'value' => 0,
        'icon' => 'calendar',
        'color' => 'green'
    ],
    [
        'label' => 'Pending Billing',
        'value' => 0,
        'icon' => 'card',
        'color' => 'purple'
    ]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Client Dashboard | JDDJR Connect</title>

    <link rel="stylesheet"
      href="<?= $baseUrl ?>/public/assets/css/client-dashboard.css?v=20261201">
</head>

<body>

<!-- SVG ICON COLLECTION -->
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

    <symbol id="icon-folder" viewBox="0 0 24 24">
        <path d="M3 6a2 2 0 0 1 2-2h5l2 3h7a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
        <path d="m9 14 2-2 2 2 3-3"/>
    </symbol>

    <symbol id="icon-calendar" viewBox="0 0 24 24">
        <rect x="3" y="4" width="18" height="17" rx="2"/>
        <path d="M16 2v4M8 2v4M3 10h18"/>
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

    <symbol id="icon-moon" viewBox="0 0 24 24">
        <path d="M20 15.5A8.5 8.5 0 0 1 8.5 4 8.5 8.5 0 1 0 20 15.5z"/>
    </symbol>

    <symbol id="icon-plus" viewBox="0 0 24 24">
        <path d="M12 5v14M5 12h14"/>
    </symbol>

    <symbol id="icon-arrow" viewBox="0 0 24 24">
        <path d="M5 12h14M13 6l6 6-6 6"/>
    </symbol>

    <symbol id="icon-left" viewBox="0 0 24 24">
        <path d="m15 18-6-6 6-6"/>
    </symbol>

    <symbol id="icon-right" viewBox="0 0 24 24">
        <path d="m9 18 6-6-6-6"/>
    </symbol>

    <symbol id="icon-logout" viewBox="0 0 24 24">
        <path d="M10 17l5-5-5-5M15 12H3"/>
        <path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>
    </symbol>

</svg>

<div class="dashboard-layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="sidebar-brand">
            <div class="brand-icon">J</div>
            <span>JDDJR <strong>Connect</strong></span>
        </div>

        <nav class="sidebar-menu">

            <a href="dashboard.php" class="menu-link active">
                <svg><use href="#icon-grid"/></svg>
                <span>Dashboard</span>
            </a>

            <a href="applications.php" class="menu-link">
                <svg><use href="#icon-file"/></svg>
                <span>Applications</span>
            </a>

            <a href="documents.php" class="menu-link">
                <svg><use href="#icon-folder"/></svg>
                <span>Documents</span>
            </a>

            <a href="appointments.php" class="menu-link">
                <svg><use href="#icon-calendar"/></svg>
                <span>Appointments</span>
            </a>

            <a href="billing.php" class="menu-link">
                <svg><use href="#icon-card"/></svg>
                <span>Billing</span>
            </a>

            <a href="feedback.php" class="menu-link">
                <svg><use href="#icon-star"/></svg>
                <span>My Feedback</span>
            </a>

            <a href="notifications.php" class="menu-link">
                <svg><use href="#icon-bell"/></svg>
                <span>Notifications</span>
            </a>

            <a href="profile.php" class="menu-link">
                <svg><use href="#icon-user"/></svg>
                <span>My Profile</span>
            </a>

        </nav>

        <div class="sidebar-bottom">
            <a href="<?= $baseUrl ?>/app/auth/logout.php"
               class="menu-link logout-link">
                <svg><use href="#icon-logout"/></svg>
                <span>Sign Out</span>
            </a>
        </div>

    </aside>


    <!-- MAIN CONTENT -->
    <main class="main-content">

        <!-- TOP BAR -->
        <header class="topbar">

            <div class="page-heading">
                Dashboard
            </div>

            <div class="topbar-actions">

                <span id="currentDate" class="current-date"></span>

                <button class="icon-button" id="themeToggle"
                        aria-label="Toggle dark mode">
                    <svg><use href="#icon-moon"/></svg>
                </button>

                <a href="notifications.php"
                   class="icon-button"
                   aria-label="Notifications">
                    <svg><use href="#icon-bell"/></svg>
                </a>

                <div class="profile-menu">
                    <div class="profile-avatar">
                        <?= strtoupper(substr($firstName, 0, 1)) ?>
                    </div>

                    <span><?= htmlspecialchars($userName) ?></span>
                    <span class="dropdown-arrow"></span>
                </div>

            </div>

        </header>


        <!-- DASHBOARD BODY -->
        <section class="dashboard-content">

            <!-- WELCOME SECTION -->
            <div class="welcome-section">

                <div>
                    <h1>
                        Welcome back, <?= htmlspecialchars($userName) ?>! 👋
                    </h1>

                    <p>Here's an overview of your account activity.</p>
                </div>

                <button
                    type="button"
                    class="request-button"
                    id="openServiceModal"
                    onclick="
                        document.getElementById('serviceModal').hidden = false;
                        document.body.classList.add('modal-open');
                "
                >
                    <svg><use href="#icon-plus"/></svg>
                    Request a Service
                </button>

            </div>


            <!-- SUMMARY CARDS -->
            <div class="summary-grid">

                <?php foreach ($summaryCards as $card): ?>

                    <div class="summary-card">

                        <div class="card-top">
                            <div class="card-icon <?= $card['color'] ?>">
                                <?php if ($card['icon'] === 'file'): ?>
                                    <svg><use href="#icon-file"/></svg>
                                <?php elseif ($card['icon'] === 'folder'): ?>
                                    <svg><use href="#icon-folder"/></svg>
                                <?php elseif ($card['icon'] === 'calendar'): ?>
                                    <svg><use href="#icon-calendar"/></svg>
                                <?php else: ?>
                                    <svg><use href="#icon-card"/></svg>
                                <?php endif; ?>
                            </div>

                            <svg class="card-arrow">
                                <use href="#icon-arrow"/>
                            </svg>
                        </div>

                        <h2><?= $card['value'] ?></h2>
                        <p><?= htmlspecialchars($card['label']) ?></p>

                    </div>

                <?php endforeach; ?>

            </div>


            <!-- DASHBOARD PANELS -->
            <div class="dashboard-panels">

                <!-- RECENT APPLICATIONS -->
                <section class="dashboard-panel applications-panel">

                    <div class="panel-heading">
                        <h3>Recent Applications</h3>
                        <a href="applications.php">View all</a>
                    </div>

                    <div class="empty-state">
                        <div class="empty-icon">
                            <svg><use href="#icon-file"/></svg>
                        </div>

                        <h4>No applications yet</h4>

                        <p>
                            Your submitted applications will appear here.
                        </p>

                    </div>

                </section>


                <!-- APPOINTMENTS CALENDAR -->
                <section class="dashboard-panel calendar-panel">

                    <div class="panel-heading">
                        <h3>Appointments</h3>
                        <a href="appointments.php">View all</a>
                    </div>

                    <div class="calendar-header">

                        <h4 id="calendarMonth"></h4>

                        <div class="calendar-controls">

                            <button id="prevMonth" aria-label="Previous month">
                                <svg><use href="#icon-left"/></svg>
                            </button>

                            <button id="nextMonth" aria-label="Next month">
                                <svg><use href="#icon-right"/></svg>
                            </button>

                        </div>

                    </div>

                    <div class="calendar-grid">

                        <div class="calendar-day">Sun</div>
                        <div class="calendar-day">Mon</div>
                        <div class="calendar-day">Tue</div>
                        <div class="calendar-day">Wed</div>
                        <div class="calendar-day">Thu</div>
                        <div class="calendar-day">Fri</div>
                        <div class="calendar-day">Sat</div>

                    </div>

                    <div class="calendar-grid" id="calendarDates"></div>

                </section>


                <!-- NOTIFICATIONS -->
                <section class="dashboard-panel notifications-panel">

                    <div class="panel-heading">
                        <h3>Recent Notifications</h3>
                        <a href="notifications.php">View all</a>
                    </div>

                    <div class="notification-item">

                        <div class="notification-icon">
                            <svg><use href="#icon-bell"/></svg>
                        </div>

                        <div>
                            <h4>Welcome to JDDJR Connect! 🎉</h4>

                            <p>
                                Hi <?= htmlspecialchars($firstName) ?>!
                                Your account has been created successfully.
                                You can now request services and book appointments.
                            </p>
                        </div>

                    </div>

                </section>

            </div>

        </section>

    </main>

</div>


<!-- REQUEST SERVICE MODAL -->
<div class="service-modal-overlay" id="serviceModal" hidden>

    <div class="service-modal" role="dialog" aria-modal="true" aria-labelledby="serviceModalTitle">

        <div class="service-modal-header">
            <div>
                <h2 id="serviceModalTitle">Request a Service</h2>
                <p>Fill out the details below to submit your request.</p>
            </div>

            <button
                type="button"
                class="modal-close"
                id="closeServiceModal"
                aria-label="Close modal"
                onclick="
                    document.getElementById('serviceModal').hidden = true;
                    document.body.classList.remove('modal-open');
                "
            >
                &times;
            </button>
        </div>

        <form action="<?= $baseUrl ?>/client/application-submit.php" method="POST"
              id="serviceRequestForm">

            <input type="hidden" name="csrf_token"
                   value="<?= e(csrf_token()) ?>">

            <div class="service-form-group">
                <label for="serviceType">Select a Service *</label>

                <select name="service_type" id="serviceType" required>
                    <option value="">Choose a service</option>
                    <option value="BIR Registration" data-price="5000">
                        BIR Registration
                    </option>
                    <option value="SEC Stock Corporation" data-price="15000">
                        SEC Stock Corporation
                    </option>
                    <option value="DTI New Registration" data-price="3000">
                        DTI New Registration
                    </option>
                    <option value="Mayor's Permit" data-price="5000">
                        Mayor's Permit
                    </option>
                    <option value="Barangay Clearance" data-price="2500">
                        Barangay Clearance
                    </option>
                </select>
            </div>

            <div class="estimate-box" id="estimateBox" hidden>
                <span>Starting estimate</span>
                <strong id="estimatePrice">₱0.00</strong>
                <small>Final pricing will depend on your requirements and admin review.</small>
            </div>

            <div class="service-form-group">
                <label for="serviceDescription">
                    Describe Your Requirements *
                </label>

                <textarea
                    name="description"
                    id="serviceDescription"
                    rows="5"
                    maxlength="5000"
                    placeholder="Tell us more about the service you need..."
                    required></textarea>
            </div>

            <div class="service-form-group">
                <label for="preferredContact">Preferred Contact Method *</label>

                <select name="preferred_contact" id="preferredContact" required>
                    <option value="email">Email</option>
                    <option value="phone">Phone</option>
                </select>
            </div>

            <div class="modal-actions">
                <button
                    type="button"
                    class="cancel-button"
                    id="cancelServiceModal"
                    onclick="
                        document.getElementById('serviceModal').hidden = true;
                        document.body.classList.remove('modal-open');
                    "
                >
                    Cancel
                </button>

                <button type="submit" class="submit-service-button">
                    Submit Application
                </button>
            </div>

        </form>

    </div>
</div>

<script src="<?= $baseUrl ?>/public/assets/js/client-dashboard.js"></script>

</body>
</html>
