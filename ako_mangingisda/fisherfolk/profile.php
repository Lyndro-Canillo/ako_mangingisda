<?php
require_once '../config/database.php';

// Check if user is logged in and is fisherfolk
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'Fisherfolk') {
    header("Location: ../index.php");
    exit();
}

$conn = getConnection();
$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Get user and profile data
$sql = "SELECT u.*, fp.* FROM users u 
        LEFT JOIN fisherfolk_profile fp ON u.user_id = fp.user_id 
        WHERE u.user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_profile'])) {
        // Update users table
        $full_name = $_POST['full_name'];
        $contact_number = $_POST['contact_number'];
        $email = $_POST['email'];
        
        // Check if email already exists for other users
        $check_email = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
        $check_email->bind_param("si", $email, $user_id);
        $check_email->execute();
        $check_email->store_result();
        
        if ($check_email->num_rows > 0) {
            $error = "Email already used by another account!";
        } else {
            $update_user = $conn->prepare("UPDATE users SET full_name = ?, contact_number = ?, email = ? WHERE user_id = ?");
            $update_user->bind_param("sssi", $full_name, $contact_number, $email, $user_id);
            
            if ($update_user->execute()) {
                // Update fisherfolk profile
                $fishing_ground = $_POST['fishing_ground'];
                $years_experience = $_POST['years_experience'];
                $boat_type = $_POST['boat_type'];
                $gear_type = $_POST['gear_type'];
                $association = $_POST['association_membership'];
                
                // Check if profile exists
                if ($user['profile_id']) {
                    $update_profile = $conn->prepare("
                        UPDATE fisherfolk_profile 
                        SET fishing_ground = ?, years_experience = ?, boat_type = ?, gear_type = ?, association_membership = ?
                        WHERE user_id = ?
                    ");
                    $update_profile->bind_param("sissii", $fishing_ground, $years_experience, $boat_type, $gear_type, $association, $user_id);
                } else {
                    $update_profile = $conn->prepare("
                        INSERT INTO fisherfolk_profile (user_id, fishing_ground, years_experience, boat_type, gear_type, association_membership)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $update_profile->bind_param("isissi", $user_id, $fishing_ground, $years_experience, $boat_type, $gear_type, $association);
                }
                
                if ($update_profile->execute()) {
                    $message = "Profile updated successfully!";
                    // Refresh user data
                    $stmt->execute();
                    $user = $stmt->get_result()->fetch_assoc();
                    $_SESSION['full_name'] = $user['full_name'];
                } else {
                    $error = "Error updating profile: " . $conn->error;
                }
            } else {
                $error = "Error updating user: " . $conn->error;
            }
        }
    }
    
    // Handle password change
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Verify current password
        $check = $conn->prepare("SELECT password_hash FROM users WHERE user_id = ?");
        $check->bind_param("i", $user_id);
        $check->execute();
        $result = $check->get_result()->fetch_assoc();
        
        if (password_verify($current_password, $result['password_hash'])) {
            if ($new_password == $confirm_password) {
                if (strlen($new_password) >= 6) {
                    $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                    $update = $conn->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
                    $update->bind_param("si", $hashed, $user_id);
                    
                    if ($update->execute()) {
                        $message = "Password changed successfully!";
                    } else {
                        $error = "Error changing password: " . $conn->error;
                    }
                } else {
                    $error = "Password must be at least 6 characters long!";
                }
            } else {
                $error = "New passwords do not match!";
            }
        } else {
            $error = "Current password is incorrect!";
        }
    }
}

