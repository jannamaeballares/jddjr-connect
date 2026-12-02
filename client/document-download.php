
<?php
require_once __DIR__ . '/../app/includes/auth.php';
require_once __DIR__ . '/../app/config/database.php';

require_role('client');

$userId = (int) $_SESSION['user_id'];

$documentId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$documentId || $documentId < 1) {
    http_response_code(400);
    exit('Invalid document request.');
}

// Only retrieve documents belonging to this client
$stmt = $pdo->prepare(
    "SELECT d.*
     FROM documents d
     INNER JOIN applications a ON a.id = d.application_id
     WHERE d.id = ?
       AND d.user_id = ?
       AND a.user_id = ?
     LIMIT 1"
);

$stmt->execute([$documentId, $userId, $userId]);

$document = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$document) {
    http_response_code(404);
    exit('Document not found or access denied.');
}

// Locate file outside the public folder
$storageDirectory = dirname(__DIR__) . '/storage/documents/';
$storedName = basename($document['stored_name']);
$filePath = $storageDirectory . $storedName;

if (!is_file($filePath)) {
    http_response_code(404);
    exit('The document file could not be found.');
}

// Use the stored MIME type and safe download filename
$mimeType = $document['mime_type'] ?: 'application/octet-stream';

$downloadName = str_replace(
    ["\r", "\n", '"', '\\'],
    '',
    $document['original_name']
);

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($filePath));
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');

readfile($filePath);
exit;
