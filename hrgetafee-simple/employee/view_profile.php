<?php
session_start();
require_once '../config/database.php';
require_once '../includes/security.php';
require_once '../includes/functions.php';

require_login();
check_role(3);

$employee_id = $_SESSION['employee_id'];
$employee = get_employee_info($conn, $employee_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - HRGetafe</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Verdana, sans-serif; background: #f5f7fa; }

        .navbar { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            color: white; 
            padding: 15px 20px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .navbar h2 { margin: 0; font-size: 24px; }
        .navbar-user { display: flex; gap: 15px; align-items: center; }
        .navbar-user span { font-size: 14px; }
        .navbar-user a { color: white; text-decoration: none; font-weight: 600; transition: 0.3s; }
        .navbar-user a:hover { opacity: 0.8; }
        
        .container { max-width: 1000px; margin: 0 auto; padding: 30px 20px; }
        
        .card { 
            background: white; 
            padding: 25px; 
            border-radius: 8px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.05); 
            margin-bottom: 25px; 
        }
        .card h3 { 
            margin-top: 0; 
            color: #1f2937; 
            border-bottom: 2px solid #667eea; 
            padding-bottom: 10px; 
            font-size: 18px;
        }
        
        .profile-header { 
            display: flex; 
            align-items: center; 
            gap: 30px; 
            margin-bottom: 30px; 
            padding-bottom: 30px; 
            border-bottom: 2px solid #e1e1e1; 
        }
        .profile-avatar { 
            width: 120px; 
            height: 120px; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            border-radius: 50%; 
            display: flex; 
            align-items: center; 
            justify-content: center;
            font-size: 48px;
            font-weight: bold;
            color: white;
            flex-shrink: 0;
        }
        .profile-info h2 { margin: 0; color: #1f2937; font-size: 24px; }
        .profile-info p { color: #666; margin: 5px 0; }
        .profile-info .subtitle { font-size: 14px; color: #999; }
        
        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 25px; }
        .info-section h4 { 
            margin: 0 0 15px 0; 
            color: #1f2937; 
            font-weight: 600; 
            border-bottom: 2px solid #667eea; 
            padding-bottom: 10px; 
        }
        .info-row { 
            display: flex; 
            margin-bottom: 15px; 
            justify-content: space-between;
        }
        .info-label { 
            font-weight: 600; 
            color: #333; 
            min-width: 120px; 
        }
        .info-value { color: #666; text-align: right; }
        .info-value.highlight { color: #667eea; font-weight: 600; }
        
        .status-badge { 
            display: inline-block; 
            padding: 8px 16px; 
            border-radius: 20px; 
            font-size: 13px; 
            font-weight: 600; 
        }
        .status-active { background: #d1fae5; color: #065f46; }
        .status-inactive { background: #fee2e2; color: #991b1b; }
        
        .btn { 
            display: inline-block; 
            padding: 10px 20px; 
            border: none; 
            border-radius: 4px; 
            cursor: pointer; 
            font-weight: 600; 
            text-decoration: none; 
            transition: 0.3s;
        }
        .btn-primary { background: #667eea; color: white; }
        .btn-secondary { background: #f0f0f0; color: #333; }
        .btn-primary:hover { background: #764ba2; }
        .btn-secondary:hover { background: #e0e0e0; }
        
        .quick-links { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); 
            gap: 12px; 
            margin-top: 20px; 
        }
        .quick-link { 
            padding: 15px; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 6px; 
            text-align: center; 
            text-decoration: none; 
            color: white; 
            font-weight: 600;
            font-size: 13px;
            transition: all 0.3s;
        }
        .quick-link:hover { 
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .alert { 
            padding: 15px; 
            border-radius: 6px; 
            margin-bottom: 20px; 
            border-left: 4px solid;
        }
        .alert-info { 
            background: #e3f2fd; 
            color: #1565c0; 
            border-color: #2196f3;
        }

        .back-btn {
            display: inline-block;
            padding: 10px 20px;
            background: #f0f0f0;
            color: #333;
            text-decoration: none;
            border-radius: 4px;
            font-weight: 600;
            margin-bottom: 20px;
            transition: 0.3s;
        }
        .back-btn:hover { background: #e0e0e0; }

        @media (max-width: 768px) {
            .container { padding: 20px 15px; }
            .navbar h2 { font-size: 18px; }
            .profile-header { flex-direction: column; text-align: center; }
            .info-row { flex-direction: column; }
            .info-value { text-align: left; margin-top: 5px; }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>👤 My Profile</h2>
        <div class="navbar-user">
            <span>Welcome, <strong><?php echo htmlspecialchars($employee['first_name']); ?></strong></span>
            <a href="../logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>

        <!-- Profile Header -->
        <div class="card">
            <div class="profile-header">
                <div class="profile-avatar">
                    <?php echo strtoupper(substr($employee['first_name'], 0, 1) . substr($employee['last_name'], 0, 1)); ?>
                </div>
                <div class="profile-info">
                    <h2><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></h2>
                    <p class="subtitle"><?php echo htmlspecialchars($employee['position'] ?? 'N/A'); ?></p>
                    <p style="margin-top: 10px;">
                        <span class="status-badge <?php echo $employee['status'] === 'active' ? 'status-active' : 'status-inactive'; ?>">
                            <?php echo ucfirst($employee['status']); ?>
                        </span>
                    </p>
                </div>
            </div>

            <div class="alert alert-info">
                <strong>ℹ️ Note:</strong> For any updates to your personal information, please contact the HR Department.
            </div>
        </div>

        <!-- Personal Information -->
        <div class="card">
            <h3>📋 Personal Information</h3>
            <div class="info-grid">
                <div class="info-section">
                    <h4>Basic Details</h4>
                    <div class="info-row">
                        <div class="info-label">First Name:</div>
                        <div class="info-value"><?php echo htmlspecialchars($employee['first_name']); ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Last Name:</div>
                        <div class="info-value"><?php echo htmlspecialchars($employee['last_name']); ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Email:</div>
                        <div class="info-value"><?php echo htmlspecialchars($employee['email'] ?? 'N/A'); ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Phone:</div>
                        <div class="info-value"><?php echo htmlspecialchars($employee['phone'] ?? 'N/A'); ?></div>
                    </div>
                </div>

                <div class="info-section">
                    <h4>Employment Details</h4>
                    <div class="info-row">
                        <div class="info-label">Employee Code:</div>
                        <div class="info-value highlight"><?php echo htmlspecialchars($employee['employee_code']); ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Position:</div>
                        <div class="info-value"><?php echo htmlspecialchars($employee['position'] ?? 'N/A'); ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Date Hired:</div>
                        <div class="info-value"><?php echo $employee['date_hired'] ? format_date($employee['date_hired']) : 'N/A'; ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Monthly Salary:</div>
                        <div class="info-value highlight">₱<?php echo number_format($employee['salary'] ?? 0, 2); ?></div>
                    </div>
                </div>

                <div class="info-section">
                    <h4>Employment Status</h4>
                    <div class="info-row">
                        <div class="info-label">Status:</div>
                        <div class="info-value">
                            <span class="status-badge <?php echo $employee['status'] === 'active' ? 'status-active' : 'status-inactive'; ?>">
                                <?php echo ucfirst($employee['status']); ?>
                            </span>
                        </div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Years of Service:</div>
                        <div class="info-value">
                            <?php 
                                if ($employee['date_hired']) {
                                    $hired = new DateTime($employee['date_hired']);
                                    $today = new DateTime();
                                    $interval = $hired->diff($today);
                                    echo $interval->y . ' years ' . $interval->m . ' months';
                                } else {
                                    echo 'N/A';
                                }
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card">
            <h3>⚡ Quick Actions</h3>
            <div class="quick-links">
                <a href="attendance_summary.php" class="quick-link">📊 Attendance</a>
                <a href="leave_status.php" class="quick-link">📋 Leave Status</a>
                <a href="apply_leave.php" class="quick-link">📝 Apply Leave</a>
                <a href="salary_slips.php" class="quick-link">💰 Payslips</a>
            </div>
        </div>

        <!-- Help Section -->
        <div class="card" style="background: linear-gradient(135deg, #667eea15 0%, #764ba215 100%);">
            <h3>❓ Need Help?</h3>
            <p style="color: #666; line-height: 1.8; margin: 0;">
                For inquiries about your personal information, compensation, benefits, or any HR-related concerns, 
                please visit the <strong>HR Department</strong> or send an email to the HR office.
            </p>
            <p style="color: #666; margin-top: 15px; padding-top: 15px; border-top: 1px solid #e1e1e1;">
                <strong>HR Department Hours:</strong> Monday to Friday, 8:00 AM - 5:00 PM
            </p>
        </div>
    </div>
</body>
</html>
