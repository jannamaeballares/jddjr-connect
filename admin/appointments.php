
<?php

require_once __DIR__ . '/../app/includes/auth.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/functions.php';

require_role('admin');

$activePage = 'appointments';
$pageTitle = 'Appointment Management';

$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$typeFilter = $_GET['type'] ?? '';

$allowedStatuses = [
    'pending',
    'confirmed',
    'rescheduled',
    'completed',
    'cancelled',
    'rejected'
];

$allowedTypes = ['onsite', 'online'];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}

if (!in_array($typeFilter, $allowedTypes, true)) {
    $typeFilter = '';
}

$appointments = [];
$stats = [
    'total' => 0,
    'pending' => 0,
    'confirmed' => 0,
    'completed' => 0
];

$loadError = false;

try {

    // Appointment summary counts
    $stats['total'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM appointments"
    )->fetchColumn();

    $stats['pending'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM appointments WHERE status = 'pending'"
    )->fetchColumn();

    $stats['confirmed'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM appointments WHERE status = 'confirmed'"
    )->fetchColumn();

    $stats['completed'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM appointments WHERE status = 'completed'"
    )->fetchColumn();


    // Build search and filter conditions
    $conditions = [];
    $params = [];

    if ($search !== '') {

        $conditions[] = "(
            ap.appointment_number LIKE ?
            OR ap.appointment_title LIKE ?
            OR u.name LIKE ?
            OR u.email LIKE ?
            OR a.application_number LIKE ?
        )";

        $keyword = '%' . $search . '%';

        $params = array_merge(
            $params,
            [$keyword, $keyword, $keyword, $keyword, $keyword]
        );
    }

    if ($statusFilter !== '') {
        $conditions[] = 'ap.status = ?';
        $params[] = $statusFilter;
    }

    if ($typeFilter !== '') {
        $conditions[] = 'ap.appointment_type = ?';
        $params[] = $typeFilter;
    }

    $whereSql = '';

    if (!empty($conditions)) {
        $whereSql = 'WHERE ' . implode(' AND ', $conditions);
    }


    // Retrieve appointments
    $sql = "
        SELECT
            ap.id,
            ap.appointment_number,
            ap.appointment_title,
            ap.appointment_date,
            ap.appointment_time,
            ap.appointment_type,
            ap.location,
            ap.meeting_link,
            ap.status,
            ap.created_at,
            u.name AS client_name,
            u.email AS client_email,
            u.phone AS client_phone,
            a.application_number,
            a.service_type
        FROM appointments ap
        INNER JOIN users u ON u.id = ap.user_id
        LEFT JOIN applications a ON a.id = ap.application_id
        $whereSql
        ORDER BY
            CASE
                WHEN ap.status = 'pending' THEN 0
                WHEN ap.status = 'rescheduled' THEN 1
                ELSE 2
            END,
            ap.appointment_date ASC,
            ap.appointment_time ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $appointments = $stmt->fetchAll();

} catch (PDOException $e) {

    error_log('Admin appointments error: ' . $e->getMessage());
    $loadError = true;
}

require_once __DIR__ . '/includes/admin-header.php';

?>

