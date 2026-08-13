<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/admin_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/activity_log.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: tasks.php");
    exit();
}
csrf_verify();

$taskId = (int)($_POST['id'] ?? 0);

$stmt = $pdo->prepare("SELECT title FROM tasks WHERE id = ?");
$stmt->execute([$taskId]);
$task = $stmt->fetch();

$stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ?");
$stmt->execute([$taskId]);

if ($task) {
    log_activity($pdo, $_SESSION['user_id'], 'admin_delete_task', "Admin deleted task: " . $task['title']);
}

header("Location: tasks.php?deleted=1");
exit();
