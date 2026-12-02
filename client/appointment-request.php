
<?php
require_once __DIR__ . '/../app/includes/auth.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/functions.php';

require_role('client');

$userId = (int) $_SESSION['user_id'];
$baseUrl = '/jddjr-connect';
$userName = $_SESSION['user_name'] ?? 'Client';
$initial = strtoupper(substr($userName, 0, 1));

$stmt = $pdo->prepare(
    "SELECT id, application_number, service_type
     FROM applications
     WHERE user_id = ?
     ORDER BY submitted_at DESC"
);
$stmt->execute([$userId]);
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

$errorMessage = $_SESSION['appointment_error'] ?? '';
unset($_SESSION['appointment_error']);

$oldInput = $_SESSION['appointment_old'] ?? [];
unset($_SESSION['appointment_old']);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Request Appointment | JDDJR Connect</title>

    <link rel="stylesheet"
          href="<?= $baseUrl ?>/public/assets/css/client-dashboard.css?v=20261201">

    <style>
        .request-page {
            padding: 22px 18px 40px;
        }

        .request-card {
            max-width: 650px;
            padding: 22px;
            background: #fff;
            border: 1px solid #dce5ef;
            border-radius: 10px;
            box-shadow: 0 2px 3px rgba(15, 23, 42, .06);
        }

        .request-card h1 {
            font-size: 18px;
            margin: 0 0 6px;
        }

        .request-card > p {
            color: #64748b;
            font-size: 11px;
            margin: 0 0 22px;
        }

        .request-field {
            margin-bottom: 17px;
        }

        .request-field label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .request-field input,
        .request-field select,
        .request-field textarea {
            width: 100%;
            padding: 11px;
            border: 1px solid #dce5ef;
            border-radius: 8px;
            background: #fff;
            color: #334155;
            font-family: inherit;
            font-size: 11px;
        }

        .request-field textarea {
            min-height: 90px;
            resize: vertical;
        }

        .request-field input:focus,
        .request-field select:focus,
        .request-field textarea:focus {
            outline: none;
            border-color: #2864ed;
            box-shadow: 0 0 0 2px rgba(40, 100, 237, .10);
        }

        .request-field small {
            display: block;
            color: #64748b;
            font-size: 10px;
            margin-top: 6px;
        }

        .request-form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0 13px;
        }

        .request-field.full-width {
            grid-column: 1 / -1;
        }

        .request-actions {
            display: flex;
            gap: 10px;
            margin-top: 22px;
        }

        .request-submit,
        .request-cancel {
            padding: 10px 15px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }

        .request-submit {
            background: #2864ed;
            color: #fff;
            border: none;
        }

        .request-submit:hover {
            background: #1d4ed8;
        }

        .request-cancel {
            background: #f1f5f9;
            color: #334155;
            border: 1px solid #dce5ef;
        }

        .request-error {
            padding: 11px;
            margin-bottom: 15px;
            border-radius: 8px;
            background: #fee2e2;
            color: #991b1b;
            font-size: 11px;
        }

        @media (max-width: 550px) {
            .request-page {
                padding: 16px 12px;
            }

            .request-form-grid {
                grid-template-columns: 1fr;
            }

            .request-field.full-width {
                grid-column: auto;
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

            <div class="page-heading">Request Appointment</div>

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


        <section class="request-page">

            <div class="request-card">

                <h1>Request an Appointment</h1>

                <p>
                    Choose an application and your preferred schedule.
                    Our team will review your request.
                </p>


                <?php if ($errorMessage): ?>
                    <div class="request-error">
                        <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>


                <?php if (empty($applications)): ?>

                    <p>
                        You need to submit an application before requesting an appointment.
                    </p>

                    <a href="applications.php" class="request-cancel">
                        View Applications
                    </a>

                <?php else: ?>

                    <form method="POST" action="appointment-submit.php">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= e(csrf_token()) ?>">

                        <div class="request-form-grid">


                            <!-- APPLICATION -->
                            <div class="request-field full-width">

                                <label for="application_id">
                                    Select Application *
                                </label>

                                <select id="application_id"
                                        name="application_id"
                                        required>

                                    <option value="">Choose an application</option>

                                    <?php foreach ($applications as $application): ?>

                                        <option
                                            value="<?= (int) $application['id'] ?>"
                                            <?= isset($oldInput['application_id']) &&
                                                (int) $oldInput['application_id'] === (int) $application['id']
                                                ? 'selected' : '' ?>>

                                            <?= htmlspecialchars(
                                                $application['application_number'] . ' - ' .
                                                $application['service_type'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>


                            <!-- APPOINTMENT TITLE -->
                            <div class="request-field full-width">

                                <label for="appointment_title">
                                    Appointment Title *
                                </label>

                                <input
                                    type="text"
                                    id="appointment_title"
                                    name="appointment_title"
                                    maxlength="150"
                                    value="<?= htmlspecialchars($oldInput['appointment_title'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                    placeholder="Example: BIR Registration Consultation"
                                    required
                                >

                            </div>


                            <!-- DATE -->
                            <div class="request-field">

                                <label for="appointment_date">
                                    Preferred Date *
                                </label>

                                <input
                                    type="date"
                                    id="appointment_date"
                                    name="appointment_date"
                                    min="<?= date('Y-m-d') ?>"
                                    value="<?= htmlspecialchars($oldInput['appointment_date'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >

                            </div>


                            <!-- TIME -->
                            <div class="request-field">

                                <label for="appointment_time">
                                    Preferred Time *
                                </label>

                                <input
                                    type="time"
                                    id="appointment_time"
                                    name="appointment_time"
                                    value="<?= htmlspecialchars($oldInput['appointment_time'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >

                            </div>


                            <!-- APPOINTMENT TYPE -->
                            <div class="request-field full-width">

                                <label for="appointment_type">
                                    Appointment Type *
                                </label>

                                <select id="appointment_type"
                                        name="appointment_type"
                                        required>

                                    <option value="onsite"
                                        <?= ($oldInput['appointment_type'] ?? '') === 'onsite' ? 'selected' : '' ?>>
                                        On-site Appointment
                                    </option>

                                    <option value="online"
                                        <?= ($oldInput['appointment_type'] ?? '') === 'online' ? 'selected' : '' ?>>
                                        Online Meeting
                                    </option>

                                </select>

                            </div>


                            <!-- LOCATION -->
                            <div class="request-field full-width"
                                 id="locationField">

                                <label for="location">
                                    Preferred Location
                                </label>

                                <input
                                    type="text"
                                    id="location"
                                    name="location"
                                    maxlength="255"
                                    value="<?= htmlspecialchars($oldInput['location'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                    placeholder="Enter your preferred location"
                                >

                                <small>
                                    You may leave this blank if you do not have a preferred location.
                                </small>

                            </div>


                            <!-- NOTES -->
                            <div class="request-field full-width">

                                <label for="client_notes">
                                    Additional Notes
                                </label>

                                <textarea
                                    id="client_notes"
                                    name="client_notes"
                                    placeholder="Tell us if you have any special requests or concerns..."
                                ><?= htmlspecialchars($oldInput['client_notes'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

                            </div>

                        </div>


                        <div class="request-actions">

                            <a href="appointments.php" class="request-cancel">
                                Cancel
                            </a>

                            <button type="submit" class="request-submit">
                                Submit Request
                            </button>

                        </div>

                    </form>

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


<script>
const appointmentType = document.getElementById('appointment_type');
const locationField = document.getElementById('locationField');
const locationInput = document.getElementById('location');

function updateAppointmentFields() {
    if (appointmentType.value === 'online') {
        locationField.style.display = 'none';
        locationInput.value = '';
    } else {
        locationField.style.display = 'block';
    }
}

appointmentType.addEventListener('change', updateAppointmentFields);
updateAppointmentFields();
</script>

<script src="<?= $baseUrl ?>/public/assets/js/client-dashboard.js"></script>

</body>
</html>
