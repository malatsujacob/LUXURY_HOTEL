<?php
require_once 'db_config.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (!empty($full_name) && !empty($email) && !empty($password)) {
        $password_hash = password_hash($password, PASSWORD_BCRYPT);
        
        try {
            $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, 'customer')");
            $stmt->execute([$full_name, $email, $password_hash]);
            $message = "<p style='color:green;'>Registration successful! <a href='login.php'>Login here</a></p>";
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $message = "<p style='color:red;'>This email is already registered.</p>";
            } else {
                $message = "<p style='color:red;'>An error occurred: " . $e->getMessage() . "</p>";
            }
        }
    } else {
        $message = "<p style='color:red;'>Please fill all fields.</p>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register - LUXURY_HOTEL</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .form-container { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); width: 100%; max-width: 400px; }
        h2 { text-align: center; color: #333; }
        input { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #d4af37; border: none; color: white; font-size: 16px; border-radius: 4px; cursor: pointer; }
        button:hover { background: #aa882c; }
        .link-text { text-align: center; margin-top: 15px; display: block; color: #666; text-decoration: none; }
    </style>
</head>
<body>
<div class="form-container">
    <h2>Client Registration</h2>
    <?php echo $message; ?>
    <form action="register.php" method="POST">
        <input type="text" name="full_name" placeholder="Full Name" required>
        <input type="email" name="email" placeholder="Email Address" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Create Account</button>
    </form>
    <a class="link-text" href="login.php">Already have an account? Login here</a>
</div>
</body>
</html>