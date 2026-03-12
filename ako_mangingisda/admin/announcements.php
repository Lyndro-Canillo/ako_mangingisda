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

// Handle Create/Update Announcement
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_announcement'])) {
        $title = $_POST['title'];
        $content = $_POST['content'];
        $type = $_POST['type'];
        $priority_level = $_POST['priority_level'];
        $expiry_date = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;
        
        $sql = "INSERT INTO announcements (admin_id, title, content, type, priority_level, expiry_date) 
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isssss", $admin_id, $title, $content, $type, $priority_level, $expiry_date);
        
        if ($stmt->execute()) {
            $message = "Announcement posted successfully!";
        } else {
            $error = "Error posting announcement: " . $conn->error;
        }
    }
    
    if (isset($_POST['update_announcement'])) {
        $announcement_id = $_POST['announcement_id'];
        $title = $_POST['title'];
        $content = $_POST['content'];
        $type = $_POST['type'];
        $priority_level = $_POST['priority_level'];
        $expiry_date = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;
        
        $sql = "UPDATE announcements SET title=?, content=?, type=?, priority_level=?, expiry_date=? WHERE announcement_id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssi", $title, $content, $type, $priority_level, $expiry_date, $announcement_id);
        
        if ($stmt->execute()) {
            $message = "Announcement updated successfully!";
        } else {
            $error = "Error updating announcement: " . $conn->error;
        }
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $announcement_id = $_GET['delete'];
    $sql = "DELETE FROM announcements WHERE announcement_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $announcement_id);
    
    if ($stmt->execute()) {
        $message = "Announcement deleted successfully!";
    } else {
        $error = "Error deleting announcement: " . $conn->error;
    }
}

