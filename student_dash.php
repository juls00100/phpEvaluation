<?php
include 'db.php';
session_start();

// Security: Ensure user is logged in and is a Student
if (!isset($_SESSION['u_id']) || $_SESSION['u_type'] !== 'Student') {
    header('Location: login.php');
    exit;
}

$u_id = $_SESSION['u_id'];

// determine whether we have department/year info on users
$hasDept = false;
$hasYear = false;
$colChk = $conn->query("SHOW COLUMNS FROM tbl_user LIKE 'u_department'");
if ($colChk && $colChk->num_rows > 0) {
    $hasDept = true;
}
$colChk2 = $conn->query("SHOW COLUMNS FROM tbl_user LIKE 'u_year'");
if ($colChk2 && $colChk2->num_rows > 0) {
    $hasYear = true;
}

// fetch student profile details once
$userDept = '';
$userInfoQuery = "SELECT u_first_name, u_last_name" .
    ($hasDept ? ", u_department" : "") .
    ($hasYear ? ", u_year" : "") .
    " FROM tbl_user WHERE u_id = '$u_id'";
$userInfoRes = $conn->query($userInfoQuery);
$userName = '';
$userYear = '';
if ($userInfoRes && $userInfoRes->num_rows > 0) {
    $userInfo = $userInfoRes->fetch_assoc();
    $userName = trim($userInfo['u_first_name'] . ' ' . $userInfo['u_last_name']);
    if ($hasDept) {
        $userDept = $userInfo['u_department'];
    }
    if ($hasYear) {
        $userYear = $userInfo['u_year'];
    }
}

// Get current user data for profile display
$current_user_query = $conn->query("SELECT u_first_name, u_last_name, u_image FROM tbl_user WHERE u_id = '$u_id'");
$current_user = $current_user_query ? $current_user_query->fetch_assoc() : [];
if (!$current_user) {
    $current_user = [
        'u_first_name' => 'Student',
        'u_last_name' => '',
        'u_image' => null,
    ];
}

// count teachers in system (for progress display)
$teacher_query = $conn->query("SELECT COUNT(*) as count FROM tbl_teachers");
$total_teachers = $teacher_query ? $teacher_query->fetch_assoc()['count'] : 0;

// total evaluations done by this student
$evals_done_query = $conn->query("SELECT COUNT(*) as count FROM tbl_evaluations WHERE u_id = '$u_id' AND e_status = 'submitted'");
$evals_done = $evals_done_query ? $evals_done_query->fetch_assoc()['count'] : 0;

// fetch pending assignments for this student
$pending_evals = $conn->query(
    "SELECT e.e_id, e.c_id, c.c_name AS course_name, t.* FROM tbl_evaluations e " .
    "JOIN tbl_teachers t ON e.t_id = t.t_id " .
    "LEFT JOIN tbl_courses c ON e.c_id = c.c_id " .
    "WHERE e.u_id = '$u_id' AND e.e_status = 'Pending'"
);

$has_pending = ($pending_evals && $pending_evals->num_rows > 0);

// determine if the student has ever been assigned anything
$has_any_assignment = false;
$res_any = $conn->query("SELECT 1 FROM tbl_evaluations WHERE u_id = '$u_id' LIMIT 1");
if ($res_any && $res_any->num_rows > 0) {
    $has_any_assignment = true;
}

// flags for later display logic
$display_pending = $has_pending;
$no_assignments_yet = !$has_any_assignment;
$all_done = $has_any_assignment && !$has_pending;

if ($no_assignments_yet) {
    $total_teachers = 0;
}

// if we have explicit pending assignments, update totals accordingly
if ($has_pending) {
    $assigned_count = $pending_evals->num_rows;
    $total_teachers = $assigned_count + $evals_done;
    $remaining = $assigned_count;
} else {
    $remaining = 0;
    if ($all_done) {
        $total_teachers = $evals_done;
    }
}

$progress_percent = 0;
if ($total_teachers > 0) {
    $progress_percent = round(($evals_done / $total_teachers) * 100);
}

