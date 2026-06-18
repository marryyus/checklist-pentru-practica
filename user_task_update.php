<?php
require_once 'init.php';
requireLogin();

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: user_dashboard.php');
    exit;
}

$user_task_id = (int)($_POST['user_task_id'] ?? 0);
$comment      = trim($_POST['comment'] ?? '');

$sql = "
    SELECT ut.id, ut.workday_id, ut.photo_path, ut.comment AS old_comment, w.closed
    FROM user_tasks ut
    JOIN workdays w ON ut.workday_id = w.id
    WHERE ut.id = ? AND ut.user_id = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param('ii', $user_task_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$taskRow = $result->fetch_assoc();
$stmt->close();

if (!$taskRow) {
    header('Location: user_dashboard.php');
    exit;
}

if ((int)$taskRow['closed'] === 1) {
    header('Location: user_dashboard.php');
    exit;
}

$existing_photo   = $taskRow['photo_path'];
$existing_comment = trim($taskRow['comment']);

// $hasPhoto = !empty($existing_photo) || !empty($_FILES['photo']['name']);

// if (!$hasPhoto || $comment === '') {
//     header('Location: user_dashboard.php?err=first_missing');
//     exit;
// }


$photo_path = $existing_photo;

if (!empty($_FILES['photo']['name'])) {
    $fileTmpPath = $_FILES['photo']['tmp_name'];
    $fileName    = $_FILES['photo']['name'];
    $fileType    = $_FILES['photo']['type'];
    $fileError   = $_FILES['photo']['error'];

$allowedTypes = [
    'image/jpeg',
    'image/jpg',
    'image/png',
    'image/gif',
    'image/bmp',
    'image/x-ms-bmp',
    'image/tiff',
    'image/x-tiff',
    'image/webp',
    'image/avif',
    'image/heic',
    'image/heif',
    'image/svg+xml',
    'image/x-icon',
    'image/vnd.microsoft.icon'
];

    if ($fileError === UPLOAD_ERR_OK && in_array($fileType, $allowedTypes)) {

        $ext = pathinfo($fileName, PATHINFO_EXTENSION);
        $newName = 'task_' . $user_task_id . '_' . time() . '.' . $ext;

        $uploadDir = 'uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $destPath = $uploadDir . $newName;

        if (move_uploaded_file($fileTmpPath, $destPath)) {
            $photo_path = $destPath;
        }
    }
}

$now = date('Y-m-d H:i:s');

$stmt = $conn->prepare("
    UPDATE user_tasks
    SET status = 'completat',
        comment = ?,
        photo_path = ?,
        updated_at = ?
    WHERE id = ? AND user_id = ?
");
$stmt->bind_param('sssii', $comment, $photo_path, $now, $user_task_id, $user_id);
$stmt->execute();
$stmt->close();

header('Location: user_dashboard.php?ok=1');
exit;
