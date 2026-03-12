<?php
require_once '../config/database.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'Admin') {
    header("Location: ../index.php");
    exit();
}

$conn = getConnection();
$message = '';
$error = '';

// Handle report status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $report_id = $_POST['report_id'];
    $status = $_POST['status'];
    $admin_notes = $_POST['admin_notes'];
    
    $sql = "UPDATE reports SET status = ?, admin_notes = ? WHERE report_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $status, $admin_notes, $report_id);
    
    if ($stmt->execute()) {
        $message = "Report status updated successfully!";
        
        // Notify the fisherfolk
        $get_user = $conn->query("SELECT user_id FROM reports WHERE report_id = $report_id");
        $user = $get_user->fetch_assoc();
        
        $notif = "INSERT INTO notifications (user_id, message, type) VALUES (?, 'Your report status has been updated to: " . $status . "', 'Info')";
        $nstmt = $conn->prepare($notif);
        $nstmt->bind_param("i", $user['user_id']);
        $nstmt->execute();
    } else {
        $error = "Error updating report: " . $conn->error;
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $report_id = $_GET['delete'];
    $sql = "DELETE FROM reports WHERE report_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $report_id);
    
    if ($stmt->execute()) {
        $message = "Report deleted successfully!";
    } else {
        $error = "Error deleting report: " . $conn->error;
    }
}

// Filters
$status_filter = $_GET['status'] ?? 'all';
$type_filter = $_GET['type'] ?? 'all';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build query
$query = "
    SELECT r.*, u.full_name, u.contact_number 
    FROM reports r 
    JOIN users u ON r.user_id = u.user_id 
    WHERE 1=1
";

if ($status_filter != 'all') {
    $query .= " AND r.status = '$status_filter'";
}
if ($type_filter != 'all') {
    $query .= " AND r.report_type = '$type_filter'";
}
if ($date_from) {
    $query .= " AND DATE(r.date_time_reported) >= '$date_from'";
}
if ($date_to) {
    $query .= " AND DATE(r.date_time_reported) <= '$date_to'";
}

$query .= " ORDER BY r.date_time_reported DESC";

$reports = $conn->query($query);

// Get statistics
$stats = $conn->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'In-Progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as resolved,
        SUM(CASE WHEN report_type = 'Emergency' THEN 1 ELSE 0 END) as emergencies
    FROM reports
