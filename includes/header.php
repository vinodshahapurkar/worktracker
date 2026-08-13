<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WorkTracker</title>
    <link rel="stylesheet" href="/worktracker/assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="nav-brand">📋 WorkTracker</div>
    <?php if (isset($_SESSION['user_id'])): ?>
    <div class="nav-links">
        <a href="/worktracker/dashboard.php">Dashboard</a>
        <a href="/worktracker/tasks/list.php">My Tasks</a>
        <a href="/worktracker/tasks/create.php">+ New Task</a>
        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
        <div class="nav-admin-menu">
            <a href="/worktracker/admin/tasks.php">🛡️ Admin ▾</a>
            <div class="admin-dropdown">
                <a href="/worktracker/admin/tasks.php">All Tasks</a>
                <a href="/worktracker/admin/create.php">Assign Task</a>
                <a href="/worktracker/admin/users.php">Manage Users</a>
                <a href="/worktracker/admin/activity.php">Activity Log</a>
            </div>
        </div>
        <?php endif; ?>
        <span class="nav-user">Hi, <?= htmlspecialchars($_SESSION['username']) ?></span>
        <a href="/worktracker/logout.php" class="btn-logout">Logout</a>
    </div>
    <?php endif; ?>
</nav>
<main class="container">
