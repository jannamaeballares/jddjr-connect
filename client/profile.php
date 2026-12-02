
<?php
require_once __DIR__ . '/../app/includes/auth.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/functions.php';

require_role('client');

$userId = (int) $_SESSION['user_id'];
$baseUrl = '/jddjr-connect';

$successMessage = '';
$errorMessage = '';

// SAVE PROFILE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'] ?? '', $token)
    ) {
        $errorMessage = 'Your session has expired. Please refresh the page.';
    } else {

        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $businessName = trim($_POST['business_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if ($firstName === '' || $lastName === '') {
            $errorMessage = 'Please enter your first and last name.';

        } elseif (
            mb_strlen($firstName) > 100 ||
            mb_strlen($lastName) > 100 ||
            mb_strlen($businessName) > 150 ||
            mb_strlen($phone) > 30
        ) {
            $errorMessage = 'Some information is too long. Please check your entries.';

        } else {

            $fullName = $firstName . ' ' . $lastName;

            try {

                $stmt = $pdo->prepare(
                    "UPDATE users
                     SET name = ?,
                         business_name = ?,
                         phone = ?,
                         address = ?
                     WHERE id = ? AND role = 'client'"
                );

                $stmt->execute([
                    $fullName,
                    $businessName ?: null,
                    $phone ?: null,
                    $address ?: null,
                    $userId
                ]);

                $_SESSION['user_name'] = $fullName;

                $successMessage = 'Your profile has been updated successfully.';

            } catch (PDOException $e) {

                error_log('Profile update error: ' . $e->getMessage());

                $errorMessage = 'Unable to update your profile. Please try again.';
            }
        }
    }
}


// GET CLIENT INFORMATION
try {

    $stmt = $pdo->prepare(
        "SELECT id, name, email, role, status,
                business_name, phone, address
         FROM users
         WHERE id = ? AND role = 'client'
         LIMIT 1"
    );

    $stmt->execute([$userId]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        http_response_code(404);
        exit('Client account not found.');
    }

} catch (PDOException $e) {

    error_log('Profile loading error: ' . $e->getMessage());

    http_response_code(500);
    exit('Unable to load your profile.');
}


// SPLIT FULL NAME
$nameParts = preg_split('/\s+/', trim($user['name']));

if (count($nameParts) > 1) {
    $lastName = array_pop($nameParts);
    $firstName = implode(' ', $nameParts);
} else {
    $firstName = $user['name'];
    $lastName = '';
}

