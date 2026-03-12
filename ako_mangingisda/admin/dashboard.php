<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'Admin') {
    header("Location: ../index.php");
    exit();
}

$conn = getConnection();

// Get statistics
$total_fisherfolk = $conn->query("SELECT COUNT(*) as count FROM users WHERE user_type = 'Fisherfolk'")->fetch_assoc()['count'];
$total_reports = $conn->query("SELECT COUNT(*) as count FROM reports")->fetch_assoc()['count'];
$pending_reports = $conn->query("SELECT COUNT(*) as count FROM reports WHERE status = 'Pending'")->fetch_assoc()['count'];
$active_announcements = $conn->query("SELECT COUNT(*) as count FROM announcements WHERE expiry_date > CURDATE() OR expiry_date IS NULL")->fetch_assoc()['count'];

// Get recent reports
$recent_reports = $conn->query("
    SELECT r.*, u.full_name 
    FROM reports r 
    JOIN users u ON r.user_id = u.user_id 
    ORDER BY r.date_time_reported DESC 
    LIMIT 10
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Ako Mangingisda</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container dashboard">
        <div class="dashboard-header">
            <h1>👨‍💼 Admin Dashboard - Ako Mangingisda</h1>
            <div class="user-info">
                <span>Welcome, <strong><?php echo $_SESSION['full_name']; ?></strong></span>
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
        
        <div class="nav-menu">
            <a href="dashboard.php" class="nav-btn active">Dashboard</a>
            <a href="announcements.php" class="nav-btn">Announcements</a>
            <a href="weather.php" class="nav-btn">Weather Updates</a>
            <a href="reports.php" class="nav-btn">Manage Reports</a>
            <a href="fisherfolk.php" class="nav-btn">Fisherfolk</a>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Fisherfolk</h3>
                <div class="number"><?php echo $total_fisherfolk; ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Reports</h3>
                <div class="number"><?php echo $total_reports; ?></div>
            </div>
            <div class="stat-card">
                <h3>Pending Reports</h3>
                <div class="number"><?php echo $pending_reports; ?></div>
            </div>
            <div class="stat-card">
                <h3>Active Announcements</h3>
                <div class="number"><?php echo $active_announcements; ?></div>
            </div>
        </div>
        
        <div class="content-section">
            <h2>📋 Recent Reports</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Reporter</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Location</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($report = $recent_reports->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo date('M d, H:i', strtotime($report['date_time_reported'])); ?></td>
                        <td><?php echo $report['full_name']; ?></td>
                        <td><span class="badge <?php echo strtolower(str_replace(' ', '-', $report['report_type'])); ?>"><?php echo $report['report_type']; ?></span></td>
                        <td><span class="status <?php echo strtolower($report['status']); ?>"><?php echo $report['status']; ?></span></td>
                        <td><?php echo $report['gps_coordinates']; ?></td>
                        <td>
                            <a href="view_report.php?id=<?php echo $report['report_id']; ?>" class="btn-small">View</a>
                            <a href="update_report.php?id=<?php echo $report['report_id']; ?>" class="btn-small">Update</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <style>
    .data-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
    }
    
    .data-table th,
    .data-table td {
        padding: 12px;
        text-align: left;
        border-bottom: 1px solid #ddd;
    }
    
    .data-table th {
        background: #667eea;
        color: white;
    }
    
    .data-table tr:hover {
        background: #f5f5f5;
    }
    
    .status {
        padding: 3px 10px;
        border-radius: 15px;
        font-size: 12px;
        font-weight: 600;
    }
    
    .status.pending {
        background: #ffc107;
        color: #333;
    }
    
    .status.in-progress {
        background: #17a2b8;
        color: white;
    }
    
    .status.resolved {
        background: #28a745;
        color: white;
    }
    
    .btn-small {
        display: inline-block;
        padding: 5px 10px;
        background: #667eea;
        color: white;
        text-decoration: none;
        border-radius: 3px;
        font-size: 12px;
        margin-right: 5px;
    }
    
    .btn-small:hover {
        background: #764ba2;
    }
    </style>
</body>
</html>