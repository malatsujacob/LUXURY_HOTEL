<?php
// Prevent multiple session initializations
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'luxury_hotel_db';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    die("Database Connection Failure: " . $e->getMessage());
}

// Global business contacts configuration
define('HOTEL_ADDRESS', 'Mbale Republic Street');
define('HOTEL_CONTACT_1', '0761216804');
define('HOTEL_CONTACT_2', '0747499176');
define('CURRENCY', 'UGX');
?>