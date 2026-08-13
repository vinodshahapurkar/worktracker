<?php
// Requires $pdo (from config/db.php) to already be available.

function log_activity($pdo, $actorId, $action, $details = '') {
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_log (actor_id, action, details) VALUES (?, ?, ?)");
        $stmt->execute([$actorId, $action, $details]);
    } catch (Exception $e) {
        // Never let logging failure break the main action
    }
}