// Get announcement for editing
$edit_announcement = null;
if (isset($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $result = $conn->query("SELECT * FROM announcements WHERE announcement_id = $edit_id");
    $edit_announcement = $result->fetch_assoc();
}

// Get all announcements
$announcements = $conn->query("
    SELECT a.*, u.full_name as admin_name 
    FROM announcements a 
    JOIN users u ON a.admin_id = u.user_id 
    ORDER BY a.date_posted DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Announcements - Ako Mangingisda Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container dashboard">
        <div class="dashboard-header">
            <h1><i class="fas fa-bullhorn"></i> Manage Announcements</h1>
            <div class="user-info">
                <span>Welcome, <strong><?php echo $_SESSION['full_name']; ?></strong> (Admin)</span>
                <a href="dashboard.php" class="nav-btn"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <div class="nav-menu">
            <a href="dashboard.php" class="nav-btn"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="announcements.php" class="nav-btn active"><i class="fas fa-bullhorn"></i> Announcements</a>
            <a href="weather.php" class="nav-btn"><i class="fas fa-cloud-sun"></i> Weather</a>
            <a href="reports.php" class="nav-btn"><i class="fas fa-exclamation-triangle"></i> Reports</a>
            <a href="fisherfolk.php" class="nav-btn"><i class="fas fa-users"></i> Fisherfolk</a>
        </div>
        
        <?php if ($message): ?>
            <div class="alert success"><i class="fas fa-check-circle"></i> <?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Add/Edit Announcement Form -->
        <div class="content-section">
            <h2><i class="fas fa-<?php echo $edit_announcement ? 'edit' : 'plus-circle'; ?>"></i> 
                <?php echo $edit_announcement ? 'Edit Announcement' : 'Post New Announcement'; ?>
            </h2>
            
            <form method="POST" action="" class="report-form">
                <?php if ($edit_announcement): ?>
                    <input type="hidden" name="announcement_id" value="<?php echo $edit_announcement['announcement_id']; ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label><i class="fas fa-heading"></i> Title:</label>
                    <input type="text" name="title" value="<?php echo $edit_announcement['title'] ?? ''; ?>" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Type:</label>
                        <select name="type" required>
                            <option value="General" <?php echo ($edit_announcement['type'] ?? '') == 'General' ? 'selected' : ''; ?>>General</option>
                            <option value="Weather" <?php echo ($edit_announcement['type'] ?? '') == 'Weather' ? 'selected' : ''; ?>>Weather</option>
                            <option value="Regulation" <?php echo ($edit_announcement['type'] ?? '') == 'Regulation' ? 'selected' : ''; ?>>Regulation</option>
                            <option value="Emergency" <?php echo ($edit_announcement['type'] ?? '') == 'Emergency' ? 'selected' : ''; ?>>Emergency</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-exclamation-circle"></i> Priority:</label>
                        <select name="priority_level" required>
                            <option value="Low" <?php echo ($edit_announcement['priority_level'] ?? '') == 'Low' ? 'selected' : ''; ?>>Low</option>
                            <option value="Medium" <?php echo ($edit_announcement['priority_level'] ?? '') == 'Medium' ? 'selected' : ''; ?>>Medium</option>
                            <option value="High" <?php echo ($edit_announcement['priority_level'] ?? '') == 'High' ? 'selected' : ''; ?>>High</option>
                            <option value="Critical" <?php echo ($edit_announcement['priority_level'] ?? '') == 'Critical' ? 'selected' : ''; ?>>Critical</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Content:</label>
                    <textarea name="content" rows="6" required><?php echo $edit_announcement['content'] ?? ''; ?></textarea>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-calendar-times"></i> Expiry Date (Optional):</label>
                    <input type="date" name="expiry_date" value="<?php echo $edit_announcement['expiry_date'] ?? ''; ?>">
                    <small>Leave empty for no expiry</small>
                </div>
                
                <?php if ($edit_announcement): ?>
                    <button type="submit" name="update_announcement" class="btn"><i class="fas fa-save"></i> Update Announcement</button>
                    <a href="announcements.php" class="btn" style="background: #6c757d;"><i class="fas fa-times"></i> Cancel</a>
                <?php else: ?>
                    <button type="submit" name="add_announcement" class="btn"><i class="fas fa-paper-plane"></i> Post Announcement</button>
                <?php endif; ?>
            </form>
        </div>
        
        <!-- Announcements List -->
        <div class="content-section">
            <h2><i class="fas fa-list"></i> All Announcements</h2>
            
            <div class="announcements-grid">
                <?php while($row = $announcements->fetch_assoc()): ?>
                    <div class="announcement-card priority-<?php echo strtolower($row['priority_level']); ?>">
                        <div class="announcement-header">
                            <span class="badge type-<?php echo strtolower($row['type']); ?>">
                                <i class="fas fa-<?php 
                                    echo $row['type'] == 'Emergency' ? 'exclamation-triangle' : 
                                        ($row['type'] == 'Weather' ? 'cloud-sun' : 
                                        ($row['type'] == 'Regulation' ? 'gavel' : 'info-circle')); 
                                ?>"></i> <?php echo $row['type']; ?>
                            </span>
                            <span class="badge priority-<?php echo strtolower($row['priority_level']); ?>">
                                <i class="fas fa-flag"></i> <?php echo $row['priority_level']; ?>
                            </span>
                        </div>
                        
                        <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                        
                        <div class="announcement-meta">
                            <small>
                                <i class="fas fa-user"></i> <?php echo $row['admin_name']; ?> |
                                <i class="fas fa-calendar"></i> <?php echo date('M d, Y h:i A', strtotime($row['date_posted'])); ?>
                                <?php if ($row['expiry_date']): ?>
                                    | <i class="fas fa-hourglass-end"></i> Expires: <?php echo date('M d, Y', strtotime($row['expiry_date'])); ?>
                                <?php endif; ?>
                            </small>
                        </div>
                        
                        <div class="announcement-content">
                            <?php echo nl2br(htmlspecialchars($row['content'])); ?>
                        </div>
                        
                        <div class="announcement-actions">
                            <a href="?edit=<?php echo $row['announcement_id']; ?>" class="btn-small edit">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <a href="?delete=<?php echo $row['announcement_id']; ?>" 
                               class="btn-small delete" 
                               onclick="return confirm('Are you sure you want to delete this announcement?')">
                                <i class="fas fa-trash"></i> Delete
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
    
    <style>
    .announcements-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }
    
    .announcement-card {
        background: white;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        border-left: 4px solid #ddd;
    }
    
    .announcement-card.priority-critical {
        border-left-color: #dc3545;
    }
    
    .announcement-card.priority-high {
        border-left-color: #fd7e14;
    }
    
    .announcement-card.priority-medium {
        border-left-color: #ffc107;
    }
    
    .announcement-card.priority-low {
        border-left-color: #28a745;
    }
    
    .announcement-header {
        display: flex;
        gap: 10px;
        margin-bottom: 15px;
    }
    
    .badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 10px;
        border-radius: 15px;
        font-size: 12px;
        font-weight: 600;
    }
    
    .badge.type-emergency {
        background: #dc3545;
        color: white;
    }
    
    .badge.type-weather {
        background: #17a2b8;
        color: white;
    }
    
    .badge.type-regulation {
        background: #28a745;
        color: white;
    }
    
    .badge.type-general {
        background: #6c757d;
        color: white;
    }
    
    .badge.priority-critical {
        background: #dc3545;
        color: white;
    }
    
    .badge.priority-high {
        background: #fd7e14;
        color: white;
    }
    
    .badge.priority-medium {
        background: #ffc107;
        color: #333;
    }
    
    .badge.priority-low {
        background: #28a745;
        color: white;
    }
    
    .announcement-card h3 {
        margin: 10px 0;
        color: #333;
        font-size: 18px;
    }
    
    .announcement-meta {
        margin-bottom: 15px;
        color: #666;
        font-size: 12px;
    }
    
    .announcement-content {
        color: #444;
        line-height: 1.6;
        margin-bottom: 15px;
        max-height: 150px;
        overflow-y: auto;
    }
    
    .announcement-actions {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        border-top: 1px solid #f0f0f0;
        padding-top: 15px;
    }
    
    .btn-small.edit {
        background: #17a2b8;
    }
    
    .btn-small.delete {
        background: #dc3545;
    }
    </style>
</body>
</html>