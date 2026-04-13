<?php
include 'db.php';
session_start();
if (!isset($_SESSION)) { session_start(); }

$msg = "";
$isAdmin = (isset($_SESSION['u_type']) && $_SESSION['u_type'] === 'Admin');

// fetch department list
$departments = [];
$hasDeptColumn = false;
$hasYearColumn = false;
$colCheck = $conn->query("SHOW COLUMNS FROM tbl_user LIKE 'u_department'");
if ($colCheck && $colCheck->num_rows > 0) {
    $hasDeptColumn = true;
    $res = $conn->query("SELECT d_name FROM tbl_departments ORDER BY d_name");
    while ($row = $res->fetch_assoc()) {
        $departments[] = $row['d_name'];
    }
}
$colCheckY = $conn->query("SHOW COLUMNS FROM tbl_user LIKE 'u_year'");
if ($colCheckY && $colCheckY->num_rows > 0) {
    $hasYearColumn = true;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fname = $_POST['u_first_name'];
    $lname = $_POST['u_last_name'];
    $email = $_POST['u_email'];
    $rawPwd = $_POST['u_password'];

    if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $rawPwd)) {
        $msg = "Password must be at least 8 characters and include letters and numbers.";
    }

    if (empty($msg)) {
        if ($isAdmin) {
            $type   = isset($_POST['u_type']) ? $_POST['u_type'] : 'Student'; 
            $status = 'Approved';
        } else {
            $type   = 'Student'; 
            $status = 'Pending';
        }
    }

    if (empty($msg) && ($hasDeptColumn || $hasYearColumn)) {
        if ($hasDeptColumn) {
            $dept = isset($_POST['u_department']) ? trim($_POST['u_department']) : '';
            if ($type === 'Student' && $dept === '') {
                $msg = "Please select a department.";
            }
        }
        if ($hasYearColumn) {
            $year = isset($_POST['u_year']) ? trim($_POST['u_year']) : '';
            if ($type === 'Student' && $year === '') {
                $msg = "Please enter your year.";
            }
        }
    }

    if (empty($msg)) {
        $pass = password_hash($rawPwd, PASSWORD_DEFAULT);
    }

    if (empty($msg)) {
        $check = $conn->prepare("SELECT u_id FROM tbl_user WHERE u_email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $msg = "This email is already registered.";
        } else {
            $schoolID = isset($_POST['u_schoolID']) ? $_POST['u_schoolID'] : '';
            if ($hasDeptColumn || $hasYearColumn) {
                if (!$hasDeptColumn) { $dept = ''; }
                if (!$hasYearColumn) { $year = ''; }
                $cols = "u_first_name, u_last_name, u_email, u_password, u_type, u_status, u_schoolID";
                $placeholders = "?,?,?,?,?,?,?";
                $types = "sssssss";
                $params = [&$fname, &$lname, &$email, &$pass, &$type, &$status, &$schoolID];
                if ($hasDeptColumn) {
                    $cols .= ", u_department";
                    $placeholders .= ",?";
                    $types .= "s";
                    $params[] = &$dept;
                }
                if ($hasYearColumn) {
                    $cols .= ", u_year";
                    $placeholders .= ",?";
                    $types .= "s";
                    $params[] = &$year;
                }
                $sql = "INSERT INTO tbl_user ($cols) VALUES ($placeholders)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param($types, ...$params);
            } else {
                $stmt = $conn->prepare("INSERT INTO tbl_user (u_first_name, u_last_name, u_email, u_password, u_type, u_status, u_schoolID) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssssss", $fname, $lname, $email, $pass, $type, $status, $schoolID);
            }
            if ($stmt->execute()) {
                $newUserId = $stmt->insert_id;
                if ($isAdmin && $type === 'Teacher') {
                    $dept = $_POST['u_department'];
                    $stmt2 = $conn->prepare("INSERT INTO tbl_teachers (t_first_name, t_last_name, t_department, t_user_id) VALUES (?, ?, ?, ?)");
                    $stmt2->bind_param("sssi", $fname, $lname, $dept, $newUserId);
                    $stmt2->execute();
                    $stmt2->close();
                }
                if (!$isAdmin) {
                    header("Location: login.php?registered=true");
                } else {
                    $_SESSION['flash'] = "User account created successfully (Email: $email).";
                    $_SESSION['flash_type'] = 'success';
                    header('Location: register.php');
                }
                exit();
            } else {
                $msg = "Registration failed. System error.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Academic Evaluation System</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(rgba(0, 33, 71, 0.75), rgba(0, 33, 71, 0.75)), 
                        url('images/bg3.jpg') no-repeat center center fixed !important;
            background-size: cover !important;
            display: flex !important;
            justify-content: center !important;
            align-items: flex-start !important; /* This stops it from floating to 'heaven' */
            padding-top: 50px !important;       /* Gives it some breathing room at the top */
            padding-bottom: 50px !important;
            height: auto !important;            /* Allows the body to grow with the form */
            min-height: 100vh !important;
        }

        .container.registration-wide {
            width: 90% !important;
            max-width: 900px !important; 
            padding: 50px !important;
            margin-top: 0 !important; /* Ensures it starts exactly where we want */
        }

        .container {
            max-width: 700px;
            margin: 0 auto;
        }

        /* Header */
        .register-header {
            text-align: center;
            margin-bottom: 40px;
            animation: slideIn 0.6s ease;
        }

        .register-icon {
            font-size: 3.5rem;
            margin-bottom: 15px;
        }

        .register-header h1 {
            color: #C5B358;
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 8px;
            letter-spacing: 0.5px;
        }

        .register-header p {
            color: rgba(255, 255, 255, 0.7);
            font-size: 1rem;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Form Card */
        .register-card {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(197, 179, 88, 0.3);
            border-radius: 20px;
            padding: 45px;
            backdrop-filter: blur(10px);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            margin-bottom: 30px;
        }

        /* Alert Messages */
        .alert {
            padding: 14px 16px;
            border-radius: 10px;
            margin-bottom: 25px;
            font-size: 0.9rem;
            border-left: 4px solid;
            animation: slideDown 0.4s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert.success {
            background: rgba(39, 174, 96, 0.15);
            color: #2ecc71;
            border-left-color: #27ae60;
        }

        .alert.error {
            background: rgba(231, 76, 60, 0.15);
            color: #ff6b6b;
            border-left-color: #e74c3c;
        }

        /* Form Rows */
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-row.full {
            grid-template-columns: 1fr;
        }

        /* Input Groups */
        .input-group {
            display: flex;
            flex-direction: column;
        }

        .input-group label {
            color: #C5B358;
            font-weight: bold;
            margin-bottom: 8px;
            font-size: 0.95rem;
            letter-spacing: 0.5px;
        }

        .input-group input,
        .input-group select {
            padding: 12px 14px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(197, 179, 88, 0.3);
            border-radius: 10px;
            color: white;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .input-group input::placeholder,
        .input-group select::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }

        .input-group input:focus,
        .input-group select:focus {
            outline: none;
            background: rgba(255, 255, 255, 0.15);
            border-color: #C5B358;
            box-shadow: 0 0 15px rgba(197, 179, 88, 0.2);
        }

        .input-group select option {
            background: #002147;
            color: white;
        }

        /* Password Field */
        .password-wrapper {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            font-size: 1.2rem;
            transition: all 0.3s ease;
        }

        .toggle-password:hover {
            transform: translateY(-50%) scale(1.1);
        }

        /* Password Requirements */
        .password-requirements {
            background: rgba(52, 152, 219, 0.15);
            border-left: 4px solid #3498db;
            padding: 12px 14px;
            border-radius: 8px;
            margin-top: 10px;
            font-size: 0.85rem;
            color: #3498db;
        }

        .requirement {
            margin: 4px 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .requirement.met {
            color: #27ae60;
        }

        .requirement.met::before {
            content: '✓';
            font-weight: bold;
        }

        .requirement:not(.met)::before {
            content: '○';
        }

        /* Button Container */
        .button-container {
            display: flex;
            gap: 12px;
            margin-top: 30px;
        }

        .btn-register {
            flex: 1;
            padding: 14px;
            background: linear-gradient(135deg, #C5B358 0%, #dfc851 100%);
            color: #002147;
            border: none;
            border-radius: 10px;
            font-weight: bold;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            letter-spacing: 0.5px;
        }

        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(197, 179, 88, 0.4);
        }

        .btn-register:active {
            transform: translateY(0);
        }

        /* Footer Actions */
        .footer-actions {
            text-align: center;
        }

        .back-btn {
            display: inline-block;
            padding: 12px 30px;
            background: rgba(255, 255, 255, 0.1);
            color: #C5B358;
            border: 2px solid #C5B358;
            border-radius: 10px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s ease;
            font-size: 0.95rem;
            letter-spacing: 0.5px;
        }

        .back-btn:hover {
            background: rgba(197, 179, 88, 0.2);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(197, 179, 88, 0.3);
        }

        /* Info Box */
        .info-box {
            background: rgba(52, 152, 219, 0.15);
            border-left: 4px solid #3498db;
            padding: 12px 14px;
            border-radius: 8px;
            color: #3498db;
            font-size: 0.85rem;
            margin-bottom: 20px;
        }

        /* Responsive */
        @media (max-width: 600px) {
            .register-card {
                padding: 30px 20px;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .register-header h1 {
                font-size: 1.5rem;
            }

            .register-icon {
                font-size: 3rem;
            }

            .button-container {
                flex-direction: column;
            }
        }

        /* Error Message */
        .message.error {
            background: rgba(231, 76, 60, 0.15);
            color: #ff6b6b;
            border-left: 4px solid #e74c3c;
            padding: 14px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="register-header">
            <h1>Create Your Account</h1>
            <p>Join the Academic Evaluation System</p>
        </div>

        <!-- Flash Message -->
        <?php if (isset($_SESSION['flash'])): ?>
            <div class="alert <?php echo $_SESSION['flash_type']; ?>">
                ✓ <?php echo $_SESSION['flash']; unset($_SESSION['flash'], $_SESSION['flash_type']); ?>
            </div>
        <?php endif; ?>

        <!-- Registration Form -->
        <div class="register-card">
            <!-- Error Message -->
            <?php if ($msg): ?>
                <div class="message error">
                    ✕ <?php echo htmlspecialchars($msg); ?>
                </div>
            <?php endif; ?>

            <!-- Info Box -->
            <div class="info-box">
                All fields marked with * are required. Your account will be reviewed by an administrator.
            </div>

            <form method="POST" action="register.php" id="registerForm">
                <!-- Name Fields -->
                <div class="form-row">
                    <div class="input-group">
                        <label for="u_first_name">First Name *</label>
                        <input type="text" id="u_first_name" name="u_first_name" placeholder="Julios" required>
                    </div>
                    <div class="input-group">
                        <label for="u_last_name">Last Name *</label>
                        <input type="text" id="u_last_name" name="u_last_name" placeholder="Borge" required>
                    </div>
                </div>

                <!-- Email & School ID -->
                <div class="form-row">
                    <div class="input-group">
                        <label for="u_email">Email Address *</label>
                        <input type="email" id="u_email" name="u_email" placeholder="borge@example.com" required>
                    </div>
                    <div class="input-group" id="student-fields">
                        <label for="u_schoolID">School ID *</label>
                        <input type="text" id="u_schoolID" name="u_schoolID" placeholder="OU-88-12345" required>
                    </div>
                </div>

                <!-- User Type (Admin Only) -->
                <?php if ($isAdmin): ?>
                <div class="form-row full">
                    <div class="input-group">
                        <label for="u_type">User Type *</label>
                        <select name="u_type" id="u_type" required>
                            <option value="Student">Student</option>
                            <option value="Teacher">Teacher</option>
                        </select>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Department & Year -->
                <?php if ($hasDeptColumn || $hasYearColumn): ?>
                <div class="form-row">
                    <?php if ($hasDeptColumn): ?>
                    <div class="input-group" id="dept-row">
                        <label for="u_department">Department *</label>
                        <select name="u_department" id="u_department" required>
                            <option value="">Select a department</option>
                            <?php foreach($departments as $d): ?>
                                <option value="<?php echo htmlspecialchars($d); ?>"><?php echo htmlspecialchars($d); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>

                    <?php if ($hasYearColumn): ?>
                    <div class="input-group" id="year-row">
                        <label for="u_year">Year*</label>
                        <input type="text" id="u_year" name="u_year" placeholder="1" required>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Password -->
                <div class="form-row full">
                    <div class="input-group">
                        <label for="u_password">Password *</label>
                        <div class="password-wrapper">
                            <input type="password" id="u_password" name="u_password" placeholder="Enter a strong password" required>
                            <span class="toggle-password" id="togglePassword">👁️</span>
                        </div>
                        <div class="password-requirements">
                            <div class="requirement" id="req-length">At least 8 characters</div>
                            <div class="requirement" id="req-letter">Contains letters</div>
                            <div class="requirement" id="req-number">Contains numbers</div>
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="button-container">
                    <button type="submit" class="btn-register">✓ Complete Registration</button>
                </div>
            </form>
        </div>

        <!-- Back Button -->
        <div class="footer-actions">
            <a href="login.php" class="back-btn">← Back to Login</a>
        </div>
    </div>

    <script>
        // Toggle password visibility
        const togglePassword = document.querySelector('#togglePassword');
        const password = document.querySelector('#u_password');

        togglePassword.addEventListener('click', function () {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            this.textContent = type === 'password' ? '👁️' : '🙈';
        });

        // Password requirements checker
        const passwordInput = document.getElementById('u_password');
        const reqLength = document.getElementById('req-length');
        const reqLetter = document.getElementById('req-letter');
        const reqNumber = document.getElementById('req-number');

        passwordInput.addEventListener('input', function() {
            const pwd = this.value;

            // Check length
            if (pwd.length >= 8) {
                reqLength.classList.add('met');
            } else {
                reqLength.classList.remove('met');
            }

            // Check letters
            if (/[A-Za-z]/.test(pwd)) {
                reqLetter.classList.add('met');
            } else {
                reqLetter.classList.remove('met');
            }

            // Check numbers
            if (/\d/.test(pwd)) {
                reqNumber.classList.add('met');
            } else {
                reqNumber.classList.remove('met');
            }
        });

        // Show/hide fields based on user type (Admin only)
        <?php if ($isAdmin): ?>
        document.getElementById('u_type').addEventListener('change', function() {
            const studentFields = document.getElementById('student-fields');
            const yearRow = document.getElementById('year-row');
            
            if (this.value === 'Teacher') {
                studentFields.style.display = 'none';
                studentFields.querySelector('input')?.removeAttribute('required');
                if (yearRow) {
                    yearRow.style.display = 'none';
                    yearRow.querySelector('input')?.removeAttribute('required');
                }
            } else {
                studentFields.style.display = 'flex';
                studentFields.querySelector('input')?.setAttribute('required', '');
                if (yearRow) {
                    yearRow.style.display = 'flex';
                    yearRow.querySelector('input')?.setAttribute('required', '');
                }
            }
        });
        <?php endif; ?>

        // Form validation
        const regForm = document.getElementById('registerForm');
        regForm.addEventListener('submit', function(e) {
            const pwd = document.getElementById('u_password').value;
            const regex = /^(?=.*[A-Za-z])(?=.*\d).{8,}$/;
            
            if (!regex.test(pwd)) {
                e.preventDefault();
                alert('Password must be at least 8 characters and include both letters and numbers.');
            }
        });
    </script>
</body>
</html>