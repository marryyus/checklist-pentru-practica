<?php


require_once 'config.php'; 

date_default_timezone_set('Europe/Bucharest');

$yesterday = date('Y-m-d', strtotime('-1 day'));

$stmt = $conn->prepare("SELECT id FROM workdays WHERE work_date = ? AND closed = 0");
$stmt->bind_param('s', $yesterday);
$stmt->execute();
$stmt->bind_result($workday_id);

if ($stmt->fetch()) {
    $stmt->close();

    $stmt = $conn->prepare("
        UPDATE user_tasks
        SET status = 'necompletat'
        WHERE workday_id = ? AND status = 'asteptare'
    ");
    $stmt->bind_param('i', $workday_id);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("UPDATE workdays SET closed = 1 WHERE id = ?");
    $stmt->bind_param('i', $workday_id);
    $stmt->execute();
    $stmt->close();
} else {
    $stmt->close();
}

$conn->query("TRUNCATE TABLE user_subcategories");