<section class="dashboard-content">

    <!-- PAGE HEADING -->
    <div class="admin-welcome">

        <div>
            <h1>Appointments</h1>
            <p>Review and manage client appointment requests.</p>
        </div>

        <div class="applications-total">
            <?= number_format($stats['total']) ?> Total Appointments
        </div>

    </div>


    <?php if ($loadError): ?>

        <div class="admin-alert-error">
            Unable to load appointments. Please check your database.
        </div>

    <?php endif; ?>


    <!-- SUCCESS / ERROR MESSAGES -->
    <?php if (isset($_GET['success'])): ?>

        <div class="admin-success-message">
            Appointment action completed successfully.
        </div>

    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>

        <div class="admin-alert-error">
            We could not complete that action. Please try again.
        </div>

    <?php endif; ?>


    <!-- SUMMARY CARDS -->
    <div class="admin-summary-grid appointment-summary-grid">

        <div class="admin-summary-card">
            <div class="card-icon blue">
                <svg><use href="#icon-calendar"/></svg>
            </div>
            <h2><?= number_format($stats['total']) ?></h2>
            <p>Total Appointments</p>
        </div>

        <div class="admin-summary-card">
            <div class="card-icon orange">
                <svg><use href="#icon-calendar"/></svg>
            </div>
            <h2><?= number_format($stats['pending']) ?></h2>
            <p>Pending Requests</p>
        </div>

        <div class="admin-summary-card">
            <div class="card-icon green">
                <svg><use href="#icon-calendar"/></svg>
            </div>
            <h2><?= number_format($stats['confirmed']) ?></h2>
            <p>Confirmed Appointments</p>
        </div>

        <div class="admin-summary-card">
            <div class="card-icon purple">
                <svg><use href="#icon-calendar"/></svg>
            </div>
            <h2><?= number_format($stats['completed']) ?></h2>
            <p>Completed Appointments</p>
        </div>

    </div>


    <!-- SEARCH AND FILTER -->
    <section class="admin-panel applications-filter-panel">

        <form method="GET"
              action="appointments.php"
              class="applications-filter-form">

            <div class="application-search">

                <label for="search">Search appointments</label>

                <input
                    type="search"
                    id="search"
                    name="search"
                    placeholder="Appointment number, client or email"
                    value="<?= e($search) ?>"
                >

            </div>


            <div class="application-status-filter">

                <label for="status">Appointment Status</label>

                <select name="status" id="status">

                    <option value="">All Statuses</option>

                    <?php foreach ($allowedStatuses as $status): ?>

                        <option
                            value="<?= e($status) ?>"
                            <?= $statusFilter === $status ? 'selected' : '' ?>
                        >
                            <?= e(ucfirst($status)) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <div class="application-status-filter">

                <label for="type">Appointment Type</label>

                <select name="type" id="type">

                    <option value="">All Types</option>

                    <option value="online"
                        <?= $typeFilter === 'online' ? 'selected' : '' ?>>
                        Online
                    </option>

                    <option value="onsite"
                        <?= $typeFilter === 'onsite' ? 'selected' : '' ?>>
                        Onsite
                    </option>

                </select>

            </div>


            <div class="application-filter-buttons">

                <button type="submit" class="admin-primary-button">
                    Search
                </button>

                <a href="appointments.php"
                   class="admin-secondary-button">
                    Reset
                </a>

            </div>

        </form>

    </section>


    <!-- APPOINTMENT TABLE -->
    <section class="admin-panel applications-table-panel">

        <div class="panel-heading">

            <h3>All Appointments</h3>

            <span class="applications-result-count">
                <?= count($appointments) ?> result(s)
            </span>

        </div>


        <?php if (empty($appointments) && !$loadError): ?>

            <div class="admin-empty">

                <strong>No appointments found</strong>

                <?php if ($search !== '' || $statusFilter !== '' || $typeFilter !== ''): ?>

                    Try changing your search or filters.

                <?php else: ?>

                    Client appointment requests will appear here.

                <?php endif; ?>

            </div>

        <?php elseif (!empty($appointments)): ?>

            <div class="admin-table-wrap">

                <table class="admin-table appointments-table">

                    <thead>

                        <tr>
                            <th>Appointment</th>
                            <th>Client</th>
                            <th>Schedule</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach ($appointments as $appointment): ?>

                            <?php
                            $statusClass = str_replace(
                                '_',
                                '-',
                                $appointment['status']
                            );
                            ?>

                            <tr>

                                <td>

                                    <strong>
                                        <?= e($appointment['appointment_number']) ?>
                                    </strong>

                                    <div class="appointment-table-subtext">
                                        <?= e($appointment['appointment_title']) ?>
                                    </div>

                                </td>


                                <td>

                                    <div class="application-client-name">
                                        <?= e($appointment['client_name']) ?>
                                    </div>

                                    <div class="application-client-email">
                                        <?= e($appointment['client_email']) ?>
                                    </div>

                                </td>


                                <td>

                                    <strong>
                                        <?= date(
                                            'M d, Y',
                                            strtotime($appointment['appointment_date'])
                                        ) ?>
                                    </strong>

                                    <div class="appointment-table-subtext">
                                        <?= date(
                                            'g:i A',
                                            strtotime($appointment['appointment_time'])
                                        ) ?>
                                    </div>

                                </td>


                                <td>
                                    <span class="appointment-type-label">
                                        <?= e(ucfirst($appointment['appointment_type'])) ?>
                                    </span>
                                </td>


                                <td>

                                    <span class="appointment-status <?= e($statusClass) ?>">
                                        <?= e(ucwords(str_replace('_', ' ', $appointment['status']))) ?>
                                    </span>

                                </td>


                                <td>

                                    <a
                                        href="appointment-view.php?id=<?= (int) $appointment['id'] ?>"
                                        class="admin-view-link"
                                    >
                                        View Details
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>

</section>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
