<?php
include 'db.php';
session_start();

// Sigurohon nga naay session
if (!isset($_SESSION['u_id'])) {
    header('Location: login.php');
    exit;
}

$u_id = $_SESSION['u_id'];
$u_type = $_SESSION['u_type']; 
$msg = "";

// 1. FETCH CURRENT DATA
$stmt = $conn->prepare("SELECT * FROM tbl_user WHERE u_id = ?");
$stmt->bind_param("i", $u_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// 2. UPDATE LOGIC
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    $first_name = $_POST['u_first_name'];
    $last_name = $_POST['u_last_name'];
    $email = $_POST['u_email'];
    
    // Default value gikan sa database (u_image column)
    $profile_pic = $user['u_image']; 

    // Check kung naay gi-upload nga file (gamit ang name="u_image")
    if (isset($_FILES['u_image']) && $_FILES['u_image'] ['error'] === 0) {
        $file = $_FILES['u_image'];
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = array('jpg', 'jpeg', 'png');

        if (in_array($fileExt, $allowed)) {
            if ($file['size'] < 5000000) { // 5MB limit
                $newName = "profile_" . $u_id . "_" . time() . "." . $fileExt;
                $uploadDir = 'uploads/';

                if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

                if (move_uploaded_file($file['tmp_name'], $uploadDir . $newName)) {
                    $profile_pic = $newName; 
                }
            } else {
                $msg = "Error: Masyadong malaki ang file.";
            }
        } else {
            $msg = "Error: JPG, JPEG, at PNG lang ang pwede.";
        }
    }

    // UPDATE DATABASE (tbl_user)
    $update_stmt = $conn->prepare("UPDATE tbl_user SET u_first_name = ?, u_last_name = ?, u_email = ?, u_image = ? WHERE u_id = ?");
    $update_stmt->bind_param("ssssi", $first_name, $last_name, $email, $profile_pic, $u_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['u_first_name'] = $first_name;
        // Redirect base sa user type
        if ($u_type === 'Admin') {
            $redirect = 'admin_dash.php';
        } elseif ($u_type === 'Teacher') {
            $redirect = 'teacher_dash.php';
        } else {
            $redirect = 'student_dash.php';
        }
        header("Location: $redirect?msg=profile_updated");
        exit();
    } else {
        $msg = "Error: Wala na-update ang database.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Profile | Evaluation System</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .edit-profile-container { 
            max-width: 500px; 
            margin: 50px auto; 
            text-align: center; 
        }
        .profile-header-section { 
            display: flex; 
            flex-direction: column; 
            align-items: center; 
            margin-bottom: 20px; 
        }
        .profile-preview-box {
            width: 140px; 
            height: 140px; 
            border: 4px solid #C5B358;
            background: #002147; 
            overflow: hidden; 
            border-radius: 50%;
            margin-bottom: 15px; 
            display: flex; 
            justify-content: center; 
            align-items: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.5);
        }
        .profile-preview-box img { 
            width: 100%; 
            height: 100%; 
            object-fit: cover; 
        }
        .input-group { 
            margin-bottom: 15px; 
            text-align: left; 
        }
        .input-group label { 
            display: block; 
            color: #C5B358; 
            font-weight: bold; 
            margin-bottom: 5px; 
        }
        .input-group input { 
            width: 100%; 
            padding: 12px; 
            border-radius: 8px; 
            border: 1px solid rgba(255,255,255,0.2); 
            background: rgba(255,255,255,0.1); 
            color: white; 
            box-sizing: border-box; 
        }

        /* Unified Button Styles */
        .button-group {
            display: flex;
            gap: 12px;
            margin-top: 20px;
        }

        .btn {
            flex: 1;
            padding: 15px;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 1rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-save {
            background: #349304;
            color: white;
        }

        .btn-save:hover {
            background: #2a7603;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(52, 147, 4, 0.4);
        }

        .btn-cancel {
            background: #C5B358;
            color: #002147;
        }

        .btn-cancel:hover {
            background: #dfc851;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(197, 179, 88, 0.4);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="edit-profile-container">
            <div class="profile-header-section">
                <div class="profile-preview-box">
                    <?php 
                        $current_pic = !empty($user['u_image']) ? $user['u_image'] : 'default.png'; 
                    ?>
                    <img id="imagePreview" src="uploads/<?php echo $current_pic; ?>" alt="Profile">
                </div>
                <h1>Edit Profile</h1>
            </div>

            <?php if($msg) echo "<p style='color:#ff4d4d;'>$msg</p>"; ?>

            <form method="POST" enctype="multipart/form-data">
                <div class="input-group">
                    <label>First Name</label>
                    <input type="text" name="u_first_name" value="<?php echo htmlspecialchars($user['u_first_name']); ?>" required>
                </div>
                <div class="input-group">
                    <label>Last Name</label>
                    <input type="text" name="u_last_name" value="<?php echo htmlspecialchars($user['u_last_name']); ?>" required>
                </div>
                <div class="input-group">
                    <label>Email Address</label>
                    <input type="email" name="u_email" value="<?php echo htmlspecialchars($user['u_email']); ?>" required>
                </div>
                <div class="input-group">
                    <label>Upload New Profile Picture</label>
                    <input type="file" name="u_image" id="profileInput" accept="image/*" onchange="previewFile()">
                </div>

                <!-- Button Group -->
                <div class="button-group">
                    <button type="submit" name="update_profile" class="btn btn-save">✓ Save Changes</button>
                    <?php
                        if ($u_type === 'Admin') {
                            $back_link = 'admin_dash.php';
                        } elseif ($u_type === 'Teacher') {
                            $back_link = 'teacher_dash.php';
                        } else {
                            $back_link = 'student_dash.php';
                        }
                    ?>
                    <a href="<?php echo $back_link; ?>" class="btn btn-cancel">← Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <script>
    function previewFile() {
        const preview = document.getElementById('imagePreview');
        const fileInput = document.getElementById('profileInput');
        const file = fileInput.files;
        const reader = new FileReader();

        reader.onloadend = function () {
            preview.src = reader.result;
        }

        if (file) {
            reader.readAsDataURL(file);
        }
    }
    </script>
</body>
</html>