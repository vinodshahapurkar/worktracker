<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/admin_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/activity_log.php';

$error = "";
$users = $pdo->query("SELECT id, username FROM users ORDER BY username")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $assignTo    = (int)($_POST['assign_to'] ?? 0);
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priority    = $_POST['priority'] ?? 'Medium';
    $due_date    = $_POST['due_date'] ?? null;
    $category    = trim($_POST['category'] ?? '');

    if ($title === '' || $assignTo === 0) {
        $error = "Please choose a user and enter a task title.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO tasks (user_id, title, description, priority, due_date, category, status)
                                VALUES (?, ?, ?, ?, ?, ?, 'Pending')");
        $stmt->execute([$assignTo, $title, $description, $priority, $due_date ?: null, $category ?: null]);

        $userLookup = $pdo->prepare("SELECT username FROM users WHERE id = ?");
        $userLookup->execute([$assignTo]);
        $assignedUsername = $userLookup->fetchColumn();

        log_activity($pdo, $_SESSION['user_id'], 'admin_assign_task', "Assigned task '$title' to $assignedUsername");
        header("Location: tasks.php?created=1");
        exit();
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<h1>Assign New Task</h1>
<p class="subtitle">Create a task and assign it to any user.</p>

<?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="POST" action="create.php" class="task-form">
    <?= csrf_field() ?>

    <label>Assign To *</label>
    <select name="assign_to" required>
        <option value="">-- Select a user --</option>
        <?php foreach ($users as $u): ?>
        <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['username']) ?></option>
        <?php endforeach; ?>
    </select>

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
        <button type="submit" class="btn-primary">Assign Task</button>
        <a href="tasks.php" class="btn-secondary">Cancel</a>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
