<?php
/**
 * Database Connection File
 * BCP Clinic Management System
 * 
 * This file handles the PDO database connection
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'bcp_clinic');
define('DB_USER', 'root');
define('DB_PASS', '');

/**
 * Get database connection
 * @return PDO|null
 */
function getDBConnection() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        error_log("Database Connection Error: " . $e->getMessage());
        return null;
    }
}

/**
 * Check if database connection is active
 * @return bool
 */
function isDBConnected() {
    try {
        $pdo = getDBConnection();
        if ($pdo) {
            return true;
        }
        return false;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Run a simple query to test the database
 * @return string
 */
function testDBConnection() {
    try {
        $pdo = getDBConnection();
        if ($pdo) {
            return "Database connected successfully!";
        } else {
            return "Failed to connect to database.";
        }
    } catch (Exception $e) {
        return "Error: " . $e->getMessage();
    }
}

