<?php
require_once 'init.php';
requireAdmin();

$workday_id = getOrCreateWorkdayId($conn);

$sql = "
    SELECT 
        ut.id AS user_task_id,
        ut.status,
        ut.comment,
        ut.photo_path,
        ut.created_at,
        ut.updated_at,
        u.name AS user_name,
        t.title,
        t.description,
        sc.name AS subcategory_name,
        c.name  AS category_name
    FROM user_tasks ut
    JOIN users u         ON ut.user_id = u.id
    JOIN tasks t         ON ut.task_id = t.id
    JOIN subcategories sc ON t.subcategory_id = sc.id
    JOIN categories c     ON sc.category_id = c.id
    WHERE ut.workday_id = ?
    ORDER BY c.name, sc.name, t.title, u.name
";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $workday_id);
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
    <title>Panou Admin - F&B Checklist</title>
    <link rel="stylesheet" href="css/style.css?v=<?=time()?>">
</head>
<body>
<?php require_once 'navbar.php'; ?>

<div class="container">
    <h2>Panou Admin F&B - Ziua curentă (<?php echo date('d.m.Y'); ?>)</h2>

    <?php if (empty($tasks_by_cat)): ?>
        <p>Nu există încă task-uri pentru ziua curentă.</p>
    <?php else: ?>
        <?php foreach ($tasks_by_cat as $cat_name => $subs): ?>
            <h3><?php echo htmlspecialchars($cat_name); ?></h3>
            <?php foreach ($subs as $sub_name => $tasks): ?>
                <h4 class="subcategory-dropdown" onclick="toggleSubcategory(this)">
                    <span class="dropdown-icon rotated">▼</span>
                    <?php echo htmlspecialchars($sub_name); ?>
                </h4>
                <div class="subcategory-tasks hidden">
                <?php foreach ($tasks as $task): ?>
                    <?php
$status_class = 'status-' . $task['status'];
?>
<div class="task-card admin-view <?php echo htmlspecialchars($status_class); ?>">

                        <h5><?php echo htmlspecialchars($task['title']); ?></h5>
                        <?php if (!empty($task['description'])): ?>
                            <p><?php echo nl2br(htmlspecialchars($task['description'])); ?></p>
                        <?php endif; ?>

                        <p>
                            Utilizator: <strong><?php echo htmlspecialchars($task['user_name']); ?></strong><br>
                            Status: <strong><?php echo htmlspecialchars($task['status']); ?></strong><br>
                            Creat: <?php echo htmlspecialchars($task['created_at']); ?><br>
                            Ultima actualizare: <?php echo htmlspecialchars($task['updated_at']); ?>
                        </p>

                        <?php if (!empty($task['photo_path'])): ?>
                            <p>Poză de confirmare:<br>
                                <img src="<?php echo htmlspecialchars($task['photo_path']); ?>" alt="Poză task"
                                     class="task-image">
                            </p>
                        <?php else: ?>
                            <p>Fără poză încă.</p>
                        <?php endif; ?>

                        <?php if (!empty($task['comment'])): ?>
                            <p>Comentariu: <?php echo nl2br(htmlspecialchars($task['comment'])); ?></p>
                        <?php else: ?>
                            <p>Fără comentariu încă.</p>
                        <?php endif; ?>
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
