<?php
include 'db.php';
session_start();

// Security check: Ensure the user is logged in
if (!isset($_SESSION['u_id'])) {
    header('Location: login.php');
    exit;
}

$u_id = $_SESSION['u_id'];
$u_type = $_SESSION['u_type'];

// Fetch evaluations from the database
// This query joins evaluations with teachers to get the full names
$query = "SELECT e.*, CONCAT(t.t_first_name, ' ', t.t_last_name) as teacher_name 
          FROM tbl_evaluations e 
          JOIN tbl_teachers t ON e.t_id = t.t_id 
          WHERE e.u_id = ? 
          ORDER BY e.date_added DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $u_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Evaluation Report - Campaner State University</title>
    <style>
        body { background-color: white; color: #002147; font-family: 'Times New Roman', serif; margin: 0; padding: 0; }
        .print-container { width: 8.5in; margin: auto; padding: 0.5in; }
        
        /* Header Styling */
        .header-section { display: flex; align-items: center; justify-content: center; border-bottom: 3px solid #C5B358; padding-bottom: 20px; margin-bottom: 30px; }
        .university-logo { width: 80px; height: 80px; margin-right: 20px; }
        .header-text { text-align: center; }
        .header-text h1 { margin: 0; font-size: 22pt; text-transform: uppercase; }

        /* Table Styling */
        .eval-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .eval-table th { background-color: #002147 !important; color: white !important; padding: 12px; border: 1px solid #002147; }
        .eval-table td { padding: 10px; border: 1px solid #ccc; text-align: center; }
        
        @media print {
            .no-print { display: none; }
            body { -webkit-print-color-adjust: exact; }
        }
        .btn-print { background-color: #C5B358; color: #002147; padding: 10px 20px; cursor: pointer; border: none; font-weight: bold; margin: 20px; }
    </style>
</head>
<body>

    <div class="no-print" style="text-align: center;">
        <button class="btn-print" onclick="window.print()">Print Official Report</button>
        <a href="student_dash.php" style="text-decoration: none; color: #002147; margin-left: 10px;">Back to Dashboard</a>
    </div>

    <div class="print-container">
        <div class="header-section">
            <img src="images/the logo2.png" alt="University Logo" class="university-logo">
            <div class="header-text">
                <h1>Campaner State University</h1>
                <p>Cebu, Philippines | Established 1955</p>
                <p><i>Official Academic Evaluation Report</i></p>
            </div>
        </div>

        <table class="eval-table">
            <thead>
                <tr>
                    <th>Evaluation ID</th>
                    <th>Teacher Name</th>
                    <th>Date Submitted</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['e_id']; ?></td>
                            <td><?php echo htmlspecialchars($row['teacher_name']); ?></td>
                            <td><?php echo date('F d, Y', strtotime($row['date_added'])); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="3">No evaluation records found in the database.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div style="margin-top: 50px; text-align: right; font-size: 10pt;">
            <p>Report Generated On: <?php echo date("F d, Y"); ?></p>
            <br><br>
            <p>_______________________________</p>
            <p>Registrar / Office of Academic Affairs</p>
        </div>
    </div>
</body>
</html>