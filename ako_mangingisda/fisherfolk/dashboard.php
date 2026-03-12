<?php
require_once '../config/database.php';

// Check if user is logged in and is fisherfolk
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'Fisherfolk') {
    header("Location: ../index.php");
    exit();
}

$conn = getConnection();

// Get fisherfolk profile
$user_id = $_SESSION['user_id'];
$sql = "SELECT u.*, fp.* FROM users u 
        LEFT JOIN fisherfolk_profile fp ON u.user_id = fp.user_id 
        WHERE u.user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Get recent announcements
$announcements = $conn->query("SELECT * FROM announcements ORDER BY date_posted DESC LIMIT 5");

// Get recent weather updates
$weather = $conn->query("SELECT * FROM weather_updates ORDER BY posted_at DESC LIMIT 3");

// Get unread notifications count
$notif_count = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE user_id = $user_id AND is_read = FALSE")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fisherfolk Dashboard - Ako Mangingisda</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container dashboard">
        <div class="dashboard-header">
            <h1>🎣 Ako Mangingisda - Fisherfolk Dashboard</h1>
            <div class="user-info">
                <span>Welcome, <strong><?php echo $_SESSION['full_name']; ?></strong></span>
                <?php if ($notif_count > 0): ?>
                    <span class="notification-badge">🔔 <?php echo $notif_count; ?></span>
                <?php endif; ?>
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
        
        <div class="nav-menu">
            <a href="dashboard.php" class="nav-btn active">Dashboard</a>
            <a href="report.php" class="nav-btn">Report Incident</a>
            <a href="activities.php" class="nav-btn">My Activities</a>
            <a href="profile.php" class="nav-btn">Profile</a>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <h3>My Reports</h3>
                <div class="number">
                    <?php 
                    $reports = $conn->query("SELECT COUNT(*) as count FROM reports WHERE user_id = $user_id")->fetch_assoc()['count'];
                    echo $reports;
                    ?>
                </div>
            </div>
            <div class="stat-card">
                <h3>Pending Reports</h3>
                <div class="number">
                    <?php 
                    $pending = $conn->query("SELECT COUNT(*) as count FROM reports WHERE user_id = $user_id AND status = 'Pending'")->fetch_assoc()['count'];
                    echo $pending;
                    ?>
                </div>
            </div>
            <div class="stat-card">
                <h3>Resolved Reports</h3>
                <div class="number">
                    <?php 
                    $resolved = $conn->query("SELECT COUNT(*) as count FROM reports WHERE user_id = $user_id AND status = 'Resolved'")->fetch_assoc()['count'];
                    echo $resolved;
                    ?>
                </div>
            </div>
        </div>
        
        <div class="content-section">
            <h2>📍 Current Weather & Fishing Conditions</h2>
            <div class="weather-updates">
                <?php while($w = $weather->fetch_assoc()): ?>
                <div class="weather-card">
                    <h3><?php echo date('F j, Y', strtotime($w['forecast_date'])); ?></h3>
                    <p>🌤️ Condition: <?php echo $w['weather_condition']; ?></p>
                    <p>💨 Wind: <?php echo $w['wind_speed']; ?> km/h</p>
                    <p>🌊 Waves: <?php echo $w['wave_height']; ?> m</p>
                    <p class="advisory">⚠️ <?php echo $w['advisory_message']; ?></p>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
        
        <div class="content-section">
            <h2>📢 Latest Announcements</h2>
            <div class="announcements-list">
                <?php while($a = $announcements->fetch_assoc()): ?>
                <div class="announcement-item <?php echo strtolower($a['priority_level']); ?>">
                    <h3><?php echo $a['title']; ?></h3>
                    <small>Posted: <?php echo date('M d, Y', strtotime($a['date_posted'])); ?></small>
                    <p><?php echo substr($a['content'], 0, 200); ?>...</p>
                    <span class="badge <?php echo strtolower($a['type']); ?>"><?php echo $a['type']; ?></span>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
    
    <style>
    .weather-updates {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }
    
    .weather-card {
        background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        padding: 20px;
        border-radius: 8px;
        border-left: 4px solid #667eea;
    }
    
    .weather-card h3 {
        margin-bottom: 10px;
        color: #333;
    }
    
    .advisory {
        margin-top: 10px;
        padding: 10px;
        background: rgba(255,255,255,0.5);
        border-radius: 5px;
        font-weight: 500;
    }
    
    .announcement-item {
        background: white;
        padding: 20px;
        margin-bottom: 15px;
        border-radius: 8px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        position: relative;
    }
    
    .announcement-item.critical {
        border-left: 4px solid #dc3545;
    }
    
    .announcement-item.high {
        border-left: 4px solid #fd7e14;
    }
    
    .announcement-item.medium {
        border-left: 4px solid #ffc107;
    }
    
    .badge {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 15px;
        font-size: 12px;
        font-weight: 600;
        margin-top: 10px;
    }
     
    .badge.weather {
        background: #17a2b8;
        color: white;
    }
    
    .badge.regulation {
        background: #28a745;
        color: white;
    }
    
    .badge.emergency {
        background: #dc3545;
        color: white;
    }
    
    .notification-badge {
        background: #dc3545;
        color: white;
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 12px;
    }
    </style>
</body>
</html>