<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/activity_log.php';

$userId = $_SESSION['user_id'];
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priority    = $_POST['priority'] ?? 'Medium';
    $due_date    = $_POST['due_date'] ?? null;
    $category    = trim($_POST['category'] ?? '');

    if ($title === '') {
        $error = "Task title is required.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO tasks (user_id, title, description, priority, due_date, category, status)
                                VALUES (?, ?, ?, ?, ?, ?, 'Pending')");
        $stmt->execute([
            $userId,
            $title,
            $description,
            $priority,
            $due_date ?: null,
            $category ?: null
        ]);
        log_activity($pdo, $userId, 'create_task', "Created task: $title");
        header("Location: list.php?created=1");
        exit();
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<h1>Create New Task</h1>

<?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="POST" action="create.php" class="task-form">
    <?= csrf_field() ?>
    <label>Task Title *</label>
    <input type="text" name="title" required value="<?= htmlspecialchars($_POST['title'] ?? '') ?>">

    <label>Task Description</label>
    <textarea name="description" rows="4"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>

    <div class="form-row">
        <div>
            <label>Priority</label>
            <select name="priority">
                <option value="Low">Low</option>
                <option value="Medium" selected>Medium</option>
                <option value="High">High</option>
            </select>
        </div>
        <div>
            <label>Due Date</label>
            <input type="date" name="due_date">
        </div>
    </div>

    <label>Category (Optional)</label>
    <input type="text" name="category" placeholder="e.g. Development, Marketing, Admin">

    <div class="form-actions">
        <button type="submit" class="btn-primary">Create Task</button>
        <a href="list.php" class="btn-secondary">Cancel</a>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
