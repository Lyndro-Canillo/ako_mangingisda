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

// Handle new activity submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_activity'])) {
    $activity_date = $_POST['activity_date'];
    $start_gps = $_POST['start_gps'];
    $end_gps = $_POST['end_gps'];
    $catch_estimate = $_POST['catch_estimate'];
    $duration_hours = $_POST['duration_hours'];
    $fishing_ground = $_POST['fishing_ground'];
    
    $sql = "INSERT INTO activities_log (user_id, activity_date, start_gps, end_gps, catch_estimate, duration_hours, fishing_ground) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isssdds", $user_id, $activity_date, $start_gps, $end_gps, $catch_estimate, $duration_hours, $fishing_ground);
    
    if ($stmt->execute()) {
        $message = "Fishing activity logged successfully!";
    } else {
        $error = "Error logging activity: " . $conn->error;
    }
}

// Handle delete activity
if (isset($_GET['delete'])) {
    $log_id = $_GET['delete'];
    $sql = "DELETE FROM activities_log WHERE log_id = ? AND user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $log_id, $user_id);
    
    if ($stmt->execute()) {
        $message = "Activity deleted successfully!";
    } else {
        $error = "Error deleting activity: " . $conn->error;
    }
}

// Get all activities for this user
$activities = $conn->prepare("
    SELECT * FROM activities_log 
    WHERE user_id = ? 
    ORDER BY activity_date DESC, log_id DESC
");
$activities->bind_param("i", $user_id);
$activities->execute();
$activities_result = $activities->get_result();

// Get statistics
$stats = $conn->prepare("
    SELECT 
        COUNT(*) as total_trips,
        COALESCE(SUM(catch_estimate), 0) as total_catch,
        COALESCE(AVG(catch_estimate), 0) as avg_catch,
        COALESCE(SUM(duration_hours), 0) as total_hours,
        COALESCE(AVG(duration_hours), 0) as avg_duration,
        COUNT(DISTINCT fishing_ground) as locations_visited
    FROM activities_log 
    WHERE user_id = ?
");
$stats->bind_param("i", $user_id);
$stats->execute();
$stats_result = $stats->get_result()->fetch_assoc();

// Get monthly data for chart
$monthly = $conn->prepare("
    SELECT 
        DATE_FORMAT(activity_date, '%Y-%m') as month,
        COUNT(*) as trip_count,
        SUM(catch_estimate) as total_catch
    FROM activities_log 
    WHERE user_id = ? 
    GROUP BY DATE_FORMAT(activity_date, '%Y-%m')
    ORDER BY month DESC
    LIMIT 6
");
$monthly->bind_param("i", $user_id);
$monthly->execute();
$monthly_data = $monthly->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Fishing Activities - Ako Mangingisda</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="container dashboard">
        <div class="dashboard-header">
            <h1><i class="fas fa-fish"></i> My Fishing Activities</h1>
            <div class="user-info">
                <span>Welcome, <strong><?php echo $_SESSION['full_name']; ?></strong></span>
                <a href="dashboard.php" class="nav-btn"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <div class="nav-menu">
            <a href="dashboard.php" class="nav-btn"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="report.php" class="nav-btn"><i class="fas fa-exclamation-triangle"></i> Report Incident</a>
            <a href="activities.php" class="nav-btn active"><i class="fas fa-fish"></i> My Activities</a>
            <a href="profile.php" class="nav-btn"><i class="fas fa-user"></i> Profile</a>
        </div>
        
        <?php if ($message): ?>
            <div class="alert success"><i class="fas fa-check-circle"></i> <?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-ship"></i>
                <h3>Total Trips</h3>
                <div class="number"><?php echo $stats_result['total_trips']; ?></div>
            </div>
            <div class="stat-card">
                <i class="fas fa-weight-hanging"></i>
                <h3>Total Catch (kg)</h3>
                <div class="number"><?php echo number_format($stats_result['total_catch'], 1); ?></div>
            </div>
            <div class="stat-card">
                <i class="fas fa-chart-line"></i>
                <h3>Average Catch (kg)</h3>
                <div class="number"><?php echo number_format($stats_result['avg_catch'], 1); ?></div>
            </div>
            <div class="stat-card">
                <i class="fas fa-clock"></i>
                <h3>Total Hours</h3>
                <div class="number"><?php echo number_format($stats_result['total_hours'], 1); ?></div>
            </div>
            <div class="stat-card">
                <i class="fas fa-map-marker-alt"></i>
                <h3>Locations Visited</h3>
                <div class="number"><?php echo $stats_result['locations_visited']; ?></div>
            </div>
            <div class="stat-card">
                <i class="fas fa-trophy"></i>
                <h3>Best Catch (kg)</h3>
                <div class="number">
                    <?php 
                    $best = $conn->prepare("SELECT MAX(catch_estimate) as best FROM activities_log WHERE user_id = ?");
                    $best->bind_param("i", $user_id);
                    $best->execute();
                    $best_result = $best->get_result()->fetch_assoc();
                    echo number_format($best_result['best'] ?? 0, 1);
                    ?>
                </div>
            </div>
        </div>
        
        <!-- Chart Section -->
        <div class="content-section">
            <h2><i class="fas fa-chart-bar"></i> Fishing Performance (Last 6 Months)</h2>
            <canvas id="fishingChart" style="width:100%; max-height:400px;"></canvas>
        </div>
        
        <!-- Add New Activity Form -->
        <div class="content-section">
            <h2><i class="fas fa-plus-circle"></i> Log New Fishing Activity</h2>
            <form method="POST" action="" class="report-form" id="activityForm">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Date:</label>
                        <input type="date" name="activity_date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-clock"></i> Duration (hours):</label>
                        <input type="number" name="duration_hours" step="0.5" min="0.5" max="24" placeholder="e.g., 4.5" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Start GPS:</label>
                        <input type="text" name="start_gps" placeholder="e.g., 8.1554° N, 123.9876° E" required>
                        <small><button type="button" onclick="getStartLocation()" class="btn-small"><i class="fas fa-location-dot"></i> Get Current</button></small>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> End GPS:</label>
                        <input type="text" name="end_gps" placeholder="e.g., 8.1554° N, 123.9876° E" required>
                        <small><button type="button" onclick="getEndLocation()" class="btn-small"><i class="fas fa-location-dot"></i> Get Current</button></small>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-water"></i> Fishing Ground:</label>
                        <input type="text" name="fishing_ground" placeholder="e.g., Maigo Bay" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-weight-hanging"></i> Catch Estimate (kg):</label>
                        <input type="number" name="catch_estimate" step="0.1" min="0" placeholder="e.g., 15.5" required>
                    </div>
                </div>
                
                <button type="submit" name="add_activity" class="btn"><i class="fas fa-save"></i> Save Activity</button>
            </form>
        </div>
        
        <!-- Activities List -->
        <div class="content-section">
            <h2><i class="fas fa-list"></i> My Fishing Logs</h2>
            
            <?php if ($activities_result->num_rows > 0): ?>
                <div class="activities-timeline">
                    <?php 
                    $current_month = '';
                    while($activity = $activities_result->fetch_assoc()): 
                        $month = date('F Y', strtotime($activity['activity_date']));
                        if ($month != $current_month):
                            $current_month = $month;
                    ?>
                        <h3 class="month-divider"><i class="fas fa-calendar-alt"></i> <?php echo $month; ?></h3>
                    <?php endif; ?>
                    
                    <div class="activity-card">
                        <div class="activity-header">
                            <span class="activity-date">
                                <i class="fas fa-calendar-day"></i> <?php echo date('M d, Y', strtotime($activity['activity_date'])); ?>
                            </span>
                            <span class="activity-badge <?php echo $activity['catch_estimate'] > 20 ? 'good-catch' : 'normal-catch'; ?>">
                                <i class="fas fa-fish"></i> <?php echo number_format($activity['catch_estimate'], 1); ?> kg
                            </span>
                        </div>
                        
                        <div class="activity-details">
                            <div class="detail-item">
                                <i class="fas fa-clock"></i>
                                <span><strong>Duration:</strong> <?php echo number_format($activity['duration_hours'], 1); ?> hours</span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-map-pin"></i>
                                <span><strong>Start:</strong> <?php echo $activity['start_gps']; ?></span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-map-pin"></i>
                                <span><strong>End:</strong> <?php echo $activity['end_gps']; ?></span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-water"></i>
                                <span><strong>Fishing Ground:</strong> <?php echo $activity['fishing_ground'] ?? 'N/A'; ?></span>
                            </div>
                        </div>
                        
                        <div class="activity-actions">
                            <a href="edit_activity.php?id=<?php echo $activity['log_id']; ?>" class="btn-small edit">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <a href="?delete=<?php echo $activity['log_id']; ?>" 
                               class="btn-small delete" 
                               onclick="return confirm('Are you sure you want to delete this activity?')">
                                <i class="fas fa-trash"></i> Delete
                            </a>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-fish fa-3x"></i>
                    <p>No fishing activities logged yet.</p>
                    <p>Start logging your fishing trips above!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <style>
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }
    
    .btn-small {
        display: inline-block;
        padding: 5px 10px;
        margin-top: 5px;
        background: #667eea;
        color: white;
        border: none;
        border-radius: 3px;
        cursor: pointer;
        font-size: 12px;
    }
    
    .btn-small.edit {
        background: #28a745;
    }
    
    .btn-small.delete {
        background: #dc3545;
    }
    
    .btn-small:hover {
        opacity: 0.8;
    }
    
    .activities-timeline {
        margin-top: 20px;
    }
    
    .month-divider {
        background: #f0f0f0;
        padding: 10px;
        margin: 20px 0 10px 0;
        border-radius: 5px;
        color: #333;
    }
    
    .activity-card {
        background: white;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 15px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        transition: transform 0.2s;
    }
    
    .activity-card:hover {
        transform: translateX(5px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    
    .activity-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
        padding-bottom: 10px;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .activity-date {
        font-weight: bold;
        color: #667eea;
    }
    
    .activity-badge {
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 14px;
        font-weight: bold;
    }
    
    .good-catch {
        background: #28a745;
        color: white;
    }
    
    .normal-catch {
        background: #ffc107;
        color: #333;
    }
    
    .activity-details {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 10px;
        margin-bottom: 15px;
    }
    
    .detail-item {
        display: flex;
        align-items: center;
        gap: 8px;
        color: #666;
    }
    
    .detail-item i {
        width: 20px;
        color: #667eea;
    }
    
    .activity-actions {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        border-top: 1px solid #f0f0f0;
        padding-top: 10px;
    }
    
    .empty-state {
        text-align: center;
        padding: 40px;
        color: #999;
    }
    
    .empty-state i {
        color: #ddd;
        margin-bottom: 15px;
    }
    
    @media (max-width: 768px) {
        .form-row {
            grid-template-columns: 1fr;
        }
        
        .activity-details {
            grid-template-columns: 1fr;
        }
    }
    </style>
    
    <script>
    function getStartLocation() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(position) {
                const lat = position.coords.latitude.toFixed(6);
                const lng = position.coords.longitude.toFixed(6);
                document.querySelector('input[name="start_gps"]').value = lat + '° N, ' + lng + '° E';
            });
        } else {
            alert("Geolocation is not supported by this browser.");
        }
    }
    
    function getEndLocation() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(position) {
                const lat = position.coords.latitude.toFixed(6);
                const lng = position.coords.longitude.toFixed(6);
                document.querySelector('input[name="end_gps"]').value = lat + '° N, ' + lng + '° E';
            });
        } else {
            alert("Geolocation is not supported by this browser.");
        }
    }
    
    // Chart.js
    const ctx = document.getElementById('fishingChart').getContext('2d');
    const months = [];
    const catches = [];
    const trips = [];
    
    <?php 
    $monthly_data->data_seek(0);
    while($row = $monthly_data->fetch_assoc()): 
    ?>
        months.unshift('<?php echo date('M Y', strtotime($row['month'] . '-01')); ?>');
        catches.unshift(<?php echo $row['total_catch']; ?>);
        trips.unshift(<?php echo $row['trip_count']; ?>);
    <?php endwhile; ?>
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: months,
            datasets: [{
                label: 'Total Catch (kg)',
                data: catches,
                backgroundColor: 'rgba(102, 126, 234, 0.5)',
                borderColor: 'rgba(102, 126, 234, 1)',
                borderWidth: 1,
                yAxisID: 'y-catch'
            }, {
                label: 'Number of Trips',
                data: trips,
                backgroundColor: 'rgba(40, 167, 69, 0.5)',
                borderColor: 'rgba(40, 167, 69, 1)',
                borderWidth: 1,
                type: 'line',
                yAxisID: 'y-trips'
            }]
        },
        options: {
            responsive: true,
            scales: {
                'y-catch': {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    title: {
                        display: true,
                        text: 'Catch (kg)'
                    }
                },
                'y-trips': {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    title: {
                        display: true,
                        text: 'Number of Trips'
                    },
                    grid: {
                        drawOnChartArea: false
                    }
                }
            }
        }
    });
    </script>
</body>
</html>