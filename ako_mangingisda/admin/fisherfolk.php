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

// Handle user status update
if (isset($_GET['toggle_status'])) {
    $user_id = $_GET['toggle_status'];
    $current_status = $_GET['current'];
    $new_status = $current_status == 'Active' ? 'Inactive' : 'Active';
    
    $sql = "UPDATE users SET status = ? WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $new_status, $user_id);
    
    if ($stmt->execute()) {
        $message = "User status updated to $new_status!";
    } else {
        $error = "Error updating user status: " . $conn->error;
    }
}

// Handle delete user
if (isset($_GET['delete'])) {
    $user_id = $_GET['delete'];
    
    // Check if user has reports
    $check = $conn->query("SELECT COUNT(*) as count FROM reports WHERE user_id = $user_id");
    $reports_count = $check->fetch_assoc()['count'];
    
    if ($reports_count > 0) {
        $error = "Cannot delete user with existing reports. Deactivate instead.";
    } else {
        $sql = "DELETE FROM users WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        
        if ($stmt->execute()) {
            $message = "User deleted successfully!";
        } else {
            $error = "Error deleting user: " . $conn->error;
        }
    }
}

// Get search and filter parameters
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? 'all';

// Build query
$query = "
    SELECT 
        u.*,
        fp.fishing_ground,
        fp.years_experience,
        fp.boat_type,
        fp.association_membership,
        (SELECT COUNT(*) FROM reports WHERE user_id = u.user_id) as report_count,
        (SELECT COUNT(*) FROM activities_log WHERE user_id = u.user_id) as activity_count
    FROM users u
    LEFT JOIN fisherfolk_profile fp ON u.user_id = fp.user_id
    WHERE u.user_type = 'Fisherfolk'
";

if ($search) {
    $query .= " AND (u.full_name LIKE '%$search%' OR u.email LIKE '%$search%' OR u.contact_number LIKE '%$search%')";
}
if ($status_filter != 'all') {
    $query .= " AND u.status = '$status_filter'";
}

$query .= " ORDER BY u.registration_date DESC";

$fisherfolk = $conn->query($query);

// Get statistics
$stats = $conn->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) as active,
        SUM(CASE WHEN status = 'Inactive' THEN 1 ELSE 0 END) as inactive,
        COUNT(DISTINCT fp.association_membership) as associations
    FROM users u
    LEFT JOIN fisherfolk_profile fp ON u.user_id = fp.user_id
    WHERE u.user_type = 'Fisherfolk'
