<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/functions.php';

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function require_login() {
    if (!is_logged_in()) {
        redirect(PUBLIC_URL . '/login.php');
    }
}

function require_role($role) {
    require_login();

    if ($_SESSION['user_role'] !== $role) {
        http_response_code(403);
        exit('Access denied. You are not authorized to view this page.');
    }
}