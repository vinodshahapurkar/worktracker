<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/admin_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/csrf.php';

// --- Search & Filter params ---
$search   = trim($_GET['search'] ?? '');
$priority = $_GET['priority'] ?? '';
$status   = $_GET['status'] ?? '';
$date     = $_GET['date'] ?? '';
$userFilter = $_GET['user_id'] ?? '';

$where = "WHERE 1=1";
$params = [];

if ($search !== '') { $where .= " AND t.title LIKE :search"; $params['search'] = "%$search%"; }
if ($priority !== '') { $where .= " AND t.priority = :priority"; $params['priority'] = $priority; }
if ($status !== '') { $where .= " AND t.status = :status"; $params['status'] = $status; }
if ($date !== '') { $where .= " AND t.due_date = :date"; $params['date'] = $date; }
if ($userFilter !== '') { $where .= " AND t.user_id = :user_id"; $params['user_id'] = $userFilter; }

// --- Pagination ---
$perPage = 15;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

$countStmt = $pdo->prepare("SELECT COUNT(*) as total FROM tasks t JOIN users u ON t.user_id = u.id $where");
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetch()['total'];
$totalPages = max(1, ceil($totalRows / $perPage));

$sql = "SELECT t.*, u.username FROM tasks t JOIN users u ON t.user_id = u.id $where ORDER BY t.created_at DESC LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) { $stmt->bindValue(":$k", $v); }
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$tasks = $stmt->fetchAll();

// Overall stats across all users (not affected by filters/pagination)
$stmt2 = $pdo->query("SELECT status, COUNT(*) as count FROM tasks GROUP BY status");
$statusCounts = ['Pending' => 0, 'In Progress' => 0, 'Completed' => 0];
foreach ($stmt2->fetchAll() as $row) { $statusCounts[$row['status']] = (int)$row['count']; }
$totalTasks = array_sum($statusCounts);

$users = $pdo->query("SELECT id, username FROM users ORDER BY username")->fetchAll();

function admin_build_query($overrides = []) {
    $current = $_GET;
    foreach ($overrides as $k => $v) { $current[$k] = $v; }
    return htmlspecialchars('tasks.php?' . http_build_query($current));
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="section-header">
    <h1>Admin — All Tasks</h1>
    <a href="create.php" class="btn-primary" style="margin-top:0;">+ Assign New Task</a>
</div>
<p class="subtitle">Viewing tasks across every user.</p>

<?php if (isset($_GET['updated'])): ?>
    <div class="alert alert-success">Task updated successfully.</div>
<?php elseif (isset($_GET['deleted'])): ?>
    <div class="alert alert-success">Task deleted successfully.</div>
<?php elseif (isset($_GET['created'])): ?>
    <div class="alert alert-success">Task assigned successfully.</div>
<?php elseif (isset($_GET['error'])): ?>
    <div class="alert alert-error">Task not found.</div>
<?php endif; ?>

<div class="stats-grid">
    <div class="stat-card stat-total"><div class="stat-number"><?= $totalTasks ?></div><div class="stat-label">Total Tasks</div></div>
    <div class="stat-card stat-completed"><div class="stat-number"><?= $statusCounts['Completed'] ?></div><div class="stat-label">Completed</div></div>
    <div class="stat-card stat-pending"><div class="stat-number"><?= $statusCounts['Pending'] ?></div><div class="stat-label">Pending</div></div>
    <div class="stat-card stat-progress"><div class="stat-number"><?= $statusCounts['In Progress'] ?></div><div class="stat-label">In Progress</div></div>
</div>

<form method="GET" action="tasks.php" class="filter-bar">
    <input type="text" name="search" placeholder="Search by task name..." value="<?= htmlspecialchars($search) ?>">
    <select name="user_id">
        <option value="">All Users</option>
        <?php foreach ($users as $u): ?>
        <option value="<?= $u['id'] ?>" <?= $userFilter == $u['id'] ? 'selected' : '' ?>><?= htmlspecialchars($u['username']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="priority">
        <option value="">All Priorities</option>
        <?php foreach (['Low', 'Medium', 'High'] as $p): ?>
        <option value="<?= $p ?>" <?= $priority === $p ? 'selected' : '' ?>><?= $p ?></option>
        <?php endforeach; ?>
    </select>
    <select name="status">
        <option value="">All Statuses</option>
        <?php foreach (['Pending', 'In Progress', 'Completed'] as $s): ?>
        <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option>
        <?php endforeach; ?>
    </select>
    <input type="date" name="date" value="<?= htmlspecialchars($date) ?>">
    <button type="submit" class="btn-primary">Filter</button>
    <a href="tasks.php" class="btn-secondary">Reset</a>
</form>

<?php if (empty($tasks)): ?>
    <div class="empty-state"><p>No tasks match your criteria.</p></div>
<?php else: ?>
<table class="task-table">
    <thead>
        <tr>
            <th>Title</th><th>User</th><th>Category</th><th>Priority</th><th>Status</th><th>Due Date</th><th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($tasks as $task):
            $isOverdue = $task['due_date'] && $task['due_date'] < date('Y-m-d') && $task['status'] !== 'Completed';
        ?>
        <tr class="<?= $isOverdue ? 'row-overdue' : '' ?>">
            <td>
                <strong><?= htmlspecialchars($task['title']) ?></strong>
                <?php if ($task['description']): ?><div class="task-desc"><?= htmlspecialchars(mb_strimwidth($task['description'], 0, 60, '...')) ?></div><?php endif; ?>
            </td>
            <td><?= htmlspecialchars($task['username']) ?></td>
            <td><?= $task['category'] ? htmlspecialchars($task['category']) : '—' ?></td>
            <td><span class="badge badge-priority-<?= strtolower($task['priority']) ?>"><?= $task['priority'] ?></span></td>
            <td><span class="badge badge-status-<?= strtolower(str_replace(' ', '-', $task['status'])) ?>"><?= $task['status'] ?></span></td>
            <td>
                <?= $task['due_date'] ? htmlspecialchars($task['due_date']) : '—' ?>
                <?php if ($isOverdue): ?><span class="badge badge-overdue">Overdue</span><?php endif; ?>
            </td>
            <td class="actions-cell">
                <a href="edit.php?id=<?= $task['id'] ?>" class="btn-link">Edit</a>
                <form method="POST" action="delete.php" class="inline-status-form" onsubmit="return confirm('Delete this task permanently? It belongs to <?= htmlspecialchars($task['username']) ?>.');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $task['id'] ?>">
                    <button type="submit" class="btn-link btn-link-danger btn-link-as-text">Delete</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php if ($totalPages > 1): ?>
<div class="pagination">
    <?php if ($page > 1): ?><a href="<?= admin_build_query(['page' => $page - 1]) ?>" class="btn-secondary">&larr; Prev</a><?php endif; ?>
    <span class="pagination-info">Page <?= $page ?> of <?= $totalPages ?> (<?= $totalRows ?> tasks)</span>
    <?php if ($page < $totalPages): ?><a href="<?= admin_build_query(['page' => $page + 1]) ?>" class="btn-secondary">Next &rarr;</a><?php endif; ?>
</div>
<?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
