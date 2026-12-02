
<?php
require_once __DIR__ . '/../app/includes/auth.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/functions.php';

require_role('client');

$userId = (int) $_SESSION['user_id'];
$baseUrl = '/jddjr-connect';
$userName = $_SESSION['user_name'] ?? 'Client';
$initial = strtoupper(substr($userName, 0, 1));

// Get this client's appointments only
$stmt = $pdo->prepare(
    "SELECT ap.*, a.application_number, a.service_type
     FROM appointments ap
     INNER JOIN applications a ON a.id = ap.application_id
     WHERE ap.user_id = ?
       AND a.user_id = ?
     ORDER BY ap.appointment_date DESC, ap.appointment_time DESC"
);
$stmt->execute([$userId, $userId]);
$allAppointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Separate upcoming and past appointments
$today = date('Y-m-d');

$upcomingAppointments = [];
$pastAppointments = [];

foreach ($allAppointments as $appointment) {
    if (
        $appointment['appointment_date'] >= $today &&
        !in_array($appointment['status'], ['completed', 'cancelled', 'rejected'], true)
    ) {
        $upcomingAppointments[] = $appointment;
    } else {
        $pastAppointments[] = $appointment;
    }
}

function appointment_status_class($status) {
    $classes = [
        'pending' => 'status-pending',
        'confirmed' => 'status-confirmed',
        'rescheduled' => 'status-rescheduled',
        'completed' => 'status-completed',
        'cancelled' => 'status-cancelled',
        'rejected' => 'status-rejected'
    ];

    return $classes[$status] ?? 'status-pending';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Appointments | JDDJR Connect</title>

    <link rel="stylesheet"
          href="<?= $baseUrl ?>/public/assets/css/client-dashboard.css?v=20261201">

    <style>
        .appointments-page {
            padding: 22px 18px 40px;
        }

        .appointments-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 22px;
        }

        .appointments-heading h1 {
            font-size: 18px;
            margin: 0 0 5px;
        }

        .appointments-heading p {
            color: #64748b;
            font-size: 11px;
            margin: 0;
        }

        .request-appointment-button {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: #2864ed;
            color: #fff;
            text-decoration: none;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 700;
        }

        .request-appointment-button:hover {
            background: #1d4ed8;
        }

        .appointment-section {
            background: #fff;
            border: 1px solid #dce5ef;
            border-radius: 10px;
            box-shadow: 0 2px 3px rgba(15, 23, 42, .06);
            margin-bottom: 18px;
            overflow: hidden;
        }

        .appointment-section-header {
            padding: 17px 19px;
            font-size: 12px;
            font-weight: 700;
            border-bottom: 1px solid #edf1f5;
        }

        .appointment-empty {
            min-height: 105px;
            display: flex;
            justify-content: center;
            align-items: center;
            text-align: center;
            color: #64748b;
            font-size: 11px;
            padding: 20px;
        }

        .appointment-list {
            padding: 0 18px;
        }

        .appointment-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            padding: 16px 2px;
            border-bottom: 1px solid #edf1f5;
        }

        .appointment-item:last-child {
            border-bottom: none;
        }

        .appointment-details {
            min-width: 0;
        }

        .appointment-details h3 {
            font-size: 12px;
            margin: 0 0 6px;
        }

        .appointment-details p {
            color: #64748b;
            font-size: 10px;
            line-height: 1.7;
            margin: 0;
        }

        .appointment-side {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 9px;
            flex-shrink: 0;
        }

        .appointment-status {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: 700;
            text-transform: capitalize;
        }

        .status-pending {
            background: #fff4d6;
            color: #946200;
        }

        .status-confirmed {
            background: #dcfce7;
            color: #166534;
        }

        .status-rescheduled {
            background: #e0e7ff;
            color: #3730a3;
        }

        .status-completed {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .status-cancelled,
        .status-rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        .appointment-meeting-link {
            color: #2864ed;
            font-size: 10px;
            text-decoration: none;
            font-weight: 700;
        }

        @media (max-width: 600px) {
            .appointments-page {
                padding: 16px 12px;
            }

            .appointment-item {
                align-items: flex-start;
            }

            .appointment-side {
                align-items: flex-end;
            }
        }
    </style>
</head>

<body>

<div class="dashboard-layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="sidebar-brand">
            <div class="brand-icon">J</div>
            <span>JDDJR <strong>Connect</strong></span>
        </div>

        <nav class="sidebar-menu">

            <a href="dashboard.php" class="menu-link">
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

            <a href="appointments.php" class="menu-link active">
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

        <header class="topbar">

            <div class="page-heading">Appointments</div>

            <div class="topbar-actions">

                <div id="currentDateTime"></div>

                <button type="button"
                        id="themeToggle"
                        class="icon-button"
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
                        <?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <span>
                        <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>

            </div>

        </header>


        <section class="appointments-page">
            <?php if (isset($_GET['success'])): ?>

    <div style="
        padding: 12px 15px;
        margin-bottom: 18px;
        border-radius: 8px;
        background: #dcfce7;
        color: #166534;
        font-size: 11px;
    ">
        Your appointment request has been submitted successfully!
        It is now waiting for admin review.
    </div>

<?php endif; ?>

            <div class="appointments-heading">

                <div>
                    <h1>Appointments</h1>
                    <p>Manage your appointment requests and schedules.</p>
                </div>

                <a href="appointment-request.php"
                   class="request-appointment-button">
                    + Request Appointment
                </a>

            </div>


            <!-- UPCOMING APPOINTMENTS -->
            <div class="appointment-section">

                <div class="appointment-section-header">
                    Upcoming Appointments
                </div>

                <?php if (empty($upcomingAppointments)): ?>

                    <div class="appointment-empty">
                        You don't have any upcoming appointments.
                    </div>

                <?php else: ?>

                    <div class="appointment-list">

                        <?php foreach ($upcomingAppointments as $appointment): ?>

                            <div class="appointment-item">

                                <div class="appointment-details">

                                    <h3>
                                        <?= htmlspecialchars(
                                            $appointment['appointment_title'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </h3>

                                    <p>
                                        Application:
                                        <?= htmlspecialchars(
                                            $appointment['application_number'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </p>

                                    <p>
                                        <?= htmlspecialchars(
                                            $appointment['service_type'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </p>

                                    <p>
                                        <?= date(
                                            'F d, Y',
                                            strtotime($appointment['appointment_date'])
                                        ) ?>
                                        at
                                        <?= date(
                                            'h:i A',
                                            strtotime($appointment['appointment_time'])
                                        ) ?>
                                    </p>

                                    <p>
                                        Type:
                                        <?= ucfirst($appointment['appointment_type']) ?>
                                    </p>

                                </div>

                                <div class="appointment-side">

                                    <span class="appointment-status <?= appointment_status_class($appointment['status']) ?>">
                                        <?= htmlspecialchars(
                                            str_replace('_', ' ', $appointment['status']),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </span>

                                    <?php if (
                                        $appointment['appointment_type'] === 'online' &&
                                        $appointment['status'] === 'confirmed' &&
                                        !empty($appointment['meeting_link'])
                                    ): ?>

                                        <a class="appointment-meeting-link"
                                           href="<?= htmlspecialchars($appointment['meeting_link'], ENT_QUOTES, 'UTF-8') ?>"
                                           target="_blank"
                                           rel="noopener noreferrer">
                                            Join Meeting
                                        </a>

                                    <?php endif; ?>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>


            <!-- APPOINTMENT HISTORY -->
            <div class="appointment-section">

                <div class="appointment-section-header">
                    Appointment History
                </div>

                <?php if (empty($pastAppointments)): ?>

                    <div class="appointment-empty">
                        No appointment history yet.
                    </div>

                <?php else: ?>

                    <div class="appointment-list">

                        <?php foreach ($pastAppointments as $appointment): ?>

                            <div class="appointment-item">

                                <div class="appointment-details">

                                    <h3>
                                        <?= htmlspecialchars(
                                            $appointment['appointment_title'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </h3>

                                    <p>
                                        Application:
                                        <?= htmlspecialchars(
                                            $appointment['application_number'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </p>

                                    <p>
                                        <?= date(
                                            'F d, Y',
                                            strtotime($appointment['appointment_date'])
                                        ) ?>
                                        at
                                        <?= date(
                                            'h:i A',
                                            strtotime($appointment['appointment_time'])
                                        ) ?>
                                    </p>

                                </div>

                                <div class="appointment-side">

                                    <span class="appointment-status <?= appointment_status_class($appointment['status']) ?>">
                                        <?= htmlspecialchars(
                                            str_replace('_', ' ', $appointment['status']),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </span>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>

        </section>

    </main>

</div>


<!-- SVG ICONS -->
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

    <symbol id="icon-logout" viewBox="0 0 24 24">
        <path d="M10 17l5-5-5-5M15 12H3"/>
        <path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>
    </symbol>

    <symbol id="icon-moon" viewBox="0 0 24 24">
        <path d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z"/>
    </symbol>

</svg>

<script src="<?= $baseUrl ?>/public/assets/js/client-dashboard.js"></script>

</body>
</html>
