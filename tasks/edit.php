<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/activity_log.php';

$userId = $_SESSION['user_id'];
$taskId = (int)($_GET['id'] ?? 0);
$error = "";

// Fetch task, ensuring it belongs to this user
$stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ? AND user_id = ?");
$stmt->execute([$taskId, $userId]);
$task = $stmt->fetch();

if (!$task) {
    header("Location: list.php?error=notfound");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priority    = $_POST['priority'] ?? 'Medium';
    $due_date    = $_POST['due_date'] ?? null;
    $category    = trim($_POST['category'] ?? '');
    $status      = $_POST['status'] ?? 'Pending';

    if ($title === '') {
        $error = "Task title is required.";
    } else {
        $stmt = $pdo->prepare("UPDATE tasks SET title=?, description=?, priority=?, due_date=?, category=?, status=?
                                WHERE id=? AND user_id=?");
        $stmt->execute([$title, $description, $priority, $due_date ?: null, $category ?: null, $status, $taskId, $userId]);
        log_activity($pdo, $userId, 'update_task', "Updated task: $title");
        header("Location: list.php?updated=1");
        exit();
    }
    // keep edited values on error
    $task = array_merge($task, $_POST);
}

require_once __DIR__ . '/../includes/header.php';
?>

<h1>Edit Task</h1>

<?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="POST" action="edit.php?id=<?= $taskId ?>" class="task-form">
    <?= csrf_field() ?>
    <label>Task Title *</label>
    <input type="text" name="title" required value="<?= htmlspecialchars($task['title']) ?>">

    <label>Task Description</label>
    <textarea name="description" rows="4"><?= htmlspecialchars($task['description'] ?? '') ?></textarea>

    <div class="form-row">
        <div>
            <label>Priority</label>
            <select name="priority">
                <?php foreach (['Low', 'Medium', 'High'] as $p): ?>
                <option value="<?= $p ?>" <?= $task['priority'] === $p ? 'selected' : '' ?>><?= $p ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label>Due Date</label>
            <input type="date" name="due_date" value="<?= htmlspecialchars($task['due_date'] ?? '') ?>">
        </div>
    </div>

    <div class="form-row">
        <div>
            <label>Category</label>
            <input type="text" name="category" value="<?= htmlspecialchars($task['category'] ?? '') ?>">
        </div>
        <div>
            <label>Status</label>
            <select name="status">
                <?php foreach (['Pending', 'In Progress', 'Completed'] as $s): ?>
                <option value="<?= $s ?>" <?= $task['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn-primary">Save Changes</button>
        <a href="list.php" class="btn-secondary">Cancel</a>
        <form method="POST" action="delete.php" onsubmit="return confirm('Delete this task permanently?');" style="margin-left:auto;">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $taskId ?>">
            <button type="submit" class="btn-danger">Delete Task</button>
        </form>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
