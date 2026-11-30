<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(PUBLIC_URL . '/register.php');
}

verify_csrf();

$name = trim($_POST['name'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

if (
    !is_string($name) ||
    !is_string($email) ||
    !is_string($password) ||
    !is_string($confirm_password)
) {
    exit('Invalid registration information.');
}

if ($name === '' || strlen($name) > 150) {
    exit('Please enter a valid full name.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
    exit('Please enter a valid email address.');
}

if (strlen($password) < 10) {
    exit('Password must contain at least 10 characters.');
}

if ($password !== $confirm_password) {
    exit('Passwords do not match.');
}

try {
    $check = $pdo->prepare(
        "SELECT id FROM users WHERE email = ?"
    );
    $check->execute([$email]);

    if ($check->fetch()) {
        exit('This email address is already registered.');
    }

    $hashed_password = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    $stmt = $pdo->prepare(
        "INSERT INTO users (name, email, password, role)
         VALUES (?, ?, ?, 'client')"
    );

    $stmt->execute([
        $name,
        $email,
        $hashed_password
    ]);

    redirect(PUBLIC_URL . '/login.php?registered=1');

} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Registration failed. Please try again later.');
}