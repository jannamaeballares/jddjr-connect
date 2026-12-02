
<?php
require_once __DIR__ . '/../app/includes/auth.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/functions.php';

require_role('client');

$userId = (int) $_SESSION['user_id'];
$baseUrl = '/jddjr-connect';
$errorMessage = '';

$stmt = $pdo->prepare(
    "SELECT id, application_number, service_type
     FROM applications
     WHERE user_id = ?
     ORDER BY submitted_at DESC"
);
$stmt->execute([$userId]);
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'] ?? '', $token)
    ) {
        $errorMessage = 'Your session has expired. Please refresh the page.';

    } else {

        $applicationId = filter_input(
            INPUT_POST,
            'application_id',
            FILTER_VALIDATE_INT
        );

        $documentName = trim($_POST['document_name'] ?? '');

        // Confirm application belongs to logged-in client
        $check = $pdo->prepare(
            "SELECT id
             FROM applications
             WHERE id = ? AND user_id = ?
             LIMIT 1"
        );
        $check->execute([$applicationId, $userId]);

        $application = $check->fetch();

        if (!$application) {
            $errorMessage = 'Please select one of your own applications.';

        } elseif ($documentName === '' || mb_strlen($documentName) > 150) {
            $errorMessage = 'Please enter a valid document name.';

        } elseif (!isset($_FILES['document'])) {
            $errorMessage = 'Please choose a document to upload.';

        } elseif ($_FILES['document']['error'] !== UPLOAD_ERR_OK) {
            $errorMessage = 'The upload failed. Please try again.';

        } else {

            $file = $_FILES['document'];
            $maxSize = 5 * 1024 * 1024;

            $allowedTypes = [
                'pdf'  => ['application/pdf'],
                'jpg'  => ['image/jpeg'],
                'jpeg' => ['image/jpeg'],
                'png'  => ['image/png'],
                'doc'  => ['application/msword'],
                'docx' => [
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
                ]
            ];

            $extension = strtolower(
                pathinfo($file['name'], PATHINFO_EXTENSION)
            );

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($file['tmp_name']);

            if ($file['size'] > $maxSize) {
                $errorMessage = 'The file is too large. Maximum size is 5 MB.';

            } elseif (!isset($allowedTypes[$extension]) ||
                      !in_array($mimeType, $allowedTypes[$extension], true)) {
                $errorMessage = 'Invalid file type. Please upload PDF, JPG, PNG, DOC, or DOCX.';

            } else {

                $storageDirectory = dirname(__DIR__) . '/storage/documents/';

                if (
                    !is_dir($storageDirectory) &&
                    !mkdir($storageDirectory, 0750, true)
                ) {
                    $errorMessage = 'Unable to prepare the document storage folder.';
                } else {

                    $storedName = bin2hex(random_bytes(24)) . '.' . $extension;
                    $destination = $storageDirectory . $storedName;

                    if (!move_uploaded_file($file['tmp_name'], $destination)) {
                        $errorMessage = 'Unable to save the uploaded document.';

                    } else {

                        try {

                            $stmt = $pdo->prepare(
                                "INSERT INTO documents
                                (
                                    user_id,
                                    application_id,
                                    document_name,
                                    original_name,
                                    stored_name,
                                    mime_type,
                                    file_size,
                                    document_type
                                )
                                VALUES (?, ?, ?, ?, ?, ?, ?, 'requirement')"
                            );

                            $stmt->execute([
                                $userId,
                                $applicationId,
                                $documentName,
                                basename($file['name']),
                                $storedName,
                                $mimeType,
                                $file['size']
                            ]);

                            header('Location: documents.php?success=1');
                            exit();

                        } catch (PDOException $e) {

                            // Remove saved file if database insertion fails
                            if (is_file($destination)) {
                                unlink($destination);
                            }

                            error_log('Document database insert error: ' . $e->getMessage());
                            $errorMessage = 'Unable to save document information. Please try again.';
                        }
                    }
                }
            }
        }
    }
}

$userName = $_SESSION['user_name'] ?? 'Client';
$initial = strtoupper(substr($userName, 0, 1));
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Upload Document | JDDJR Connect</title>

<link rel="stylesheet"
      href="<?= $baseUrl ?>/public/assets/css/client-dashboard.css?v=20261201">