// Get activity summary for profile
$activity_summary = $conn->prepare("
    SELECT 
        COUNT(*) as total_trips,
        SUM(catch_estimate) as total_catch,
        MAX(catch_estimate) as best_catch,
        DATE_FORMAT(MAX(activity_date), '%M %Y') as last_activity
    FROM activities_log 
    WHERE user_id = ?
");
$activity_summary->bind_param("i", $user_id);
$activity_summary->execute();
$summary = $activity_summary->get_result()->fetch_assoc();

// Get recent reports
$recent_reports = $conn->prepare("
    SELECT report_type, status, date_time_reported 
    FROM reports 
    WHERE user_id = ? 
    ORDER BY date_time_reported DESC 
    LIMIT 5
");
$recent_reports->bind_param("i", $user_id);
$recent_reports->execute();
$reports = $recent_reports->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Ako Mangingisda</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container dashboard">
        <div class="dashboard-header">
            <h1><i class="fas fa-user-circle"></i> My Profile</h1>
            <div class="user-info">
                <span>Welcome, <strong><?php echo $_SESSION['full_name']; ?></strong></span>
                <a href="dashboard.php" class="nav-btn"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <div class="nav-menu">
            <a href="dashboard.php" class="nav-btn"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="report.php" class="nav-btn"><i class="fas fa-exclamation-triangle"></i> Report Incident</a>
            <a href="activities.php" class="nav-btn"><i class="fas fa-fish"></i> My Activities</a>
            <a href="profile.php" class="nav-btn active"><i class="fas fa-user"></i> Profile</a>
        </div>
        
        <?php if ($message): ?>
            <div class="alert success"><i class="fas fa-check-circle"></i> <?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Profile Overview -->
        <div class="profile-header">
            <div class="profile-avatar">
                <i class="fas fa-user-circle fa-5x"></i>
            </div>
            <div class="profile-title">
                <h2><?php echo $user['full_name']; ?></h2>
                <p><i class="fas fa-envelope"></i> <?php echo $user['email']; ?></p>
                <p><i class="fas fa-phone"></i> <?php echo $user['contact_number']; ?></p>
                <p><i class="fas fa-calendar"></i> Member since: <?php echo date('F d, Y', strtotime($user['registration_date'])); ?></p>
            </div>
            <div class="profile-stats">
                <div class="stat">
                    <span class="stat-value"><?php echo $summary['total_trips'] ?? 0; ?></span>
                    <span class="stat-label">Fishing Trips</span>
                </div>
                <div class="stat">
                    <span class="stat-value"><?php echo number_format($summary['total_catch'] ?? 0, 1); ?>kg</span>
                    <span class="stat-label">Total Catch</span>
                </div>
                <div class="stat">
                    <span class="stat-value"><?php echo number_format($summary['best_catch'] ?? 0, 1); ?>kg</span>
                    <span class="stat-label">Best Catch</span>
                </div>
            </div>
        </div>
        
        <!-- Profile Tabs -->
        <div class="profile-tabs">
            <button class="tab-btn active" onclick="showTab('info')"><i class="fas fa-info-circle"></i> Personal Info</button>
            <button class="tab-btn" onclick="showTab('fishing')"><i class="fas fa-fish"></i> Fishing Profile</button>
            <button class="tab-btn" onclick="showTab('security')"><i class="fas fa-shield-alt"></i> Security</button>
            <button class="tab-btn" onclick="showTab('reports')"><i class="fas fa-history"></i> Activity History</button>
        </div>
        
        <!-- Tab: Personal Information -->
        <div id="tab-info" class="tab-content active">
            <div class="content-section">
                <h2><i class="fas fa-edit"></i> Edit Personal Information</h2>
                <form method="POST" action="" class="profile-form">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Full Name:</label>
                        <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Contact Number:</label>
                        <input type="text" name="contact_number" value="<?php echo htmlspecialchars($user['contact_number']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email:</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    
                    <button type="submit" name="update_profile" class="btn"><i class="fas fa-save"></i> Update Information</button>
                </form>
            </div>
        </div>
        
        <!-- Tab: Fishing Profile -->
        <div id="tab-fishing" class="tab-content">
            <div class="content-section">
                <h2><i class="fas fa-fish"></i> Fishing Profile</h2>
                <form method="POST" action="" class="profile-form">
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Primary Fishing Ground:</label>
                        <input type="text" name="fishing_ground" value="<?php echo htmlspecialchars($user['fishing_ground'] ?? ''); ?>" placeholder="e.g., Maigo Bay">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-clock"></i> Years of Experience:</label>
                        <input type="number" name="years_experience" value="<?php echo $user['years_experience'] ?? ''; ?>" min="0" max="100">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-ship"></i> Boat Type:</label>
                        <select name="boat_type">
                            <option value="">Select Boat Type</option>
                            <option value="Bangka" <?php echo ($user['boat_type'] ?? '') == 'Bangka' ? 'selected' : ''; ?>>Bangka (Non-motorized)</option>
                            <option value="Motorized Bangka" <?php echo ($user['boat_type'] ?? '') == 'Motorized Bangka' ? 'selected' : ''; ?>>Motorized Bangka</option>
                            <option value="Pump Boat" <?php echo ($user['boat_type'] ?? '') == 'Pump Boat' ? 'selected' : ''; ?>>Pump Boat</option>
                            <option value="Fiberglass Boat" <?php echo ($user['boat_type'] ?? '') == 'Fiberglass Boat' ? 'selected' : ''; ?>>Fiberglass Boat</option>
                            <option value="Large Fishing Boat" <?php echo ($user['boat_type'] ?? '') == 'Large Fishing Boat' ? 'selected' : ''; ?>>Large Fishing Boat</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-tools"></i> Fishing Gear Type:</label>
                        <select name="gear_type">
                            <option value="">Select Gear Type</option>
                            <option value="Fish Net" <?php echo ($user['gear_type'] ?? '') == 'Fish Net' ? 'selected' : ''; ?>>Fish Net</option>
                            <option value="Hook and Line" <?php echo ($user['gear_type'] ?? '') == 'Hook and Line' ? 'selected' : ''; ?>>Hook and Line</option>
                            <option value="Fish Trap" <?php echo ($user['gear_type'] ?? '') == 'Fish Trap' ? 'selected' : ''; ?>>Fish Trap</option>
                            <option value="Spear Fishing" <?php echo ($user['gear_type'] ?? '') == 'Spear Fishing' ? 'selected' : ''; ?>>Spear Fishing</option>
                            <option value="Multiple" <?php echo ($user['gear_type'] ?? '') == 'Multiple' ? 'selected' : ''; ?>>Multiple Types</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-users"></i> Fisherfolk Association:</label>
                        <input type="text" name="association_membership" value="<?php echo htmlspecialchars($user['association_membership'] ?? ''); ?>" placeholder="e.g., Maigo Fisherfolk Association">
                    </div>
                    
                    <button type="submit" name="update_profile" class="btn"><i class="fas fa-save"></i> Update Fishing Profile</button>
                </form>
            </div>
        </div>
        
        <!-- Tab: Security -->
        <div id="tab-security" class="tab-content">
            <div class="content-section">
                <h2><i class="fas fa-key"></i> Change Password</h2>
                <form method="POST" action="" class="profile-form" onsubmit="return validatePassword()">
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Current Password:</label>
                        <input type="password" name="current_password" id="current_password" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> New Password:</label>
                        <input type="password" name="new_password" id="new_password" required minlength="6">
                        <small>Minimum 6 characters</small>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Confirm New Password:</label>
                        <input type="password" name="confirm_password" id="confirm_password" required>
                    </div>
                    
                    <div class="password-strength">
                        <div class="strength-meter">
                            <div id="strength-bar"></div>
                        </div>
                        <span id="strength-text"></span>
                    </div>
                    
                    <button type="submit" name="change_password" class="btn"><i class="fas fa-key"></i> Change Password</button>
                </form>
            </div>
        </div>
        
        <!-- Tab: Activity History -->
        <div id="tab-reports" class="tab-content">
            <div class="content-section">
                <h2><i class="fas fa-history"></i> Recent Reports</h2>
                
                <?php if ($reports->num_rows > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Report Type</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($report = $reports->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($report['date_time_reported'])); ?></td>
                                <td><?php echo $report['report_type']; ?></td>
                                <td>
                                    <span class="status-badge <?php echo strtolower($report['status']); ?>">
                                        <?php echo $report['status']; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="no-data"><i class="fas fa-info-circle"></i> No reports yet.</p>
                <?php endif; ?>
                
                <h2 style="margin-top: 30px;"><i class="fas fa-chart-line"></i> Fishing Statistics</h2>
                <div class="stats-summary">
                    <div class="summary-item">
                        <span class="summary-label">Total Fishing Trips:</span>
                        <span class="summary-value"><?php echo $summary['total_trips'] ?? 0; ?></span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Total Catch:</span>
                        <span class="summary-value"><?php echo number_format($summary['total_catch'] ?? 0, 1); ?> kg</span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Average per Trip:</span>
                        <span class="summary-value">
                            <?php 
                            $avg = ($summary['total_trips'] ?? 0) > 0 ? 
                                   ($summary['total_catch'] ?? 0) / $summary['total_trips'] : 0;
                            echo number_format($avg, 1); ?> kg
                        </span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Last Fishing Activity:</span>
                        <span class="summary-value"><?php echo $summary['last_activity'] ?? 'No activities yet'; ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <style>
    .profile-header {
        display: grid;
        grid-template-columns: auto 1fr auto;
        gap: 30px;
        align-items: center;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 30px;
        border-radius: 10px;
        margin-bottom: 30px;
    }
    
    .profile-avatar {
        text-align: center;
    }
    
    .profile-avatar i {
        font-size: 80px;
        color: rgba(255,255,255,0.9);
    }
    
    .profile-title h2 {
        margin-bottom: 10px;
        font-size: 28px;
    }
    
    .profile-title p {
        margin: 5px 0;
        opacity: 0.9;
    }
    
    .profile-stats {
        display: flex;
        gap: 20px;
    }
    
    .stat {
        text-align: center;
        min-width: 100px;
    }
    
    .stat-value {
        display: block;
        font-size: 32px;
        font-weight: bold;
        margin-bottom: 5px;
    }
    
    .stat-label {
        font-size: 14px;
        opacity: 0.8;
    }
    
    .profile-tabs {
        display: flex;
        gap: 10px;
        margin-bottom: 20px;
        border-bottom: 2px solid #f0f0f0;
        padding-bottom: 10px;
    }
    
    .tab-btn {
        padding: 10px 20px;
        background: none;
        border: none;
        cursor: pointer;
        font-size: 16px;
        color: #666;
        border-radius: 5px;
        transition: all 0.3s;
    }
    
    .tab-btn i {
        margin-right: 8px;
    }
    
    .tab-btn:hover {
        background: #f0f0f0;
        color: #333;
    }
    
    .tab-btn.active {
        background: #667eea;
        color: white;
    }
    
    .tab-content {
        display: none;
    }
    
    .tab-content.active {
        display: block;
    }
    
    .profile-form {
        max-width: 600px;
        margin: 0 auto;
    }
    
    .password-strength {
        margin: 15px 0;
    }
    
    .strength-meter {
        height: 5px;
        background: #f0f0f0;
        border-radius: 5px;
        overflow: hidden;
        margin-bottom: 5px;
    }
    
    #strength-bar {
        height: 100%;
        width: 0;
        transition: width 0.3s, background-color 0.3s;
    }
    
    #strength-text {
        font-size: 12px;
        color: #666;
    }
    
    .data-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
    }
    
    .data-table th,
    .data-table td {
        padding: 12px;
        text-align: left;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .data-table th {
        background: #667eea;
        color: white;
    }
    
    .status-badge {
        display: inline-block;
        padding: 3px 10px;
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
    
    .stats-summary {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-top: 20px;
        padding: 20px;
        background: #f9f9f9;
        border-radius: 8px;
    }
    
    .summary-item {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }
    
    .summary-label {
        font-size: 14px;
        color: #666;
    }
    
    .summary-value {
        font-size: 24px;
        font-weight: bold;
        color: #667eea;
    }
    
    .no-data {
        text-align: center;
        padding: 40px;
        color: #999;
        font-size: 16px;
    }
    
    @media (max-width: 768px) {
        .profile-header {
            grid-template-columns: 1fr;
            text-align: center;
        }
        
        .profile-stats {
            justify-content: center;
        }
        
        .profile-tabs {
            flex-wrap: wrap;
        }
        
        .tab-btn {
            flex: 1 1 auto;
        }
    }
    </style>
    
    <script>
    function showTab(tabName) {
        // Hide all tabs
        document.querySelectorAll('.tab-content').forEach(tab => {
            tab.classList.remove('active');
        });
        
        // Remove active class from all buttons
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        
        // Show selected tab
        document.getElementById('tab-' + tabName).classList.add('active');
        
        // Add active class to clicked button
        event.target.classList.add('active');
    }
    
    // Password strength checker
    document.getElementById('new_password').addEventListener('input', function() {
        const password = this.value;
        const strengthBar = document.getElementById('strength-bar');
        const strengthText = document.getElementById('strength-text');
        
        let strength = 0;
        
        if (password.length >= 6) strength += 25;
        if (password.match(/[a-z]+/)) strength += 25;
        if (password.match(/[A-Z]+/)) strength += 25;
        if (password.match(/[0-9]+/) || password.match(/[$@#&!]+/)) strength += 25;
        
        strengthBar.style.width = strength + '%';
        
        if (strength <= 25) {
            strengthBar.style.backgroundColor = '#dc3545';
            strengthText.textContent = 'Weak password';
        } else if (strength <= 50) {
            strengthBar.style.backgroundColor = '#ffc107';
            strengthText.textContent = 'Fair password';
        } else if (strength <= 75) {
            strengthBar.style.backgroundColor = '#17a2b8';
            strengthText.textContent = 'Good password';
        } else {
            strengthBar.style.backgroundColor = '#28a745';
            strengthText.textContent = 'Strong password';
        }
    });
    
    function validatePassword() {
        const newPass = document.getElementById('new_password').value;
        const confirmPass = document.getElementById('confirm_password').value;
        
        if (newPass !== confirmPass) {
            alert('New passwords do not match!');
            return false;
        }
        
        if (newPass.length < 6) {
            alert('Password must be at least 6 characters long!');
            return false;
        }
        
        return true;
    }
    </script>
</body>
</html>