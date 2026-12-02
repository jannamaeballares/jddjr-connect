
<?php

require_once __DIR__ . '/../app/includes/auth.php';
require_once __DIR__ . '/../app/config/database.php';

require_role('admin');

$activePage = 'dashboard';
$pageTitle = 'Admin Dashboard';

$adminName = $_SESSION['user_name'] ?? 'Administrator';

// Default dashboard values
$stats = [
    'applications' => 0,
    'pending_applications' => 0,
    'appointments' => 0,
    'pending_appointments' => 0,
    'clients' => 0,
    'documents' => 0
];

$recentApplications = [];
$upcomingAppointments = [];

try {

    // Total applications
    $stats['applications'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM applications"
    )->fetchColumn();

    // Pending applications
    $stats['pending_applications'] = (int) $pdo->query(
        "SELECT COUNT(*)
         FROM applications
         WHERE status IN ('submitted', 'under_review')"
    )->fetchColumn();

    // Total appointments
    $stats['appointments'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM appointments"
    )->fetchColumn();

    // Pending appointment requests
    $stats['pending_appointments'] = (int) $pdo->query(
        "SELECT COUNT(*)
         FROM appointments
         WHERE status = 'pending'"
    )->fetchColumn();

    // Registered clients
    $stats['clients'] = (int) $pdo->query(
        "SELECT COUNT(*)
         FROM users
         WHERE role = 'client'"
    )->fetchColumn();

    // Uploaded documents
    $stats['documents'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM documents"
    )->fetchColumn();

    // Recent applications
    $recentStmt = $pdo->query(
        "SELECT
            a.id,
            a.application_number,
            a.service_type,
            a.status,
            a.submitted_at,
            u.name AS client_name
         FROM applications a
         INNER JOIN users u ON u.id = a.user_id
         ORDER BY a.submitted_at DESC
         LIMIT 5"
    );

    $recentApplications = $recentStmt->fetchAll();

    // Pending and upcoming appointments
    $appointmentStmt = $pdo->query(
        "SELECT
            ap.id,
            ap.appointment_number,
            ap.appointment_title,
            ap.appointment_date,
            ap.appointment_time,
            ap.appointment_type,
            ap.status,
            u.name AS client_name
         FROM appointments ap
         INNER JOIN users u ON u.id = ap.user_id
         WHERE ap.status IN ('pending', 'confirmed', 'rescheduled')
         ORDER BY
            CASE WHEN ap.status = 'pending' THEN 0 ELSE 1 END,
            ap.appointment_date ASC,
            ap.appointment_time ASC
         LIMIT 6"
    );

    $upcomingAppointments = $appointmentStmt->fetchAll();

} catch (PDOException $e) {

    error_log('Admin dashboard error: ' . $e->getMessage());

    $dashboardError = true;
}

require_once __DIR__ . '/includes/admin-header.php';

?>

