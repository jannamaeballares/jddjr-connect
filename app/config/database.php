
<?php

$host = "127.0.0.1";
$port = 3306; // Change if your XAMPP uses another port
$dbname = "jddjr_connect";
$username = "root";
$password = ""; // Your MySQL password

try {

    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $pdo->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

} catch (PDOException $e) {

    error_log("Database Connection Error: " . $e->getMessage());

    http_response_code(500);
    exit("Unable to connect to the database. Please check your configuration.");

}
