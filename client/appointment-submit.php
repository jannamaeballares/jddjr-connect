
<?php

require_once __DIR__ . '/../app/includes/auth.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/functions.php';
require_once __DIR__ . '/../app/includes/mailer.php';

require_role('client');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(PUBLIC_URL . '/');
}

$userId = (int) $_SESSION['user_id'];

function return_to_form($message, $input = []) {
    $_SESSION['appointment_error'] = $message;
    $_SESSION['appointment_old'] = $input;

    header('Location: appointment-request.php');
    exit();
}

// Validate CSRF token
$token = $_POST['csrf_token'] ?? '';

if (
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'] ?? '', $token)
) {
    return_to_form('Your session has expired. Please refresh the page.');
}

// Get form values
$applicationId = filter_input(
    INPUT_POST,
    'application_id',
    FILTER_VALIDATE_INT
);

$title = trim($_POST['appointment_title'] ?? '');
$date = trim($_POST['appointment_date'] ?? '');
$time = trim($_POST['appointment_time'] ?? '');
$type = $_POST['appointment_type'] ?? 'onsite';
$location = trim($_POST['location'] ?? '');
$notes = trim($_POST['client_notes'] ?? '');

$oldInput = [
    'application_id' => $applicationId,
    'appointment_title' => $title,
    'appointment_date' => $date,
    'appointment_time' => $time,
    'appointment_type' => $type,
    'location' => $location,
    'client_notes' => $notes
];

// Validate application ownership
if (!$applicationId || $applicationId < 1) {
    return_to_form('Please select an application.', $oldInput);
}

$stmt = $pdo->prepare(
    "SELECT id
     FROM applications
     WHERE id = ? AND user_id = ?
     LIMIT 1"
);

$stmt->execute([$applicationId, $userId]);

if (!$stmt->fetch()) {
    return_to_form('The selected application is invalid.', $oldInput);
}

// Validate title
if ($title === '' || mb_strlen($title) > 150) {
    return_to_form('Please enter a valid appointment title.', $oldInput);
}

// Validate date
$dateObject = DateTime::createFromFormat('!Y-m-d', $date);

if (!$dateObject || $dateObject->format('Y-m-d') !== $date) {
    return_to_form('Please select a valid appointment date.', $oldInput);
}

// Validate time
$timeObject = DateTime::createFromFormat('!H:i', $time);

if (!$timeObject || $timeObject->format('H:i') !== $time) {
    return_to_form('Please select a valid appointment time.', $oldInput);
}

// Check that appointment is in the future
$appointmentDateTime = DateTime::createFromFormat(
    '!Y-m-d H:i',
    $date . ' ' . $time
);

$now = new DateTime();

if (!$appointmentDateTime || $appointmentDateTime <= $now) {
    return_to_form('Please choose a future date and time.', $oldInput);
}

// Validate appointment type
if (!in_array($type, ['onsite', 'online'], true)) {
    return_to_form('Please select a valid appointment type.', $oldInput);
}

// Validate additional information
if (mb_strlen($location) > 255 || mb_strlen($notes) > 5000) {
    return_to_form('Your additional information is too long.', $oldInput);
}

// Online meetings do not need a physical location
if ($type === 'online') {
    $location = '';
}

