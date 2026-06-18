<?php
require_once 'init.php';
requireAdmin();

$date_filter = $_GET['date'] ?? '';
$user_filter = isset($_GET['user']) ? (int)$_GET['user'] : 0;
$category_filter = $_GET['category'] ?? '';
$search_filter = $_GET['search'] ?? '';

$users = [];
$res = $conn->query("SELECT id, name FROM users WHERE role = 'user' ORDER BY name");
while ($row = $res->fetch_assoc()) {
    $users[] = $row;
}

$categories = [];
$res = $conn->query("SELECT DISTINCT name FROM categories ORDER BY name");
while ($row = $res->fetch_assoc()) {
    $categories[] = $row['name'];
}

$workday_id = 0;
if ($date_filter !== '') {
    $stmt = $conn->prepare("SELECT id FROM workdays WHERE work_date = ?");
    $stmt->bind_param('s', $date_filter);
    $stmt->execute();
    $stmt->bind_result($workday_id);
    $stmt->fetch();
    $stmt->close();
}

$tasks_by_cat = [];

if ($workday_id > 0) {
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
    ";
    $params = [$workday_id];
    $types  = 'i';

    if ($user_filter > 0) {
        $sql .= " AND ut.user_id = ?";
        $params[] = $user_filter;
        $types   .= 'i';
    }

    if ($category_filter !== '') {
        $sql .= " AND c.name = ?";
        $params[] = $category_filter;
        $types   .= 's';
    }

    if ($search_filter !== '') {
        $sql .= " AND t.title LIKE ?";
        $params[] = '%' . $search_filter . '%';
        $types   .= 's';
    }

    $sql .= " ORDER BY c.name, sc.name, t.title, u.name";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $cat = $row['category_name'];
        $sub = $row['subcategory_name'];
        $tasks_by_cat[$cat][$sub][] = $row;
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="https://castelmimi.md/wp-content/uploads/2023/05/cropped-favicon-32x32.png"
        type="image/x-icon">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Istoric - F&B Checklist</title>
    <link rel="stylesheet" href="css/style.css?v=<?=time()?>">
</head>
<body>
<?php require_once 'navbar.php'; ?>

<div class="container">
    <h2>Istoric task-uri</h2>

    <form method="get" action="admin_history.php" class="history-filter">
        <label>Ziua de munca:</label>
        <input type="date" name="date" value="<?php echo htmlspecialchars($date_filter); ?>">

        <label>User:</label>
        <select name="user">
            <option value="0">Toți utilizatorii</option>
            <?php foreach ($users as $u): ?>
                <option value="<?php echo (int)$u['id']; ?>"
                    <?php if ($user_filter == $u['id']) echo 'selected'; ?>>
                    <?php echo htmlspecialchars($u['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Categorie:</label>
        <select name="category">
            <option value="">Toate categoriile</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?php echo htmlspecialchars($cat); ?>"
                    <?php if ($category_filter === $cat) echo 'selected'; ?>>
                    <?php echo htmlspecialchars($cat); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Căutare task:</label>
        <input type="text" name="search" placeholder="Caută după denumire..." value="<?php echo htmlspecialchars($search_filter); ?>">

        <button type="submit">Afișează</button>
    </form>

    <?php if ($date_filter !== '' && $workday_id == 0): ?>
        <p>Nu există date pentru această zi.</p>
    <?php endif; ?>

    <?php if ($workday_id > 0): ?>
        <?php if (empty($tasks_by_cat)): ?>
            <p>Nu există task-uri pentru filtrele selectate.</p>
        <?php else: ?>
            <?php foreach ($tasks_by_cat as $cat_name => $subs): ?>
                <h3><?php echo htmlspecialchars($cat_name); ?></h3>
                <?php foreach ($subs as $sub_name => $tasks): ?>
                    <h4><?php echo htmlspecialchars($sub_name); ?></h4>

                    <?php foreach ($tasks as $task): ?>
                        <?php
$status_class = 'status-' . $task['status'];
?>
<div class="task-card admin-view <?php echo htmlspecialchars($status_class); ?>">

                            <h5><?php echo htmlspecialchars($task['title']); ?></h5>
                            <p>
                                Utilizator: <strong><?php echo htmlspecialchars($task['user_name']); ?></strong><br>
                                Status: <strong><?php echo htmlspecialchars($task['status']); ?></strong><br>
                                Creat: <?php echo htmlspecialchars($task['created_at']); ?><br>
                                Ultima actualizare: <?php echo htmlspecialchars($task['updated_at']); ?>
                            </p>

                            <?php if (!empty($task['photo_path'])): ?>
                                <p>Poză:<br>
                                    <img src="<?php echo htmlspecialchars($task['photo_path']); ?>" alt="Poză task"
                                         class="task-image">
                                </p>
                            <?php endif; ?>

                            <?php if (!empty($task['comment'])): ?>
                                <p>Comentariu: <?php echo nl2br(htmlspecialchars($task['comment'])); ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>
