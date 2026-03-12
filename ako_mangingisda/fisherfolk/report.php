<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'Fisherfolk') {
    header("Location: ../index.php");
    exit();
}

$conn = getConnection();
$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle report submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $report_type = $_POST['report_type'];
    $description = $_POST['description'];
    $gps_coordinates = $_POST['gps_coordinates'];
    
    // Handle file upload
    $photo = '';
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $target_dir = "../assets/uploads/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $photo = time() . '_' . basename($_FILES['photo']['name']);
        $target_file = $target_dir . $photo;
        move_uploaded_file($_FILES['photo']['tmp_name'], $target_file);
    }
    
    $sql = "INSERT INTO reports (user_id, report_type, description, gps_coordinates, photo_evidence) 
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issss", $user_id, $report_type, $description, $gps_coordinates, $photo);
    
    if ($stmt->execute()) {
        $message = "Report submitted successfully!";
        
        // Create notification for admin (simplified - would need admin IDs)
        $admin_notif = "INSERT INTO notifications (user_id, message, type) 
                       SELECT user_id, 'New report submitted by " . $_SESSION['full_name'] . "', 'Alert' 
                       FROM users WHERE user_type = 'Admin'";
        $conn->query($admin_notif);
    } else {
        $error = "Error submitting report: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Incident - Ako Mangingisda</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container dashboard">
        <div class="dashboard-header">
            <h1>📝 Report Incident</h1>
            <div class="user-info">
                <span>Welcome, <strong><?php echo $_SESSION['full_name']; ?></strong></span>
                <a href="dashboard.php" class="nav-btn">Back to Dashboard</a>
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
        
        <div class="nav-menu">
            <a href="dashboard.php" class="nav-btn">Dashboard</a>
            <a href="report.php" class="nav-btn active">Report Incident</a>
            <a href="activities.php" class="nav-btn">My Activities</a>
            <a href="profile.php" class="nav-btn">Profile</a>
        </div>
        
        <?php if ($message): ?>
            <div class="alert success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="content-section">
            <form method="POST" action="" enctype="multipart/form-data" class="report-form">
                <div class="form-group">
                    <label>Report Type:</label>
                    <select name="report_type" required>
                        <option value="">Select Type</option>
                        <option value="Illegal Fishing">Illegal Fishing</option>
                        <option value="Environmental Concern">Environmental Concern</option>
                        <option value="Accident">Accident</option>
                        <option value="Emergency">Emergency</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Description:</label>
                    <textarea name="description" rows="5" required placeholder="Describe what happened..."></textarea>
                </div>
                
                <div class="form-group">
                    <label>GPS Coordinates:</label>
                    <input type="text" name="gps_coordinates" placeholder="e.g., 8.1554° N, 123.9876° E" required>
                    <small><button type="button" onclick="getLocation()" class="btn-small">📍 Get Current Location</button></small>
                </div>
                
                <div class="form-group">
                    <label>Photo Evidence (optional):</label>
                    <input type="file" name="photo" accept="image/*">
                </div>
                
                <button type="submit" name="submit" class="btn">Submit Report</button>
            </form>
        </div>
    </div>
    
    <script>
    function getLocation() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                document.querySelector('input[name="gps_coordinates"]').value = lat + ', ' + lng;
            });
        } else {
            alert("Geolocation is not supported by this browser.");
        }
    }
    </script>
</body>
</html>