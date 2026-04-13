<?php
include 'db.php';
session_start();

if (!isset($_SESSION['u_id']) || ($_SESSION['u_type'] !== 'Teacher' && $_SESSION['u_type'] !== 'Admin')) {
    header('Location: login.php');
    exit;
}

$u_id = $_SESSION['u_id'];
$u_type = $_SESSION['u_type'];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_action']) && $u_type === 'Admin') {
    $action = $_POST['bulk_action'];
    if (isset($_POST['selected_evaluations']) && is_array($_POST['selected_evaluations'])) {
        $status = ($action === 'approve') ? 'approved' : 'rejected';
        $stmt = $conn->prepare("UPDATE tbl_evaluations SET e_status = ? WHERE e_id = ?");
        foreach ($_POST['selected_evaluations'] as $e_id) {
            $stmt->bind_param("si", $status, $e_id);
            $stmt->execute();
        }
        $stmt->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status']) && $u_type === 'Admin') {
    $e_id = $_POST['e_id'];
    $new_status = $_POST['status'];
    
    $stmt = $conn->prepare("UPDATE tbl_evaluations SET e_status = ? WHERE e_id = ?");
    $stmt->bind_param("si", $new_status, $e_id);
    $stmt->execute();
    $stmt->close();
}

if ($u_type === 'Admin') {
    $query = "SELECT e.*, CONCAT(t.t_first_name, ' ', t.t_last_name) as teacher_name,
                     CONCAT(u.u_first_name, ' ', u.u_last_name) as student_name
              FROM tbl_evaluations e 
              JOIN tbl_teachers t ON e.t_id = t.t_id
              JOIN tbl_user u ON e.u_id = u.u_id
              ORDER BY e.e_status ASC, e.date_added DESC";
} else {
    $query = "SELECT e.*, CONCAT(t.t_first_name, ' ', t.t_last_name) as teacher_name 
              FROM tbl_evaluations e 
              JOIN tbl_teachers t ON e.t_id = t.t_id 
              WHERE e.t_id IN (SELECT t_id FROM tbl_teachers WHERE t_user_id = $u_id)
              ORDER BY e.date_added DESC";
}
$result = $conn->query($query);

// Count evaluations by status
$status_counts = [
    'pending' => 0,
    'submitted' => 0,
    'approved' => 0,
    'rejected' => 0
];

