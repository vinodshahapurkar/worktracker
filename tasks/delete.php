<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/activity_log.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: list.php");
    exit();
}

csrf_verify();

$userId = $_SESSION['user_id'];
$taskId = (int)($_POST['id'] ?? 0);

// Get title first for the activity log, then delete
$stmt = $pdo->prepare("SELECT title FROM tasks WHERE id = ? AND user_id = ?");
$stmt->execute([$taskId, $userId]);
$task = $stmt->fetch();

$stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ? AND user_id = ?");
$stmt->execute([$taskId, $userId]);

if ($task) {
    log_activity($pdo, $userId, 'delete_task', "Deleted task: " . $task['title']);
}

header("Location: list.php?deleted=1");
exit();
