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

// Handle Add/Update Weather
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_weather'])) {
        $forecast_date = $_POST['forecast_date'];
        $weather_condition = $_POST['weather_condition'];
        $wind_speed = $_POST['wind_speed'];
        $wave_height = $_POST['wave_height'];
        $advisory_message = $_POST['advisory_message'];
        
        $sql = "INSERT INTO weather_updates (admin_id, forecast_date, weather_condition, wind_speed, wave_height, advisory_message) 
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("issdds", $admin_id, $forecast_date, $weather_condition, $wind_speed, $wave_height, $advisory_message);
        
        if ($stmt->execute()) {
            $message = "Weather update posted successfully!";
        } else {
            $error = "Error posting weather update: " . $conn->error;
        }
    }
    
    if (isset($_POST['update_weather'])) {
        $weather_id = $_POST['weather_id'];
        $forecast_date = $_POST['forecast_date'];
        $weather_condition = $_POST['weather_condition'];
        $wind_speed = $_POST['wind_speed'];
        $wave_height = $_POST['wave_height'];
        $advisory_message = $_POST['advisory_message'];
        
        $sql = "UPDATE weather_updates SET forecast_date=?, weather_condition=?, wind_speed=?, wave_height=?, advisory_message=? WHERE weather_id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssddsi", $forecast_date, $weather_condition, $wind_speed, $wave_height, $advisory_message, $weather_id);
        
        if ($stmt->execute()) {
            $message = "Weather update updated successfully!";
        } else {
            $error = "Error updating weather update: " . $conn->error;
        }
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $weather_id = $_GET['delete'];
    $sql = "DELETE FROM weather_updates WHERE weather_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $weather_id);
    
    if ($stmt->execute()) {
        $message = "Weather update deleted successfully!";
    } else {
        $error = "Error deleting weather update: " . $conn->error;
    }
}