$result->data_seek(0);
while ($row = $result->fetch_assoc()) {
    $status = strtolower($row['e_status']);
    if (isset($status_counts[$status])) {
        $status_counts[$status]++;
    }
}
$result->data_seek(0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evaluations Management</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        body {
            display: block !important;
            padding-top: 30px !important;
            min-height: auto !important;
        }

        .container {
            margin: 0 auto !important;
            text-align: left !important;
            max-width: 1300px !important;
            padding: 40px 30px !important;
        }

        h1 {
            color: #C5B358 !important;
            font-size: 2.2rem;
            margin-bottom: 10px;
        }

        .page-subtitle {
            color: rgba(255, 255, 255, 0.7);
            font-size: 1rem;
            margin-bottom: 30px;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(197, 179, 88, 0.3);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            background: rgba(255, 255, 255, 0.12);
            border-color: #C5B358;
            transform: translateY(-5px);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin: 10px 0;
        }

        .stat-pending .stat-number {
            color: #f39c12;
        }

        .stat-submitted .stat-number {
            color: #3498db;
        }

        .stat-approved .stat-number {
            color: #27ae60;
        }

        .stat-rejected .stat-number {
            color: #e74c3c;
        }

        .stat-label {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Bulk Actions Bar */
        .bulk-actions-bar {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(197, 179, 88, 0.3);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }

        .select-all-label {
            color: white;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .select-all-label input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #C5B358;
        }

        .bulk-buttons {
            display: flex;
            gap: 10px;
            margin-left: auto;
            flex-wrap: wrap;
        }

        .btn-bulk {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-bulk-approve {
            background: #27ae60;
            color: white;
        }

        .btn-bulk-approve:hover {
            background: #2ecc71;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(39, 174, 96, 0.4);
        }

        .btn-bulk-reject {
            background: #c0392b;
            color: white;
        }

        .btn-bulk-reject:hover {
            background: #e74c3c;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(231, 76, 60, 0.4);
        }

        /* Table Container */
        .table-container {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(197, 179, 88, 0.3);
            border-radius: 12px;
            padding: 0;
            overflow: hidden;
            margin-bottom: 30px;
        }

        .table-header {
            background: linear-gradient(135deg, #002147 0%, #003366 100%);
            padding: 20px 30px;
            border-bottom: 2px solid #C5B358;
        }

        .table-header h2 {
            color: white;
            margin: 0;
            font-size: 1.3rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            color: white;
        }

        thead th {
            background: rgba(0, 33, 71, 0.5);
            color: #C5B358;
            padding: 15px 20px;
            text-align: left;
            font-weight: bold;
            border-bottom: 2px solid rgba(197, 179, 88, 0.3);
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }

        thead th input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #C5B358;
        }

        tbody td {
            padding: 15px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.9);
        }

        tbody tr {
            transition: all 0.3s ease;
        }

        tbody tr:hover {
            background: rgba(197, 179, 88, 0.1);
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        tbody input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #C5B358;
        }

        /* Status Badge */
        .status-badge {
            padding: 8px 14px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: bold;
            display: inline-block;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: 1px solid;
        }

        .status-pending {
            background: rgba(243, 156, 18, 0.15);
            color: #f39c12;
            border-color: #f39c12;
        }

        .status-submitted {
            background: rgba(52, 152, 219, 0.15);
            color: #3498db;
            border-color: #3498db;
        }

        .status-approved {
            background: rgba(39, 174, 96, 0.15);
            color: #27ae60;
            border-color: #27ae60;
        }

        .status-rejected {
            background: rgba(231, 76, 60, 0.15);
            color: #e74c3c;
            border-color: #e74c3c;
        }

        /* Action Buttons */
        .action-btns {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-small {
            padding: 10px 16px;
            font-size: 0.8rem;
            border-radius: 20px;  /* Changed from 8px to 20px for circular */
            border: none;
            cursor: pointer;
            font-weight: bold;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            transition: all 0.3s ease;
            min-width: 100px;
            white-space: nowrap;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
        }

        .btn-small:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }

        .btn-small:active {
            transform: translateY(0);
        }

        .btn-approve {
            background: #27ae60;
            color: white;
        }

        .btn-approve:hover {
            background: #2ecc71;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(39, 174, 96, 0.4);
        }

        .btn-reject {
            background: #e74c3c;  /* Red color */
            color: white;
        }

        .btn-reject:hover {
            background: #c0392b;  /* Darker red on hover */
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(231, 76, 60, 0.4);
        }

        /* No Data Message */
        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: rgba(255, 255, 255, 0.6);
        }

        .no-data-icon {
            font-size: 3rem;
            margin-bottom: 15px;
        }

        /* Print Button */
        .print-btn {
            background: #002147;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            font-size: 0.95rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            margin-bottom: 30px;
        }

        .print-btn:hover {
            background: #003366;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 33, 71, 0.4);
        }

        /* Footer Actions */
        .footer-actions {
            display: flex;
            gap: 12px;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 12px 25px;
            background: #C5B358;
            color: #002147;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            background: #dfc851;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(197, 179, 88, 0.4);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .bulk-actions-bar {
                flex-direction: column;
                align-items: flex-start;
            }

            .bulk-buttons {
                margin-left: 0;
                width: 100%;
            }

            .btn-bulk {
                flex: 1;
                justify-content: center;
            }

            .action-btns {
                flex-direction: column;
            }

            .btn-small {
                width: 100%;
            }

            table {
                font-size: 0.9rem;
            }

            thead th, tbody td {
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><?php echo ($u_type === 'Admin') ? '📊 All Evaluations' : '📋 My Evaluations'; ?></h1>
        <p class="page-subtitle">
            <?php echo ($u_type === 'Admin') ? 'Manage and review all submitted evaluations' : 'View evaluations received for your courses'; ?>
        </p>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card stat-pending">
                <div class="stat-label">⏳ Pending</div>
                <div class="stat-number"><?php echo $status_counts['pending']; ?></div>
            </div>
            <div class="stat-card stat-submitted">
                <div class="stat-label">📤 Submitted</div>
                <div class="stat-number"><?php echo $status_counts['submitted']; ?></div>
            </div>
            <div class="stat-card stat-approved">
                <div class="stat-label">✓ Approved</div>
                <div class="stat-number"><?php echo $status_counts['approved']; ?></div>
            </div>
            <div class="stat-card stat-rejected">
                <div class="stat-label">✕ Rejected</div>
                <div class="stat-number"><?php echo $status_counts['rejected']; ?></div>
            </div>
        </div>

        <!-- Print Button -->
        <a href="printable_evaluations.php" class="print-btn">📄 View/Print All Evaluations</a>

        <!-- Bulk Actions Bar (Admin Only) -->
        <?php if ($u_type === 'Admin'): ?>
        <div class="bulk-actions-bar">
            <label class="select-all-label">
                <input type="checkbox" id="select-all">
                Select All
            </label>
            <div class="bulk-buttons">
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="bulk_action" value="approve">
                    <button type="submit" class="btn-bulk btn-bulk-approve" onclick="return confirm('Approve selected evaluations?');">
                        ✓ Bulk Approve
                    </button>
                </form>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="bulk_action" value="reject">
                    <button type="submit" class="btn-bulk btn-bulk-reject" onclick="return confirm('Reject selected evaluations?');">
                        ✕ Bulk Reject
                    </button>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- Table Container -->
        <div class="table-container">
            <div class="table-header">
                <h2>Evaluation Records</h2>
            </div>

            <?php if ($result && $result->num_rows > 0): ?>
                <form method="POST" id="evaluations-form">
                    <table>
                        <thead>
                            <tr>
                                <?php if ($u_type === 'Admin'): ?>
                                <th><input type="checkbox" id="header-checkbox"></th>
                                <th>Student</th>
                                <?php endif; ?>
                                <th>Teacher Evaluated</th>
                                <th>Date Submitted</th>
                                <th>Status</th>
                                <?php if ($u_type === 'Admin'): ?>
                                <th style="text-align: center;">Actions</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = $result->fetch_assoc()): ?>
                            <tr class="eval-row">
                                <?php if ($u_type === 'Admin'): ?>
                                <td><input type="checkbox" name="selected_evaluations[]" value="<?php echo $row['e_id']; ?>" class="row-checkbox"></td>
                                <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                                <?php endif; ?>
                                <td><strong><?php echo htmlspecialchars($row['teacher_name']); ?></strong></td>
                                <td><?php echo date('M d, Y', strtotime($row['date_added'])); ?></td>
                                <td><span class="status-badge status-<?php echo strtolower($row['e_status']); ?>"><?php echo ucfirst($row['e_status']); ?></span></td>
                                <?php if ($u_type === 'Admin'): ?>
                                <td>
                                    <div class="action-btns">
                                        <?php if ($row['e_status'] !== 'approved'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="e_id" value="<?php echo $row['e_id']; ?>">
                                            <input type="hidden" name="status" value="approved">
                                            <button type="submit" name="update_status" class="btn-small btn-approve">✓ Approve</button>
                                        </form>
                                        <?php endif; ?>
                                        <?php if ($row['e_status'] !== 'rejected'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="e_id" value="<?php echo $row['e_id']; ?>">
                                            <input type="hidden" name="status" value="rejected">
                                            <button type="submit" name="update_status" class="btn-small btn-reject">✕ Reject</button>
                                        </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <?php endif; ?>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </form>
            <?php else: ?>
                <div class="no-data">
                    <div class="no-data-icon">📭</div>
                    <div>No evaluations found.</div>
                </div>
            <?php endif; ?>
        </div>

        <div class="footer-actions">   
            <a href="<?php echo ($u_type === 'Admin') ? 'admin_dash.php' : 'teacher_dash.php'; ?>" class="back-btn">← Back to Dashboard</a>
        </div>
    </div>

    <script>
        <?php if ($u_type === 'Admin'): ?>
        // Select all functionality
        const selectAllCheckbox = document.getElementById('select-all');
        const rowCheckboxes = document.querySelectorAll('.row-checkbox');

        selectAllCheckbox.addEventListener('change', function() {
            rowCheckboxes.forEach(cb => cb.checked = this.checked);
        });

        // Update select all when individual checkboxes change
        rowCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const allChecked = Array.from(rowCheckboxes).every(cb => cb.checked);
                const someChecked = Array.from(rowCheckboxes).some(cb => cb.checked);
                selectAllCheckbox.checked = allChecked;
                selectAllCheckbox.indeterminate = someChecked && !allChecked;
            });
        });

        // Validate bulk action
        const bulkForm = document.getElementById('evaluations-form');
        if (bulkForm) {
            bulkForm.addEventListener('submit', function(e) {
                const checked = document.querySelectorAll('.row-checkbox:checked');
                if (checked.length === 0) {
                    e.preventDefault();
                    alert('Please select at least one evaluation.');
                }
            });
        }
        <?php endif; ?>
    </script>
</body>
</html>