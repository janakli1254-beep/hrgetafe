<?php
session_start();
require_once '../config/database.php';
require_once '../includes/security.php';
require_once '../includes/functions.php';

require_login();
check_role(3);

$employee_id = $_SESSION['employee_id'];
$employee = get_employee_info($conn, $employee_id);

// Create announcements table if not exists
$check_table = $conn->query("SHOW TABLES LIKE 'announcements'");
if ($check_table->num_rows == 0) {
    $conn->query("
        CREATE TABLE IF NOT EXISTS announcements (
            announcement_id INT PRIMARY KEY AUTO_INCREMENT,
            title VARCHAR(255) NOT NULL,
            content TEXT NOT NULL,
            announcement_type ENUM('general', 'important', 'event') DEFAULT 'general',
            posted_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            posted_by INT,
            is_active BOOLEAN DEFAULT TRUE,
            FOREIGN KEY (posted_by) REFERENCES users(user_id)
        )
    ");
}

// Get announcements
$announcements = $conn->query(
    "SELECT * FROM announcements 
     WHERE is_active = TRUE 
     ORDER BY posted_date DESC 
     LIMIT 20"
)->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - HRGetafe</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h2 { margin: 0; }
        .navbar-user { display: flex; gap: 15px; }
        .navbar-user a { color: white; text-decoration: none; }
        
        .container { max-width: 900px; margin: 0 auto; padding: 30px 20px; }
        
        .card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .card h3 { margin-top: 0; color: #1f2937; border-bottom: 2px solid #667eea; padding-bottom: 10px; }
        
        .btn { display: inline-block; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-weight: 600; text-decoration: none; }
        .btn-secondary { background: #f0f0f0; color: #333; }
        .btn-secondary:hover { background: #e0e0e0; }
        
        .announcement-item {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 6px;
            margin-bottom: 15px;
            border-left: 5px solid #667eea;
            transition: all 0.3s;
        }
        
        .announcement-item:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }
        
        .announcement-item.important {
            border-left-color: #ef4444;
            background: #fee2e2;
        }
        
        .announcement-item.event {
            border-left-color: #f59e0b;
            background: #fffbeb;
        }
        
        .announcement-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 10px;
        }
        
        .announcement-title {
            font-size: 16px;
            font-weight: bold;
            color: #1f2937;
            margin: 0;
        }
        
        .announcement-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .badge-general {
            background: #dbeafe;
            color: #1e40af;
        }
        
        .badge-important {
            background: #fecaca;
            color: #991b1b;
        }
        
        .badge-event {
            background: #fcd34d;
            color: #92400e;
        }
        
        .announcement-date {
            font-size: 12px;
            color: #999;
            margin-top: 10px;
        }
        
        .announcement-content {
            color: #666;
            line-height: 1.6;
            margin: 10px 0;
        }
        
        .no-announcements {
            text-align: center;
            padding: 40px 20px;
            color: #999;
        }
        
        .no-announcements p {
            font-size: 16px;
            margin-bottom: 10px;
        }
        
        .info-box {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>📢 Announcements</h2>
        <div class="navbar-user">
            <span>Welcome, <strong><?php echo htmlspecialchars($employee['first_name']); ?></strong></span>
            <a href="../logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <a href="dashboard.php" class="btn btn-secondary" style="margin-bottom: 20px;">← Back to Dashboard</a>

        <div class="info-box">
            <strong>ℹ️ Latest Updates:</strong> Check here for important announcements from the HR Department and management.
        </div>

        <!-- Announcements -->
        <div class="card">
            <h3>📢 Company Announcements</h3>

            <?php if (!empty($announcements)): ?>
                <?php foreach ($announcements as $ann): ?>
                <div class="announcement-item <?php echo htmlspecialchars($ann['announcement_type']); ?>">
                    <div class="announcement-header">
                        <h4 class="announcement-title"><?php echo htmlspecialchars($ann['title']); ?></h4>
                        <span class="announcement-badge badge-<?php echo htmlspecialchars($ann['announcement_type']); ?>">
                            <?php echo ucfirst(htmlspecialchars($ann['announcement_type'])); ?>
                        </span>
                    </div>
                    <div class="announcement-content">
                        <?php echo nl2br(htmlspecialchars($ann['content'])); ?>
                    </div>
                    <div class="announcement-date">
                        📅 Posted: <?php echo format_datetime($ann['posted_date']); ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
            <div class="no-announcements">
                <p>📭 No announcements at the moment</p>
                <p style="font-size: 13px; color: #bbb;">Check back later for updates from HR</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Information -->
        <div class="card">
            <h4 style="margin-top: 0;">ℹ️ About Announcements</h4>
            <ul style="color: #666; font-size: 13px; line-height: 1.8;">
                <li><strong>General:</strong> Regular updates and information</li>
                <li><strong>Important:</strong> Critical announcements requiring attention</li>
                <li><strong>Event:</strong> Company events, meetings, and activities</li>
                <li>New announcements appear at the top of the list</li>
                <li>Check this page regularly for the latest updates</li>
            </ul>
        </div>

        <!-- Quick Links -->
        <div class="card">
            <h3>🔗 Quick Links</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px;">
                <a href="dashboard.php" style="padding: 15px; background: #f0f0f0; border-radius: 6px; text-align: center; text-decoration: none; color: #667eea; font-weight: 600;">
                    Dashboard
                </a>
                <a href="view_profile.php" style="padding: 15px; background: #f0f0f0; border-radius: 6px; text-align: center; text-decoration: none; color: #667eea; font-weight: 600;">
                    My Profile
                </a>
                <a href="attendance_summary.php" style="padding: 15px; background: #f0f0f0; border-radius: 6px; text-align: center; text-decoration: none; color: #667eea; font-weight: 600;">
                    Attendance
                </a>
                <a href="leave_status.php" style="padding: 15px; background: #f0f0f0; border-radius: 6px; text-align: center; text-decoration: none; color: #667eea; font-weight: 600;">
                    Leave Status
                </a>
                <a href="salary_slips.php" style="padding: 15px; background: #f0f0f0; border-radius: 6px; text-align: center; text-decoration: none; color: #667eea; font-weight: 600;">
                    Payslips
                </a>
                <a href="apply_leave.php" style="padding: 15px; background: #f0f0f0; border-radius: 6px; text-align: center; text-decoration: none; color: #667eea; font-weight: 600;">
                    Apply Leave
                </a>
            </div>
        </div>
    </div>
</body>
</html>
