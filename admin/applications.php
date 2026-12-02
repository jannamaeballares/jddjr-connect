
<?php

require_once __DIR__ . '/../app/includes/auth.php';
require_once __DIR__ . '/../app/config/database.php';

require_role('admin');

$activePage = 'applications';
$pageTitle = 'Applications Management';

$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$allowedStatuses = [
    'submitted',
    'under_review',
    'additional_requirements',
    'approved',
    'in_progress',
    'completed',
    'rejected',
    'cancelled'
];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}

$applications = [];
$totalApplications = 0;
$loadError = false;

try {

    $conditions = [];
    $params = [];

    if ($search !== '') {
        $conditions[] = "(
            a.application_number LIKE ?
            OR a.title LIKE ?
            OR u.name LIKE ?
            OR u.email LIKE ?
        )";

        $keyword = '%' . $search . '%';

        $params[] = $keyword;
        $params[] = $keyword;
        $params[] = $keyword;
        $params[] = $keyword;
    }

    if ($statusFilter !== '') {
        $conditions[] = "a.status = ?";
        $params[] = $statusFilter;
    }

    $whereSql = '';

    if (!empty($conditions)) {
        $whereSql = 'WHERE ' . implode(' AND ', $conditions);
    }

    // Count matching applications
    $countSql = "
        SELECT COUNT(*)
        FROM applications a
        INNER JOIN users u ON u.id = a.user_id
        $whereSql
    ";

    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);

    $totalApplications = (int) $countStmt->fetchColumn();

    // Get applications
    $sql = "
        SELECT
            a.id,
            a.application_number,
            a.service_type,
            a.title,
            a.status,
            a.submitted_at,
            a.updated_at,
            u.name AS client_name,
            u.email AS client_email
        FROM applications a
        INNER JOIN users u ON u.id = a.user_id
        $whereSql
        ORDER BY a.submitted_at DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $applications = $stmt->fetchAll();

} catch (PDOException $e) {

    error_log('Admin applications page error: ' . $e->getMessage());
    $loadError = true;
}

require_once __DIR__ . '/includes/admin-header.php';

?>

<section class="dashboard-content">

    <div class="admin-welcome">

        <div>
            <h1>Applications</h1>
            <p>Review and manage all client service applications.</p>
        </div>

        <div class="applications-total">
            <?= number_format($totalApplications) ?> Applications
        </div>

    </div>


    <?php if ($loadError): ?>

        <div class="admin-alert-error">
            Unable to load applications. Please check your database.
        </div>

    <?php endif; ?>


    <!-- SEARCH AND FILTER -->
    <section class="admin-panel applications-filter-panel">

        <form method="GET" action="applications.php"
              class="applications-filter-form">

            <div class="application-search">
                <label for="search">Search applications</label>

                <input
                    type="search"
                    id="search"
                    name="search"
                    placeholder="Application number, client name or email"
                    value="<?= e($search) ?>"
                >
            </div>

            <div class="application-status-filter">
                <label for="status">Application status</label>

                <select id="status" name="status">
                    <option value="">All Statuses</option>

                    <?php foreach ($allowedStatuses as $status): ?>
                        <option
                            value="<?= e($status) ?>"
                            <?= $statusFilter === $status ? 'selected' : '' ?>
                        >
                            <?= e(ucwords(str_replace('_', ' ', $status))) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="application-filter-buttons">

                <button type="submit" class="admin-primary-button">
                    Search
                </button>

                <a href="applications.php" class="admin-secondary-button">
                    Reset
                </a>

            </div>

        </form>

    </section>


    <!-- APPLICATIONS TABLE -->
    <section class="admin-panel applications-table-panel">

        <div class="panel-heading">
            <h3>All Applications</h3>
            <span class="applications-result-count">
                <?= number_format($totalApplications) ?> result(s)
            </span>
        </div>


        <?php if (empty($applications) && !$loadError): ?>

            <div class="admin-empty">
                <strong>No applications found</strong>

                <?php if ($search !== '' || $statusFilter !== ''): ?>
                    Try changing your search or filter.
                <?php else: ?>
                    Client applications will appear here when submitted.
                <?php endif; ?>
            </div>

        <?php elseif (!empty($applications)): ?>

            <div class="admin-table-wrap">

                <table class="admin-table applications-table">

                    <thead>
                        <tr>
                            <th>Application Number</th>
                            <th>Client</th>
                            <th>Service</th>
                            <th>Submitted</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($applications as $application): ?>

                            <?php
                            $statusClass = str_replace(
                                '_',
                                '-',
                                $application['status']
                            );
                            ?>

                            <tr>

                                <td>
                                    <strong>
                                        <?= e($application['application_number']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <div class="application-client-name">
                                        <?= e($application['client_name']) ?>
                                    </div>

                                    <div class="application-client-email">
                                        <?= e($application['client_email']) ?>
                                    </div>
                                </td>

                                <td>
                                    <?= e($application['service_type']) ?>
                                </td>

                                <td>
                                    <?= date(
                                        'M d, Y',
                                        strtotime($application['submitted_at'])
                                    ) ?>
                                </td>

                                <td>
                                    <span class="application-status <?= e($statusClass) ?>">
                                        <?= e(ucwords(str_replace('_', ' ', $application['status']))) ?>
                                    </span>
                                </td>

                                <td>
                                    <a
                                        href="application-view.php?id=<?= (int) $application['id'] ?>"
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
