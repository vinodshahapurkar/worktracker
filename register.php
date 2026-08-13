<?php
session_start();
require_once __DIR__ . '/config/db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: /worktracker/dashboard.php");
    exit();
}

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username    = trim($_POST['username'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $password    = $_POST['password'] ?? '';
    $confirm     = $_POST['confirm_password'] ?? '';
    $accountType = $_POST['account_type'] ?? 'user';

    if ($username === '' || $email === '' || $password === '' || $confirm === '') {

        $error = "All fields are required.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } elseif (strlen($password) < 6) {

        $error = "Password must be at least 6 characters long.";

    } elseif ($password !== $confirm) {

        $error = "Passwords do not match.";

    } else {

        // Check existing username/email
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);

        if ($stmt->fetch()) {

            $error = "Username or email is already taken.";

        } else {

            $role = ($accountType === 'admin') ? 'admin' : 'user';

            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("
                INSERT INTO users (username, email, password, role)
                VALUES (?, ?, ?, ?)
            ");

            $stmt->execute([
                $username,
                $email,
                $hash,
                $role
            ]);

            $success = ucfirst($role) . " account created successfully! You can now log in.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Register - WorkTracker</title>
    <link rel="stylesheet" href="/worktracker/assets/css/style.css">
</head>

<body class="auth-body">

<div class="auth-card">

    <h1>📋 WorkTracker</h1>
    <h2>Create Account</h2>

    <?php if ($error): ?>
        <div class="alert alert-error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="register.php">

        <label>Register as</label>

        <div class="role-choice">

            <label class="role-option">
                <input
                    type="radio"
                    name="account_type"
                    value="user"
                    <?= (($_POST['account_type'] ?? 'user') == 'user') ? 'checked' : '' ?>>
                <span>User</span>
            </label>

            <label class="role-option">
                <input
                    type="radio"
                    name="account_type"
                    value="admin"
                    <?= (($_POST['account_type'] ?? '') == 'admin') ? 'checked' : '' ?>>
                <span>Admin</span>
            </label>

        </div>

        <label>Username</label>
        <input
            type="text"
            name="username"
            required
            value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">

        <label>Email</label>
        <input
            type="email"
            name="email"
            required
            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

        <label>Password</label>
        <input
            type="password"
            name="password"
            required>

        <label>Confirm Password</label>
        <input
            type="password"
            name="confirm_password"
            required>

        <button type="submit" class="btn-primary">
            Register
        </button>

    </form>

    <p class="auth-switch">
        Already have an account?
        <a href="login.php">Login here</a>
    </p>

</div>

</body>

</html>