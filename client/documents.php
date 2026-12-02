
<?php
require_once __DIR__ . '/../app/includes/auth.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/functions.php';

require_role('client');

$userId = (int) $_SESSION['user_id'];
$baseUrl = '/jddjr-connect';

$selectedApplication = filter_input(
    INPUT_GET,
    'application_id',
    FILTER_VALIDATE_INT
);

if (!$selectedApplication || $selectedApplication < 1) {
    $selectedApplication = null;
}

// Get only this client's applications
$stmt = $pdo->prepare(
    "SELECT id, application_number, service_type, title
     FROM applications
     WHERE user_id = ?
     ORDER BY submitted_at DESC"
);
$stmt->execute([$userId]);
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Check that the selected application belongs to this client
if ($selectedApplication !== null) {
    $check = $pdo->prepare(
        "SELECT id FROM applications
         WHERE id = ? AND user_id = ?
         LIMIT 1"
    );
    $check->execute([$selectedApplication, $userId]);

    if (!$check->fetch()) {
        $selectedApplication = null;
    }
}

// Get uploaded requirements
$sql = "
    SELECT d.*, a.application_number, a.service_type
    FROM documents d
    INNER JOIN applications a ON a.id = d.application_id
    WHERE d.user_id = ?
      AND d.document_type = 'requirement'
";

$params = [$userId];

if ($selectedApplication !== null) {
    $sql .= " AND d.application_id = ?";
    $params[] = $selectedApplication;
}

$sql .= " ORDER BY d.uploaded_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$uploadedDocuments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get completed documents
$sql = "
    SELECT d.*, a.application_number, a.service_type
    FROM documents d
    INNER JOIN applications a ON a.id = d.application_id
    WHERE d.user_id = ?
      AND d.document_type = 'completed'
";

$params = [$userId];

if ($selectedApplication !== null) {
    $sql .= " AND d.application_id = ?";
    $params[] = $selectedApplication;
}

$sql .= " ORDER BY d.uploaded_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$completedDocuments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$successMessage = '';
if (isset($_GET['success'])) {
    $successMessage = 'Your document was uploaded successfully.';
}

$errorMessage = '';
if (isset($_GET['error'])) {
    $errorMessage = 'The document could not be uploaded. Please try again.';
}

