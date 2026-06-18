<?php
require_once 'init.php';
requireAdmin();

$sql = "
    SELECT 
        c.id   AS category_id,
        c.name AS category_name,
        sc.id  AS subcategory_id,
        sc.name AS subcategory_name
    FROM categories c
    JOIN subcategories sc ON sc.category_id = c.id
    ORDER BY c.name, sc.name
";
$res = $conn->query($sql);
$cats = [];
$allSubcatIds = [];
while ($row = $res->fetch_assoc()) {
    $catId = $row['category_id'];
    if (!isset($cats[$catId])) {
        $cats[$catId] = [
            'name' => $row['category_name'],
            'subs' => []
        ];
    }
    $cats[$catId]['subs'][] = [
        'id'   => $row['subcategory_id'],
        'name' => $row['subcategory_name']
    ];
    $allSubcatIds[] = (int)$row['subcategory_id'];
}

$users = [];
$res = $conn->query("SELECT id, name, email FROM users WHERE role = 'user' ORDER BY name");
while ($row = $res->fetch_assoc()) {
    $users[] = $row;
}


$assigned = []; 
$res = $conn->query("SELECT user_id, subcategory_id FROM user_subcategories WHERE active = 1");
while ($row = $res->fetch_assoc()) {
    $sid = (int)$row['subcategory_id'];
    $uid = (int)$row['user_id'];
    if (!isset($assigned[$sid])) {
        $assigned[$sid] = [];
    }
    $assigned[$sid][] = $uid;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $assign = $_POST['assign'] ?? [];

    $conn->query("TRUNCATE TABLE user_subcategories");

    $newAssigned = [];
    if (!empty($assign)) {
        $stmt = $conn->prepare("
            INSERT INTO user_subcategories (user_id, subcategory_id, active)
            VALUES (?, ?, 1)
        ");

        foreach ($assign as $subcat_id => $uid) {
    $subcat_id = (int)$subcat_id;
    $uid       = (int)$uid;

    if ($uid > 0) {
        $stmt->bind_param('ii', $uid, $subcat_id);
        $stmt->execute();

        $newAssigned[$subcat_id][] = $uid;
    }
}

        $stmt->close();
    }

    $workday_id = getOrCreateWorkdayId($conn);


    $stmt = $conn->prepare("DELETE FROM user_tasks WHERE workday_id = ?");
    $stmt->bind_param('i', $workday_id);
    $stmt->execute();
    $stmt->close();

    if (!empty($newAssigned)) {
        $stmtTasks = $conn->prepare("SELECT id FROM tasks WHERE subcategory_id = ?");

        $now = date('Y-m-d H:i:s');
        $stmtInsert = $conn->prepare("
            INSERT INTO user_tasks (workday_id, user_id, task_id, status, created_at, updated_at)
            VALUES (?, ?, ?, 'asteptare', ?, ?)
        ");

        foreach ($newAssigned as $subcat_id => $userIds) {
            $subcat_id = (int)$subcat_id;

            $stmtTasks->bind_param('i', $subcat_id);
            $stmtTasks->execute();
            $resTasks = $stmtTasks->get_result();
            $taskIds = [];
            while ($rowT = $resTasks->fetch_assoc()) {
                $taskIds[] = (int)$rowT['id'];
            }

            if (empty($taskIds)) {
                continue;
            }

          
            foreach ($userIds as $uid) {
                $uid = (int)$uid;
                foreach ($taskIds as $taskId) {
                    $stmtInsert->bind_param('iiiss', $workday_id, $uid, $taskId, $now, $now);
                    $stmtInsert->execute();
                }
            }
        }

        $stmtTasks->close();
        $stmtInsert->close();
    }

    header('Location: admin_assign.php?saved=1');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="https://castelmimi.md/wp-content/uploads/2023/05/cropped-favicon-32x32.png"
        type="image/x-icon">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asociere useri la subcategorii - F&B Checklist</title>
    <link rel="stylesheet" href="css/style.css?v=<?=time()?>">
</head>
<body>
<?php require_once 'navbar.php'; ?>

<div class="container">
    <h2>Asociere utilizatori la subcategorii</h2>

    <?php if (isset($_GET['saved'])): ?>
        <p style="color: green;">Asocierile și taskurile zilei curente au fost regenerate.</p>
    <?php endif; ?>

    <?php if (empty($users)): ?>
        <p>Nu există utilizatori cu rol „user” în sistem.</p>
    <?php else: ?>
        <form method="post" action="admin_assign.php">
            <p>
                Pentru fiecare subcategorie, selectează userii responsabili.
                După salvare, pentru ziua de azi se vor genera automat taskurile pentru userii selectați.
            </p>

            <?php foreach ($cats as $cat): ?> 
                <?php if ($cat['name'] === 'Ospatari superiori') continue; ?>
                <h3><?php echo htmlspecialchars($cat['name']); ?></h3>
<hr style=" border: 1px solid #ccc;">
                <?php foreach ($cat['subs'] as $sub): ?>
                    
                    <?php
                    $sid = $sub['id'];
                    $selectedUsers = $assigned[$sid] ?? [];
                    ?>

                    <div class="assign-subcat-row"> 
                        <div class="assign-subcat-title"> 
                            <strong><?php echo htmlspecialchars($sub['name']); ?></strong>
                        </div>

                        <div class="assign-subcat-users">
                            <label>Utilizatori asociati:</label><br>
                            <select name="assign[<?php echo (int)$sid; ?>]">
    <option value="0">Nimeni</option>
    <?php foreach ($users as $u): ?>
        <option value="<?php echo (int)$u['id']; ?>"
            <?php if (in_array($u['id'], $selectedUsers)) echo 'selected'; ?>>
            <?php echo htmlspecialchars($u['name'] . ' (' . $u['email'] . ')'); ?>
        </option>
    <?php endforeach; ?>
</select>

                        </div>
                    </div>
                    
                <?php endforeach; ?>
                <hr style=" border: 1px solid #ccc;">
            <?php endforeach; ?>

            <br>
            <button type="submit">Salvează toate asocierile</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
