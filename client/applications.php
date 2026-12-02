
<?php
require_once __DIR__ . '/../app/includes/auth.php';
require_once __DIR__ . '/../app/config/database.php';

require_role('client');

$userId = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT
        id,
        application_number,
        service_type,
        title,
        status,
        submitted_at
    FROM applications
    WHERE user_id = ?
    ORDER BY submitted_at DESC
");

$stmt->execute([$userId]);
$applications = $stmt->fetchAll();

function statusLabel($status) {
    $labels = [
        'submitted' => 'Submitted',
        'under_review' => 'Under Review',
        'additional_requirements' => 'Additional Requirements',
        'approved' => 'Approved',
        'in_progress' => 'In Progress',
        'completed' => 'Completed',
        'rejected' => 'Rejected',
        'cancelled' => 'Cancelled'
    ];

    return $labels[$status] ?? ucfirst($status);
}

$baseUrl = '/jddjr-connect';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Applications | JDDJR Connect</title>

    <link rel="stylesheet"
          href="<?= $baseUrl ?>/public/assets/css/client-dashboard.css">

    <style>
        .applications-page {
            padding: 30px;
        }

        .applications-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 12px;
            overflow: hidden;
        }

        .applications-table th,
        .applications-table td {
            padding: 16px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .applications-table th {
            background: #f5f7fa;
            color: #444;
        }

        .status-label {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            background: #e8f0fe;
            color: #2457a7;
        }

        .empty-message {
            background: white;
            padding: 35px;
            border-radius: 12px;
            text-align: center;
        }

        .success-message {
            background: #e8f7ed;
            color: #207544;
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        @media (max-width: 700px) {
            .applications-page {
                padding: 15px;
                overflow-x: auto;
            }

            .applications-table {
                min-width: 650px;
            }
        }
    </style>
</head>

<body>

<main class="main-content applications-page">

    <div class="page-heading">
        <h1>My Applications</h1>
        <p>View and track your submitted service requests.</p>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="success-message">
            Your application has been submitted successfully!
        </div>
    <?php endif; ?>

    <?php if (count($applications) > 0): ?>

        <table class="applications-table">
            <thead>
                <tr>
                    <th>Application Number</th>
                    <th>Service</th>
                    <th>Date Submitted</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($applications as $application): ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($application['application_number']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($application['service_type']) ?>
                        </td>

                        <td>
                            <?= date(
                                'M d, Y',
                                strtotime($application['submitted_at'])
                            ) ?>
                        </td>

                        <td>
                            <span class="status-label">
                                <?= htmlspecialchars(statusLabel($application['status'])) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php else: ?>

        <div class="empty-message">
            <h3>No applications yet</h3>
            <p>Your submitted service requests will appear here.</p>

            <a href="dashboard.php">
                Return to Dashboard
            </a>
        </div>

    <?php endif; ?>

</main>

</body>
</html>