<style>
.upload-page {
    padding: 22px 18px 40px;
}
.upload-card {
    max-width: 600px;
    background: #fff;
    border: 1px solid #dce5ef;
    border-radius: 10px;
    padding: 22px;
    box-shadow: 0 2px 3px rgba(15,23,42,.06);
}
.upload-card h1 {
    font-size: 18px;
    margin: 0 0 6px;
}
.upload-card > p {
    color: #64748b;
    font-size: 11px;
    margin: 0 0 22px;
}
.upload-field {
    margin-bottom: 17px;
}
.upload-field label {
    display: block;
    font-size: 11px;
    font-weight: 700;
    margin-bottom: 8px;
}
.upload-field input,
.upload-field select {
    width: 100%;
    padding: 11px;
    border: 1px solid #dce5ef;
    border-radius: 8px;
    background: #fff;
    font-size: 12px;
}
.upload-field input[type="file"] {
    padding: 9px;
}
.upload-help {
    display: block;
    color: #64748b;
    font-size: 10px;
    margin-top: 7px;
}
.upload-actions {
    display: flex;
    gap: 10px;
    margin-top: 22px;
}
.upload-submit,
.upload-cancel {
    padding: 10px 15px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
}
.upload-submit {
    background: #2864ed;
    color: #fff;
    border: none;
}
.upload-cancel {
    background: #f1f5f9;
    color: #334155;
    border: 1px solid #dce5ef;
}
.upload-error {
    padding: 11px;
    margin-bottom: 15px;
    border-radius: 8px;
    background: #fee2e2;
    color: #991b1b;
    font-size: 11px;
}
</style>
</head>

<body>

<div class="dashboard-layout">

    <aside class="sidebar">

        <div class="sidebar-brand">
            <div class="brand-icon">J</div>
            <span>JDDJR <strong>Connect</strong></span>
        </div>

        <nav class="sidebar-menu">
            <a href="dashboard.php" class="menu-link">
                <svg><use href="#icon-grid"/></svg><span>Dashboard</span>
            </a>
            <a href="applications.php" class="menu-link">
                <svg><use href="#icon-file"/></svg><span>Applications</span>
            </a>
            <a href="documents.php" class="menu-link active">
                <svg><use href="#icon-folder"/></svg><span>Documents</span>
            </a>
            <a href="appointments.php" class="menu-link">
                <svg><use href="#icon-calendar"/></svg><span>Appointments</span>
            </a>
            <a href="billing.php" class="menu-link">
                <svg><use href="#icon-card"/></svg><span>Billing</span>
            </a>
            <a href="feedback.php" class="menu-link">
                <svg><use href="#icon-star"/></svg><span>My Feedback</span>
            </a>
            <a href="notifications.php" class="menu-link">
                <svg><use href="#icon-bell"/></svg><span>Notifications</span>
            </a>
            <a href="profile.php" class="menu-link">
                <svg><use href="#icon-user"/></svg><span>My Profile</span>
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


    <main class="main-content">

        <header class="topbar">
            <div class="page-heading">Upload Document</div>

            <div class="topbar-actions">
                <div id="currentDateTime"></div>
                <button type="button" id="themeToggle" class="icon-button">
                    <svg><use href="#icon-moon"/></svg>
                </button>
                <a href="notifications.php" class="icon-button">
                    <svg><use href="#icon-bell"/></svg>
                </a>
                <div class="profile-menu">
                    <div class="profile-avatar">
                        <?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <span><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </div>
        </header>


        <section class="upload-page">

            <div class="upload-card">

                <h1>Upload Document</h1>
                <p>Submit a requirement for one of your applications.</p>

                <?php if ($errorMessage): ?>
                    <div class="upload-error">
                        <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($applications)): ?>

                    <p>You need to submit an application before uploading documents.</p>

                    <a href="applications.php" class="upload-cancel">
                        Back to Applications
                    </a>

                <?php else: ?>

                    <form method="POST"
                          action="document-upload.php"
                          enctype="multipart/form-data">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= e(csrf_token()) ?>">

                        <div class="upload-field">

                            <label for="application_id">Select Application</label>

                            <select id="application_id"
                                    name="application_id"
                                    required>

                                <option value="">Choose an application</option>

                                <?php foreach ($applications as $application): ?>

                                    <option value="<?= (int) $application['id'] ?>"
                                        <?= isset($_POST['application_id']) &&
                                            (int) $_POST['application_id'] === (int) $application['id']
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


                        <div class="upload-field">

                            <label for="document_name">Document Name</label>

                            <input type="text"
                                   id="document_name"
                                   name="document_name"
                                   maxlength="150"
                                   placeholder="Example: Valid ID"
                                   value="<?= htmlspecialchars($_POST['document_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                   required>

                        </div>


                        <div class="upload-field">

                            <label for="document">Choose File</label>

                            <input type="file"
                                   id="document"
                                   name="document"
                                   accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                                   required>

                            <small class="upload-help">
                                Accepted formats: PDF, JPG, JPEG, PNG, DOC, DOCX.
                                Maximum file size: 5 MB.
                            </small>

                        </div>


                        <div class="upload-actions">

                            <a href="documents.php" class="upload-cancel">
                                Cancel
                            </a>

                            <button type="submit" class="upload-submit">
                                Upload Document
                            </button>

                        </div>

                    </form>

                <?php endif; ?>

            </div>

        </section>

    </main>

</div>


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