try {

    // Generate appointment number
    $appointmentNumber = 'JDDJR-APT-' .
        date('Ymd') . '-' .
        strtoupper(bin2hex(random_bytes(3)));

    // Save appointment
    $stmt = $pdo->prepare(
        "INSERT INTO appointments (
            user_id,
            application_id,
            appointment_number,
            appointment_title,
            appointment_date,
            appointment_time,
            appointment_type,
            location,
            client_notes,
            status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')"
    );

    $stmt->execute([
        $userId,
        $applicationId,
        $appointmentNumber,
        $title,
        $date,
        $time . ':00',
        $type,
        $location !== '' ? $location : null,
        $notes !== '' ? $notes : null
    ]);

    $appointmentId = $pdo->lastInsertId();

    /*
    |--------------------------------------------------------------------------
    | EMAIL NOTIFICATIONS
    |--------------------------------------------------------------------------
    | Emails are sent only after the appointment has been saved.
    | Email failure will not cancel the appointment.
    */

    try {

        // Get client information
        $clientStmt = $pdo->prepare(
            "SELECT name, email
             FROM users
             WHERE id = ?
             LIMIT 1"
        );

        $clientStmt->execute([$userId]);
        $client = $clientStmt->fetch();

        // Get application number
        $applicationStmt = $pdo->prepare(
            "SELECT application_number
             FROM applications
             WHERE id = ? AND user_id = ?
             LIMIT 1"
        );

        $applicationStmt->execute([$applicationId, $userId]);
        $application = $applicationStmt->fetch();

        // Format appointment details
        $formattedDate = date('F j, Y', strtotime($date));
        $formattedTime = date('g:i A', strtotime($time));

        $appointmentType = ucfirst($type);

        $safe = function ($value) {
            return htmlspecialchars(
                (string) $value,
                ENT_QUOTES,
                'UTF-8'
            );
        };

        $safeTitle = $safe($title);
        $safeNumber = $safe($appointmentNumber);
        $safeApplicationNumber = $safe(
            $application['application_number'] ?? 'N/A'
        );
        $safeDate = $safe($formattedDate);
        $safeTime = $safe($formattedTime);
        $safeType = $safe($appointmentType);
        $safeLocation = $safe($location ?: 'Not applicable');

        // Shared appointment details
        $appointmentDetails = "
            <table cellpadding='8' cellspacing='0'
                   style='border-collapse:collapse;width:100%;'>
                <tr>
                    <td><strong>Appointment Number</strong></td>
                    <td>{$safeNumber}</td>
                </tr>
                <tr>
                    <td><strong>Application Number</strong></td>
                    <td>{$safeApplicationNumber}</td>
                </tr>
                <tr>
                    <td><strong>Appointment</strong></td>
                    <td>{$safeTitle}</td>
                </tr>
                <tr>
                    <td><strong>Date</strong></td>
                    <td>{$safeDate}</td>
                </tr>
                <tr>
                    <td><strong>Time</strong></td>
                    <td>{$safeTime}</td>
                </tr>
                <tr>
                    <td><strong>Type</strong></td>
                    <td>{$safeType}</td>
                </tr>
                <tr>
                    <td><strong>Location</strong></td>
                    <td>{$safeLocation}</td>
                </tr>
                <tr>
                    <td><strong>Status</strong></td>
                    <td>Pending Review</td>
                </tr>
            </table>
        ";

        // Send confirmation to client
        if (
            $client &&
            !empty($client['email']) &&
            filter_var($client['email'], FILTER_VALIDATE_EMAIL)
        ) {

            $clientName = $safe($client['name']);

            $clientMessage = "
                <div style='font-family:Arial,sans-serif;line-height:1.6;'>
                    <h2>Appointment Request Received!</h2>

                    <p>Hello {$clientName},</p>

                    <p>
                        Your appointment request has been successfully
                        submitted to JDDJR Connect.
                    </p>

                    {$appointmentDetails}

                    <p>
                        Our team will review your request and notify you
                        once your appointment is confirmed.
                    </p>

                    <p>Thank you for choosing JDDJR Connect!</p>
                </div>
            ";

            $clientEmailSent = send_email(
                $client['email'],
                $client['name'],
                'Appointment Request Received - JDDJR Connect',
                $clientMessage
            );

            if (!$clientEmailSent) {
                error_log(
                    'Client appointment email failed: ' . $appointmentNumber
                );
            }
        }

        // Get all admin accounts with valid email addresses
        $adminStmt = $pdo->query(
            "SELECT name, email
             FROM users
             WHERE role = 'admin'
             AND email IS NOT NULL
             AND email <> ''"
        );

        $admins = $adminStmt->fetchAll();

        // Send notification to each admin
        foreach ($admins as $admin) {

            if (!filter_var($admin['email'], FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $safeClientName = $safe($client['name'] ?? 'Client');
            $safeClientEmail = $safe($client['email'] ?? 'Not available');

            $adminMessage = "
                <div style='font-family:Arial,sans-serif;line-height:1.6;'>
                    <h2>New Appointment Request</h2>

                    <p>A client has submitted a new appointment request.</p>

                    <p>
                        <strong>Client:</strong> {$safeClientName}<br>
                        <strong>Email:</strong> {$safeClientEmail}
                    </p>

                    {$appointmentDetails}

                    <p>
                        Please log in to the JDDJR Connect admin
                        dashboard to review this request.
                    </p>
                </div>
            ";

            $adminEmailSent = send_email(
                $admin['email'],
                $admin['name'],
                'New Appointment Request - JDDJR Connect',
                $adminMessage
            );

            if (!$adminEmailSent) {
                error_log(
                    'Admin appointment email failed: ' . $appointmentNumber
                );
            }
        }

    } catch (Throwable $emailError) {

        // Do not cancel a saved appointment if email processing fails.
        error_log(
            'Appointment email notification error: ' .
            $emailError->getMessage()
        );
    }

    // Redirect after successful appointment submission
    header('Location: appointments.php?success=1');
    exit();

} catch (PDOException $e) {

    error_log('Appointment submission error: ' . $e->getMessage());

    return_to_form(
        'We could not submit your appointment request. Please try again.',
        $oldInput
    );
}
