<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/activity_log.php';

$userId = $_SESSION['user_id'];

// --- Handle quick status change (from dropdown in table) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quick_status_id'])) {
    csrf_verify();
    $qid = (int)$_POST['quick_status_id'];
    $qstatus = $_POST['quick_status'] ?? 'Pending';
    if (in_array($qstatus, ['Pending', 'In Progress', 'Completed'])) {
        $stmt = $pdo->prepare("UPDATE tasks SET status = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$qstatus, $qid, $userId]);
        log_activity($pdo, $userId, 'status_change', "Changed task #$qid status to $qstatus");
    }
    header("Location: list.php");
    exit();
}

// --- Search & Filter params ---
$search   = trim($_GET['search'] ?? '');
$priority = $_GET['priority'] ?? '';
$status   = $_GET['status'] ?? '';
$date     = $_GET['date'] ?? '';

$sql = "SELECT * FROM tasks WHERE user_id = :user_id";
$countSql = "SELECT COUNT(*) as total FROM tasks WHERE user_id = :user_id";
$params = ['user_id' => $userId];

if ($search !== '') {
    $sql .= " AND title LIKE :search";
    $countSql .= " AND title LIKE :search";
    $params['search'] = "%$search%";
}
if ($priority !== '') {
    $sql .= " AND priority = :priority";
    $countSql .= " AND priority = :priority";
    $params['priority'] = $priority;
}
if ($status !== '') {
    $sql .= " AND status = :status";
    $countSql .= " AND status = :status";
    $params['status'] = $status;
}
if ($date !== '') {
    $sql .= " AND due_date = :date";
    $countSql .= " AND due_date = :date";
    $params['date'] = $date;
}

// --- Pagination ---
$perPage = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetch()['total'];
$totalPages = max(1, ceil($totalRows / $perPage));

$sql .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue(":$k", $v);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$tasks = $stmt->fetchAll();

// Helper to keep filters in pagination links
function build_query($overrides = []) {
    $current = $_GET;
    foreach ($overrides as $k => $v) { $current[$k] = $v; }
    return htmlspecialchars('list.php?' . http_build_query($current));
}

require_once __DIR__ . '/../includes/header.php';
?>

<h1>My Tasks</h1>

<?php if (isset($_GET['created'])): ?>
    <div class="alert alert-success">Task created successfully.</div>
<?php elseif (isset($_GET['updated'])): ?>
    <div class="alert alert-success">Task updated successfully.</div>
<?php elseif (isset($_GET['deleted'])): ?>
    <div class="alert alert-success">Task deleted successfully.</div>
<?php elseif (isset($_GET['error'])): ?>
    <div class="alert alert-error">Task not found.</div>
<?php endif; ?>

<form method="GET" action="list.php" class="filter-bar">
    <input type="text" name="search" placeholder="Search by task name..." value="<?= htmlspecialchars($search) ?>">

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
    <a href="list.php" class="btn-secondary">Reset</a>
</form>

<?php if (empty($tasks)): ?>
    <div class="empty-state">
        <p>No tasks match your criteria. <a href="create.php">Create a new task</a>.</p>
    </div>
<?php else: ?>
<table class="task-table">
    <thead>
        <tr>
            <th>Title</th>
            <th>Category</th>
            <th>Priority</th>
            <th>Status</th>
            <th>Due Date</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($tasks as $task):
            $isOverdue = $task['due_date'] && $task['due_date'] < date('Y-m-d') && $task['status'] !== 'Completed';
        ?>
        <tr class="<?= $isOverdue ? 'row-overdue' : '' ?>">
            <td>
                <strong><?= htmlspecialchars($task['title']) ?></strong>
                <?php if ($task['description']): ?>
                <div class="task-desc"><?= htmlspecialchars(mb_strimwidth($task['description'], 0, 60, '...')) ?></div>
                <?php endif; ?>
            </td>
            <td><?= $task['category'] ? htmlspecialchars($task['category']) : '—' ?></td>
            <td><span class="badge badge-priority-<?= strtolower($task['priority']) ?>"><?= $task['priority'] ?></span></td>
            <td>
                <form method="POST" action="list.php" class="inline-status-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="quick_status_id" value="<?= $task['id'] ?>">
                    <select name="quick_status" onchange="this.form.submit()" class="status-select status-<?= strtolower(str_replace(' ', '-', $task['status'])) ?>">
                        <?php foreach (['Pending', 'In Progress', 'Completed'] as $s): ?>
                        <option value="<?= $s ?>" <?= $task['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </td>
            <td>
                <?= $task['due_date'] ? htmlspecialchars($task['due_date']) : '—' ?>
                <?php if ($isOverdue): ?><span class="badge badge-overdue">Overdue</span><?php endif; ?>
            </td>
            <td class="actions-cell">
                <a href="edit.php?id=<?= $task['id'] ?>" class="btn-link">Edit</a>
                <form method="POST" action="delete.php" class="inline-status-form" onsubmit="return confirm('Delete this task permanently?');">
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
    <?php if ($page > 1): ?>
        <a href="<?= build_query(['page' => $page - 1]) ?>" class="btn-secondary">&larr; Prev</a>
    <?php endif; ?>
    <span class="pagination-info">Page <?= $page ?> of <?= $totalPages ?> (<?= $totalRows ?> tasks)</span>
    <?php if ($page < $totalPages): ?>
        <a href="<?= build_query(['page' => $page + 1]) ?>" class="btn-secondary">Next &rarr;</a>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
