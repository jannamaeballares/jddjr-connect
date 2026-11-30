
<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/google.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

function google_response($success, $message, $redirect = null, $status = 200)
{
    http_response_code($status);

    echo json_encode([
        'success' => $success,
        'message' => $message,
        'redirect' => $redirect
    ]);

    exit;
}

// Only accept POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    google_response(false, 'Invalid request.', null, 405);
}

// Check CSRF token.
$csrfToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($csrfToken) ||
    !hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)
) {
    google_response(false, 'Your session expired. Please refresh the page.', null, 419);
}

// Get Google's ID token.
$idToken = $_POST['credential'] ?? '';

if (!is_string($idToken) || $idToken === '') {
    google_response(false, 'Google credential is missing.', null, 400);
}

// Load Composer autoloader.
$autoloadPath = __DIR__ . '/../../vendor/autoload.php';

if (!file_exists($autoloadPath)) {
    google_response(false, 'Google authentication library is missing.', null, 500);
}

require_once $autoloadPath;

try {

    // Verify the Google ID token.
    $googleClient = new Google\Client([
        'client_id' => GOOGLE_CLIENT_ID
    ]);

    $payload = $googleClient->verifyIdToken($idToken);

    if (!$payload) {
        google_response(false, 'Google account verification failed.', null, 401);
    }

    $googleId = $payload['sub'] ?? '';
    $email = strtolower(trim($payload['email'] ?? ''));
    $name = trim($payload['name'] ?? '');

    $emailVerified = filter_var(
        $payload['email_verified'] ?? false,
        FILTER_VALIDATE_BOOLEAN
    );

    if (
        !is_string($googleId) ||
        $googleId === '' ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        !$emailVerified
    ) {
        google_response(false, 'Your Google email must be verified.', null, 401);
    }

    // Check if this Google account is already linked.
    $stmt = $pdo->prepare(
        "SELECT id, name, email, role, status, google_id
         FROM users
         WHERE google_id = ?
         LIMIT 1"
    );

    $stmt->execute([$googleId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {

        // Check if the email already exists.
        $stmt = $pdo->prepare(
            "SELECT id, name, email, role, status, google_id
             FROM users
             WHERE email = ?
             LIMIT 1"
        );

        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {

            // Do not allow inactive accounts.
            if ($user['status'] !== 'active') {
                google_response(
                    false,
                    'Your account is inactive. Please contact the administrator.',
                    null,
                    403
                );
            }

            // Prevent linking another Google account.
            if (
                !empty($user['google_id']) &&
                $user['google_id'] !== $googleId
            ) {
                google_response(
                    false,
                    'This email is already linked to another Google account.',
                    null,
                    409
                );
            }

            // Link Google to the existing account.
            if (empty($user['google_id'])) {

                $stmt = $pdo->prepare(
                    "UPDATE users
                     SET google_id = ?
                     WHERE id = ? AND google_id IS NULL"
                );

                $stmt->execute([
                    $googleId,
                    $user['id']
                ]);

                // Check whether another request linked it first.
                if ($stmt->rowCount() === 0) {
                    $stmt = $pdo->prepare(
                        "SELECT google_id FROM users WHERE id = ?"
                    );

                    $stmt->execute([$user['id']]);
                    $currentGoogleId = $stmt->fetchColumn();

                    if ($currentGoogleId !== $googleId) {
                        google_response(
                            false,
                            'This account is already linked to another Google account.',
                            null,
                            409
                        );
                    }
                }
            }

        } else {

            // Create a new client account.
            // Require privacy policy acceptance before creating a new account.
$privacyAgreement = $_POST['privacy_agreement'] ?? '';

if ($privacyAgreement !== '1') {
    google_response(
        false,
        'No account was found. Please register first and accept the Data Privacy Policy.',
        null,
        403
    );
}
            if ($name === '') {
                $name = 'Google User';
            }

            if (mb_strlen($name, 'UTF-8') > 150) {
                $name = mb_substr($name, 0, 150, 'UTF-8');
            }

            $stmt = $pdo->prepare(
                "INSERT INTO users
                 (name, email, password, google_id, role, status)
                 VALUES (?, ?, NULL, ?, 'client', 'active')"
            );

            $stmt->execute([
                $name,
                $email,
                $googleId
            ]);

            $newUserId = $pdo->lastInsertId();

            $stmt = $pdo->prepare(
                "SELECT id, name, email, role, status
                 FROM users
                 WHERE id = ?
                 LIMIT 1"
            );

            $stmt->execute([$newUserId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    }

    // Final account status check.
    if (!$user || $user['status'] !== 'active') {
        google_response(
            false,
            'Your account is inactive. Please contact the administrator.',
            null,
            403
        );
    }

    // Create a secure login session.
    session_regenerate_id(true);

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_role'] = $user['role'];

    // Redirect according to account role.
    if ($user['role'] === 'admin') {
        google_response(
            true,
            'Login successful.',
            APP_URL . '/admin/dashboard.php'
        );
    }

    google_response(
        true,
        'Login successful.',
        APP_URL . '/client/dashboard.php'
    );

} catch (PDOException $e) {

    error_log('Google login database error: ' . $e->getMessage());

    google_response(
        false,
        'Unable to complete Google sign-in. Please try again.',
        null,
        500
    );

} catch (Throwable $e) {

    error_log('Google authentication error: ' . $e->getMessage());

    google_response(
        false,
        'Google sign-in failed. Please try again.',
        null,
        500
    );
}
