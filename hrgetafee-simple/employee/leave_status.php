<?php
session_start();
require_once '../config/database.php';
require_once '../includes/security.php';
require_once '../includes/functions.php';

require_login();
check_role(3);

$employee_id = $_SESSION['employee_id'];
$employee = get_employee_info($conn, $employee_id);

// Get filters
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';

// Build query
$where_clauses = ["lr.employee_id = {$employee_id}"];
if ($filter_status) {
    $where_clauses[] = "lr.status = '{$filter_status}'";
}
$where_sql = implode(' AND ', $where_clauses);

// Get leave requests
$leave_requests = $conn->query(
    "SELECT lr.*, lt.leave_type_name
     FROM leave_requests lr
     JOIN leave_types lt ON lr.leave_type_id = lt.leave_type_id
     WHERE {$where_sql}
     ORDER BY lr.created_at DESC"
)->fetch_all(MYSQLI_ASSOC);

// Get statistics
$stats = $conn->query(
    "SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_count,
        SUM(CASE WHEN status = 'denied' THEN 1 ELSE 0 END) as denied_count,
        SUM(CASE WHEN status = 'approved' THEN number_of_days ELSE 0 END) as approved_days
     FROM leave_requests
     WHERE employee_id = {$employee_id}"
)->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Leave Status - HRGetafe</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h2 { margin: 0; }
        .navbar-user { display: flex; gap: 15px; }
        .navbar-user a { color: white; text-decoration: none; }
        
        .container { max-width: 1000px; margin: 0 auto; padding: 30px 20px; }
        
        .card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .card h3 { margin-top: 0; color: #1f2937; border-bottom: 2px solid #667eea; padding-bottom: 10px; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-bottom: 25px; }
        .stat-box { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px; text-align: center; }
        .stat-box h4 { margin: 0; font-size: 13px; opacity: 0.9; }
        .stat-number { font-size: 32px; font-weight: bold; margin: 10px 0 0 0; }
        .stat-box.warning { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); }
        .stat-box.success { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
        .stat-box.danger { background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); }
        
        .filter-section { background: #f9f9f9; padding: 20px; border-radius: 8px; margin-bottom: 25px; }
        .filter-group { display: flex; flex-direction: column; }
        .filter-group label { font-weight: 600; margin-bottom: 8px; }
        .filter-group select { padding: 10px; border: 1px solid #ddd; border-radius: 4px; max-width: 250px; }
        
        .btn { display: inline-block; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-weight: 600; text-decoration: none; }
        .btn-primary { background: #667eea; color: white; }
        .btn-secondary { background: #f0f0f0; color: #333; }
        .btn-primary:hover { background: #764ba2; }
        
        .table-container { background: white; border-radius: 8px; overflow-x: auto; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .table-container table { width: 100%; border-collapse: collapse; }
        .table-container th { background: #f8f9fa; padding: 12px; text-align: left; font-weight: 600; border-bottom: 2px solid #e1e1e1; font-size: 13px; }
        .table-container td { padding: 12px; border-bottom: 1px solid #e1e1e1; font-size: 13px; }
        .table-container tr:hover { background: #f8f9fa; }
        
        .badge { display: inline-block; padding: 5px 10px; border-radius: 4px; font-size: 11px; font-weight: 600; }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .badge-approved { background: #d1fae5; color: #065f46; }
        .badge-denied { background: #fee2e2; color: #991b1b; }
        
        .leave-card { background: #f9f9f9; padding: 15px; border-radius: 6px; margin-bottom: 15px; border-left: 4px solid #667eea; }
        .leave-card h4 { margin: 0 0 10px 0; }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>📋 My Leave Status</h2>
        <div class="navbar-user">
            <span>Welcome, <strong><?php echo htmlspecialchars($employee['first_name']); ?></strong></span>
            <a href="../logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <a href="dashboard.php" class="btn btn-secondary" style="margin-bottom: 20px;">← Back to Dashboard</a>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-box warning">
                <h4>⏳ Pending</h4>
                <div class="stat-number"><?php echo (int)($stats['pending_count'] ?? 0); ?></div>
            </div>
            <div class="stat-box success">
                <h4>✅ Approved</h4>
                <div class="stat-number"><?php echo (int)($stats['approved_count'] ?? 0); ?></div>
            </div>
            <div class="stat-box danger">
                <h4>❌ Denied</h4>
                <div class="stat-number"><?php echo (int)($stats['denied_count'] ?? 0); ?></div>
            </div>
            <div class="stat-box">
                <h4>📅 Approved Days</h4>
                <div class="stat-number"><?php echo (int)($stats['approved_days'] ?? 0); ?></div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filter-section">
            <h4 style="margin-top: 0;">🔍 Filter Leave Requests</h4>
            <form method="GET" style="display: flex; gap: 10px; align-items: flex-end;">
                <div class="filter-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="">-- All Status --</option>
                        <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="approved" <?php echo $filter_status === 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="denied" <?php echo $filter_status === 'denied' ? 'selected' : ''; ?>>Denied</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">🔍 Filter</button>
                <a href="leave_status.php" class="btn btn-secondary">↻ Reset</a>
            </form>
        </div>

        <!-- Leave Requests -->
        <div class="card">
            <h3>📋 My Leave Requests (<?php echo count($leave_requests); ?>)</h3>

            <?php if (!empty($leave_requests)): ?>
                <?php foreach ($leave_requests as $leave): ?>
                <div class="leave-card">
                    <div style="display: flex; justify-content: space-between; align-items: start;">
                        <div>
                            <h4 style="margin: 0 0 5px 0; color: #1f2937;">
                                <?php echo htmlspecialchars($leave['leave_type_name']); ?>
                            </h4>
                            <p style="margin: 0 0 10px 0; color: #666; font-size: 13px;">
                                <strong>Period:</strong> <?php echo format_date($leave['start_date']); ?> - <?php echo format_date($leave['end_date']); ?>
                            </p>
                            <p style="margin: 0 0 5px 0; color: #666; font-size: 13px;">
                                <strong>Days:</strong> <?php echo (int)$leave['number_of_days']; ?> day(s)
                            </p>
                            <p style="margin: 0; color: #666; font-size: 13px;">
                                <strong>Reason:</strong> <?php echo htmlspecialchars($leave['reason']); ?>
                            </p>
                        </div>
                        <div style="text-align: right;">
                            <?php 
                                $badge_class = 'badge-pending';
                                $badge_text = '⏳ Pending';
                                
                                if ($leave['status'] === 'approved') {
                                    $badge_class = 'badge-approved';
                                    $badge_text = '✅ Approved';
                                } elseif ($leave['status'] === 'denied') {
                                    $badge_class = 'badge-denied';
                                    $badge_text = '❌ Denied';
                                }
                            ?>
                            <span class="badge <?php echo $badge_class; ?>"><?php echo $badge_text; ?></span>
                            
                            <?php if ($leave['approved_date']): ?>
                            <p style="margin: 10px 0 0 0; font-size: 12px; color: #999;">
                                <?php echo format_date($leave['approved_date']); ?>
                            </p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
            <p style="text-align: center; color: #999; padding: 30px;">No leave requests found</p>
            <?php endif; ?>
        </div>

        <!-- Quick Action -->
        <div class="card">
            <h3>📝 Apply for New Leave</h3>
            <p style="color: #666; margin-bottom: 15px;">
                Ready to apply for leave? Click the button below to submit a new leave request.
            </p>
            <a href="apply_leave.php" class="btn btn-primary" style="font-size: 16px; padding: 12px 30px;">✏️ Apply for Leave</a>
        </div>

        <!-- Information -->
        <div class="card">
            <h4 style="margin-top: 0;">ℹ️ Leave Information</h4>
            <ul style="color: #666; font-size: 13px; line-height: 1.8;">
                <li><strong>Pending:</strong> Your leave request is awaiting approval from HR</li>
                <li><strong>Approved:</strong> Your leave request has been approved</li>
                <li><strong>Denied:</strong> Your leave request was not approved</li>
                <li>Approved leave days will be recorded in your attendance and payroll</li>
                <li>For any questions about your leave status, contact the HR Department</li>
            </ul>
        </div>
    </div>
</body>
</html>
