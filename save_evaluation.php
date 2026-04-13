<?php
include 'db.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['u_id'])) {
    $u_id = $_SESSION['u_id'];
    $t_id = $_POST['t_id'];
    $c_id = $_POST['c_id'];
    $e_id = isset($_POST['e_id']) ? (int)$_POST['e_id'] : null;

    $e_response = isset($_POST['e_response']) ? trim($_POST['e_response']) : null;

    if ($e_id) {
        // update existing assignment
        $stmt = $conn->prepare("UPDATE tbl_evaluations SET e_status='submitted', c_id=?, e_responses=? WHERE e_id=?");
        $stmt->bind_param("isi", $c_id, $e_response, $e_id);
        $stmt->execute();
    } else {
        // Insert main record when no prior assignment
        $stmt = $conn->prepare("INSERT INTO tbl_evaluations (u_id, t_id, c_id, e_status, e_responses) VALUES (?, ?, ?, 'submitted', ?)");
        $stmt->bind_param("iiis", $u_id, $t_id, $c_id, $e_response);
        $stmt->execute();
        $e_id = $conn->insert_id;
    }

    if ($e_id) {
        // Remove previous answers if this evaluation is being submitted again
        $delete = $conn->prepare("DELETE FROM tbl_evaluation_answers WHERE e_id = ?");
        $delete->bind_param("i", $e_id);
        $delete->execute();
        $delete->close();

        $stmt_ans = $conn->prepare("INSERT INTO tbl_evaluation_answers (e_id, q_id, rating) VALUES (?, ?, ?)");
        
        foreach ($_POST as $key => $value) {
            if (strpos($key, 'q') === 0) {
                $q_id = substr($key, 1);
                $rating = (int)$value;
                $stmt_ans->bind_param("iii", $e_id, $q_id, $rating);
                $stmt_ans->execute();
            }
        }
        header("Location: evaluation_summary.php?e_id=" . $e_id);
    }
}
?>