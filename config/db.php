<?php
// ------------------------------------------------------
// Database Configuration
// Update these values to match your local XAMPP/MySQL setup
// ------------------------------------------------------
$DB_HOST = "localhost";
$DB_NAME = "my_worktracker";
$DB_USER = "root";
$DB_PASS = ""; // default XAMPP MySQL password is empty

// Anyone registering with "Admin" selected must enter this code.
// Change it to something private only your team knows.
$ADMIN_SIGNUP_CODE = "WORKTRACKER-ADMIN-2026";

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
