<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/admin_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/activity_log.php';

$currentUserId = $_SESSION['user_id'];
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $targetId = (int)($_POST['user_id'] ?? 0);

    if ($targetId === $currentUserId && $action !== '') {
        $error = "You can't change your own role or delete your own account from here.";
    } elseif ($action === 'promote') {
        $stmt = $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?");
        $stmt->execute([$targetId]);
        log_activity($pdo, $currentUserId, 'promote_user', "Promoted user #$targetId to admin");
    } elseif ($action === 'demote') {
        $stmt = $pdo->prepare("UPDATE users SET role = 'user' WHERE id = ?");
        $stmt->execute([$targetId]);
        log_activity($pdo, $currentUserId, 'demote_user', "Demoted user #$targetId to regular user");
    } elseif ($action === 'delete') {
        $lookup = $pdo->prepare("SELECT username FROM users WHERE id = ?");
        $lookup->execute([$targetId]);
        $uname = $lookup->fetchColumn();
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$targetId]);
        log_activity($pdo, $currentUserId, 'delete_user', "Deleted user account: $uname");
    }

    if (!$error) {
        header("Location: users.php?done=1");
        exit();
    }
}

$users = $pdo->query("SELECT id, username, email, role, created_at,
                       (SELECT COUNT(*) FROM tasks WHERE tasks.user_id = users.id) as task_count
                       FROM users ORDER BY created_at DESC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<h1>Admin — User Management</h1>
<p class="subtitle">Promote, demote, or remove user accounts.</p>

<?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php elseif (isset($_GET['done'])): ?>
    <div class="alert alert-success">Change applied successfully.</div>
<?php endif; ?>

<table class="task-table">
    <thead>
        <tr>
            <th>Username</th>
            <th>Email</th>
            <th>Role</th>
            <th>Tasks</th>
            <th>Joined</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
            <td><strong><?= htmlspecialchars($u['username']) ?></strong><?= $u['id'] == $currentUserId ? ' <span class="owner-tag">(you)</span>' : '' ?></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td><span class="role-badge role-badge-<?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
            <td><?= $u['task_count'] ?></td>
            <td><?= htmlspecialchars(substr($u['created_at'], 0, 10)) ?></td>
            <td class="actions-cell">
                <?php if ($u['id'] != $currentUserId): ?>
                    <?php if ($u['role'] === 'admin'): ?>
                    <form method="POST" action="users.php" class="inline-status-form" onsubmit="return confirm('Remove admin rights from <?= htmlspecialchars($u['username']) ?>?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                        <input type="hidden" name="action" value="demote">
                        <button type="submit" class="btn-link btn-link-as-text">Demote</button>
                    </form>
                    <?php else: ?>
                    <form method="POST" action="users.php" class="inline-status-form" onsubmit="return confirm('Make <?= htmlspecialchars($u['username']) ?> an admin?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                        <input type="hidden" name="action" value="promote">
                        <button type="submit" class="btn-link btn-link-as-text">Promote</button>
                    </form>
                    <?php endif; ?>
                    <form method="POST" action="users.php" class="inline-status-form" onsubmit="return confirm('Delete <?= htmlspecialchars($u['username']) ?> permanently? This also deletes all their tasks.');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                        <input type="hidden" name="action" value="delete">
                        <button type="submit" class="btn-link btn-link-danger btn-link-as-text">Delete</button>
                    </form>
                <?php else: ?>
                    <span class="task-desc">—</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
