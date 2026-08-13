<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/db.php';

$userId = $_SESSION['user_id'];

// --- Stats ---
$stmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM tasks WHERE user_id = ? GROUP BY status");
$stmt->execute([$userId]);
$statusCounts = ['Pending' => 0, 'In Progress' => 0, 'Completed' => 0];
foreach ($stmt->fetchAll() as $row) {
    $statusCounts[$row['status']] = (int)$row['count'];
}
$totalTasks = array_sum($statusCounts);

// --- Recently added tasks (last 5) ---
$stmt = $pdo->prepare("SELECT id, title, priority, status, due_date, created_at FROM tasks WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$userId]);
$recentTasks = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<h1>Dashboard</h1>
<p class="subtitle">Here's an overview of your work.</p>

<?php if (($_GET['error'] ?? '') === 'forbidden'): ?>
    <div class="alert alert-error">You don't have permission to access that page.</div>
<?php endif; ?>

<div class="stats-grid">
    <div class="stat-card stat-total">
        <div class="stat-number"><?= $totalTasks ?></div>
        <div class="stat-label">Total Tasks</div>
    </div>
    <div class="stat-card stat-completed">
        <div class="stat-number"><?= $statusCounts['Completed'] ?></div>
        <div class="stat-label">Completed</div>
    </div>
    <div class="stat-card stat-pending">
        <div class="stat-number"><?= $statusCounts['Pending'] ?></div>
        <div class="stat-label">Pending</div>
    </div>
    <div class="stat-card stat-progress">
        <div class="stat-number"><?= $statusCounts['In Progress'] ?></div>
        <div class="stat-label">In Progress</div>
    </div>
</div>

<div class="section-header">
    <h2>Recently Added Tasks</h2>
    <a href="tasks/list.php" class="btn-link">View All Tasks →</a>
</div>

<?php if (empty($recentTasks)): ?>
    <div class="empty-state">
        <p>No tasks yet. <a href="tasks/create.php">Create your first task</a>.</p>
    </div>
<?php else: ?>
<table class="task-table">
    <thead>
        <tr>
            <th>Title</th>
            <th>Priority</th>
            <th>Status</th>
            <th>Due Date</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($recentTasks as $task): ?>
        <tr>
            <td><?= htmlspecialchars($task['title']) ?></td>
            <td><span class="badge badge-priority-<?= strtolower($task['priority']) ?>"><?= $task['priority'] ?></span></td>
            <td><span class="badge badge-status-<?= strtolower(str_replace(' ', '-', $task['status'])) ?>"><?= $task['status'] ?></span></td>
            <td><?= $task['due_date'] ? htmlspecialchars($task['due_date']) : '—' ?></td>
            <td><a href="tasks/edit.php?id=<?= $task['id'] ?>" class="btn-link">Edit</a></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
