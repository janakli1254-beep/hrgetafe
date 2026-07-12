<?php
session_start();
require_once '../config/database.php';
require_once '../includes/security.php';
require_once '../includes/functions.php';

require_login();
check_role(3);

$employee_id = $_SESSION['employee_id'];
$employee = get_employee_info($conn, $employee_id);
$clock_message = '';

// Handle clock in/out with prepared statements
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && isset($_POST['csrf_token'])) {
        if (!verifyCSRFToken($_POST['csrf_token'])) {
            $clock_message = '<div class="alert alert-danger">❌ Invalid form token. Please try again.</div>';
        } else {
            $action = sanitizeInput($_POST['action']);
            $today = date('Y-m-d');

            // Check if already clocked in today (prepared)
            $stmt = $conn->prepare("SELECT attendance_id, clock_out FROM attendance WHERE employee_id = ? AND attendance_date = ?");
            $stmt->bind_param("is", $employee_id, $today);
            $stmt->execute();
            $check = $stmt->get_result();
            $existing_record = $check->fetch_assoc();
            $stmt->close();

            if ($action === 'clock_in') {
                if ($check->num_rows === 0) {
                    $clock_in = date('Y-m-d H:i:s');
                    $stmt = $conn->prepare("INSERT INTO attendance (employee_id, clock_in, attendance_date, status) VALUES (?, ?, ?, 'present')");
                    $stmt->bind_param("iss", $employee_id, $clock_in, $today);
                    if ($stmt->execute()) {
                        $clock_message = '<div class="alert alert-success">✅ Clocked in at ' . date('h:i A') . '</div>';
                        logSecurityEvent($conn, $_SESSION['user_id'], 'CLOCK_IN', 'Employee clocked in');
                    }
                    $stmt->close();
                } else {
                    $clock_message = '<div class="alert alert-danger">❌ Already clocked in today</div>';
                }
            } elseif ($action === 'clock_out') {
                if ($existing_record && $existing_record['clock_out'] === null) {
                    $clock_out = date('Y-m-d H:i:s');
                    $stmt = $conn->prepare("UPDATE attendance SET clock_out = ? WHERE attendance_id = ?");
                    $stmt->bind_param("si", $clock_out, $existing_record['attendance_id']);
                    if ($stmt->execute()) {
                        $clock_message = '<div class="alert alert-success">✅ Clocked out at ' . date('h:i A') . '</div>';
                        logSecurityEvent($conn, $_SESSION['user_id'], 'CLOCK_OUT', 'Employee clocked out');
                    }
                    $stmt->close();
                } else {
                    $clock_message = '<div class="alert alert-danger">❌ Cannot clock out</div>';
                }
            }
        }
    }
}

