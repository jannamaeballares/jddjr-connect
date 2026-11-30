<?php

require_once __DIR__ . '/../app/includes/auth.php';

require_role('admin');

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | JDDJR Connect</title>
    <link rel="stylesheet" href="../public/assets/css/style.css">
</head>
<body>

<main class="container">

    <h1>Admin Dashboard</h1>

    <p>Welcome, <?= e($_SESSION['user_name']) ?>!</p>

    <p>You are logged in as an administrator.</p>

    <a href="../app/auth/logout.php" class="btn">
        Logout
    </a>

</main>

</body>
</html>