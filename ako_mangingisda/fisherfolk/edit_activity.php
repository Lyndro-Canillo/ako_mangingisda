<?php
require_once '../config/database.php';

// Check if user is logged in and is fisherfolk
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'Fisherfolk') {
    header("Location: ../index.php");
    exit();
}

$conn = getConnection();
$user_id = $_SESSION['user_id'];
$log_id = $_GET['id'] ?? 0;
$message = '';
$error = '';

// Get activity data
$activity = $conn->prepare("SELECT * FROM activities_log WHERE log_id = ? AND user_id = ?");
$activity->bind_param("ii", $log_id, $user_id);
$activity->execute();
$result = $activity->get_result();

if ($result->num_rows == 0) {
    header("Location: activities.php");
    exit();
}

$row = $result->fetch_assoc();

// Handle update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $activity_date = $_POST['activity_date'];
    $start_gps = $_POST['start_gps'];
    $end_gps = $_POST['end_gps'];
    $catch_estimate = $_POST['catch_estimate'];
    $duration_hours = $_POST['duration_hours'];
    $fishing_ground = $_POST['fishing_ground'];
    
    $sql = "UPDATE activities_log SET 
            activity_date = ?, start_gps = ?, end_gps = ?, 
            catch_estimate = ?, duration_hours = ?, fishing_ground = ?
            WHERE log_id = ? AND user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssddiii", $activity_date, $start_gps, $end_gps, $catch_estimate, $duration_hours, $fishing_ground, $log_id, $user_id);
    
    if ($stmt->execute()) {
        $message = "Activity updated successfully!";
        // Refresh data
        $activity->execute();
        $row = $activity->get_result()->fetch_assoc();
    } else {
        $error = "Error updating activity: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Activity - Ako Mangingisda</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container dashboard">
        <div class="dashboard-header">
            <h1><i class="fas fa-edit"></i> Edit Fishing Activity</h1>
            <div class="user-info">
                <span>Welcome, <strong><?php echo $_SESSION['full_name']; ?></strong></span>
                <a href="activities.php" class="nav-btn"><i class="fas fa-arrow-left"></i> Back to Activities</a>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <?php if ($message): ?>
            <div class="alert success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="content-section">
            <form method="POST" action="" class="report-form">
                <div class="form-group">
                    <label>Date:</label>
                    <input type="date" name="activity_date" value="<?php echo $row['activity_date']; ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Fishing Ground:</label>
                    <input type="text" name="fishing_ground" value="<?php echo htmlspecialchars($row['fishing_ground'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Start GPS:</label>
                    <input type="text" name="start_gps" value="<?php echo htmlspecialchars($row['start_gps']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>End GPS:</label>
                    <input type="text" name="end_gps" value="<?php echo htmlspecialchars($row['end_gps']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Catch Estimate (kg):</label>
                    <input type="number" name="catch_estimate" step="0.1" value="<?php echo $row['catch_estimate']; ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Duration (hours):</label>
                    <input type="number" name="duration_hours" step="0.5" value="<?php echo $row['duration_hours']; ?>" required>
                </div>
                
                <button type="submit" class="btn"><i class="fas fa-save"></i> Update Activity</button>
                <a href="activities.php" class="btn" style="background: #6c757d;"><i class="fas fa-times"></i> Cancel</a>
            </form>
        </div>
    </div>
</body>
</html>