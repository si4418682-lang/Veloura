<?php
/**
 * Veloura — Database Setup
 * 
 * Run this file ONCE to create the database and reservations table.
 * Access via: http://localhost/restraurent/api/db_setup.php
 */

header('Content-Type: text/html; charset=utf-8');

$host = 'localhost';
$user = 'root';
$pass = '';

try {
    // Connect without specifying a database first
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `veloura_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✅ Database <strong>veloura_db</strong> created successfully.<br><br>";

    // Use the database
    $pdo->exec("USE `veloura_db`");

    // Create reservations table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `reservations` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `first_name` VARCHAR(100) NOT NULL,
            `last_name` VARCHAR(100) NOT NULL,
            `email` VARCHAR(150) NOT NULL,
            `phone` VARCHAR(30) DEFAULT NULL,
            `reservation_date` DATE NOT NULL,
            `service` VARCHAR(80) NOT NULL,
            `guests` VARCHAR(30) NOT NULL,
            `experience` VARCHAR(100) NOT NULL,
            `special_requests` TEXT DEFAULT NULL,
            `status` ENUM('pending', 'confirmed', 'cancelled') NOT NULL DEFAULT 'pending',
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_date` (`reservation_date`),
            INDEX `idx_status` (`status`),
            INDEX `idx_email` (`email`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✅ Table <strong>reservations</strong> created successfully.<br><br>";

    echo "<hr><br>";
    echo "🎉 <strong>Setup complete!</strong> Your Veloura reservation system is ready.<br>";
    echo "You can now accept reservations from the website.<br><br>";
    echo "<em style='color:#888;'>You can safely delete this file (db_setup.php) after running it once.</em>";

} catch (PDOException $e) {
    echo "❌ <strong>Error:</strong> " . htmlspecialchars($e->getMessage());
    echo "<br><br><em>Make sure XAMPP MySQL is running.</em>";
}
