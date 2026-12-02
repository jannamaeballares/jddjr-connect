
<?php

require_once __DIR__ . '/../app/includes/auth.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/functions.php';

require_role('admin');

$activePage = 'applications';
$pageTitle = 'Application Details';

$applicationId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$applicationId || $applicationId < 1) {
    header('Location: applications.php');
    exit;
}

// Allowed application statuses
$statuses = [
    'submitted',
    'under_review',
    'additional_requirements',
    'approved',
    'in_progress',
    'completed',
    'rejected',
    'cancelled'
];

try {

    // Get application and client details
    $stmt = $pdo->prepare("
        SELECT
            a.*,
            u.name AS client_name,
            u.email AS client_email,
            u.phone AS client_phone,
            u.address AS client_address
        FROM applications a
        INNER JOIN users u ON u.id = a.user_id
        WHERE a.id = ?
        LIMIT 1
    ");

    $stmt->execute([$applicationId]);
    $application = $stmt->fetch();

    if (!$application) {
        header('Location: applications.php?error=not_found');
        exit;
    }

    // Get application status history
    $historyStmt = $pdo->prepare("
        SELECT
            h.*,
            u.name AS admin_name
        FROM application_status_history h
        LEFT JOIN users u ON u.id = h.updated_by
        WHERE h.application_id = ?
        ORDER BY h.created_at DESC
    ");

    $historyStmt->execute([$applicationId]);
    $history = $historyStmt->fetchAll();

} catch (PDOException $e) {

    error_log('Application details error: ' . $e->getMessage());

    http_response_code(500);
    exit('Unable to load application details. Please check the database.');
}

require_once __DIR__ . '/includes/admin-header.php';

?>

<section class="dashboard-content">

    <div class="application-details-heading">

        <div>
            <a href="applications.php" class="back-link">
                ← Back to Applications
            </a>

            <h1>Application Details</h1>

            <p>
                Application Number:
                <strong><?= e($application['application_number']) ?></strong>
            </p>
        </div>

        <span class="application-status <?= e(str_replace('_', '-', $application['status'])) ?>">
            <?= e(ucwords(str_replace('_', ' ', $application['status']))) ?>
        </span>

    </div>


    <?php if (isset($_GET['success'])): ?>
        <div class="admin-success-message">
            Application status updated successfully.
        </div>
    <?php endif; ?>


    <?php if (isset($_GET['error'])): ?>
        <div class="admin-alert-error">
            Unable to update the application. Please try again.
        </div>
    <?php endif; ?>


    <div class="application-details-grid">

        <!-- APPLICATION INFORMATION -->
        <div class="admin-panel">

            <div class="panel-heading">
                <h3>Application Information</h3>
            </div>

            <div class="application-detail-list">

                <div>
                    <span>Application Number</span>
                    <strong><?= e($application['application_number']) ?></strong>
                </div>

                <div>
                    <span>Service Type</span>
                    <strong><?= e($application['service_type']) ?></strong>
                </div>

                <div>
                    <span>Application Title</span>
                    <strong><?= e($application['title']) ?></strong>
                </div>

                <div>
                    <span>Preferred Contact</span>
                    <strong><?= e(ucfirst($application['preferred_contact'])) ?></strong>
                </div>

                <div>
                    <span>Submitted Date</span>
                    <strong>
                        <?= date('F d, Y h:i A', strtotime($application['submitted_at'])) ?>
                    </strong>
                </div>

                <div>
                    <span>Last Updated</span>
                    <strong>
                        <?= date('F d, Y h:i A', strtotime($application['updated_at'])) ?>
                    </strong>
                </div>

            </div>

            <div class="application-description">

                <h4>Client Description</h4>

                <p><?= nl2br(e($application['description'])) ?></p>

            </div>

        </div>


        <!-- CLIENT INFORMATION -->
        <div class="admin-panel">

            <div class="panel-heading">
                <h3>Client Information</h3>
            </div>

            <div class="application-detail-list">

                <div>
                    <span>Client Name</span>
                    <strong><?= e($application['client_name']) ?></strong>
                </div>

                <div>
                    <span>Email Address</span>
                    <strong><?= e($application['client_email']) ?></strong>
                </div>

                <div>
                    <span>Phone Number</span>
                    <strong><?= e($application['client_phone'] ?: 'Not provided') ?></strong>
                </div>

                <div>
                    <span>Address</span>
                    <strong><?= nl2br(e($application['client_address'] ?: 'Not provided')) ?></strong>
                </div>

            </div>

        </div>


        <!-- UPDATE APPLICATION -->
        <div class="admin-panel">

            <div class="panel-heading">
                <h3>Update Application</h3>
            </div>

            <form action="application-action.php" method="POST">

                <input type="hidden" name="csrf_token"
                       value="<?= e(csrf_token()) ?>">

                <input type="hidden" name="application_id"
                       value="<?= (int) $application['id'] ?>">

                <div class="admin-form-group">

                    <label for="status">Application Status</label>

                    <select name="status" id="status" required>

                        <?php foreach ($statuses as $status): ?>

                            <option
                                value="<?= e($status) ?>"
                                <?= $application['status'] === $status ? 'selected' : '' ?>
                            >
                                <?= e(ucwords(str_replace('_', ' ', $status))) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div class="admin-form-group">

                    <label for="remarks">Admin Remarks</label>

                    <textarea
                        name="remarks"
                        id="remarks"
                        rows="5"
                        maxlength="5000"
                        placeholder="Enter an update or message for the client..."
                    ><?= e($application['admin_notes'] ?? '') ?></textarea>

                    <small>
                        These remarks will be saved in the application status history.
                    </small>

                </div>


                <button type="submit" class="admin-primary-button">
                    Save Changes
                </button>

            </form>

        </div>


        <!-- STATUS HISTORY -->
        <div class="admin-panel">

            <div class="panel-heading">
                <h3>Application Status History</h3>
            </div>

            <?php if (empty($history)): ?>

                <div class="admin-empty">
                    <strong>No status history yet</strong>
                    Application updates will appear here.
                </div>

            <?php else: ?>

                <?php foreach ($history as $item): ?>

                    <div class="application-history-item">

                        <strong>
                            <?= e(ucwords(str_replace('_', ' ', $item['new_status']))) ?>
                        </strong>

                        <?php if (!empty($item['previous_status'])): ?>
                            <p>
                                Previous status:
                                <?= e(ucwords(str_replace('_', ' ', $item['previous_status']))) ?>
                            </p>
                        <?php endif; ?>

                        <?php if (!empty($item['remarks'])): ?>
                            <p><?= nl2br(e($item['remarks'])) ?></p>
                        <?php endif; ?>

                        <small>
                            Updated by <?= e($item['admin_name'] ?? 'Administrator') ?>
                            ·
                            <?= date('M d, Y h:i A', strtotime($item['created_at'])) ?>
                        </small>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </div>

</section>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
