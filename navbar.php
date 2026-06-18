<?php
?>
<header class="site-header">
    <nav class="navbar">
        <div class="nav-left">
            <a href="<?php echo isAdmin() ? 'admin_dashboard.php' : 'user_dashboard.php'; ?>" class="nav-logo">
                Checklist - Castel Mimi F&B 
            </a>
        </div>

        <button class="nav-toggle" id="navToggle">
            ☰
        </button>

        <div class="nav-right" id="navMenu">
            <?php if (isLoggedIn()): ?>
                <?php if (isAdmin()): ?>
                    <a href="admin_dashboard.php">Pagina principala</a>
                    <a href="admin_assign.php">Aociaza task-uri</a>
                    <a href="admin_history.php">Istoric</a>
                <?php else: ?>
                    <a href="user_dashboard.php">Task-urile mele</a>
                <?php endif; ?>
                <a href="logout.php">Deconectare (<?php echo htmlspecialchars($_SESSION['user_name']); ?>)</a>
            <?php else: ?>
                <a href="login.php">Login</a>
            <?php endif; ?>
        </div>
    </nav>
</header>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const toggle = document.getElementById('navToggle');
    const menu   = document.getElementById('navMenu');

    toggle.addEventListener('click', function() {
        menu.classList.toggle('open');
    });
});
</script>
