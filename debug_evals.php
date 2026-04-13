<?php
include 'db.php';
session_start();

if (!isset($_SESSION['u_id'])) {
    die("Not logged in");
}

$u_id = $_SESSION['u_id'];
$u_type = $_SESSION['u_type'];
echo "Session User ID: $u_id<br>";
echo "Session User Type: $u_type<br>";

// Get user info
$user_query = $conn->query("SELECT u_first_name, u_last_name, u_email FROM tbl_user WHERE u_id = '$u_id'");
if ($user_query && $user_query->num_rows > 0) {
    $user = $user_query->fetch_assoc();
    echo "User Name: {$user['u_first_name']} {$user['u_last_name']}<br>";
    echo "User Email: {$user['u_email']}<br>";
} else {
    echo "User not found in database!<br>";
}

// Check all evaluations for this user
$result = $conn->query("SELECT e_id, u_id, t_id, e_status, date_added FROM tbl_evaluations WHERE u_id = '$u_id'");
echo "<br>All evaluations for this user:<br>";
$count = 0;
while ($row = $result->fetch_assoc()) {
    echo "ID: {$row['e_id']}, UserID: {$row['u_id']}, TeacherID: {$row['t_id']}, Status: {$row['e_status']}, Date: {$row['date_added']}<br>";
    $count++;
}
echo "Total evaluations found: $count<br>";

// Check count by status
$submitted = $conn->query("SELECT COUNT(*) as count FROM tbl_evaluations WHERE u_id = '$u_id' AND e_status = 'submitted'")->fetch_assoc()['count'];
$pending = $conn->query("SELECT COUNT(*) as count FROM tbl_evaluations WHERE u_id = '$u_id' AND e_status = 'Pending'")->fetch_assoc()['count'];
$total = $conn->query("SELECT COUNT(*) as count FROM tbl_evaluations WHERE u_id = '$u_id'")->fetch_assoc()['count'];

echo "<br>Counts:<br>";
echo "Total: $total<br>";
echo "Submitted: $submitted<br>";
echo "Pending: $pending<br>";

// Check if there are evaluations with different statuses (case sensitive)
$all_statuses = $conn->query("SELECT e_status, COUNT(*) as count FROM tbl_evaluations WHERE u_id = '$u_id' GROUP BY e_status");
echo "<br>Status breakdown (case sensitive):<br>";
while ($status_row = $all_statuses->fetch_assoc()) {
    echo "'{$status_row['e_status']}': {$status_row['count']}<br>";
}

// Check for 'Submitted' vs 'submitted'
$submitted_capital = $conn->query("SELECT COUNT(*) as count FROM tbl_evaluations WHERE u_id = '$u_id' AND e_status = 'Submitted'")->fetch_assoc()['count'];
$submitted_lower = $conn->query("SELECT COUNT(*) as count FROM tbl_evaluations WHERE u_id = '$u_id' AND e_status = 'submitted'")->fetch_assoc()['count'];

echo "<br>Case check:<br>";
echo "'Submitted' (capital S): $submitted_capital<br>";
echo "'submitted' (lowercase): $submitted_lower<br>";
?>