<?php
// ─────────────────────────────────────────────
//  Hospital Management System — DB Config
//  Edit host/user/pass to match your MySQL setup
// ─────────────────────────────────────────────
define('DB_HOST', '127.0.0.1'); 
define('DB_PORT', '3306'); 
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'hospital_db');

function getDB() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        http_response_code(500);
        echo json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]);
        exit;
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}
?>
