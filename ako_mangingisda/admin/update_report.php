<?php
require_once '../config/database.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'Admin') {
    header("Location: ../index.php");
    exit();
}

$conn = getConnection();
$admin_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Get report ID from URL
$report_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($report_id == 0) {
    header("Location: reports.php");
    exit();
}

// Get report details
$sql = "SELECT r.*, u.full_name, u.contact_number, u.email,
               a.full_name as assigned_to_name
        FROM reports r 
        JOIN users u ON r.user_id = u.user_id 
        LEFT JOIN users a ON r.assigned_to = a.user_id
        WHERE r.report_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $report_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: reports.php");
    exit();
}

$report = $result->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $status = $_POST['status'];
    $admin_notes = $_POST['admin_notes'] ?? '';
    $assigned_to = !empty($_POST['assigned_to']) ? $_POST['assigned_to'] : null;
    $resolution_details = $_POST['resolution_details'] ?? '';
    
    // Calculate response time if resolving
    $resolved_date = null;
    $response_time = null;
    
    if ($status == 'Resolved' && $report['status'] != 'Resolved') {
        $resolved_date = date('Y-m-d H:i:s');
        
        // Calculate response time in hours
        $reported_time = strtotime($report['date_time_reported']);
        $resolved_time = time();
        $response_time = round(($resolved_time - $reported_time) / 3600, 2); // in hours
    }
    
    // Update the report
    if ($resolved_date) {
        $update_sql = "UPDATE reports SET 
                       status = ?, 
                       admin_notes = CONCAT(IFNULL(admin_notes, ''), '\n\n--- Resolution on ', NOW(), ' ---\n', ?),
                       assigned_to = ?,
                       resolved_date = ?,
                       response_time = ?
                       WHERE report_id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("ssisii", $status, $resolution_details, $assigned_to, $resolved_date, $response_time, $report_id);
    } else {
        $update_sql = "UPDATE reports SET 
                       status = ?, 
                       admin_notes = ?,
                       assigned_to = ?
                       WHERE report_id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("ssii", $status, $admin_notes, $assigned_to, $report_id);
    }
    
    if ($update_stmt->execute()) {
        $message = "Report #$report_id updated successfully!";
        
        // Log the activity
        $log_sql = "INSERT INTO activity_log (user_id, action, details) VALUES (?, 'Updated Report', ?)";
        $log_stmt = $conn->prepare($log_sql);
        $log_details = "Updated report #$report_id to status: $status";
        $log_stmt->bind_param("is", $admin_id, $log_details);
        $log_stmt->execute();
        
        // Send notification to fisherfolk
        $notif_message = "Your report #$report_id has been updated to: $status";
        if (!empty($admin_notes)) {
            $notif_message .= ". Admin notes: " . substr($admin_notes, 0, 100);
        }
        
        $notif_sql = "INSERT INTO notifications (user_id, message, type) VALUES (?, ?, 'Info')";
        $notif_stmt = $conn->prepare($notif_sql);
        $notif_stmt->bind_param("is", $report['user_id'], $notif_message);
        $notif_stmt->execute();
        
        // Refresh report data
        $stmt->execute();
        $result = $stmt->get_result();
        $report = $result->fetch_assoc();
    } else {
        $error = "Error updating report: " . $conn->error;
    }
}

// Get all admins for assignment dropdown
$admins_sql = "SELECT user_id, full_name FROM users WHERE user_type = 'Admin' AND status = 'Active' ORDER BY full_name";
$admins = $conn->query($admins_sql);

