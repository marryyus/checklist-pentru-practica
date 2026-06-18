<?php
require_once 'init.php';

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: admin_dashboard.php');
    } else {
        header('Location: user_dashboard.php');
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $remember = isset($_POST['remember']);

    if ($email === '' || $password === '') {
        $error = 'Completează email și parolă.';
    } else {
        $stmt = $conn->prepare(
            "SELECT id, name, password, role FROM users WHERE email = ?"
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->bind_result($id, $name, $hash, $role);

        if ($stmt->fetch()) {

            if (password_verify($password, $hash)) {

                /* ⬅️ FOARTE IMPORTANT */
                $stmt->close();

                $_SESSION['user_id']   = $id;
                $_SESSION['user_name'] = $name;
                $_SESSION['role']      = $role;

                if ($remember) {
                    $token = bin2hex(random_bytes(32));

                    $stmt2 = $conn->prepare(
                        "UPDATE users SET remember_token = ? WHERE id = ?"
                    );
                    $stmt2->bind_param('si', $token, $id);
                    $stmt2->execute();
                    $stmt2->close();

                    setcookie(
                        'remember_token',
                        $token,
                        time() + (365 * 24 * 60 * 60),
                        '/',
                        '',
                        false,
                        true
                    );
                }

                if ($role === 'admin') {
                    header('Location: admin_dashboard.php');
                } else {
                    header('Location: user_dashboard.php');
                }
                exit;

            } else {
                $error = 'Email sau parolă greșită.';
                $stmt->close();
            }

        } else {
            $error = 'Email sau parolă greșită.';
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <link rel="icon"
          href="https://castelmimi.md/wp-content/uploads/2023/05/cropped-favicon-32x32.png"
          type="image/x-icon">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Conectare - F&B Checklist</title>
    <link rel="stylesheet" href="css/style.css?v=<?= time() ?>">
</head>

<body class="login-body">
<div class="login-page">
    <div class="login-card">

        <div class="login-logo">
            <img src="img/logo.png" alt="F&B Checklist">
        </div>

        <?php if ($error): ?>
            <p class="login-error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="post" class="login-form" autocomplete="on">
            <label>Email:</label>
            <input type="email" name="email" required autofocus>

            <label>Parolă:</label>
            <input type="password" name="password" required>

            <label class="remember-me">
                <input type="checkbox" name="remember" checked>
                Ține-mă conectat
            </label>

            <button type="submit">Conectează-te</button>
        </form>

    </div>
</div>
</body>
</html>
