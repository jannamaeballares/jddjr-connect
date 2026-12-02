
<?php
require_once __DIR__ . '/../app/includes/auth.php';
require_once __DIR__ . '/../app/config/database.php';

require_role('client');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/client/dashboard.php');
}

verify_csrf();

$userId = $_SESSION['user_id'];

$serviceType = trim($_POST['service_type'] ?? '');
$description = trim($_POST['description'] ?? '');
$preferredContact = $_POST['preferred_contact'] ?? 'email';

$allowedServices = [
    'BIR Registration',
    'SEC Stock Corporation',
    'DTI New Registration',
    'Mayor\'s Permit',
    'Barangay Clearance'
];

$allowedContacts = ['email', 'phone'];

if (
    !in_array($serviceType, $allowedServices, true) ||
    $description === '' ||
    !in_array($preferredContact, $allowedContacts, true)
) {
    redirect(APP_URL . '/client/dashboard.php?error=invalid_application');
}

try {
    // Generate a unique application number.
    $applicationNumber = 'JDDJR-' . date('Ymd') . '-' .
        strtoupper(bin2hex(random_bytes(3)));

    // Save the application.
    $stmt = $pdo->prepare("
        INSERT INTO applications (
            user_id,
            application_number,
            service_type,
            title,
            description,
            preferred_contact
        ) VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $userId,
        $applicationNumber,
        $serviceType,
        $serviceType,
        $description,
        $preferredContact
    ]);

    $applicationId = $pdo->lastInsertId();

    // Record the initial application status.
    $historyStmt = $pdo->prepare("
        INSERT INTO application_status_history (
            application_id,
            previous_status,
            new_status,
            remarks,
            updated_by
        ) VALUES (?, NULL, 'submitted', ?, NULL)
    ");

    $historyStmt->execute([
        $applicationId,
        'Application submitted by client.'
    ]);

    redirect(
        APP_URL . '/client/applications.php?success=1'
    );

} catch (PDOException $e) {
    error_log('Application submission error: ' . $e->getMessage());

    redirect(
        APP_URL . '/client/dashboard.php?error=submit_failed'
    );
}