// Get activity history for this report
$history_sql = "SELECT * FROM activity_log WHERE details LIKE ? ORDER BY created_at DESC LIMIT 10";
$history_stmt = $conn->prepare($history_sql);
$search_term = "%report #$report_id%";
$history_stmt->bind_param("s", $search_term);
$history_stmt->execute();
$history = $history_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Report #<?php echo $report_id; ?> - Ako Mangingisda Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container dashboard">
        <div class="dashboard-header">
            <h1><i class="fas fa-edit"></i> Update Report #<?php echo $report_id; ?></h1>
            <div class="user-info">
                <span>Welcome, <strong><?php echo $_SESSION['full_name']; ?></strong> (Admin)</span>
                <a href="reports.php" class="nav-btn"><i class="fas fa-arrow-left"></i> Back to Reports</a>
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
        
        <div class="content-grid">
            <!-- Left Column - Report Details -->
            <div class="left-column">
                <!-- Report Information Card -->
                <div class="content-section">
                    <h2><i class="fas fa-info-circle"></i> Report Information</h2>
                    
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Report ID:</span>
                            <span class="info-value">#<?php echo $report['report_id']; ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Status:</span>
                            <span class="status-badge <?php echo strtolower($report['status']); ?>">
                                <?php echo $report['status']; ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Type:</span>
                            <span class="report-type <?php echo strtolower(str_replace(' ', '-', $report['report_type'])); ?>">
                                <?php echo $report['report_type']; ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Date Reported:</span>
                            <span class="info-value"><?php echo date('F d, Y h:i A', strtotime($report['date_time_reported'])); ?></span>
                        </div>
                        <?php if ($report['resolved_date']): ?>
                        <div class="info-item">
                            <span class="info-label">Date Resolved:</span>
                            <span class="info-value"><?php echo date('F d, Y h:i A', strtotime($report['resolved_date'])); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if ($report['response_time']): ?>
                        <div class="info-item">
                            <span class="info-label">Response Time:</span>
                            <span class="info-value"><?php echo $report['response_time']; ?> hours</span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Reporter Information -->
                <div class="content-section">
                    <h2><i class="fas fa-user"></i> Reporter Information</h2>
                    
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Name:</span>
                            <span class="info-value"><?php echo $report['full_name']; ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Contact:</span>
                            <span class="info-value"><?php echo $report['contact_number']; ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Email:</span>
                            <span class="info-value"><?php echo $report['email']; ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- Report Details -->
                <div class="content-section">
                    <h2><i class="fas fa-file-alt"></i> Report Details</h2>
                    
                    <div class="detail-box">
                        <h4>Description:</h4>
                        <p><?php echo nl2br(htmlspecialchars($report['description'])); ?></p>
                    </div>
                    
                    <div class="detail-box">
                        <h4>Location (GPS):</h4>
                        <p>
                            <i class="fas fa-map-marker-alt"></i> 
                            <a href="https://www.google.com/maps?q=<?php echo urlencode($report['gps_coordinates']); ?>" target="_blank">
                                <?php echo $report['gps_coordinates']; ?>
                            </a>
                        </p>
                        <div id="map" style="height: 300px; margin-top: 10px;"></div>
                    </div>
                    
                    <?php if ($report['photo_evidence'] && file_exists("../assets/uploads/" . $report['photo_evidence'])): ?>
                    <div class="detail-box">
                        <h4>Photo Evidence:</h4>
                        <div class="photo-container">
                            <img src="../assets/uploads/<?php echo $report['photo_evidence']; ?>" alt="Evidence" onclick="openImage(this)">
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Admin Notes History -->
                <?php if (!empty($report['admin_notes'])): ?>
                <div class="content-section">
                    <h2><i class="fas fa-history"></i> Admin Notes History</h2>
                    <div class="notes-history">
                        <?php 
                        $notes = explode("\n\n--- Resolution on", $report['admin_notes']);
                        foreach($notes as $note): 
                            if (trim($note)):
                        ?>
                            <div class="note-item">
                                <i class="fas fa-sticky-note"></i>
                                <p><?php echo nl2br(htmlspecialchars(trim($note))); ?></p>
                            </div>
                        <?php 
                            endif;
                        endforeach; 
                        ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Right Column - Update Form -->
            <div class="right-column">
                <div class="content-section">
                    <h2><i class="fas fa-pen"></i> Update Report</h2>
                    
                    <form method="POST" action="" class="update-form">
                        <div class="form-group">
                            <label><i class="fas fa-tag"></i> Status:</label>
                            <select name="status" class="status-select" required>
                                <option value="Pending" <?php echo $report['status'] == 'Pending' ? 'selected' : ''; ?>>
                                    🟡 Pending
                                </option>
                                <option value="In-Progress" <?php echo $report['status'] == 'In-Progress' ? 'selected' : ''; ?>>
                                    🔵 In Progress
                                </option>
                                <option value="Resolved" <?php echo $report['status'] == 'Resolved' ? 'selected' : ''; ?>>
                                    🟢 Resolved
                                </option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-user-tie"></i> Assign To:</label>
                            <select name="assigned_to">
                                <option value="">-- Unassigned --</option>
                                <?php while($admin = $admins->fetch_assoc()): ?>
                                    <option value="<?php echo $admin['user_id']; ?>" 
                                        <?php echo ($report['assigned_to'] ?? '') == $admin['user_id'] ? 'selected' : ''; ?>>
                                        <?php echo $admin['full_name']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-sticky-note"></i> Admin Notes:</label>
                            <textarea name="admin_notes" rows="4" placeholder="Add your notes about this report..."><?php echo htmlspecialchars($report['admin_notes'] ?? ''); ?></textarea>
                        </div>
                        
                        <div id="resolution-details" style="display: <?php echo $report['status'] == 'Resolved' ? 'block' : 'none'; ?>;">
                            <div class="form-group">
                                <label><i class="fas fa-check-circle"></i> Resolution Details:</label>
                                <textarea name="resolution_details" rows="3" placeholder="Describe how this report was resolved..."></textarea>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                            <a href="reports.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
                
                <!-- Quick Actions -->
                <div class="content-section">
                    <h2><i class="fas fa-bolt"></i> Quick Actions</h2>
                    
                    <div class="quick-actions">
                        <a href="?id=<?php echo $report_id; ?>&action=print" class="action-btn">
                            <i class="fas fa-print"></i> Print Report
                        </a>
                        <a href="?id=<?php echo $report_id; ?>&action=email" class="action-btn">
                            <i class="fas fa-envelope"></i> Email Reporter
                        </a>
                        <a href="?id=<?php echo $report_id; ?>&action=sms" class="action-btn">
                            <i class="fas fa-sms"></i> Send SMS
                        </a>
                        <?php if ($report['status'] != 'Resolved'): ?>
                        <a href="?id=<?php echo $report_id; ?>&action=resolve" class="action-btn resolve" onclick="return confirm('Mark as resolved?')">
                            <i class="fas fa-check"></i> Mark Resolved
                        </a>
                        <?php endif; ?>
                        <a href="?id=<?php echo $report_id; ?>&action=delete" class="action-btn delete" onclick="return confirm('Delete this report permanently?')">
                            <i class="fas fa-trash"></i> Delete Report
                        </a>
                    </div>
                </div>
                
                <!-- Activity History -->
                <div class="content-section">
                    <h2><i class="fas fa-history"></i> Activity History</h2>
                    
                    <div class="timeline">
                        <?php if ($history->num_rows > 0): ?>
                            <?php while($log = $history->fetch_assoc()): ?>
                                <div class="timeline-item">
                                    <div class="timeline-time">
                                        <?php echo date('M d, h:i A', strtotime($log['created_at'])); ?>
                                    </div>
                                    <div class="timeline-content">
                                        <i class="fas fa-circle"></i>
                                        <p><?php echo $log['details']; ?></p>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="no-data">No activity history available</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <style>
    .content-grid {
        display: grid;
        grid-template-columns: 1fr 400px;
        gap: 20px;
        margin-top: 20px;
    }
    
    .info-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 15px;
        margin-top: 15px;
    }
    
    .info-item {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }
    
    .info-label {
        font-size: 12px;
        color: #666;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .info-value {
        font-size: 16px;
        font-weight: 500;
        color: #333;
    }
    
    .status-badge {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 15px;
        font-size: 12px;
        font-weight: 600;
    }
    
    .status-badge.pending {
        background: #ffc107;
        color: #333;
    }
    
    .status-badge.in-progress {
        background: #17a2b8;
        color: white;
    }
    
    .status-badge.resolved {
        background: #28a745;
        color: white;
    }
    
    .report-type {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 15px;
        font-size: 12px;
        font-weight: 600;
    }
    
    .report-type.illegal-fishing {
        background: #ff4444;
        color: white;
    }
    
    .report-type.environmental-concern {
        background: #00C851;
        color: white;
    }
    
    .report-type.accident {
        background: #ffbb33;
        color: #333;
    }
    
    .report-type.emergency {
        background: #dc3545;
        color: white;
    }
    
    .detail-box {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 5px;
        margin-top: 15px;
    }
    
    .detail-box h4 {
        margin-bottom: 10px;
        color: #495057;
        font-size: 14px;
    }
    
    .detail-box p {
        line-height: 1.6;
        color: #333;
    }
    
    .photo-container {
        text-align: center;
    }
    
    .photo-container img {
        max-width: 100%;
        max-height: 300px;
        border-radius: 5px;
        cursor: pointer;
        border: 1px solid #ddd;
    }
    
    .notes-history {
        margin-top: 15px;
    }
    
    .note-item {
        background: #fff3cd;
        padding: 15px;
        border-radius: 5px;
        margin-bottom: 10px;
        border-left: 4px solid #ffc107;
        display: flex;
        gap: 10px;
    }
    
    .note-item i {
        color: #ffc107;
        font-size: 20px;
    }
    
    .note-item p {
        flex: 1;
        margin: 0;
        line-height: 1.6;
    }
    
    .update-form {
        margin-top: 15px;
    }
    
    .status-select {
        padding: 10px;
        border: 2px solid #e0e0e0;
        border-radius: 5px;
        font-size: 16px;
        cursor: pointer;
    }
    
    .status-select option[value="Pending"] {
        background: #ffc107;
    }
    
    .status-select option[value="In-Progress"] {
        background: #17a2b8;
        color: white;
    }
    
    .status-select option[value="Resolved"] {
        background: #28a745;
        color: white;
    }
    
    .form-actions {
        display: flex;
        gap: 10px;
        margin-top: 20px;
    }
    
    .btn {
        padding: 12px 24px;
        border: none;
        border-radius: 5px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        justify-content: center;
    }
    
    .btn-primary {
        background: #667eea;
        color: white;
        flex: 2;
    }
    
    .btn-secondary {
        background: #6c757d;
        color: white;
        flex: 1;
    }
    
    .quick-actions {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
        margin-top: 15px;
    }
    
    .action-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        padding: 10px;
        background: #f8f9fa;
        color: #495057;
        text-decoration: none;
        border-radius: 5px;
        font-size: 14px;
        transition: all 0.3s;
        border: 1px solid #dee2e6;
    }
    
    .action-btn:hover {
        background: #e9ecef;
    }
    
    .action-btn.resolve {
        background: #28a745;
        color: white;
    }
    
    .action-btn.delete {
        background: #dc3545;
        color: white;
    }
    
    .timeline {
        margin-top: 15px;
    }
    
    .timeline-item {
        display: flex;
        gap: 15px;
        margin-bottom: 15px;
        padding-bottom: 15px;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .timeline-time {
        min-width: 80px;
        font-size: 12px;
        color: #999;
    }
    
    .timeline-content {
        flex: 1;
        display: flex;
        gap: 10px;
        color: #666;
    }
    
    .timeline-content i {
            color: #667eea;
        font-size: 12px;
        margin-top: 3px;
    }
    
    .no-data {
        text-align: center;
        color: #999;
        padding: 20px;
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
    
    @media (max-width: 1024px) {
        .content-grid {
            grid-template-columns: 1fr;
        }
    }
    
    @media (max-width: 768px) {
        .info-grid {
            grid-template-columns: 1fr;
        }
        
        .quick-actions {
            grid-template-columns: 1fr;
        }
        
        .form-actions {
            flex-direction: column;
        }
    }
    </style>
    
    <!-- Leaflet Map for GPS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
    
    <script>
    // Show/hide resolution details based on status
    document.querySelector('select[name="status"]').addEventListener('change', function() {
        const resolutionDiv = document.getElementById('resolution-details');
        if (this.value === 'Resolved') {
            resolutionDiv.style.display = 'block';
        } else {
            resolutionDiv.style.display = 'none';
        }
    });
    
    // Initialize map
    function initMap() {
        const coordinates = "<?php echo $report['gps_coordinates']; ?>";
        
        // Parse coordinates (assuming format like "8.1554° N, 123.9876° E")
        const matches = coordinates.match(/([0-9.]+)/g);
        if (matches && matches.length >= 2) {
            const lat = parseFloat(matches[0]);
            const lng = parseFloat(matches[1]);
            
            // Check if N/S/E/W indicators affect the sign
            if (coordinates.includes('S')) lat = -lat;
            if (coordinates.includes('W')) lng = -lng;
            
            const map = L.map('map').setView([lat, lng], 13);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(map);
            
            L.marker([lat, lng]).addTo(map)
                .bindPopup('Report Location')
                .openPopup();
        } else {
            document.getElementById('map').innerHTML = '<p>Invalid GPS coordinates</p>';
        }
    }
    
    // Load map when page loads
    window.onload = initMap;
    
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
    
    // Handle quick actions
    document.querySelectorAll('.action-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            const action = this.href.split('action=')[1];
            
            if (action === 'print') {
                e.preventDefault();
                window.print();
            } else if (action === 'email') {
                e.preventDefault();
                window.location.href = 'mailto:<?php echo $report['email']; ?>?subject=Report #<?php echo $report_id; ?> Update';
            } else if (action === 'sms') {
                e.preventDefault();
                alert('SMS feature coming soon!');
            } else if (action === 'resolve') {
                e.preventDefault();
                document.querySelector('select[name="status"]').value = 'Resolved';
                document.getElementById('resolution-details').style.display = 'block';
            }
        });
    });
    </script>
</body>
</html>