// Get weather for editing
$edit_weather = null;
if (isset($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $result = $conn->query("SELECT * FROM weather_updates WHERE weather_id = $edit_id");
    $edit_weather = $result->fetch_assoc();
}

// Get all weather updates
$weather_updates = $conn->query("
    SELECT w.*, u.full_name as admin_name 
    FROM weather_updates w 
    JOIN users u ON w.admin_id = u.user_id 
    ORDER BY w.forecast_date DESC, w.posted_at DESC
");

// Get latest weather for each date
$latest_weather = $conn->query("
    SELECT w1.* FROM weather_updates w1
    LEFT JOIN weather_updates w2 ON w1.forecast_date = w2.forecast_date AND w1.posted_at < w2.posted_at
    WHERE w2.weather_id IS NULL
    ORDER BY w1.forecast_date DESC
    LIMIT 7
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Weather Updates - Ako Mangingisda Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container dashboard">
        <div class="dashboard-header">
            <h1><i class="fas fa-cloud-sun"></i> Weather Updates</h1>
            <div class="user-info">
                <span>Welcome, <strong><?php echo $_SESSION['full_name']; ?></strong> (Admin)</span>
                <a href="dashboard.php" class="nav-btn"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <div class="nav-menu">
            <a href="dashboard.php" class="nav-btn"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="announcements.php" class="nav-btn"><i class="fas fa-bullhorn"></i> Announcements</a>
            <a href="weather.php" class="nav-btn active"><i class="fas fa-cloud-sun"></i> Weather</a>
            <a href="reports.php" class="nav-btn"><i class="fas fa-exclamation-triangle"></i> Reports</a>
            <a href="fisherfolk.php" class="nav-btn"><i class="fas fa-users"></i> Fisherfolk</a>
        </div>
        
        <?php if ($message): ?>
            <div class="alert success"><i class="fas fa-check-circle"></i> <?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Current Weather Preview -->
        <div class="content-section">
            <h2><i class="fas fa-sun"></i> Current Weather Outlook</h2>
            <div class="weather-preview">
                <?php while($weather = $latest_weather->fetch_assoc()): ?>
                    <div class="weather-card-mini">
                        <div class="weather-date"><?php echo date('M d', strtotime($weather['forecast_date'])); ?></div>
                        <div class="weather-icon">
                            <i class="fas fa-<?php 
                                echo strpos(strtolower($weather['weather_condition']), 'rain') !== false ? 'cloud-rain' : 
                                    (strpos(strtolower($weather['weather_condition']), 'cloud') !== false ? 'cloud' : 
                                    (strpos(strtolower($weather['weather_condition']), 'storm') !== false ? 'cloud-showers-heavy' : 'sun')); 
                            ?>"></i>
                        </div>
                        <div class="weather-condition"><?php echo $weather['weather_condition']; ?></div>
                        <div class="weather-details">
                            <span><i class="fas fa-wind"></i> <?php echo $weather['wind_speed']; ?> km/h</span>
                            <span><i class="fas fa-water"></i> <?php echo $weather['wave_height']; ?> m</span>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
        
        <!-- Add/Edit Weather Form -->
        <div class="content-section">
            <h2><i class="fas fa-<?php echo $edit_weather ? 'edit' : 'plus-circle'; ?>"></i> 
                <?php echo $edit_weather ? 'Edit Weather Update' : 'Post New Weather Update'; ?>
            </h2>
            
            <form method="POST" action="" class="report-form">
                <?php if ($edit_weather): ?>
                    <input type="hidden" name="weather_id" value="<?php echo $edit_weather['weather_id']; ?>">
                <?php endif; ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Forecast Date:</label>
                        <input type="date" name="forecast_date" value="<?php echo $edit_weather['forecast_date'] ?? date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-cloud"></i> Weather Condition:</label>
                        <select name="weather_condition" required>
                            <option value="">Select Condition</option>
                            <option value="Sunny" <?php echo ($edit_weather['weather_condition'] ?? '') == 'Sunny' ? 'selected' : ''; ?>>Sunny</option>
                            <option value="Partly Cloudy" <?php echo ($edit_weather['weather_condition'] ?? '') == 'Partly Cloudy' ? 'selected' : ''; ?>>Partly Cloudy</option>
                            <option value="Cloudy" <?php echo ($edit_weather['weather_condition'] ?? '') == 'Cloudy' ? 'selected' : ''; ?>>Cloudy</option>
                            <option value="Light Rain" <?php echo ($edit_weather['weather_condition'] ?? '') == 'Light Rain' ? 'selected' : ''; ?>>Light Rain</option>
                            <option value="Heavy Rain" <?php echo ($edit_weather['weather_condition'] ?? '') == 'Heavy Rain' ? 'selected' : ''; ?>>Heavy Rain</option>
                            <option value="Thunderstorm" <?php echo ($edit_weather['weather_condition'] ?? '') == 'Thunderstorm' ? 'selected' : ''; ?>>Thunderstorm</option>
                            <option value="Typhoon" <?php echo ($edit_weather['weather_condition'] ?? '') == 'Typhoon' ? 'selected' : ''; ?>>Typhoon</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-wind"></i> Wind Speed (km/h):</label>
                        <input type="number" name="wind_speed" step="0.1" min="0" value="<?php echo $edit_weather['wind_speed'] ?? ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-water"></i> Wave Height (m):</label>
                        <input type="number" name="wave_height" step="0.1" min="0" value="<?php echo $edit_weather['wave_height'] ?? ''; ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-exclamation-triangle"></i> Advisory Message:</label>
                    <textarea name="advisory_message" rows="4" required><?php echo $edit_weather['advisory_message'] ?? ''; ?></textarea>
                    <small>Include safety recommendations for fisherfolk</small>
                </div>
                
                <?php if ($edit_weather): ?>
                    <button type="submit" name="update_weather" class="btn"><i class="fas fa-save"></i> Update Weather</button>
                    <a href="weather.php" class="btn" style="background: #6c757d;"><i class="fas fa-times"></i> Cancel</a>
                <?php else: ?>
                    <button type="submit" name="add_weather" class="btn"><i class="fas fa-paper-plane"></i> Post Weather Update</button>
                <?php endif; ?>
            </form>
        </div>
        
        <!-- Weather History -->
        <div class="content-section">
            <h2><i class="fas fa-history"></i> Weather History</h2>
            
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Condition</th>
                        <th>Wind Speed</th>
                        <th>Wave Height</th>
                        <th>Advisory</th>
                        <th>Posted By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($weather = $weather_updates->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('M d, Y', strtotime($weather['forecast_date'])); ?></td>
                            <td>
                                <span class="weather-condition-badge">
                                    <i class="fas fa-<?php 
                                        echo strpos(strtolower($weather['weather_condition']), 'rain') !== false ? 'cloud-rain' : 
                                            (strpos(strtolower($weather['weather_condition']), 'cloud') !== false ? 'cloud' : 
                                            (strpos(strtolower($weather['weather_condition']), 'storm') !== false ? 'cloud-showers-heavy' : 'sun')); 
                                    ?>"></i>
                                    <?php echo $weather['weather_condition']; ?>
                                </span>
                            </td>
                            <td><?php echo $weather['wind_speed']; ?> km/h</td>
                            <td><?php echo $weather['wave_height']; ?> m</td>
                            <td>
                                <div class="advisory-preview">
                                    <?php echo substr($weather['advisory_message'], 0, 50); ?>...
                                </div>
                            </td>
                            <td><?php echo $weather['admin_name']; ?></td>
                            <td class="actions">
                                <a href="?edit=<?php echo $weather['weather_id']; ?>" class="btn-small edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="?delete=<?php echo $weather['weather_id']; ?>" 
                                   class="btn-small delete"
                                   onclick="return confirm('Delete this weather update?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <style>
    .weather-preview {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
        gap: 15px;
        margin-top: 20px;
    }
    
    .weather-card-mini {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 15px;
        border-radius: 8px;
        text-align: center;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    
    .weather-date {
        font-size: 14px;
        font-weight: 600;
        margin-bottom: 10px;
        opacity: 0.9;
    }
    
    .weather-icon {
        font-size: 32px;
        margin-bottom: 10px;
    }
    
    .weather-condition {
        font-size: 14px;
        font-weight: 500;
        margin-bottom: 10px;
    }
    
    .weather-details {
        display: flex;
        justify-content: center;
        gap: 10px;
        font-size: 12px;
        opacity: 0.9;
    }
    
    .weather-condition-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 8px;
        background: #e3f2fd;
        border-radius: 15px;
        color: #1976d2;
        font-size: 12px;
    }
    
    .advisory-preview {
        color: #666;
        font-size: 12px;
        max-width: 200px;
    }
    
    .actions {
        display: flex;
        gap: 5px;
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