if ($no_assignments_yet) {
    $student_message = 'No evaluations have been assigned yet. Please wait for your administrator.';
} elseif ($display_pending) {
    $student_message = "You have {$assigned_count} pending evaluation(s). Complete them to update your progress.";
} else {
    $student_message = 'Great work! You have completed all assigned evaluations.';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Dashboard</title>
    <link rel="stylesheet" href="styles.css">
    
    <style>
        body {
            display: block !important;
            align-items: unset !important;
            justify-content: unset !important;
            padding-top: 30px !important;
            min-height: auto !important;
        }
        .container {
            margin: 0 auto !important;
            text-align: left !important;
            max-width: 1200px !important;
            min-height: auto !important;
            padding: 40px 30px !important;
        }
        .dashboard-container {
            width: 100% !important;
        }
        .dashboard-container h1 {
            font-size: 2.5rem;
            margin-bottom: 20px;
            color: #C5B358 !important;
            text-align: left !important;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: rgba(255, 255, 255, 0.1);
            padding: 20px;
            border-radius: 10px;
            border-left: 5px solid #C5B358;
            text-align: left;
        }
        .stat-card h3 { color: #C5B358; margin: 0; }
        .stat-card p { font-size: 0.9em; margin: 5px 0; color: white; }
        
        .user-table { width: 100%; border-collapse: collapse; background: #002147; }
        .user-table th, .user-table td { padding: 12px; border: 1px solid #444; text-align: left; }
        .user-table th { background: #C5B358; color: #002147; }
        
        .dashboard-container {
            max-width: 1100px !important;
            width: 90%;
            margin: 0 auto;
        }
        .profile-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
            align-items: start;
            grid-auto-rows: minmax(220px, auto);
        }
        .profile-card {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(197, 179, 88, 0.3);
            border-radius: 12px;
            padding: 20px;
            color: white;
            text-align: left;
            min-height: 0;
            display: flex;
            flex-direction: column;
        }
        .profile-card h3 {
            margin-top: 0;
            margin-bottom: 10px;
            color: #C5B358;
            text-align: left;
        }
        .profile-card p {
            margin: 4px 0;
            font-size: 0.95rem;
            color: #f5f5f5;
            text-align: left;
        }
        .profile-card-content {
            flex: 1;
        }
        .progress-bar {
            width: 100%;
            background: rgba(255,255,255,0.1);
            border-radius: 999px;
            height: 18px;
            overflow: hidden;
            margin: 12px 0;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #C5B358, #f1c40f);
            transition: width 0.4s ease;
        }
        .notice-box {
            background: rgba(197, 179, 88, 0.15);
            border: 1px solid #C5B358;
            border-radius: 10px;
            color: #fff;
            padding: 16px 20px;
            margin-bottom: 25px;
        }
        .search-row {
            margin: 20px 0 10px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
            justify-content: flex-start;
        }
        .search-input {
            flex: 1;
            min-width: 260px;
            padding: 10px 12px;
            border-radius: 8px;
            border: 1px solid #ccc;
            background: white;
            color: black;
            font-size: 0.95rem;
            max-width: 100%;
        }
        .nowrap {
            white-space: nowrap;
        }
        .user-table th, .user-table td {
            vertical-align: middle;
        }
        .user-table td:last-child {
            text-align: center;
            white-space: nowrap;
            width: 140px;
        }

        /* Unified Button Styles */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            font-size: 0.95rem;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-a {
            background: #C5B358;
            color: #002147;
            padding: 10px 18px !important;
            min-width: 140px;
        }

        .btn-a:hover {
            background: #dfc851;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(197, 179, 88, 0.4);
        }

        .btn-primary {
            background: #002147;
            color: white;
            flex: 1;
            min-width: 150px;
        }

        .btn-primary:hover {
            background: #003366;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 33, 71, 0.4);
        }

        .btn-success {
            background: #349304;
            color: white;
            flex: 1;
            min-width: 150px;
        }

        .btn-success:hover {
            background: #2a7603;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(52, 147, 4, 0.4);
        }

        .btn-danger {
            background: #dc3545;
            color: white;
            flex: 1;
            min-width: 150px;
        }

        .btn-danger:hover {
            background: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(220, 53, 69, 0.4);
        }

        .button-group {
            display: flex;
            gap: 12px;
            margin-top: 30px;
            flex-wrap: wrap;
            justify-content: flex-end;
        }

        /* Centered action button */
        .action-button-center {
            display: flex;
            justify-content: center;
            margin-top: auto;
        }

        /* Profile display in top right corner */
        .profile-display {
            position: fixed;
            top: 20px;
            right: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            background: rgba(255, 255, 255, 0.1);
            padding: 10px 15px;
            border-radius: 25px;
            border: 2px solid #C5B358;
            z-index: 1000;
            backdrop-filter: blur(10px);
        }
        .profile-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            border: 2px solid #C5B358;
            overflow: hidden;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #0b1739;
        }
        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .default-avatar {
            width: 100%;
            height: 100%;
            background: #C5B358;
            color: #002147;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1rem;
        }
        .profile-info {
            text-align: right;
            color: white;
        }
        .profile-name {
            font-weight: bold;
            font-size: 0.95rem;
            color: #C5B358;
            margin: 0;
            line-height: 1.2;
        }
        .profile-role {
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.8);
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Completed Evaluations Card */
        .completed-card {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(197, 179, 88, 0.3);
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 12px;
            color: white;
            transition: all 0.3s ease;
        }

        .completed-card:hover {
            background: rgba(255, 255, 255, 0.12);
            border-color: #C5B358;
            transform: translateX(5px);
        }

        .completed-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }

        .teacher-name {
            font-weight: bold;
            color: #C5B358;
            font-size: 1.05rem;
        }

        .eval-date {
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.7);
            background: rgba(197, 179, 88, 0.2);
            padding: 4px 10px;
            border-radius: 20px;
        }

        .completed-card-details {
            display: flex;
            gap: 20px;
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.9);
        }

        .detail-item {
            display: flex;
            flex-direction: column;
        }

        .detail-label {
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.6);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
        }

        .detail-value {
            font-weight: 500;
        }
    </style>