")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Fisherfolk - Ako Mangingisda Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container dashboard">
        <div class="dashboard-header">
            <h1><i class="fas fa-users"></i> Manage Fisherfolk</h1>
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
            <a href="reports.php" class="nav-btn"><i class="fas fa-exclamation-triangle"></i> Reports</a>
            <a href="fisherfolk.php" class="nav-btn active"><i class="fas fa-users"></i> Fisherfolk</a>
        </div>
        
        <?php if ($message): ?>
            <div class="alert success"><i class="fas fa-check-circle"></i> <?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <i class="fas fa-users"></i>
                <h3>Total Fisherfolk</h3>
                <div class="number"><?php echo $stats['total']; ?></div>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                <i class="fas fa-check-circle"></i>
                <h3>Active</h3>
                <div class="number"><?php echo $stats['active']; ?></div>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                <i class="fas fa-clock"></i>
                <h3>Inactive</h3>
                <div class="number"><?php echo $stats['inactive']; ?></div>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                <i class="fas fa-handshake"></i>
                <h3>Associations</h3>
                <div class="number"><?php echo $stats['associations']; ?></div>
            </div>
        </div>
        
        <!-- Search and Filter -->
        <div class="content-section">
            <h2><i class="fas fa-search"></i> Search Fisherfolk</h2>
            <form method="GET" action="" class="filter-form">
                <div class="form-row">
                    <div class="form-group" style="flex: 2;">
                        <label>Search:</label>
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by name, email, or contact number...">
                    </div>
                    
                    <div class="form-group" style="flex: 1;">
                        <label>Status:</label>
                        <select name="status">
                            <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="Active" <?php echo $status_filter == 'Active' ? 'selected' : ''; ?>>Active</option>
                            <option value="Inactive" <?php echo $status_filter == 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
                
                <div class="filter-actions">
                    <button type="submit" class="btn"><i class="fas fa-search"></i> Search</button>
                    <a href="fisherfolk.php" class="btn" style="background: #6c757d;"><i class="fas fa-undo"></i> Reset</a>
                </div>
            </form>
        </div>
        
        <!-- Fisherfolk List -->
        <div class="content-section">
            <h2><i class="fas fa-list"></i> Fisherfolk List</h2>
            
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Contact</th>
                            <th>Email</th>
                            <th>Fishing Ground</th>
                            <th>Experience</th>
                            <th>Boat Type</th>
                            <th>Association</th>
                            <th>Reports</th>
                            <th>Activities</th>
                            <th>Status</th>
                            <th>Registered</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($fisherfolk->num_rows > 0): ?>
                            <?php while($user = $fisherfolk->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?php echo $user['user_id']; ?></td>
                                    <td><strong><?php echo $user['full_name']; ?></strong></td>
                                    <td><?php echo $user['contact_number']; ?></td>
                                    <td><?php echo $user['email']; ?></td>
                                    <td><?php echo $user['fishing_ground'] ?? 'N/A'; ?></td>
                                    <td><?php echo $user['years_experience'] ?? '0'; ?> yrs</td>
                                    <td><?php echo $user['boat_type'] ?? 'N/A'; ?></td>
                                    <td><?php echo $user['association_membership'] ?? 'None'; ?></td>
                                    <td class="text-center">
                                        <span class="badge-report"><?php echo $user['report_count']; ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge-activity"><?php echo $user['activity_count']; ?></span>
                                    </td>
                                    <td>
                                        <span class="status-badge <?php echo strtolower($user['status']); ?>">
                                            <?php echo $user['status']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($user['registration_date'])); ?></td>
                                    <td class="actions">
                                        <a href="view_fisherfolk.php?id=<?php echo $user['user_id']; ?>" class="btn-small view" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="?toggle_status=<?php echo $user['user_id']; ?>&current=<?php echo $user['status']; ?>" 
                                           class="btn-small <?php echo $user['status'] == 'Active' ? 'deactivate' : 'activate'; ?>"
                                           title="<?php echo $user['status'] == 'Active' ? 'Deactivate' : 'Activate'; ?>">
                                            <i class="fas fa-<?php echo $user['status'] == 'Active' ? 'ban' : 'check'; ?>"></i>
                                        </a>
                                        <?php if ($user['report_count'] == 0 && $user['activity_count'] == 0): ?>
                                            <a href="?delete=<?php echo $user['user_id']; ?>" 
                                               class="btn-small delete"
                                               onclick="return confirm('Are you sure you want to delete this user?')"
                                               title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="13" class="text-center">No fisherfolk found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Export Section -->
        <div class="content-section">
            <h2><i class="fas fa-download"></i> Export Data</h2>
            <div class="export-options">
                <a href="export.php?type=csv" class="btn" style="background: #28a745;">
                    <i class="fas fa-file-csv"></i> Export to CSV
                </a>
                <a href="export.php?type=pdf" class="btn" style="background: #dc3545;">
                    <i class="fas fa-file-pdf"></i> Export to PDF
                </a>
                <a href="export.php?type=excel" class="btn" style="background: #17a2b8;">
                    <i class="fas fa-file-excel"></i> Export to Excel
                </a>
            </div>
        </div>
    </div>
    
    <style>
    .table-responsive {
        overflow-x: auto;
        margin-top: 20px;
    }
    
    .data-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
    }
    
    .data-table th {
        background: #667eea;
        color: white;
        padding: 12px;
        text-align: left;
        white-space: nowrap;
    }
    
    .data-table td {
        padding: 12px;
        border-bottom: 1px solid #f0f0f0;
        vertical-align: middle;
    }
    
    .data-table tr:hover {
        background: #f8f9fa;
    }
    
    .status-badge {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 15px;
        font-size: 12px;
        font-weight: 600;
    }
    
    .status-badge.active {
        background: #28a745;
        color: white;
    }
    
    .status-badge.inactive {
        background: #dc3545;
        color: white;
    }
    
    .badge-report, .badge-activity {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 600;
    }
    
    .badge-report {
        background: #17a2b8;
        color: white;
    }
    
    .badge-activity {
        background: #28a745;
        color: white;
    }
    
    .actions {
        display: flex;
        gap: 5px;
        flex-wrap: wrap;
    }
    
    .btn-small {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        border-radius: 5px;
        color: white;
        text-decoration: none;
        transition: opacity 0.3s;
    }
    
    .btn-small:hover {
        opacity: 0.8;
    }
    
    .btn-small.view {
        background: #17a2b8;
    }
    
    .btn-small.activate {
        background: #28a745;
    }
    
    .btn-small.deactivate {
        background: #ffc107;
        color: #333;
    }
    
    .btn-small.delete {
        background: #dc3545;
    }
    
    .export-options {
        display: flex;
        gap: 10px;
        margin-top: 20px;
        flex-wrap: wrap;
    }
    
    .text-center {
        text-align: center;
    }
    
    @media (max-width: 768px) {
        .data-table {
            font-size: 12px;
        }
        
        .data-table th,
        .data-table td {
            padding: 8px;
        }
        
        .actions {
            flex-direction: column;
        }
        
        .btn-small {
            width: 100%;
        }
    }
    </style>
</body>
</html>