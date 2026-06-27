<?php
require_once 'db_config.php';

// Define the absolute clean password string
$raw_password = 'Jack.02.+ma';
$email = 'malatsujacob@gmail.com';

// Generate a fresh, perfectly accurate BCRYPT hash
$new_hash = password_hash($raw_password, PASSWORD_BCRYPT);

try {
    // Check if the user exists first
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        // Update existing user to ensure the hash is perfectly clean
        $update = $pdo->prepare("UPDATE users SET password_hash = ?, role = 'admin', full_name = 'malatsu jacob' WHERE email = ?");
        $update->execute([$new_hash, $email]);
        echo "<h2 style='color: green; font-family: Arial;'>Success: Admin password hash reset perfectly!</h2>";
    } else {
        // Insert brand new if it didn't exist
        $insert = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role) VALUES ('malatsu jacob', ?, ?, 'admin')");
        $insert->execute([$email, $new_hash]);
        echo "<h2 style='color: green; font-family: Arial;'>Success: Admin account created from scratch with pristine hash!</h2>";
    }
    
    echo "<p style='font-family: Arial;'>You can now delete this file and try logging in at <a href='login.php'>login.php</a>.</p>";
} catch (PDOException $e) {
    echo "<h2 style='color: red; font-family: Arial;'>Database Error: " . $e->getMessage() . "</h2>";
}
?>