// Get today's attendance (prepared)
$today = date('Y-m-d');
$stmt = $conn->prepare("SELECT * FROM attendance WHERE employee_id = ? AND attendance_date = ?");
$stmt->bind_param("is", $employee_id, $today);
$stmt->execute();
$today_attendance = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get recent attendance - last 10 days (prepared)
$stmt = $conn->prepare("SELECT * FROM attendance WHERE employee_id = ? ORDER BY attendance_date DESC LIMIT 10");
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$recent_attendance = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get leave types (prepared)
$stmt = $conn->prepare("SELECT * FROM leave_types");
$stmt->execute();
$leave_types = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get pending leave requests (prepared)
$stmt = $conn->prepare(
    "SELECT lr.*, lt.leave_type_name 
     FROM leave_requests lr 
     JOIN leave_types lt ON lr.leave_type_id = lt.leave_type_id 
     WHERE lr.employee_id = ? AND lr.status = 'pending'
     ORDER BY lr.created_at DESC"
);
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$pending_leaves = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get announcements (prepared)
$stmt = $conn->prepare("SELECT * FROM announcements ORDER BY created_at DESC LIMIT 5");
$stmt->execute();
$announcements = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard - HRGetafe</title>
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

        .container { max-width: 1200px; margin: 0 auto; padding: 30px 20px; }

        .card { 
            background: white; 
            padding: 25px; 
            border-radius: 8px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.05); 
            margin-bottom: 25px;
        }
        .card h3 { 
            margin-top: 0; 
            margin-bottom: 10px;
            color: #1f2937; 
            border-bottom: 2px solid #667eea; 
            padding-bottom: 10px; 
            font-size: 18px;
        }
        .card > p { color: #666; margin-bottom: 15px; font-size: 14px; }

        .alert { padding: 15px; border-radius: 6px; margin-bottom: 20px; border-left: 4px solid; }
        .alert-success { background: #d1fae5; color: #065f46; border-color: #10b981; }
        .alert-danger { background: #fee2e2; color: #991b1b; border-color: #ef4444; }

        .profile-box { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .profile-item { background: #f9fafb; padding: 15px; border-radius: 6px; border-left: 4px solid #667eea; }
        .profile-item label { font-weight: 600; color: #666; font-size: 12px; display: block; margin-bottom: 5px; }
        .profile-item value { font-size: 16px; color: #1f2937; font-weight: 600; }

        .clock-section { 
            background: linear-gradient(135deg, #667eea15 0%, #764ba215 100%);
            padding: 20px;
            border-radius: 8px;
            border: 2px solid #667eea50;
            margin-bottom: 20px;
        }
        .clock-status { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
        .clock-time { font-size: 24px; font-weight: bold; color: #667eea; }
        .badge { display: inline-block; padding: 6px 12px; border-radius: 4px; font-size: 12px; font-weight: 600; }
        .badge-success { background: #d1fae5; color: #065f46; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-danger { background: #fee2e2; color: #991b1b; }
        .badge-pending { background: #fef3c7; color: #92400e; }

        .button-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); 
            gap: 10px; 
            margin-top: 15px; 
        }
        .btn-tile { 
            padding: 12px; 
            text-align: center; 
            border-radius: 6px; 
            color: white; 
            text-decoration: none; 
            font-weight: 600; 
            font-size: 12px; 
            transition: all 0.3s; 
            display: block;
            border: none;
            cursor: pointer;
        }
        .btn-tile:hover { transform: translateY(-3px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
        .btn-tile.primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .btn-tile.success { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
        .btn-tile.info { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); }

        .leave-balance { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); 
            gap: 15px; 
            margin-top: 15px;
        }
        .balance-box { 
            background: white;
            border: 2px solid #e5e7eb;
            padding: 15px;
            border-radius: 6px;
            text-align: center;
        }
        .balance-label { font-size: 12px; color: #666; margin-bottom: 8px; font-weight: 600; }
        .balance-number { font-size: 28px; font-weight: bold; color: #667eea; }
        .balance-unit { font-size: 11px; color: #999; }

        .table-container { 
            background: white; 
            border-radius: 8px; 
            overflow: hidden; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.05); 
        }
        .table-container table { width: 100%; border-collapse: collapse; }
        .table-container th { 
            background: #f8f9fa; 
            padding: 12px; 
            text-align: left; 
            font-weight: 600; 
            border-bottom: 2px solid #e1e1e1;
            color: #1f2937;
            font-size: 13px;
        }
        .table-container td { 
            padding: 12px; 
            border-bottom: 1px solid #e1e1e1;
            font-size: 13px;
            color: #333;
        }
        .table-container tr:hover { background: #f8f9fa; }

        .empty-state { 
            text-align: center; 
            color: #999; 
            padding: 30px 20px; 
        }

        .btn { 
            display: inline-block;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            margin-right: 10px;
            transition: 0.3s;
        }
        .btn-primary { background: #667eea; color: white; }
        .btn-success { background: #10b981; color: white; }
        .btn-danger { background: #ef4444; color: white; }
        .btn:hover { opacity: 0.9; }

        .announcement-item { 
            background: #f9fafb; 
            padding: 15px; 
            border-radius: 6px; 
            margin-bottom: 12px;
            border-left: 4px solid #667eea;
        }
        .announcement-title { font-weight: 600; color: #1f2937; margin-bottom: 5px; }
        .announcement-date { font-size: 12px; color: #999; }

        @media (max-width: 768px) {
            .container { padding: 20px 15px; }
            .navbar h2 { font-size: 18px; }
            .button-grid { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>👤 Employee Dashboard</h2>
        <div class="navbar-user">
            <span>Welcome, <strong><?php echo htmlspecialchars($employee['first_name']); ?></strong></span>
            <a href="../logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <!-- Section 3.1: View Profile -->
        <div class="card">
            <h3>👤 3.1 My Profile</h3>
            <div class="profile-box">
                <div class="profile-item">
                    <label>Employee ID</label>
                    <value><?php echo htmlspecialchars($employee['employee_code']); ?></value>
                </div>
                <div class="profile-item">
                    <label>Full Name</label>
                    <value><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></value>
                </div>
                <div class="profile-item">
                    <label>Position</label>
                    <value><?php echo htmlspecialchars($employee['position'] ?? 'N/A'); ?></value>
                </div>
                <div class="profile-item">
                    <label>Email</label>
                    <value><?php echo htmlspecialchars($employee['email'] ?? 'N/A'); ?></value>
                </div>
                <div class="profile-item">
                    <label>Phone</label>
                    <value><?php echo htmlspecialchars($employee['phone'] ?? 'N/A'); ?></value>
                </div>
                <div class="profile-item">
                    <label>Salary</label>
                    <value>₱<?php echo number_format($employee['salary'] ?? 0, 2); ?></value>
                </div>
            </div>
            <div style="margin-top: 15px;">
                <a href="view_profile.php" class="btn btn-primary">View Full Profile</a>
            </div>
        </div>

        <!-- Section 3.2: Attendance - Clock In/Out -->
        <div class="card">
            <h3>⏰ 3.2 Clock In/Out</h3>
            <?php if ($clock_message) echo $clock_message; ?>
            
            <div class="clock-section">
                <div class="clock-status">
                    <div>
                        <div class="clock-time"><?php echo date('H:i'); ?></div>
                        <div style="font-size: 12px; color: #666;"><?php echo date('l, M d, Y'); ?></div>
                    </div>
                </div>

                <?php if ($today_attendance): ?>
                    <div style="margin-bottom: 15px;">
                        <p style="margin: 10px 0;"><strong>Clock In:</strong> <?php echo format_datetime($today_attendance['clock_in']); ?></p>
                        <?php if ($today_attendance['clock_out']): ?>
                            <p style="margin: 10px 0;"><strong>Clock Out:</strong> <?php echo format_datetime($today_attendance['clock_out']); ?></p>
                            <span class="badge badge-success">✅ Clocked Out</span>
                        <?php else: ?>
                            <p style="margin: 10px 0;"><strong>Status:</strong></p>
                            <span class="badge badge-warning">⏳ Currently Clocked In</span>
                            <form method="POST" style="margin-top: 15px;">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <button type="submit" name="action" value="clock_out" class="btn btn-danger">🔴 Clock Out</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <p style="color: #666; margin-bottom: 15px;">You haven't clocked in yet today</p>
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <button type="submit" name="action" value="clock_in" class="btn btn-success">🟢 Clock In</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Section 3.3: Attendance Summary -->
        <div class="card">
            <h3>📊 3.3 Attendance Summary</h3>
            <p>Your attendance records for the last 10 days</p>
            
            <?php if (!empty($recent_attendance)): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>📅 Date</th>
                            <th>🕐 Clock In</th>
                            <th>🕑 Clock Out</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_attendance as $record): ?>
                        <tr>
                            <td><?php echo format_date($record['attendance_date']); ?></td>
                            <td><?php echo $record['clock_in'] ? format_datetime($record['clock_in']) : '-'; ?></td>
                            <td><?php echo $record['clock_out'] ? format_datetime($record['clock_out']) : '-'; ?></td>
                            <td>
                                <?php if ($record['status'] === 'present'): ?>
                                    <span class="badge badge-success">✅ Present</span>
                                <?php elseif ($record['status'] === 'late'): ?>
                                    <span class="badge badge-warning">⏳ Late</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">❌ Absent</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <p>No attendance records yet</p>
            </div>
            <?php endif; ?>
            
            <div style="margin-top: 15px;">
                <a href="attendance_summary.php" class="btn btn-primary" style="background: #3b82f6;">View Detailed Summary</a>
            </div>
        </div>

        <!-- Section 3.4 & 3.5: Leave Management -->
        <div class="card">
            <h3>📋 3.4 & 3.5 Leave Management</h3>
            
            <!-- Leave Balance -->
            <p style="color: #666; margin-bottom: 15px;">Your leave balance for the current year</p>
            <div class="leave-balance">
                <?php foreach ($leave_types as $leave): ?>
                    <?php $balance = calculate_leave_balance($conn, $employee_id, $leave['leave_type_id']); ?>
                    <div class="balance-box">
                        <div class="balance-label"><?php echo htmlspecialchars($leave['leave_type_name']); ?></div>
                        <div class="balance-number"><?php echo $balance; ?></div>
                        <div class="balance-unit">days available</div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Quick Actions -->
            <div class="button-grid" style="margin-top: 20px;">
                <a href="apply_leave.php" class="btn-tile primary">📝 Apply for Leave</a>
                <a href="leave_status.php" class="btn-tile info">📌 Check Status</a>
            </div>

            <!-- Pending Leave Requests -->
            <?php if (!empty($pending_leaves)): ?>
            <div style="margin-top: 20px;">
                <h4 style="color: #1f2937; margin-bottom: 15px;">⏳ Pending Leave Requests</h4>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Leave Type</th>
                                <th>From - To</th>
                                <th>Days</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_leaves as $leave): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($leave['leave_type_name']); ?></td>
                                <td><?php echo format_date($leave['start_date']) . ' - ' . format_date($leave['end_date']); ?></td>
                                <td><?php echo $leave['number_of_days']; ?></td>
                                <td><span class="badge badge-pending">⏳ Pending</span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Section 3.6: Payslip -->
        <div class="card">
            <h3>💰 3.6 Payslip</h3>
            <p>View your salary slips and payroll information</p>
            <div class="button-grid">
                <a href="salary_slips.php" class="btn-tile success">📄 View Payslips</a>
            </div>
        </div>

        <!-- Section 3.7: Announcements -->
        <div class="card">
            <h3>📢 3.7 Announcements</h3>
            <p>Latest announcements from management</p>
            
            <?php if (!empty($announcements)): ?>
            <div>
                <?php foreach ($announcements as $announcement): ?>
                <div class="announcement-item">
                    <div class="announcement-title"><?php echo htmlspecialchars($announcement['title'] ?? 'Announcement'); ?></div>
                    <div><?php echo htmlspecialchars(substr($announcement['message'] ?? '', 0, 100)); ?>...</div>
                    <div class="announcement-date"><?php echo format_datetime($announcement['created_at'] ?? ''); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <div style="margin-top: 15px;">
                <a href="announcements.php" class="btn btn-primary" style="background: #3b82f6;">View All Announcements</a>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <p>No announcements at this time</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Quick Links -->
        <div class="card" style="background: linear-gradient(135deg, #667eea15 0%, #764ba215 100%);">
            <h3>🔗 Quick Links</h3>
            <div class="button-grid" style="margin-top: 0;">
                <a href="view_profile.php" class="btn-tile primary">👤 Full Profile</a>
                <a href="attendance_summary.php" class="btn-tile info">📊 Attendance</a>
                <a href="apply_leave.php" class="btn-tile primary">📋 Apply Leave</a>
                <a href="leave_status.php" class="btn-tile info">📌 Leave Status</a>
                <a href="salary_slips.php" class="btn-tile success">💰 Payslips</a>
                <a href="announcements.php" class="btn-tile info">📢 News</a>
            </div>
        </div>
    </div>
</body>
</html>
