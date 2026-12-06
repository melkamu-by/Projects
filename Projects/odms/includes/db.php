<?php
/**
 * Module  : Database access
 * Role    : System
 * Purpose : One shared PDO connection with prepared statements
 * Input   : none
 * Output  : PDO object
 * Uses    : config/config.php
 */
require_once __DIR__ . '/../config/config.php';

/** Returns one shared PDO connection. Prepared statements prevent SQL injection. */
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Database connection failed. Check config/config.php and make sure MySQL is running.');
        }
    }
    return $pdo;
}