$initial = strtoupper(substr($firstName, 0, 1));

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile | JDDJR Connect</title>

    <link rel="stylesheet"
          href="<?= $baseUrl ?>/public/assets/css/client-dashboard.css?v=20261201">

    <style>

        * {
            box-sizing: border-box;
        }

        .profile-page-content {
            padding: 22px 18px 40px;
            max-width: 1050px;
        }

        .profile-page-heading {
            margin-bottom: 18px;
        }

        .profile-page-heading h1 {
            font-size: 18px;
            margin: 0 0 5px;
        }

        .profile-page-heading p {
            font-size: 11px;
            color: #64748b;
            margin: 0;
        }

        .profile-summary-card,
        .profile-form-card {
            background: #fff;
            border: 1px solid #dce5ef;
            border-radius: 10px;
            box-shadow: 0 2px 3px rgba(15, 23, 42, .06);
            max-width: 500px;
        }

        .profile-summary-card {
            padding: 18px;
            display: flex;
            align-items: center;
            gap: 13px;
            margin-bottom: 17px;
        }

        .profile-avatar-large {
            width: 47px;
            height: 47px;
            border-radius: 50%;
            background: #e9efff;
            color: #2864ed;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 17px;
            font-weight: 700;
            flex-shrink: 0;
        }

        .profile-summary-info h2 {
            font-size: 13px;
            margin: 0 0 5px;
        }

        .profile-summary-info p {
            color: #64748b;
            font-size: 11px;
            margin: 0;
        }

        .profile-form-card {
            padding: 18px;
        }

        .profile-form-header {
            margin-bottom: 20px;
        }

        .profile-form-header h2 {
            font-size: 13px;
            margin: 0 0 7px;
        }

        .profile-form-header p {
            font-size: 11px;
            color: #64748b;
            margin: 0;
        }

        .profile-form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 17px 12px;
        }

        .profile-field {
            min-width: 0;
        }

        .profile-field.full-width {
            grid-column: 1 / -1;
        }

        .profile-field label {
            display: block;
            font-size: 10px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .profile-field label span {
            color: #64748b;
            font-weight: 400;
        }

        .profile-input-wrap {
            display: flex;
            align-items: center;
            border: 1px solid #dce5ef;
            border-radius: 8px;
            min-height: 36px;
            padding: 0 10px;
            background: #fff;
        }

        .profile-input-wrap:focus-within {
            border-color: #2864ed;
            box-shadow: 0 0 0 2px rgba(40, 100, 237, .10);
        }

        .profile-input-icon {
            color: #64748b;
            font-size: 13px;
            margin-right: 9px;
            flex-shrink: 0;
        }

        .profile-input-wrap input,
        .profile-input-wrap textarea {
            width: 100%;
            border: none;
            outline: none;
            background: transparent;
            font-family: inherit;
            font-size: 11px;
            color: #334155;
            padding: 9px 0;
        }

        .profile-input-wrap textarea {
            resize: vertical;
            min-height: 55px;
        }

        .profile-input-wrap.address-wrap {
            align-items: flex-start;
        }

        .address-wrap .profile-input-icon {
            padding-top: 10px;
        }

        .profile-save-button {
            margin-top: 16px;
            background: #2864ed;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 9px 14px;
            font-size: 10px;
            font-weight: 700;
            cursor: pointer;
        }

        .profile-save-button:hover {
            background: #1d4ed8;
        }

        .profile-alert {
            max-width: 500px;
            padding: 11px 13px;
            border-radius: 8px;
            font-size: 11px;
            margin-bottom: 15px;
        }

        .profile-alert.success {
            color: #166534;
            background: #dcfce7;
            border: 1px solid #bbf7d0;
        }

        .profile-alert.error {
            color: #991b1b;
            background: #fee2e2;
            border: 1px solid #fecaca;
        }

        @media (max-width: 550px) {

            .profile-page-content {
                padding: 18px 12px;
            }

            .profile-form-grid {
                grid-template-columns: 1fr;
            }

            .profile-field.full-width {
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


        <!-- NAVIGATION -->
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

            <a href="appointments.php" class="menu-link">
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

            <a href="profile.php"
               class="menu-link active"
               aria-current="page">

                <svg><use href="#icon-user"/></svg>
                <span>My Profile</span>

            </a>

        </nav>


        <!-- SIGN OUT AT BOTTOM -->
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


        <!-- TOP BAR -->
        <header class="topbar">

            <div class="page-heading">
                My Profile
            </div>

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
                        <?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?>
                    </span>

                </div>

            </div>

        </header>


        <!-- PROFILE PAGE -->
        <section class="profile-page-content">

            <div class="profile-page-heading">

                <h1>My Profile</h1>

                <p>
                    Manage your personal and business contact details.
                </p>

            </div>


            <!-- PROFILE SUMMARY -->
            <div class="profile-summary-card">

                <div class="profile-avatar-large">
                    <?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?>
                </div>

                <div class="profile-summary-info">

                    <h2>
                        <?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?>
                    </h2>

                    <p>
                        &#9993;
                        <?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?>
                    </p>

                </div>

            </div>


            <!-- SUCCESS MESSAGE -->
            <?php if ($successMessage !== ''): ?>

                <div class="profile-alert success">
                    <?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?>
                </div>

            <?php endif; ?>


            <!-- ERROR MESSAGE -->
            <?php if ($errorMessage !== ''): ?>

                <div class="profile-alert error">
                    <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
                </div>

            <?php endif; ?>


            <!-- CONTACT INFORMATION -->
            <div class="profile-form-card">

                <div class="profile-form-header">

                    <h2>Contact Information</h2>

                    <p>Update your profile details below.</p>

                </div>


                <form method="POST" action="profile.php">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e(csrf_token()) ?>">


                    <div class="profile-form-grid">


                        <!-- FIRST NAME -->
                        <div class="profile-field">

                            <label for="first_name">
                                First Name
                            </label>

                            <div class="profile-input-wrap">

                                <span class="profile-input-icon">&#9817;</span>

                                <input
                                    type="text"
                                    id="first_name"
                                    name="first_name"
                                    value="<?= htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8') ?>"
                                    maxlength="100"
                                    required
                                >

                            </div>

                        </div>


                        <!-- LAST NAME -->
                        <div class="profile-field">

                            <label for="last_name">
                                Last Name
                            </label>

                            <div class="profile-input-wrap">

                                <span class="profile-input-icon">&#9817;</span>

                                <input
                                    type="text"
                                    id="last_name"
                                    name="last_name"
                                    value="<?= htmlspecialchars($lastName, ENT_QUOTES, 'UTF-8') ?>"
                                    maxlength="100"
                                    required
                                >

                            </div>

                        </div>


                        <!-- BUSINESS NAME -->
                        <div class="profile-field full-width">

                            <label for="business_name">
                                Business Name <span>(optional)</span>
                            </label>

                            <div class="profile-input-wrap">

                                <span class="profile-input-icon">&#127970;</span>

                                <input
                                    type="text"
                                    id="business_name"
                                    name="business_name"
                                    value="<?= htmlspecialchars($user['business_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                    maxlength="150"
                                    placeholder="Your Business Name"
                                >

                            </div>

                        </div>


                        <!-- PHONE -->
                        <div class="profile-field full-width">

                            <label for="phone">
                                Phone Number
                            </label>

                            <div class="profile-input-wrap">

                                <span class="profile-input-icon">&#9742;</span>

                                <input
                                    type="tel"
                                    id="phone"
                                    name="phone"
                                    value="<?= htmlspecialchars($user['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                    maxlength="30"
                                    placeholder="09XXXXXXXXX"
                                >

                            </div>

                        </div>


                        <!-- ADDRESS -->
                        <div class="profile-field full-width">

                            <label for="address">
                                Address
                            </label>

                            <div class="profile-input-wrap address-wrap">

                                <span class="profile-input-icon">&#9906;</span>

                                <textarea
                                    id="address"
                                    name="address"
                                    placeholder="Enter your complete address"
                                ><?= htmlspecialchars($user['address'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

                            </div>

                        </div>


                    </div>


                    <button type="submit" class="profile-save-button">
                        &#128190; Save Changes
                    </button>

                </form>

            </div>

        </section>

    </main>

</div>


<!-- SVG ICON COLLECTION -->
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


<script src="<?= $baseUrl ?>/public/assets/js/client-dashboard.js"></script>

</body>
</html>
