<?php
include 'db.php';
session_start();

// Security: Ensure user is logged in and is a Teacher
if (!isset($_SESSION['u_id']) || $_SESSION['u_type'] !== 'Teacher') {
    header('Location: login.php');
    exit;
}   

$u_id = $_SESSION['u_id'];

// 1. Fetch teacher info based on logged-in user
$stmt = $conn->prepare("SELECT t_id, t_first_name, t_last_name, t_department FROM tbl_teachers WHERE t_user_id = ?");
$stmt->bind_param("i", $u_id);
$stmt->execute();
$teacher = $stmt->get_result()->fetch_assoc();
$actual_t_id = $teacher ? $teacher['t_id'] : null;

// Initialize variables
$approved_evals = 0;
$total_evals = 0;
$pending_evals = 0;
$submitted_evals = 0;
$avg_rating = 0;

if ($actual_t_id) {
    // 2. Get counts
    $count_query = "SELECT 
        SUM(CASE WHEN e_status = 'approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN e_status = 'Pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN e_status = 'submitted' THEN 1 ELSE 0 END) as submitted,
        COUNT(*) as total
        FROM tbl_evaluations WHERE t_id = ?";
    
    $stmt = $conn->prepare($count_query);
    $stmt->bind_param("i", $actual_t_id);
    $stmt->execute();
    $counts = $stmt->get_result()->fetch_assoc();
    
    $approved_evals = $counts['approved'] ?? 0;
    $pending_evals = $counts['pending'] ?? 0;
    $submitted_evals = $counts['submitted'] ?? 0;
    $total_evals = $counts['total'] ?? 0;

    // 3. Get average rating
    if ($approved_evals > 0) {
        $avg_query = "SELECT AVG(rating) as average FROM tbl_evaluation_answers ea 
                      JOIN tbl_evaluations e ON ea.e_id = e.e_id 
                      WHERE e.t_id = ? AND e.e_status = 'approved'";
        $stmt = $conn->prepare($avg_query);
        $stmt->bind_param("i", $actual_t_id);
        $stmt->execute();
        $avg_rating = round($stmt->get_result()->fetch_assoc()['average'] ?? 0, 2);
    }
}

