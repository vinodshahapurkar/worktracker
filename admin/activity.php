<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/admin_check.php';
require_once __DIR__ . '/../config/db.php';

// --- Pagination ---
$perPage = 25;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

$totalRows = (int)$pdo->query("SELECT COUNT(*) as total FROM activity_log")->fetch()['total'];
$totalPages = max(1, ceil($totalRows / $perPage));

$stmt = $pdo->prepare("SELECT a.*, u.username FROM activity_log a
                        JOIN users u ON a.actor_id = u.id
                        ORDER BY a.created_at DESC LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll();

$actionLabels = [
    'create_task'        => 'Created a task',
    'update_task'        => 'Updated a task',
    'delete_task'        => 'Deleted a task',
    'status_change'      => 'Changed task status',
    'admin_update_task'  => 'Admin edited a task',
    'admin_delete_task'  => 'Admin deleted a task',
    'admin_assign_task'  => 'Admin assigned a task',
    'promote_user'       => 'Promoted a user to admin',
    'demote_user'        => 'Removed admin rights',
    'delete_user'        => 'Deleted a user account',
];

require_once __DIR__ . '/../includes/header.php';
?>

<h1>Admin — Activity Log</h1>
<p class="subtitle">A record of task and account changes across the platform.</p>

<?php if (empty($logs)): ?>
    <div class="empty-state"><p>No activity recorded yet.</p></div>
<?php else: ?>
<table class="task-table">
    <thead>
        <tr>
            <th>When</th>
            <th>Who</th>
            <th>Action</th>
            <th>Details</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($logs as $log): ?>
        <tr>
            <td><?= htmlspecialchars($log['created_at']) ?></td>
            <td><?= htmlspecialchars($log['username']) ?></td>
            <td><?= htmlspecialchars($actionLabels[$log['action']] ?? $log['action']) ?></td>
            <td><?= htmlspecialchars($log['details']) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php if ($totalPages > 1): ?>
<div class="pagination">
    <?php if ($page > 1): ?><a href="activity.php?page=<?= $page - 1 ?>" class="btn-secondary">&larr; Prev</a><?php endif; ?>
    <span class="pagination-info">Page <?= $page ?> of <?= $totalPages ?></span>
    <?php if ($page < $totalPages): ?><a href="activity.php?page=<?= $page + 1 ?>" class="btn-secondary">Next &rarr;</a><?php endif; ?>
</div>
<?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
