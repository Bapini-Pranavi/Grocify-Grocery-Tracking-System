<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<header class="header">
    <a href="../dashboard/index.php" class="logo">🛒 Grocify</a>
    <div class="user-dropdown" id="userDropdown">
        <span class="user-icon" id="userIcon">👤 <?= htmlspecialchars($_SESSION['name'] ?? 'User') ?></span>
        <div class="dropdown" id="dropdownMenu">
            <a href="../dashboard/index.php">🏠 Dashboard</a>
            <a href="../view/view-groceries.php">📦 Update Groceries</a>
            <a href="../stock/add.php">📦 Add a New Grocery</a>
            <a href="../stats/stats.php">📊 View Stats</a>
            <a href="../auth/logout.php">🚪 Logout</a>
        </div>
    </div>
</header>

<script>
    const userIcon = document.getElementById('userIcon');
    const userDropdown = document.getElementById('userDropdown');

    if (userIcon && userDropdown) {
        userIcon.addEventListener('click', function (e) {
            e.stopPropagation();
            userDropdown.classList.toggle('active');
        });

        document.addEventListener('click', function (e) {
            if (!userDropdown.contains(e.target)) {
                userDropdown.classList.remove('active');
            }
        });
    }
</script>