// Get current user data for profile display
$current_user_query = $conn->query("SELECT u_first_name, u_last_name, u_image FROM tbl_user WHERE u_id = '$u_id'");
$current_user = $current_user_query->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Teacher Dashboard</title>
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
            margin-bottom: 10px;
            color: #C5B358 !important;
            text-align: left !important;
        }

        .welcome-text {
            color: rgba(255, 255, 255, 0.7);
            font-size: 1rem;
            margin-bottom: 30px;
        }

        /* Notice Box */
        .notice-box {
            background: rgba(197, 179, 88, 0.15);
            border: 1px solid #C5B358;
            border-radius: 10px;
            color: #fff;
            padding: 16px 20px;
            margin-bottom: 25px;
        }

        .notice-box.warning {
            background: rgba(243, 156, 18, 0.15);
            border-color: #f39c12;
        }

        .notice-box.warning strong {
            color: #f39c12;
        }

        /* Profile Grid */
        .profile-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
            align-items: start;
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

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            padding: 25px;
            border-radius: 12px;
            border-left: 5px solid #C5B358;
            transition: all 0.3s ease;
            text-decoration: none;
            display: block;
            cursor: pointer;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.1);
            border-left-color: #dfc851;
        }

        .stat-card h3 {
            color: #C5B358;
            margin: 0;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .stat-card .value {
            font-size: 2.5rem;
            margin: 15px 0;
            color: white;
            font-weight: bold;
        }

        .stat-label {
            font-size: 0.85em;
            color: rgba(255, 255, 255, 0.6);
        }

        .stat-card.success .value {
            color: #349304;
        }

        .stat-card.warning .value {
            color: #f39c12;
        }

        .stat-card.info .value {
            color: #3498db;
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

        .btn-secondary {
            background: #C5B358;
            color: #002147;
            flex: 1;
            min-width: 150px;
        }

        .btn-secondary:hover {
            background: #dfc851;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(197, 179, 88, 0.4);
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
            text-decoration: none;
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

        /* Recent Evaluations Section */
        .section-title {
            color: #C5B358;
            font-size: 1.3rem;
            margin-top: 40px;
            margin-bottom: 20px;
            font-weight: bold;
            border-left: 4px solid #C5B358;
            padding-left: 12px;
        }

        .evaluation-card {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(197, 179, 88, 0.3);
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 12px;
            color: white;
            transition: all 0.3s ease;
        }

        .evaluation-card:hover {
            background: rgba(255, 255, 255, 0.12);
            border-color: #C5B358;
            transform: translateX(5px);
        }

        .eval-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .eval-id {
            font-weight: bold;
            color: #C5B358;
            font-size: 1.05rem;
        }

        .eval-status {
            font-size: 0.8rem;
            padding: 4px 10px;
            border-radius: 20px;
            text-transform: uppercase;
            font-weight: bold;
        }

        .status-pending {
            background: rgba(243, 156, 18, 0.2);
            color: #f39c12;
        }

        .status-submitted {
            background: rgba(52, 147, 4, 0.2);
            color: #349304;
        }

        .status-approved {
            background: rgba(52, 152, 219, 0.2);
            color: #3498db;
        }

        .eval-details {
            display: flex;
            gap: 20px;
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.9);
            flex-wrap: wrap;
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

        .no-data {
            text-align: center;
            padding: 40px;
            color: rgba(255, 255, 255, 0.6);
        }

        .waiting-approval-notice {
            background: rgba(243, 156, 18, 0.15);
            border-left: 4px solid #f39c12;
            padding: 12px;
            border-radius: 6px;
            color: #f39c12;
            font-size: 0.9rem;
            margin-top: 8px;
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
        <h1>Teacher Dashboard</h1>
        <p class="welcome-text">Welcome back! Here is your performance overview.</p>

        <!-- Admin Approval Notice -->
        <?php if ($submitted_evals > 0): ?>
        <div class="notice-box warning">
            <strong>⏳ Pending Admin Approval:</strong> You have <strong><?php echo $submitted_evals; ?></strong> evaluation(s) waiting for administrator approval. These evaluations will be finalized once reviewed.
        </div>
        <?php endif; ?>

        <!-- Profile Card -->
        <div class="profile-grid">
            <div class="profile-card">
                <div class="profile-card-content">
                    <h3>Your Profile</h3>
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($teacher['t_first_name'] . ' ' . $teacher['t_last_name']); ?></p>
                    <p><strong>Department:</strong> <?php echo htmlspecialchars($teacher['t_department'] ?? 'Not specified'); ?></p>
                </div>
            </div>
        </div>

        <!-- Statistics Grid -->
        <h2 style="color: #C5B358; font-size: 1.3rem; margin-top: 30px; margin-bottom: 20px; border-left: 4px solid #C5B358; padding-left: 12px;">Performance Overview</h2>
        <div class="stats-grid">
            <a href="view_evaluations.php" class="stat-card success">
                <h3>Average Rating</h3>
                <div class="value"><?php echo $avg_rating; ?> <span style="font-size: 0.5em; opacity: 0.6;">/ 5.0</span></div>
                <span class="stat-label">Based on approved feedback</span>
            </a>

            <a href="view_evaluations.php" class="stat-card info">
                <h3>Total Evaluations</h3>
                <div class="value"><?php echo $total_evals; ?></div>
                <span class="stat-label">Evaluations received to date</span>
            </a>

            <a href="view_evaluations.php" class="stat-card warning">
                <h3>Pending Admin Approval</h3>
                <div class="value"><?php echo $submitted_evals; ?></div>
                <span class="stat-label">Awaiting finalization</span>
            </a>

            <a href="view_evaluations.php" class="stat-card success">
                <h3>Approved</h3>
                <div class="value"><?php echo $approved_evals; ?></div>
                <span class="stat-label">Finalized evaluations</span>
            </a>
        </div>

        <!-- Recent Evaluations Section -->
        <h2 class="section-title">📊 Recent Evaluations</h2>
        <div>
            <?php
            if ($actual_t_id) {
                $recent_query = "SELECT 
                    e.e_id,
                    e.e_status,
                    e.date_added,
                    AVG(ea.rating) as avg_rating
                    FROM tbl_evaluations e
                    LEFT JOIN tbl_evaluation_answers ea ON e.e_id = ea.e_id
                    WHERE e.t_id = ?
                    GROUP BY e.e_id
                    ORDER BY e.date_added DESC
                    LIMIT 5";
                
                $stmt = $conn->prepare($recent_query);
                $stmt->bind_param("i", $actual_t_id);
                $stmt->execute();
                $recent = $stmt->get_result();

                if ($recent->num_rows > 0) {
                    while ($row = $recent->fetch_assoc()) {
                        $status_class = 'status-' . strtolower($row['e_status']);
                        $is_waiting_approval = $row['e_status'] === 'submitted';
                        ?>
                        <div class="evaluation-card">
                            <div class="eval-header">
                                <span class="eval-id">📋 Evaluation #<?php echo $row['e_id']; ?></span>
                                <span class="eval-status <?php echo $status_class; ?>"><?php echo ucfirst($row['e_status']); ?></span>
                            </div>
                            <div class="eval-details">
                                <div class="detail-item">
                                    <span class="detail-label">Rating</span>
                                    <span class="detail-value"><?php echo round($row['avg_rating'], 2); ?>/5.0</span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Date</span>
                                    <span class="detail-value"><?php echo date('M d, Y', strtotime($row['date_added'])); ?></span>
                                </div>
                            </div>
                            <?php if ($is_waiting_approval): ?>
                            <div class="waiting-approval-notice">
                                ⏳ Waiting for administrator approval
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php
                    }
                } else {
                    echo '<div class="no-data">No evaluations yet. Check back soon!</div>';
                }
            } else {
                echo '<div class="no-data">Unable to load evaluations.</div>';
            }
            ?>
        </div>

        <!-- Action Buttons -->
        <div class="button-group">
            <a href="view_evaluations.php" class="btn btn-primary">📋 View All Evaluations</a>
            <a href="edit_profile.php" class="btn btn-secondary">⚙️ Account Settings</a>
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
</body>
</html>