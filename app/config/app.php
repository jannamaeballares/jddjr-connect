<?php

define('APP_URL', '/jddjr-connect');
define('PUBLIC_URL', APP_URL . '/public');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}