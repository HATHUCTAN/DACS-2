<?php

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3307');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'electronics_store');

function getDBConnection() {
    try {
        $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

        if ($conn->connect_error) {
            die("Kết nối thất bại: " . $conn->connect_error);
        }

        $conn->set_charset("utf8mb4");
        
        return $conn;
    } catch (Exception $e) {
        die("Lỗi kết nối database: " . $e->getMessage());
    }
}

function closeDBConnection($conn) {
    if ($conn) {
        $conn->close();
    }
}
?>

