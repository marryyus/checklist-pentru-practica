<?php
require_once 'init.php';
requireAdmin();
require_once 'email_helper.php';


$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role     = $_POST['role'] ?? 'user';

    if ($name === '' || $email === '' || $password === '') {
        $error = 'Completează nume, email și parolă.';
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $error = 'Există deja un utilizator cu acest email.';
        } else {
            $stmt->close();

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("
                INSERT INTO users (name, email, password, role)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->bind_param('ssss', $name, $email, $hash, $role);
            if ($stmt->execute()) {
                $msg = 'Utilizator creat.';

                $subiect = 'Cont nou F&B Checklist';
                $body = "Salut, $name,\n\n"
                      . "Ți-am creat un cont în aplicația F&B Checklist.\n"
                      . "Datele tale de conectare sunt:\n"
                      . "Email: $email\n"
                      . "Parola: (cea pe care ți-a comunicat-o administratorul)\n\n"
                      . "Te poți conecta aici: \n";

                
trimiteEmailContNou($email, $name, $password);


            } else {
                $error = 'Eroare la inserarea utilizatorului.';
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="https://castelmimi.md/wp-content/uploads/2023/05/cropped-favicon-32x32.png"
        type="image/x-icon">
    <title>Adaugă utilizator - F&B Checklist</title>
</head>
<body>

<div class="container">
    <h2>Adaugă utilizator nou</h2>

    <?php if ($error): ?>
        <p style="color:red;"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <?php if ($msg): ?>
        <p style="color:green;"><?php echo htmlspecialchars($msg); ?></p>
    <?php endif; ?>

    <form method="post">
        <label>Nume:</label><br>
        <input type="text" name="name" required><br><br>

        <label>Email:</label><br>
        <input type="email" name="email" required><br><br>

        <label>Parolă (pe care i-o comunici tu):</label><br>
        <input type="text" name="password" required><br><br>

        <label>Rol:</label><br>
        <select name="role">
            <option value="user">User normal</option>
            <option value="admin">Admin</option>
        </select><br><br>

        <button type="submit">Creează utilizator</button>
    </form>
</div>
</body>
</html>
