<?php

$timeout = 365 * 24 * 60 * 60;

ini_set('session.gc_maxlifetime', $timeout);
ini_set('session.cookie_lifetime', $timeout);

session_start();

require_once 'config.php';
require_once 'functions.php';

if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_token'])) {

    $token = $_COOKIE['remember_token'];

    $stmt = $conn->prepare(
        "SELECT id, name, role FROM users WHERE remember_token = ?"
    );
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $stmt->bind_result($id, $name, $role);

    if ($stmt->fetch()) {
        $_SESSION['user_id']   = $id;
        $_SESSION['user_name'] = $name;
        $_SESSION['role']      = $role;
    }

    $stmt->close();
}