")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Reports - Ako Mangingisda Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container dashboard">
        <div class="dashboard-header">
            <h1><i class="fas fa-exclamation-triangle"></i> Manage Reports</h1>
            <div class="user-info">
                <span>Welcome, <strong><?php echo $_SESSION['full_name']; ?></strong> (Admin)</span>
                <a href="dashboard.php" class="nav-btn"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <div class="nav-menu">
            <a href="dashboard.php" class="nav-btn"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="announcements.php" class="nav-btn"><i class="fas fa-bullhorn"></i> Announcements</a>
            <a href="weather.php" class="nav-btn"><i class="fas fa-cloud-sun"></i> Weather</a>
            <a href="reports.php" class="nav-btn active"><i class="fas fa-exclamation-triangle"></i> Reports</a>
            <a href="fisherfolk.php" class="nav-btn"><i class="fas fa-users"></i> Fisherfolk</a>
        </div>
        
        <?php if ($message): ?>
            <div class="alert success"><i class="fas fa-check-circle"></i> <?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <i class="fas fa-file-alt"></i>
                <h3>Total Reports</h3>
                <div class="number"><?php echo $stats['total']; ?></div>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <i class="fas fa-clock"></i>
                <h3>Pending</h3>
                <div class="number"><?php echo $stats['pending']; ?></div>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                <i class="fas fa-spinner"></i>
                <h3>In Progress</h3>
                <div class="number"><?php echo $stats['in_progress']; ?></div>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                <i class="fas fa-check-circle"></i>
                <h3>Resolved</h3>
                <div class="number"><?php echo $stats['resolved']; ?></div>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                <i class="fas fa-exclamation"></i>
                <h3>Emergencies</h3>
                <div class="number"><?php echo $stats['emergencies']; ?></div>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="content-section">
            <h2><i class="fas fa-filter"></i> Filter Reports</h2>
            <form method="GET" action="" class="filter-form">
                <div class="form-row">
                    <div class="form-group">
                        <label>Status:</label>
                        <select name="status">
                            <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="Pending" <?php echo $status_filter == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="In-Progress" <?php echo $status_filter == 'In-Progress' ? 'selected' : ''; ?>>In Progress</option>
                            <option value="Resolved" <?php echo $status_filter == 'Resolved' ? 'selected' : ''; ?>>Resolved</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Report Type:</label>
                        <select name="type">
                            <option value="all" <?php echo $type_filter == 'all' ? 'selected' : ''; ?>>All Types</option>
                            <option value="Illegal Fishing" <?php echo $type_filter == 'Illegal Fishing' ? 'selected' : ''; ?>>Illegal Fishing</option>
                            <option value="Environmental Concern" <?php echo $type_filter == 'Environmental Concern' ? 'selected' : ''; ?>>Environmental</option>
                            <option value="Accident" <?php echo $type_filter == 'Accident' ? 'selected' : ''; ?>>Accident</option>
                            <option value="Emergency" <?php echo $type_filter == 'Emergency' ? 'selected' : ''; ?>>Emergency</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Date From:</label>
                        <input type="date" name="date_from" value="<?php echo $date_from; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Date To:</label>
                        <input type="date" name="date_to" value="<?php echo $date_to; ?>">
                    </div>
                </div>
                
                <div class="filter-actions">
                    <button type="submit" class="btn"><i class="fas fa-search"></i> Apply Filters</button>
                    <a href="reports.php" class="btn" style="background: #6c757d;"><i class="fas fa-undo"></i> Reset</a>
                </div>
            </form>
        </div>
        
        <!-- Reports List -->
        <div class="content-section">
            <h2><i class="fas fa-list"></i> Reports List</h2>
            
            <div class="reports-container">
                <?php if ($reports->num_rows > 0): ?>
                    <?php while($report = $reports->fetch_assoc()): ?>
                        <div class="report-card <?php echo strtolower($report['status']); ?> <?php echo $report['report_type'] == 'Emergency' ? 'emergency' : ''; ?>">
                            <div class="report-header">
                                <div class="report-type-badge <?php echo strtolower(str_replace(' ', '-', $report['report_type'])); ?>">
                                    <i class="fas fa-<?php 
                                        echo $report['report_type'] == 'Emergency' ? 'exclamation-triangle' : 
                                            ($report['report_type'] == 'Illegal Fishing' ? 'fish' : 
                                            ($report['report_type'] == 'Accident' ? 'car-crash' : 'leaf')); 
                                    ?>"></i>
                                    <?php echo $report['report_type']; ?>
                                </div>
                                <div class="report-status <?php echo strtolower($report['status']); ?>">
                                    <i class="fas fa-circle"></i> <?php echo $report['status']; ?>
                                </div>
                            </div>
                            
                            <div class="report-body">
                                <div class="reporter-info">
                                    <strong><i class="fas fa-user"></i> <?php echo $report['full_name']; ?></strong>
                                    <small><i class="fas fa-phone"></i> <?php echo $report['contact_number']; ?></small>
                                    <small><i class="fas fa-clock"></i> <?php echo date('M d, Y h:i A', strtotime($report['date_time_reported'])); ?></small>
                                </div>
                                
                                <div class="report-location">
                                    <i class="fas fa-map-marker-alt"></i> <?php echo $report['gps_coordinates']; ?>
                                </div>
                                
                                <div class="report-description">
                                    <?php echo nl2br(htmlspecialchars($report['description'])); ?>
                                </div>
                                
                                <?php if ($report['photo_evidence']): ?>
                                    <div class="report-photo">
                                        <img src="../assets/uploads/<?php echo $report['photo_evidence']; ?>" alt="Evidence" onclick="openImage(this)">
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($report['admin_notes']): ?>
                                    <div class="admin-notes">
                                        <strong><i class="fas fa-sticky-note"></i> Admin Notes:</strong>
                                        <p><?php echo nl2br(htmlspecialchars($report['admin_notes'])); ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="report-footer">
                                <button onclick="showUpdateForm(<?php echo $report['report_id']; ?>)" class="btn-small update">
                                    <i class="fas fa-edit"></i> Update Status
                                </button>
                                <a href="?delete=<?php echo $report['report_id']; ?>" 
                                   class="btn-small delete"
                                   onclick="return confirm('Delete this report?')">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </div>
                            
                            <!-- Update Form (Hidden by default) -->
                            <div id="update-form-<?php echo $report['report_id']; ?>" class="update-form" style="display: none;">
                                <form method="POST" action="">
                                    <input type="hidden" name="report_id" value="<?php echo $report['report_id']; ?>">
                                    
                                    <div class="form-group">
                                        <label>Update Status:</label>
                                        <select name="status" required>
                                            <option value="Pending" <?php echo $report['status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="In-Progress" <?php echo $report['status'] == 'In-Progress' ? 'selected' : ''; ?>>In Progress</option>
                                            <option value="Resolved" <?php echo $report['status'] == 'Resolved' ? 'selected' : ''; ?>>Resolved</option>
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Admin Notes:</label>
                                        <textarea name="admin_notes" rows="3"><?php echo $report['admin_notes']; ?></textarea>
                                    </div>
                                    
                                    <button type="submit" name="update_status" class="btn-small">Update</button>
                                    <button type="button" onclick="hideUpdateForm(<?php echo $report['report_id']; ?>)" class="btn-small" style="background: #6c757d;">Cancel</button>
                                </form>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox fa-3x"></i>
                        <p>No reports found</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <style>
    .filter-form {
        background: #f9f9f9;
        padding: 20px;
        border-radius: 8px;
    }
    
    .filter-actions {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        margin-top: 20px;
    }
    
    .reports-container {
        display: grid;
        gap: 20px;
        margin-top: 20px;
    }
    
    .report-card {
        background: white;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        border-left: 4px solid #ddd;
    }
    
    .report-card.pending {
        border-left-color: #ffc107;
    }
    
    .report-card.in-progress {
        border-left-color: #17a2b8;
    }
    
    .report-card.resolved {
        border-left-color: #28a745;
    }
    
    .report-card.emergency {
        border-left-width: 6px;
    }
    
    .report-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
        padding-bottom: 10px;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .report-type-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 10px;
        border-radius: 15px;
        font-size: 12px;
        font-weight: 600;
    }
    
    .report-type-badge.illegal-fishing {
        background: #ff4444;
        color: white;
    }
    
    .report-type-badge.environmental-concern {
        background: #00C851;
        color: white;
    }
    
    .report-type-badge.accident {
        background: #ffbb33;
        color: #333;
    }
    
    .report-type-badge.emergency {
        background: #dc3545;
        color: white;
        animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
        0% { opacity: 1; }
        50% { opacity: 0.7; }
        100% { opacity: 1; }
    }
    
    .report-status {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 10px;
        border-radius: 15px;
        font-size: 12px;
        font-weight: 600;
    }
    
    .report-status.pending {
        background: #ffc107;
        color: #333;
    }
    
    .report-status.in-progress {
        background: #17a2b8;
        color: white;
    }
    
    .report-status.resolved {
        background: #28a745;
        color: white;
    }
    
    .report-body {
        margin-bottom: 15px;
    }
    
    .reporter-info {
        display: flex;
        flex-direction: column;
        gap: 5px;
        margin-bottom: 10px;
        color: #666;
    }
    
    .report-location {
        background: #f8f9fa;
        padding: 8px;
        border-radius: 5px;
        margin-bottom: 10px;
        font-family: monospace;
        font-size: 14px;
    }
    
    .report-description {
        color: #333;
        line-height: 1.6;
        margin-bottom: 15px;
        padding: 10px;
        background: #f8f9fa;
        border-radius: 5px;
    }
    
    .report-photo {
        margin-bottom: 15px;
    }
    
    .report-photo img {
        max-width: 100%;
        max-height: 200px;
        border-radius: 5px;
        cursor: pointer;
    }
    
    .admin-notes {
        background: #e3f2fd;
        padding: 10px;
        border-radius: 5px;
        margin-top: 10px;
    }
    
    .report-footer {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        border-top: 1px solid #f0f0f0;
        padding-top: 15px;
    }
    
    .update-form {
        margin-top: 15px;
        padding: 15px;
        background: #f8f9fa;
        border-radius: 5px;
    }
    
    .btn-small.update {
        background: #17a2b8;
    }
    
    .btn-small.delete {
        background: #dc3545;
    }
    
    /* Modal for image */
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        padding-top: 50px;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.9);
    }
    
    .modal-content {
        margin: auto;
        display: block;
        max-width: 90%;
        max-height: 90%;
    }
    
    .close {
        position: absolute;
        top: 15px;
        right: 35px;
        color: #f1f1f1;
        font-size: 40px;
        font-weight: bold;
        cursor: pointer;
    }
    </style>
    
    <script>
    function showUpdateForm(id) {
        document.getElementById('update-form-' + id).style.display = 'block';
    }
    
    function hideUpdateForm(id) {
        document.getElementById('update-form-' + id).style.display = 'none';
    }
    
    // Image viewer
    function openImage(img) {
        var modal = document.createElement('div');
        modal.className = 'modal';
        modal.innerHTML = `
            <span class="close" onclick="this.parentElement.remove()">&times;</span>
            <img class="modal-content" src="${img.src}">
        `;
        document.body.appendChild(modal);
        modal.style.display = 'block';
    }
    </script>
</body>
</html>