<?php
/**
 * config.php
 * -----------------------------------------------------------
 * Database configuration and MySQLi connection helper.
 * Used by every other PHP file in the back_end/ folder.
 * -----------------------------------------------------------
 */

// ---------- Database credentials (XAMPP defaults) ----------
$DB_HOST = '127.0.0.1';
$DB_PORT = 3306;
$DB_NAME = 'school_inventory_db';
$DB_USER = 'root';
$DB_PASS = '';           // XAMPP default: empty password
$DB_CHARSET = 'utf8mb4';

// ---------- Application settings ----------
$APP_NAME = 'School Inventory & Asset Management System';
$APP_TIMEZONE = 'Africa/Kampala';   // change if you're elsewhere
$APP_ALLOWED_ORIGINS = [];

date_default_timezone_set($APP_TIMEZONE);

// ---------- MySQLi connection (singleton) ----------
function db(): mysqli
{
    // Pull the top-level config variables into this function's scope
    global $DB_HOST, $DB_PORT, $DB_NAME, $DB_USER, $DB_PASS, $DB_CHARSET;

    static $conn = null;

    if ($conn === null) {
        // Make MySQLi throw exceptions on errors (easier to debug)
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        try {
            $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME, $DB_PORT);
            $conn->set_charset($DB_CHARSET);
        } catch (mysqli_sql_exception $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error'   => 'Database connection failed.',
            ]);
            exit;
        }
    }

    return $conn;
}