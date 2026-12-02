
<?php

require_once __DIR__ . '/../app/includes/auth.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/functions.php';
require_once __DIR__ . '/../app/includes/mailer.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: applications.php');
    exit;
}

// Validate CSRF token
$token = $_POST['csrf_token'] ?? '';

if (
    !is_string($token) ||
    !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    http_response_code(403);
    exit('Invalid security token. Please go back and try again.');
}

$applicationId = filter_input(
    INPUT_POST,
    'application_id',
    FILTER_VALIDATE_INT
);

$newStatus = $_POST['status'] ?? '';
$remarks = trim($_POST['remarks'] ?? '');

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

if (
    !$applicationId ||
    !in_array($newStatus, $allowedStatuses, true) ||
    mb_strlen($remarks) > 5000
) {
    header('Location: applications.php?error=invalid');
    exit;
}

try {

    $pdo->beginTransaction();

    // Get application and client information
    $stmt = $pdo->prepare("
        SELECT
            a.id,
            a.application_number,
            a.service_type,
            a.title,
            a.status,
            u.name AS client_name,
            u.email AS client_email
        FROM applications a
        INNER JOIN users u ON u.id = a.user_id
        WHERE a.id = ?
        FOR UPDATE
    ");

    $stmt->execute([$applicationId]);
    $application = $stmt->fetch();

    if (!$application) {
        $pdo->rollBack();

        header('Location: applications.php?error=not_found');
        exit;
    }

    $previousStatus = $application['status'];
    $statusChanged = ($previousStatus !== $newStatus);
    $adminId = (int) $_SESSION['user_id'];

    // Update application
    $updateStmt = $pdo->prepare("
        UPDATE applications
        SET status = ?,
            admin_notes = ?
        WHERE id = ?
    ");

    $updateStmt->execute([
        $newStatus,
        $remarks !== '' ? $remarks : null,
        $applicationId
    ]);

    // Record status history when status changes
    // Also record remarks when status stays the same
    if ($statusChanged || $remarks !== '') {

        $historyStmt = $pdo->prepare("
            INSERT INTO application_status_history (
                application_id,
                previous_status,
                new_status,
                remarks,
                updated_by
            ) VALUES (?, ?, ?, ?, ?)
        ");

        $historyStmt->execute([
            $applicationId,
            $previousStatus,
            $newStatus,
            $remarks !== '' ? $remarks : null,
            $adminId
        ]);
    }

    // Commit database changes first
    $pdo->commit();


    /*
    |--------------------------------------------------------------------------
    | CLIENT EMAIL NOTIFICATION
    |--------------------------------------------------------------------------
    | Send email only when the application status actually changes.
    | Email failure will not undo the saved application update.
    */

    if (
        $statusChanged &&
        !empty($application['client_email']) &&
        filter_var($application['client_email'], FILTER_VALIDATE_EMAIL)
    ) {

        $statusLabels = [
            'submitted' => 'Submitted',
            'under_review' => 'Under Review',
            'additional_requirements' => 'Additional Requirements Needed',
            'approved' => 'Approved',
            'in_progress' => 'In Progress',
            'completed' => 'Completed',
            'rejected' => 'Rejected',
            'cancelled' => 'Cancelled'
        ];

        $oldStatusLabel = $statusLabels[$previousStatus] ?? $previousStatus;
        $newStatusLabel = $statusLabels[$newStatus] ?? $newStatus;

        $safe = function ($value) {
            return htmlspecialchars(
                (string) $value,
                ENT_QUOTES,
                'UTF-8'
            );
        };

        $clientName = $safe($application['client_name']);
        $applicationNumber = $safe($application['application_number']);
        $serviceType = $safe($application['service_type']);
        $applicationTitle = $safe($application['title']);
        $safeOldStatus = $safe($oldStatusLabel);
        $safeNewStatus = $safe($newStatusLabel);

        $safeRemarks = $remarks !== ''
            ? nl2br($safe($remarks))
            : 'No additional remarks were provided.';

        // Local development link.
        // Change this to your actual domain when the website is published.
        $clientPortalUrl = 'http://localhost' .
            PUBLIC_URL . '/applications.php';

        $safePortalUrl = $safe($clientPortalUrl);

        $emailSubject = 'Application Status Update - JDDJR Connect';

        $emailMessage = "
            <div style='
                font-family: Arial, Helvetica, sans-serif;
                max-width: 600px;
                margin: auto;
                color: #1e293b;
                line-height: 1.6;
            '>

                <div style='
                    background: #030b1c;
                    padding: 20px;
                    color: #ffffff;
                    border-radius: 10px 10px 0 0;
                '>
                    <h2 style='margin:0;'>JDDJR Connect</h2>
                    <p style='margin:5px 0 0;color:#cbd5e1;'>
                        Application Status Update
                    </p>
                </div>

                <div style='
                    padding: 25px;
                    border: 1px solid #dce4ed;
                    border-top: none;
                '>

                    <h2>Hello {$clientName}!</h2>

                    <p>
                        We would like to inform you that your application
                        status has been updated.
                    </p>

                    <table style='
                        width:100%;
                        border-collapse:collapse;
                        margin:20px 0;
                    '>

                        <tr>
                            <td style='padding:10px;border-bottom:1px solid #e2e8f0;'>
                                <strong>Application Number</strong>
                            </td>
                            <td style='padding:10px;border-bottom:1px solid #e2e8f0;'>
                                {$applicationNumber}
                            </td>
                        </tr>

                        <tr>
                            <td style='padding:10px;border-bottom:1px solid #e2e8f0;'>
                                <strong>Service</strong>
                            </td>
                            <td style='padding:10px;border-bottom:1px solid #e2e8f0;'>
                                {$serviceType}
                            </td>
                        </tr>

                        <tr>
                            <td style='padding:10px;border-bottom:1px solid #e2e8f0;'>
                                <strong>Application Title</strong>
                            </td>
                            <td style='padding:10px;border-bottom:1px solid #e2e8f0;'>
                                {$applicationTitle}
                            </td>
                        </tr>

                        <tr>
                            <td style='padding:10px;border-bottom:1px solid #e2e8f0;'>
                                <strong>Previous Status</strong>
                            </td>
                            <td style='padding:10px;border-bottom:1px solid #e2e8f0;'>
                                {$safeOldStatus}
                            </td>
                        </tr>

                        <tr>
                            <td style='padding:10px;border-bottom:1px solid #e2e8f0;'>
                                <strong>New Status</strong>
                            </td>
                            <td style='padding:10px;border-bottom:1px solid #e2e8f0;'>
                                <strong style='color:#2563eb;'>
                                    {$safeNewStatus}
                                </strong>
                            </td>
                        </tr>

                    </table>

                    <h3>Admin Remarks</h3>

                    <div style='
                        background:#f1f5f9;
                        padding:15px;
                        border-radius:8px;
                    '>
                        {$safeRemarks}
                    </div>

                    <p>
                        You can log in to your JDDJR Connect account
                        to check your application updates.
                    </p>

                    <p style='text-align:center;margin:25px 0;'>
                        <a href='{$safePortalUrl}' style='
                            display:inline-block;
                            background:#2864ed;
                            color:#ffffff;
                            text-decoration:none;
                            padding:12px 22px;
                            border-radius:8px;
                            font-weight:bold;
                        '>
                            View My Applications
                        </a>
                    </p>

                    <p>
                        Thank you for choosing JDDJR Connect!
                    </p>

                </div>

                <p style='
                    text-align:center;
                    font-size:11px;
                    color:#64748b;
                '>
                    This is an automated email from JDDJR Connect.
                    Please do not reply directly to this message.
                </p>

            </div>
        ";

        $emailSent = send_email(
            $application['client_email'],
            $application['client_name'],
            $emailSubject,
            $emailMessage
        );

        if (!$emailSent) {
            error_log(
                'Application status email failed for: ' .
                $application['application_number']
            );
        }
    }

    header(
        'Location: application-view.php?id=' .
        $applicationId . '&success=1'
    );

    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Application update error: ' . $e->getMessage());

    header(
        'Location: application-view.php?id=' .
        $applicationId . '&error=update'
    );

    exit;
}
