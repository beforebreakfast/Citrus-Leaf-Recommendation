<?php
function get_connection() {
    $host = "127.0.0.1";
    $db   = "mydbtest2";   // ✅ ตรงกับรูป
    $user = "root";
    $pass = "";

    try {
        $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch (PDOException $e) {
        die("❌ Database connection error: " . $e->getMessage());
    }
}
