<?php
include 'db.php';
session_start();

// Security check
if (!isset($_SESSION['u_id']) || $_SESSION['u_type'] !== 'Student') {
    header('Location: login.php');
    exit;
}

$u_id = $_SESSION['u_id'];
$e_id = isset($_GET['e_id']) ? (int)$_GET['e_id'] : null;

if (!$e_id) {
    header('Location: student_dash.php');
    exit;
}

// Fetch evaluation details
$query = "SELECT e.*,
                 CONCAT(t.t_first_name, ' ', t.t_last_name) as teacher_name,
                 CONCAT(u.u_first_name, ' ', u.u_last_name) as student_name,
                 c.c_name, d.d_name
          FROM tbl_evaluations e
          JOIN tbl_teachers t ON e.t_id = t.t_id
          JOIN tbl_user u ON e.u_id = u.u_id
          LEFT JOIN tbl_courses c ON e.c_id = c.c_id
          LEFT JOIN tbl_departments d ON c.d_id = d.d_id
          WHERE e.e_id = ? AND e.u_id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $e_id, $u_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header('Location: student_dash.php');
    exit;
}

$eval = $result->fetch_assoc();

// Fetch answers
$answers_query = "SELECT ea.rating, q.q_text
                  FROM tbl_evaluation_answers ea
                  JOIN tbl_questions q ON ea.q_id = q.q_id
                  WHERE ea.e_id = ?
                  ORDER BY q.q_id";

$stmt_ans = $conn->prepare($answers_query);
$stmt_ans->bind_param("i", $e_id);
$stmt_ans->execute();
$answers = $stmt_ans->get_result();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Evaluation Summary</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .summary-card {
            background: rgba(255, 255, 255, 0.05);
            padding: 25px;
            border-radius: 10px;
            border: 1px solid #C5B358;
            margin-bottom: 30px;
        }
        .summary-header {
            color: #C5B358;
            font-size: 1.3rem;
            margin-bottom: 20px;
            text-align: center;
        }
        .summary-detail {
            margin-bottom: 15px;
            color: white;
        }
        .summary-detail strong {
            color: #C5B358;
        }
        .answers-table {
            width: 100%;
            border-collapse: collapse;
            background: rgba(0, 33, 71, 0.9);
            margin: 20px 0;
            border-radius: 8px;
            overflow: hidden;
        }
        .answers-table th {
            background: #C5B358;
            color: #002147;
            padding: 15px;
            text-align: left;
        }
        .answers-table td {
            padding: 12px;
            border-bottom: 1px solid #444;
            color: white;
        }
        .comment-display {
            background: rgba(0, 33, 71, 0.85);
            padding: 15px;
            border-radius: 6px;
            border: 1px solid #C5B358;
            margin-top: 20px;
            color: white;
        }
        .back-btn {
            background: #C5B358;
            color: #002147;
            padding: 12px 30px;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            font-size: 1rem;
            text-decoration: none;
            display: inline-block;
            margin-top: 20px;
            transition: all 0.3s ease;
        }
        .back-btn:hover {
            background: #dfc851;
            transform: translateY(-2px);
        }
        .print-btn {
            background: #3498db;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            font-size: 1rem;
            text-decoration: none;
            display: inline-block;
            margin-top: 20px;
            margin-left: 10px;
            transition: all 0.3s ease;
        }
        .print-btn:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }
        @media print {
            body { background: white; color: black; }
            .summary-card { border: 1px solid black; background: white; }
            .answers-table { background: white; }
            .answers-table th { background: #f0f0f0; color: black; }
            .answers-table td { border-bottom: 1px solid #ccc; }
            .comment-display { background: #f9f9f9; border: 1px solid #ccc; color: black; }
            .back-btn, .print-btn { display: none; }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Evaluation Summary</h1>

        <div class="summary-card">
            <div class="summary-header">Evaluation Details</div>
            <div class="summary-detail"><strong>Student:</strong> <?php echo htmlspecialchars($eval['student_name']); ?></div>
            <div class="summary-detail"><strong>Teacher Evaluated:</strong> <?php echo htmlspecialchars($eval['teacher_name']); ?></div>
            <div class="summary-detail"><strong>Course:</strong> <?php echo htmlspecialchars($eval['c_name'] . ' (' . $eval['d_name'] . ')'); ?></div>
            <div class="summary-detail"><strong>Date Submitted:</strong> <?php echo date('F d, Y \a\t H:i', strtotime($eval['date_added'])); ?></div>
            <div class="summary-detail"><strong>Status:</strong> <?php echo ucfirst($eval['e_status']); ?></div>
        </div>

        <table class="answers-table">
            <thead>
                <tr>
                    <th>Question</th>
                    <th>Rating</th>
                </tr>
            </thead>
            <tbody>
                <?php while($answer = $answers->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($answer['q_text']); ?></td>
                    <td><?php echo $answer['rating']; ?>/5</td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <?php if (!empty($eval['e_responses'])): ?>
        <div class="comment-display">
            <strong>Additional Comments:</strong><br>
            <?php echo nl2br(htmlspecialchars($eval['e_responses'])); ?>
        </div>
        <?php endif; ?>

        <a href="student_dash.php" class="back-btn">Back to Dashboard</a>
        <button onclick="window.print()" class="print-btn">Print Summary</button>
    </div>
</body>
</html>