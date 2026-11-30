
<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(PUBLIC_URL . '/login.php');
}

verify_csrf();

$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';

if (!is_string($email) || !is_string($password)) {
    redirect(PUBLIC_URL . '/login.php?error=invalid');
}

$stmt = $pdo->prepare(
    "SELECT id, name, email, password, role, status
     FROM users
     WHERE email = ?
     LIMIT 1"
);

$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (
    !$user ||
    !password_verify($password, $user['password']) ||
    $user['status'] !== 'active'
) {
    redirect(PUBLIC_URL . '/login.php?error=invalid');
}

// Prevent session fixation.
session_regenerate_id(true);

// Save account information in the session.
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_name'] = $user['name'];
$_SESSION['user_role'] = $user['role'];

// Redirect based on account role.
if ($user['role'] === 'admin') {
    redirect(APP_URL . '/admin/dashboard.php');
}

redirect(APP_URL . '/client/dashboard.php');