</head>
<body>
    <!-- Profile Display in Top Right -->
    <a href="edit_profile.php" class="profile-display" title="Click to edit profile">
        <div class="profile-info">
            <div class="profile-name"><?php echo htmlspecialchars($current_user['u_first_name'] . ' ' . $current_user['u_last_name']); ?></div>
            <div class="profile-role"><?php echo htmlspecialchars($_SESSION['u_type']); ?></div>
        </div>
        <div class="profile-avatar">
            <?php
                $profile_image_path = !empty($current_user['u_image']) && file_exists('uploads/' . $current_user['u_image'])
                    ? 'uploads/' . htmlspecialchars($current_user['u_image'])
                    : '';
            ?>
            <?php if ($profile_image_path): ?>
                <img src="<?php echo $profile_image_path; ?>" alt="Profile Picture">
            <?php else: ?>
                <div class="default-avatar"><?php echo htmlspecialchars(substr($current_user['u_first_name'], 0, 1)); ?></div>
            <?php endif; ?>
        </div>
    </a>

    <div class="container dashboard-container">
        <h1>Student Dashboard</h1>
        
        <div class="notice-box">
            <?php echo htmlspecialchars($student_message); ?>
        </div>

        <div class="profile-grid">
            <div class="profile-card">
                <div class="profile-card-content">
                    <h3>Student Profile</h3>
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($userName); ?></p>
                    <?php if ($hasDept): ?><p><strong>Department:</strong> <?php echo htmlspecialchars($userDept ?: 'Not specified'); ?></p><?php endif; ?>
                    <?php if ($hasYear): ?><p><strong>Year/Sem:</strong> <?php echo htmlspecialchars($userYear ?: 'Not specified'); ?></p><?php endif; ?>
                </div>
            </div>
            <div class="profile-card">
                <div class="profile-card-content">
                    <h3>Progress Overview</h3>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo $progress_percent; ?>%;"></div>
                    </div>
                    <p><strong><?php echo $progress_percent; ?>%</strong> completed</p>
                    <p><?php echo $evals_done; ?> of <?php echo $total_teachers; ?> evaluations done.</p>
                </div>
            </div>
            <div class="profile-card">
                <div class="profile-card-content">
                    <h3>Quick Actions</h3>
                    <p class="nowrap">Click Edit Profile to update your information.</p>
                </div>
                <div class="action-button-center">
                    <a href="edit_profile.php" class="btn btn-a">✏️ Edit Profile</a>
                </div>
            </div>
        </div>

        <h2 style="text-align:left;">Evaluation Progress</h2>
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Teachers</h3>
                <p><?php echo $total_teachers; ?> Registered</p>
            </div>
            <div class="stat-card">
                <h3>Completed</h3>
                <p><?php echo $evals_done; ?> Evaluations</p>
            </div>
            <div class="stat-card">
                <h3>Remaining</h3>
                <p><?php echo isset($remaining) ? $remaining : ($total_teachers - $evals_done); ?> To-Do</p>
            </div>
        </div>

        <h2 style="text-align:left;">Available Teachers</h2>
        <div class="search-row">
            <input id="teacherSearch" type="text" class="search-input" placeholder="Search pending teachers, departments, or courses...">
        </div>
        <table class="user-table" id="pendingTable">
            <thead>
                <tr>
                    <th>Teacher Name</th>
                    <th>Department</th>
                    <th>Course</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($display_pending): ?>
                    <?php while($row = $pending_evals->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $row['t_first_name'] . " " . $row['t_last_name']; ?></td>
                        <td><?php echo $row['t_department']; ?></td>
                        <td><?php echo !empty($row['course_name']) ? htmlspecialchars($row['course_name']) : '-'; ?></td>
                        <td>
                            <?php if (isset($row['e_id'])): ?>
                                <a href="evaluate.php?e_id=<?php echo $row['e_id']; ?>" class="btn btn-a" style="padding: 8px 16px; font-size: 0.85rem;">Evaluate</a>
                            <?php else: ?>
                                <a href="evaluate.php?t_id=<?php echo $row['t_id']; ?>" class="btn btn-a" style="padding: 8px 16px; font-size: 0.85rem;">Evaluate</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <?php if ($no_assignments_yet): ?>
                        <tr>
                            <td colspan="4" style="text-align:center;">
                                You have not been assigned any teachers yet. Please wait for an administrator.
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align:center;">
                                Excellent! You have evaluated all available teachers.
                            </td>
                        </tr>
                    <?php endif; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <h2 style="text-align:left; margin-top: 40px;">Completed Evaluations</h2>
        <div style="display: grid; gap: 12px;">
            <?php
            $completed_evals = $conn->query("
                SELECT t.t_first_name, t.t_last_name, t.t_department, e.date_added
                FROM tbl_evaluations e
                JOIN tbl_teachers t ON e.t_id = t.t_id
                WHERE e.u_id = $u_id AND e.e_status = 'submitted'
                ORDER BY e.date_added DESC
            ");

            if ($completed_evals && $completed_evals->num_rows > 0): ?>
                <?php while($row = $completed_evals->fetch_assoc()): ?>
                <div class="completed-card">
                    <div class="completed-card-header">
                        <span class="teacher-name">👨‍🏫 <?php echo htmlspecialchars($row['t_first_name'] . " " . $row['t_last_name']); ?></span>
                        <span class="eval-date"><?php echo date('M d, Y', strtotime($row['date_added'])); ?></span>
                    </div>
                    <div class="completed-card-details">
                        <div class="detail-item">
                            <span class="detail-label">Department</span>
                            <span class="detail-value"><?php echo htmlspecialchars($row['t_department']); ?></span>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: rgba(255,255,255,0.6);">
                    <p>No evaluations completed yet.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Unified Button Group -->
        <div class="button-group">
            <a href="printable_evaluations.php" class="btn btn-success">📄 View/Print All Evaluations</a>
            <a href="#" onclick="showConfirm('Are you sure you want to logout?', function(res){ if(res) window.location='logout.php'; }); return false;" class="btn btn-danger">← Logout</a>
        </div>
    </div>

<!-- include shared confirm function -->
<script>
function showConfirm(message, callback) {
    let modal = document.getElementById('confirmModal');
    if (!modal) {
        modal = document.createElement('div');
        modal.className = 'confirm-modal';
        modal.id = 'confirmModal';
        modal.innerHTML = `<div class="confirm-box"><p id="confirmMsg"></p>
            <button class="confirm-btn confirm">Yes</button>
            <button class="confirm-btn cancel">No</button></div>`;
        document.body.appendChild(modal);
        modal.querySelector('.confirm-btn.confirm').addEventListener('click', () => {
            modal.style.display = 'none';
            callback(true);
        });
        modal.querySelector('.confirm-btn.cancel').addEventListener('click', () => {
            modal.style.display = 'none';
            callback(false);
        });
    }
    modal.querySelector('#confirmMsg').textContent = message;
    modal.style.display = 'flex';
}
</script>
<script>
    const teacherSearchInput = document.getElementById('teacherSearch');
    if (teacherSearchInput) {
        teacherSearchInput.addEventListener('input', function() {
            const term = this.value.toLowerCase();
            document.querySelectorAll('#pendingTable tbody tr').forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(term) ? '' : 'none';
            });
        });
    }
</script>
</body>
</html>