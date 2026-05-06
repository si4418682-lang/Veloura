<?php
/**
 * Veloura — Database Configuration
 * 
 * MySQL connection using PDO.
 * Update credentials below to match your XAMPP / server setup.
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');          // Default XAMPP user
define('DB_PASS', '');              // Default XAMPP has no password
define('DB_NAME', 'veloura_db');

/**
 * Get a PDO database connection.
 * 
 * @return PDO
 * @throws PDOException
 */
function getDBConnection() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database connection failed. Please ensure MySQL is running.'
        ]);
        exit;
    }
}
