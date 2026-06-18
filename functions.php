<?php

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function requireAdmin() {
    if (!isLoggedIn() || !isAdmin()) {
        header('Location: login.php');
        exit;
    }
}

function getOrCreateWorkdayId($conn) {
    date_default_timezone_set('Europe/Bucharest'); 

    $today = date('Y-m-d');

    $stmt = $conn->prepare("SELECT id FROM workdays WHERE work_date = ?");
    $stmt->bind_param('s', $today);
    $stmt->execute();
    $stmt->bind_result($workday_id);
    if ($stmt->fetch()) {
        $stmt->close();
        return $workday_id;
    }
    $stmt->close();

    $start_time = '09:00:00';
    $end_time   = '02:00:00';
    $closed     = 0;

    $stmt = $conn->prepare(
        "INSERT INTO workdays (work_date, start_time, end_time, closed)
         VALUES (?, ?, ?, ?)"
    );
    $stmt->bind_param('sssi', $today, $start_time, $end_time, $closed);
    $stmt->execute();
    $new_id = $stmt->insert_id;
    $stmt->close();

    return $new_id;
}
