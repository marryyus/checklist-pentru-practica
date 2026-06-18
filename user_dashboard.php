<?php
require_once 'init.php';
requireLogin(); 

if (isAdmin()) {
    header('Location: admin_dashboard.php');
    exit;
}

$user_id = $_SESSION['user_id'];

$workday_id = getOrCreateWorkdayId($conn);

$stmt = $conn->prepare("SELECT COUNT(*) FROM user_tasks WHERE workday_id = ? AND user_id = ?");
$stmt->bind_param('ii', $workday_id, $user_id);
$stmt->execute();
$stmt->bind_result($cnt);
$stmt->fetch();
$stmt->close();



$sql = "
    SELECT ut.id AS user_task_id,
           ut.status,
           ut.comment,
           ut.photo_path,
           t.title,
           t.description,
           sc.name AS subcategory_name,
           c.name  AS category_name
    FROM user_tasks ut
    JOIN tasks t         ON ut.task_id = t.id
    JOIN subcategories sc ON t.subcategory_id = sc.id
    JOIN categories c     ON sc.category_id = c.id
    WHERE ut.workday_id = ? AND ut.user_id = ?
    ORDER BY c.name, sc.name, t.title
";
$stmt = $conn->prepare($sql);
$stmt->bind_param('ii', $workday_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$tasks_by_cat = [];
while ($row = $result->fetch_assoc()) {
    $cat = $row['category_name'];
    $sub = $row['subcategory_name'];
    $tasks_by_cat[$cat][$sub][] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="https://castelmimi.md/wp-content/uploads/2023/05/cropped-favicon-32x32.png"
        type="image/x-icon">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task-urile mele - F&B Checklist</title>
    <link rel="stylesheet" href="css/style.css?v=<?=time()?>">
</head>
<body>
<?php require_once 'navbar.php'; ?>

<div class="container">
    <h2>Task-urile mele pentru azi (<?php echo date('d.m.Y'); ?>)</h2>

    <?php if (empty($tasks_by_cat)): ?>
        <p>Nu ai încă task-uri pentru azi. Contactează administratorul.</p>
    <?php else: ?>
        <?php foreach ($tasks_by_cat as $cat_name => $subs): ?>
            <h3><?php echo htmlspecialchars($cat_name); ?></h3>
            <?php foreach ($subs as $sub_name => $tasks): ?>
                <h4 class="subcategory-dropdown">
                    <span class="dropdown-icon rotated">▼</span>
                    <?php echo htmlspecialchars($sub_name); ?>
                </h4>
                <div class="subcategory-tasks hidden">
                <?php foreach ($tasks as $task): ?>
                    <?php
$status_class = 'status-' . $task['status']; 
?>
<div class="task-card <?php echo htmlspecialchars($status_class); ?>">

                        <h5><?php echo htmlspecialchars($task['title']); ?></h5>
                        <?php if (!empty($task['description'])): ?>
                            <p><?php echo nl2br(htmlspecialchars($task['description'])); ?></p>
                        <?php endif; ?>

                        <p>Status: <strong><?php echo htmlspecialchars($task['status']); ?></strong></p>

                        <?php if (!empty($task['photo_path'])): ?>
                            <p>Poză curentă: <br>
                                <img src="<?php echo htmlspecialchars($task['photo_path']); ?>" alt="Poză task"
                                     class="task-image">
                            </p>
                        <?php endif; ?>

                        <?php if (!empty($task['comment'])): ?>
                            <p>Comentariu curent: <?php echo nl2br(htmlspecialchars($task['comment'])); ?></p>
                        <?php endif; ?>

                        <form action="user_task_update.php" method="post" enctype="multipart/form-data">
                            <input type="hidden" name="user_task_id"
                                   value="<?php echo (int)$task['user_task_id']; ?>">

                            <label>Poză (obligatorie):</label><br>
                            <input type="file" name="photo"><br><br>

                            <label>Comentariu (obligatoriu):</label><br>
                            <textarea name="comment" rows="2" cols="40"><?php
                                echo htmlspecialchars($task['comment'] ?? '');
                            ?></textarea><br><br>

                            <button type="submit" name="action" value="confirm">Confirma</button>
                        </form>
                    </div>
                <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
document.querySelectorAll('.subcategory-dropdown').forEach(header => {
    header.addEventListener('click', function(e) {
        e.preventDefault();
        const tasksContainer = this.nextElementSibling;
        const icon = this.querySelector('.dropdown-icon');
        
        tasksContainer.classList.toggle('hidden');
        icon.classList.toggle('rotated');
    });
    
    
});
</script>
</body>
</html>
