<?php
// Must be included AFTER auth_check.php (or after session_start + login check)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: /worktracker/dashboard.php?error=forbidden");
    exit();
}
