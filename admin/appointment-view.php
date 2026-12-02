
<?php

require_once __DIR__ . '/../app/includes/auth.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/functions.php';

require_role('admin');

$activePage = 'appointments';
$pageTitle = 'Appointment Details';

$appointmentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$appointmentId || $appointmentId < 1) {
    header('Location: appointments.php');
    exit;
}

try {

    // Retrieve appointment and client information
    $stmt = $pdo->prepare("
        SELECT
            ap.*,
            u.name AS client_name,
            u.email AS client_email,
            u.phone AS client_phone,
            u.address AS client_address,
            a.application_number,
            a.service_type,
            a.title AS application_title
        FROM appointments ap
        INNER JOIN users u ON u.id = ap.user_id
        LEFT JOIN applications a ON a.id = ap.application_id
        WHERE ap.id = ?
        LIMIT 1
    ");

    $stmt->execute([$appointmentId]);
    $appointment = $stmt->fetch();

    if (!$appointment) {
        header('Location: appointments.php?error=not_found');
        exit;
    }

} catch (PDOException $e) {

    error_log('Appointment details error: ' . $e->getMessage());

    http_response_code(500);
    exit('Unable to load appointment details. Please try again.');
}

$status = $appointment['status'];

$statusClass = str_replace('_', '-', $status);

$statusLabels = [
    'pending' => 'Pending Review',
    'confirmed' => 'Confirmed',
    'rescheduled' => 'Reschedule Requested',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled',
    'rejected' => 'Rejected'
];

$statusLabel = $statusLabels[$status] ?? ucfirst($status);

$appointmentDate = date(
    'F d, Y',
    strtotime($appointment['appointment_date'])
);

$appointmentTime = date(
    'g:i A',
    strtotime($appointment['appointment_time'])
);

require_once __DIR__ . '/includes/admin-header.php';

?>

<section class="dashboard-content">

    <!-- PAGE HEADING -->
    <div class="appointment-details-heading">

        <div>

            <a href="appointments.php" class="back-link">
                ← Back to Appointments
            </a>

            <h1>Appointment Details</h1>

            <p>
                Appointment Number:
                <strong><?= e($appointment['appointment_number']) ?></strong>
            </p>

        </div>

        <span class="appointment-status <?= e($statusClass) ?>">
            <?= e($statusLabel) ?>
        </span>

    </div>


    <!-- SUCCESS AND ERROR MESSAGES -->
    <?php if (isset($_GET['success'])): ?>

        <div class="admin-success-message">
            Appointment information updated successfully.
        </div>

    <?php endif; ?>


    <?php if (isset($_GET['error'])): ?>

        <div class="admin-alert-error">
            We could not complete the requested action.
            Please try again.
        </div>

    <?php endif; ?>


    <div class="appointment-details-grid">

        <!-- APPOINTMENT INFORMATION -->
        <section class="admin-panel">

            <div class="panel-heading">
                <h3>Appointment Information</h3>
            </div>

            <div class="appointment-detail-list">

                <div>
                    <span>Appointment Number</span>
                    <strong>
                        <?= e($appointment['appointment_number']) ?>
                    </strong>
                </div>

                <div>
                    <span>Appointment Title</span>
                    <strong>
                        <?= e($appointment['appointment_title']) ?>
                    </strong>
                </div>

                <div>
                    <span>Appointment Date</span>
                    <strong><?= e($appointmentDate) ?></strong>
                </div>

                <div>
                    <span>Appointment Time</span>
                    <strong><?= e($appointmentTime) ?></strong>
                </div>

                <div>
                    <span>Appointment Type</span>
                    <strong>
                        <?= e(ucfirst($appointment['appointment_type'])) ?>
                    </strong>
                </div>

                <div>
                    <span>Location</span>
                    <strong>
                        <?= e($appointment['location'] ?: 'Not applicable') ?>
                    </strong>
                </div>

                <div>
                    <span>Current Status</span>
                    <strong><?= e($statusLabel) ?></strong>
                </div>

                <div>
                    <span>Request Submitted</span>
                    <strong>
                        <?= date(
                            'F d, Y h:i A',
                            strtotime($appointment['created_at'])
                        ) ?>
                    </strong>
                </div>

            </div>

            <div class="appointment-description">

                <h4>Client Notes</h4>

                <p>
                    <?= $appointment['client_notes']
                        ? nl2br(e($appointment['client_notes']))
                        : 'No additional notes provided.' ?>
                </p>

            </div>

        </section>


        <!-- CLIENT INFORMATION -->
        <section class="admin-panel">

            <div class="panel-heading">
                <h3>Client Information</h3>
            </div>

            <div class="appointment-detail-list">

                <div>
                    <span>Client Name</span>
                    <strong><?= e($appointment['client_name']) ?></strong>
                </div>

                <div>
                    <span>Email Address</span>
                    <strong><?= e($appointment['client_email']) ?></strong>
                </div>

                <div>
                    <span>Contact Number</span>
                    <strong>
                        <?= e($appointment['client_phone'] ?: 'Not provided') ?>
                    </strong>
                </div>

                <div>
                    <span>Address</span>
                    <strong>
                        <?= nl2br(e($appointment['client_address'] ?: 'Not provided')) ?>
                    </strong>
                </div>

            </div>

        </section>


        <!-- RELATED APPLICATION -->
        <section class="admin-panel">

            <div class="panel-heading">
                <h3>Related Application</h3>
            </div>

            <?php if (!empty($appointment['application_number'])): ?>

                <div class="appointment-detail-list">

                    <div>
                        <span>Application Number</span>
                        <strong>
                            <?= e($appointment['application_number']) ?>
                        </strong>
                    </div>

                    <div>
                        <span>Service Type</span>
                        <strong>
                            <?= e($appointment['service_type']) ?>
                        </strong>
                    </div>

                    <div>
                        <span>Application Title</span>
                        <strong>
                            <?= e($appointment['application_title']) ?>
                        </strong>
                    </div>

                </div>

            <?php else: ?>

                <div class="admin-empty">
                    No related application information found.
                </div>

            <?php endif; ?>

        </section>


        <!-- MEETING INFORMATION -->
        <section class="admin-panel">

            <div class="panel-heading">
                <h3>Meeting Information</h3>
            </div>

            <?php if ($appointment['appointment_type'] === 'online'): ?>

                <?php if (!empty($appointment['meeting_link'])): ?>

                    <div class="meeting-link-box">

                        <span>Google Meet Link</span>

                        <a
                            href="<?= e($appointment['meeting_link']) ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <?= e($appointment['meeting_link']) ?>
                        </a>

                    </div>

                <?php else: ?>

                    <div class="admin-empty">
                        <strong>No meeting link yet</strong>
                        A Google Meet link will be generated when
                        the appointment is accepted.
                    </div>

                <?php endif; ?>

            <?php else: ?>

                <div class="admin-empty">
                    <strong>Onsite Appointment</strong>
                    This appointment does not require a Google Meet link.
                </div>

            <?php endif; ?>

        </section>


        <!-- ADMIN ACTIONS -->
        <section class="admin-panel appointment-admin-actions">

            <div class="panel-heading">
                <h3>Appointment Actions</h3>
            </div>

            <?php if (in_array($status, ['pending', 'rescheduled'], true)): ?>

                <p class="appointment-action-description">
                    Review the appointment request and choose how
                    you would like to proceed.
                </p>

                <div class="appointment-action-option">

                    <div class="appointment-action-icon accept-icon">
                        <svg><use href="#icon-calendar"/></svg>
                    </div>

                    <div class="appointment-action-content">

                        <strong>Accept Appointment</strong>

                        <p>
                            Confirm the client's requested appointment.
                            Online appointments will receive a Google Meet link.
                        </p>

                    </div>

                </div>


                <div class="appointment-action-option">

                    <div class="appointment-action-icon reschedule-icon">
                        <svg><use href="#icon-calendar"/></svg>
                    </div>

                    <div class="appointment-action-content">

                        <strong>Request Another Schedule</strong>

                        <p>
                            Ask the client to choose another preferred
                            date and time.
                        </p>

                    </div>

                </div>


                <div class="appointment-action-option">

                    <div class="appointment-action-icon decline-icon">
                        <svg><use href="#icon-file"/></svg>
                    </div>

                    <div class="appointment-action-content">

                        <strong>Decline Appointment</strong>

                        <p>
                            Reject the appointment request and notify
                            the client.
                        </p>

                    </div>

                </div>

                <div class="appointment-action-notice">
                    The action buttons and email notifications will be
                    connected in the next implementation step.
                </div>

            <?php else: ?>

                <div class="admin-empty">
                    <strong>No pending actions</strong>
                    This appointment is currently <?= e($statusLabel) ?>.
                </div>

            <?php endif; ?>

            <?php if ($status === 'confirmed'): ?>

                <div class="appointment-action-notice">
                    Once the appointment has taken place, the admin
                    will be able to mark it as completed.
                </div>

            <?php endif; ?>

        </section>

    </div>

</section>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
