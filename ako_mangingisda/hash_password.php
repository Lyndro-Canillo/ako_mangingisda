<?php
// File: hash_password.php
// Ilagay sa C:/xampp/htdocs/ako_mangingisda/hash_password.php

echo "<h2>🔐 Password Hasher for Ako Mangingisda</h2>";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $password = $_POST['password'];
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    
    echo "<div style='background: #f0f0f0; padding: 20px; margin: 20px; border-radius: 5px;'>";
    echo "<strong>Original Password:</strong> " . htmlspecialchars($password) . "<br><br>";
    echo "<strong>Hashed Password:</strong> <br>" . $hashed . "<br><br>";
    echo "<strong>SQL to update:</strong><br>";
    echo "<code>UPDATE users SET password_hash = '" . $hashed . "' WHERE email = 'user@email.com';</code>";
    echo "</div>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial; padding: 20px; background: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        input[type=password], input[type=text] { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 5px; }
        input[type=submit] { background: #667eea; color: white; padding: 12px 20px; border: none; border-radius: 5px; cursor: pointer; }
        input[type=submit]:hover { background: #764ba2; }
    </style>
</head>
<body>
    <div class="container">
        <h3>Enter Password to Hash:</h3>
        <form method="POST">
            <input type="text" name="password" placeholder="Enter password" required>
            <input type="submit" value="Generate Hash">
        </form>
    </div>
</body>
</html>