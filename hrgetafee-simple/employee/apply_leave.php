<?php
// Place at: hrgetafee-simple/employee/apply_leave.php

require_once __DIR__ . '/../includes/security_bootstrap.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verifyCSRFToken($csrf)) {
        $error = 'Invalid form token';
    } else {
        $employee_id = intval($_SESSION['employee_id']);
        $type = sanitizeInput($_POST['leave_type'] ?? '');
        $start_date = sanitizeInput($_POST['start_date'] ?? '');
        $end_date = sanitizeInput($_POST['end_date'] ?? '');
        $days = intval($_POST['number_of_days'] ?? 0);
        $reason = sanitizeInput($_POST['reason'] ?? '');

        $stmt = $conn->prepare("INSERT INTO leave_requests (employee_id, leave_type, start_date, end_date, number_of_days, reason, status, created_at) VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())");
        if ($stmt) {
            $stmt->bind_param("isssis", $employee_id, $type, $start_date, $end_date, $days, $reason);
            if ($stmt->execute()) {
                logSecurityEvent($conn, $_SESSION['user_id'], 'apply_leave', "Apply leave for $employee_id");
                header('Location: records.php?msg=leave_applied');
                exit;
            } else {
                $error = 'Failed to submit leave request';
            }
            $stmt->close();
        } else {
            $error = 'Server error';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head><title>Apply Leave</title></head>
<body>
<h2>Apply for Leave</h2>
<?php if ($error): ?><div style="color:red;"><?php echo escapeOutput($error); ?></div><?php endif; ?>
<form method="post">
    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
    <label>Leave Type: <input name="leave_type" required></label><br>
    <label>Start Date: <input type="date" name="start_date" required></label><br>
    <label>End Date: <input type="date" name="end_date" required></label><br>
    <label>Number of Days: <input name="number_of_days" type="number" required></label><br>
    <label>Reason: <textarea name="reason"></textarea></label><br>
    <button type="submit">Submit</button>
</form>
</body>
</html>