<section class="dashboard-content">

    <!-- WELCOME -->
    <div class="admin-welcome">

        <div>
            <h1>
                Welcome back, <?= e($adminName) ?>! 👋
            </h1>

            <p>
                Here's what's happening in your JDDJR Connect portal.
            </p>
        </div>

    </div>


    <?php if (!empty($dashboardError)): ?>

        <div class="admin-alert-error">
            Some dashboard information could not be loaded.
            Please check your database connection and table structure.
        </div>

    <?php endif; ?>


    <!-- SUMMARY CARDS -->
    <div class="admin-summary-grid">

        <div class="admin-summary-card">

            <div class="card-icon blue">
                <svg><use href="#icon-file"/></svg>
            </div>

            <h2><?= number_format($stats['applications']) ?></h2>
            <p>Total Applications</p>

        </div>


        <div class="admin-summary-card">

            <div class="card-icon orange">
                <svg><use href="#icon-file"/></svg>
            </div>

            <h2><?= number_format($stats['pending_applications']) ?></h2>
            <p>Pending Applications</p>

        </div>


        <div class="admin-summary-card">

            <div class="card-icon green">
                <svg><use href="#icon-calendar"/></svg>
            </div>

            <h2><?= number_format($stats['appointments']) ?></h2>
            <p>Total Appointments</p>

        </div>


        <div class="admin-summary-card">

            <div class="card-icon orange">
                <svg><use href="#icon-calendar"/></svg>
            </div>

            <h2><?= number_format($stats['pending_appointments']) ?></h2>
            <p>Pending Appointments</p>

        </div>


        <div class="admin-summary-card">

            <div class="card-icon purple">
                <svg><use href="#icon-users"/></svg>
            </div>

            <h2><?= number_format($stats['clients']) ?></h2>
            <p>Registered Clients</p>

        </div>


        <div class="admin-summary-card">

            <div class="card-icon blue">
                <svg><use href="#icon-folder"/></svg>
            </div>

            <h2><?= number_format($stats['documents']) ?></h2>
            <p>Uploaded Documents</p>

        </div>

    </div>


    <!-- MAIN PANELS -->
    <div class="admin-panels">

        <!-- RECENT APPLICATIONS -->
        <section class="admin-panel">

            <div class="panel-heading">

                <h3>Recent Applications</h3>

                <a href="applications.php">
                    View all
                </a>

            </div>


            <?php if (empty($recentApplications)): ?>

                <div class="admin-empty">
                    <strong>No applications yet</strong>
                    Client applications will appear here.
                </div>

            <?php else: ?>

                <div class="admin-table-wrap">

                    <table class="admin-table">

                        <thead>
                            <tr>
                                <th>Application</th>
                                <th>Client</th>
                                <th>Service</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($recentApplications as $application): ?>

                                <tr>

                                    <td>
                                        <strong>
                                            <?= e($application['application_number']) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= e($application['client_name']) ?>
                                    </td>

                                    <td>
                                        <?= e($application['service_type']) ?>
                                    </td>

                                    <td>
                                        <span class="admin-status">
                                            <?= e(ucwords(str_replace('_', ' ', $application['status']))) ?>
                                        </span>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>


        <!-- APPOINTMENTS -->
        <section class="admin-panel">

            <div class="panel-heading">

                <h3>Appointment Requests</h3>

                <a href="appointments.php">
                    Manage appointments
                </a>

            </div>


            <?php if (empty($upcomingAppointments)): ?>

                <div class="admin-empty">
                    <strong>No appointments found</strong>
                    New client appointment requests will appear here.
                </div>

            <?php else: ?>

                <?php foreach ($upcomingAppointments as $appointment): ?>

                    <div class="admin-activity">

                        <div class="admin-activity-icon">

                            <svg>
                                <use href="#icon-calendar"/>
                            </svg>

                        </div>

                        <div style="flex:1; min-width:0;">

                            <h4>
                                <?= e($appointment['appointment_title']) ?>
                            </h4>

                            <p>
                                <?= e($appointment['client_name']) ?>
                            </p>

                            <p>
                                <?= date(
                                    'M d, Y',
                                    strtotime($appointment['appointment_date'])
                                ) ?>

                                at

                                <?= date(
                                    'g:i A',
                                    strtotime($appointment['appointment_time'])
                                ) ?>
                            </p>

                            <p>
                                <?= e(ucfirst($appointment['appointment_type'])) ?>
                                ·
                                <?= e(ucwords(str_replace('_', ' ', $appointment['status']))) ?>
                            </p>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </section>

    </div>


    <!-- QUICK LINKS -->
    <section class="admin-panel">

        <div class="panel-heading">
            <h3>Quick Access</h3>
        </div>

        <div class="admin-quick-links">

            <a href="applications.php">
                <svg><use href="#icon-file"/></svg>
                Manage Applications
            </a>

            <a href="appointments.php">
                <svg><use href="#icon-calendar"/></svg>
                Manage Appointments
            </a>

            <a href="clients.php">
                <svg><use href="#icon-users"/></svg>
                View Clients
            </a>

            <a href="documents.php">
                <svg><use href="#icon-folder"/></svg>
                Review Documents
            </a>

        </div>

    </section>

</section>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
