<?php
require_once 'config/database.php';

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_type'] == 'Admin') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: fisherfolk/dashboard.php");
    }
    exit();
}

$error = '';
$success = '';

// Handle Login
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    $conn = getConnection();
    $sql = "SELECT * FROM users WHERE email = ? AND status = 'Active'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        if (password_verify($password, $row['password_hash'])) {
            $_SESSION['user_id'] = $row['user_id'];
            $_SESSION['full_name'] = $row['full_name'];
            $_SESSION['user_type'] = $row['user_type'];
            
            if ($row['user_type'] == 'Admin') {
                header("Location: admin/dashboard.php");
            } else {
                header("Location: fisherfolk/dashboard.php");
            }
            exit();
        } else {
            $error = "Invalid password!";
        }
    } else {
        $error = "Email not found or account inactive!";
    }
    $conn->close();
}

// Handle Registration
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {
    $full_name = $_POST['full_name'];
    $contact = $_POST['contact'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    $conn = getConnection();
    
    // Check if email exists
    $check = $conn->prepare("SELECT email FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();
    
    if ($check->num_rows > 0) {
        $error = "Email already registered!";
    } else {
        // Insert new fisherfolk
        $sql = "INSERT INTO users (full_name, contact_number, email, password_hash, user_type) VALUES (?, ?, ?, ?, 'Fisherfolk')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $full_name, $contact, $email, $password);
        
        if ($stmt->execute()) {
            $user_id = $conn->insert_id;
            
            // Create fisherfolk profile
            $profile = "INSERT INTO fisherfolk_profile (user_id, fishing_ground, years_experience) VALUES (?, ?, ?)";
            $pstmt = $conn->prepare($profile);
            $years = 0; // Default value
            $ground = "To be updated";
            $pstmt->bind_param("isi", $user_id, $ground, $years);
            $pstmt->execute();
            
            $success = "Registration successful! You can now login.";
        } else {
            $error = "Registration failed: " . $conn->error;
        }
    }
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ako Mangingisda - Fisherfolk Web Portal</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🎣 Ako Mangingisda</h1>
            <p>Fisherfolk Web Portal - Maigo, Lanao del Norte</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="login-register">
            <!-- Login Form -->
            <div class="form-container">
                <h2>Login</h2>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Email:</label>
                        <input type="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label>Password:</label>
                        <input type="password" name="password" required>
                    </div>
                    <button type="submit" name="login" class="btn">Login</button>
                </form>
            </div>
            
            <!-- Register Form -->
            <div class="form-container">
                <h2>Register as Fisherfolk</h2>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Full Name:</label>
                        <input type="text" name="full_name" required>
                    </div>
                    <div class="form-group">
                        <label>Contact Number:</label>
                        <input type="text" name="contact" required>
                    </div>
                    <div class="form-group">
                        <label>Email:</label>
                        <input type="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label>Password:</label>
                        <input type="password" name="password" required>
                    </div>
                    <button type="submit" name="register" class="btn">Register</button>
                </form>
            </div>
        </div>
        
        <div class="sdg-section">
            <h3>Supporting UN Sustainable Development Goals:</h3>
            <div class="sdg-icons">
                <span>SDG 1</span> <span>SDG 8</span> <span>SDG 9</span> 
                <span>SDG 11</span> <span>SDG 13</span> <span>SDG 14</span> <span>SDG 16</span>
            </div>
        </div>
    </div>
</body>
</html>