$userName = $_SESSION['user_name'] ?? 'Client';
$initial = strtoupper(substr($userName, 0, 1));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Documents | JDDJR Connect</title>

    <link rel="stylesheet"
          href="<?= $baseUrl ?>/public/assets/css/client-dashboard.css?v=20261201">

    <style>
        .documents-page {
            padding: 22px 18px 40px;
        }

        .documents-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 14px;
            margin-bottom: 22px;
        }

        .documents-heading h1 {
            font-size: 18px;
            margin: 0 0 5px;
        }

        .documents-heading p {
            color: #64748b;
            font-size: 11px;
            margin: 0;
        }

        .documents-actions {
            display: flex;
            align-items: center;
            gap: 9px;
            flex-wrap: wrap;
        }

        .application-filter {
            min-width: 150px;
            padding: 9px 12px;
            border: 1px solid #dce5ef;
            border-radius: 8px;
            background: #fff;
            font-size: 11px;
            color: #334155;
        }

        .upload-document-button {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 13px;
            border-radius: 8px;
            background: #2864ed;
            color: #fff;
            text-decoration: none;
            font-size: 11px;
            font-weight: 700;
        }

        .upload-document-button:hover {
            background: #1d4ed8;
        }

        .document-alert {
            padding: 11px 13px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: 11px;
        }

        .document-alert.success {
            color: #166534;
            background: #dcfce7;
        }

        .document-alert.error {
            color: #991b1b;
            background: #fee2e2;
        }

        .document-section {
            background: #fff;
            border: 1px solid #dce5ef;
            border-radius: 10px;
            box-shadow: 0 2px 3px rgba(15, 23, 42, .06);
            margin-bottom: 17px;
            overflow: hidden;
        }

        .document-section-header {
            padding: 18px 19px;
            font-size: 12px;
            font-weight: 700;
        }

        .document-empty {
            min-height: 88px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #64748b;
            font-size: 11px;
            padding: 20px;
            text-align: center;
        }

        .document-list {
            padding: 0 18px 14px;
        }

        .document-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            border-top: 1px solid #edf1f5;
            padding: 13px 2px;
        }

        .document-item-info {
            min-width: 0;
        }

        .document-item-info strong {
            display: block;
            font-size: 11px;
            margin-bottom: 5px;
            overflow-wrap: anywhere;
        }

        .document-item-info small {
            color: #64748b;
            font-size: 10px;
            display: block;
            line-height: 1.6;
        }

        .document-download {
            flex-shrink: 0;
            color: #2864ed;
            text-decoration: none;
            font-size: 10px;
            font-weight: 700;
        }

        .document-download:hover {
            text-decoration: underline;
        }

        @media (max-width: 600px) {
            .documents-page {
                padding: 16px 12px;
            }

            .documents-heading {
                align-items: flex-start;
            }

            .documents-actions {
                width: 100%;
            }

            .application-filter {
                flex: 1;
                min-width: 0;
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

            <a href="documents.php" class="menu-link active">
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

            <div class="page-heading">
                Documents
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
                        <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>
            </div>

        </header>


        <section class="documents-page">

            <div class="documents-heading">

                <div>
                    <h1>Documents</h1>
                    <p>Upload requirements and download completed documents.</p>
                </div>

                <div class="documents-actions">

                    <form method="GET" action="documents.php">

                        <select name="application_id"
                                class="application-filter"
                                onchange="this.form.submit()">

                            <option value="">All Applications</option>

                            <?php foreach ($applications as $application): ?>

                                <option
                                    value="<?= (int) $application['id'] ?>"
                                    <?= $selectedApplication === (int) $application['id'] ? 'selected' : '' ?>>

                                    <?= htmlspecialchars(
                                        $application['application_number'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </form>

                    <a href="document-upload.php"
                       class="upload-document-button">
                        &#8682; Upload Document
                    </a>

                </div>

            </div>


            <?php if ($successMessage): ?>
                <div class="document-alert success">
                    <?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <?php if ($errorMessage): ?>
                <div class="document-alert error">
                    <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>


            <!-- UPLOADED REQUIREMENTS -->
            <div class="document-section">

                <div class="document-section-header">
                    Uploaded Requirements
                </div>

                <?php if (empty($uploadedDocuments)): ?>

                    <div class="document-empty">
                        No documents uploaded yet.
                    </div>

                <?php else: ?>

                    <div class="document-list">

                        <?php foreach ($uploadedDocuments as $document): ?>

                            <div class="document-item">

                                <div class="document-item-info">

                                    <strong>
                                        <?= htmlspecialchars(
                                            $document['document_name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </strong>

                                    <small>
                                        <?= htmlspecialchars(
                                            $document['application_number'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                        ·
                                        <?= htmlspecialchars(
                                            $document['service_type'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </small>

                                    <small>
                                        Uploaded:
                                        <?= date(
                                            'M d, Y',
                                            strtotime($document['uploaded_at'])
                                        ) ?>
                                    </small>

                                </div>

                                <a class="document-download"
                                   href="document-download.php?id=<?= (int) $document['id'] ?>">
                                    Download
                                </a>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>


            <!-- COMPLETED DOCUMENTS -->
            <div class="document-section">

                <div class="document-section-header">
                    Completed Documents
                </div>

                <?php if (empty($completedDocuments)): ?>

                    <div class="document-empty">
                        No completed documents yet.
                    </div>

                <?php else: ?>

                    <div class="document-list">

                        <?php foreach ($completedDocuments as $document): ?>

                            <div class="document-item">

                                <div class="document-item-info">

                                    <strong>
                                        <?= htmlspecialchars(
                                            $document['document_name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </strong>

                                    <small>
                                        <?= htmlspecialchars(
                                            $document['application_number'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </small>

                                    <small>
                                        Available:
                                        <?= date(
                                            'M d, Y',
                                            strtotime($document['uploaded_at'])
                                        ) ?>
                                    </small>

                                </div>

                                <a class="document-download"
                                   href="document-download.php?id=<?= (int) $document['id'] ?>">
                                    Download
                                </a>

                            </div>

                        <?php endforeach; ?>

                    </div>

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

<script src="<?= $baseUrl ?>/public/assets/js/client-dashboard.js"></script>

</body>
</html>
