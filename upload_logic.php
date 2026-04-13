<?php
include 'db.php';
session_start();

if (isset($_POST['submit_profile'])) {
    $u_id = $_SESSION['u_id'];
    $file = $_FILES['profile_image'];

    $fileName = $file['name'];
    $fileTmpName = $file['tmp_name'];
    $fileSize = $file['size'];
    $fileError = $file['error'];

    // Kuhanin ang extension (jpg, png, etc.)
    $fileExt = explode('.', $fileName);
    $fileActualExt = strtolower(end($fileExt));

    $allowed = array('jpg', 'jpeg', 'png');

    if (in_array($fileActualExt, $allowed)) {
        if ($fileError === 0) {
            if ($fileSize < 5000000) { // Limit to 5MB
                // Bigyan ng unique name para hindi mag-overwrite
                $fileNameNew = "profile_" . $u_id . "." . $fileActualExt;
                $fileDestination = 'uploads/' . $fileNameNew;

                if (move_uploaded_file($fileTmpName, $fileDestination)) {
                    // I-save ang path sa database
                    $sql = "UPDATE tbl_user SET u_profile_pic = '$fileNameNew' WHERE u_id = '$u_id'";
                    $conn->query($sql);
                    header("Location: student_dash.php?uploadsuccess");
                }
            } else {
                echo "Masyadong malaki ang file!";
            }
        }
    } else {
        echo "Bawal ang ganitong file type!";
    }
}
?>