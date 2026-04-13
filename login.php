<?php
include 'db.php';
session_start();

$error = ""; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['u_email'];
    $password = $_POST['u_password'];

    $stmt = $conn->prepare("SELECT u_id, u_password, u_type, u_status, u_first_name FROM tbl_user WHERE u_email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        if (password_verify($password, $user['u_password'])) {
            if ($user['u_status'] === 'Pending') {
                $error = "Your account is awaiting Admin approval. Please check back later!";
            } else {
                $_SESSION['u_id'] = $user['u_id'];
                $_SESSION['u_type'] = $user['u_type'];
                $_SESSION['u_first_name'] = $user['u_first_name'];
                $_SESSION['u_email'] = $email;
                
                header("Location: " . strtolower($user['u_type']) . "_dash.php");
                exit();
            }
        } else {
            $error = "Invalid password. Please try again.";
        }
    } else {
        $error = "No account found with that email.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Academic Evaluation System</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        <style>
        body {
            /* This ensures the background image bg3.jpg stays blue and fixed */
            background: linear-gradient(rgba(0, 33, 71, 0.75), rgba(0, 33, 71, 0.75)), 
                        url('images/bg3.jpg') no-repeat center center fixed !important;
            background-size: cover !important;
            
            /* This keeps your "Create Account" or "Login" text from going to 'heaven' */
            display: flex !important;
            justify-content: center !important;
            align-items: flex-start !important; 
            padding-top: 50px !important;
            min-height: 100vh !important;
            height: auto !important;
        }
         .container.registration-wide {
            width: 90% !important;
            max-width: 900px !important; 
            padding: 50px !important;
            margin-top: 0 !important; /* Ensures it starts exactly where we want */
        }

        /* This forces BOTH boxes to be the same width (900px) as your index page */
        .container {
            max-width: 700px;
            margin: 0 auto;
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

        .login-card {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(197, 179, 88, 0.3);
            border-radius: 20px;
            padding: 50px 40px;
            backdrop-filter: blur(10px);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }

        /* Header */
        .login-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .login-icon {
            font-size: 3.5rem;
            margin-bottom: 15px;
        }

        .login-header h1 {
            color: #C5B358;
            font-size: 1.8rem;
            font-weight: bold;
            margin-bottom: 8px;
            letter-spacing: 0.5px;
        }

        .login-header p {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.95rem;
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

        .alert-success {
            background: rgba(39, 174, 96, 0.15);
            color: #2ecc71;
            border-left-color: #27ae60;
        }

        .alert-error {
            background: rgba(231, 76, 60, 0.15);
            color: #ff6b6b;
            border-left-color: #e74c3c;
        }

        .alert-warning {
            background: rgba(243, 156, 18, 0.15);
            color: #f39c12;
            border-left-color: #f39c12;
        }

        /* Form Group */
        .input-group {
            margin-bottom: 20px;
        }

        .input-group label {
            display: block;
            color: #C5B358;
            font-weight: bold;
            margin-bottom: 8px;
            font-size: 0.95rem;
            letter-spacing: 0.5px;
        }

        .input-group input {
            width: 100%;
            padding: 14px 16px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(197, 179, 88, 0.3);
            border-radius: 10px;
            color: white;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .input-group input::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }

        .input-group input:focus {
            outline: none;
            background: rgba(255, 255, 255, 0.15);
            border-color: #C5B358;
            box-shadow: 0 0 15px rgba(197, 179, 88, 0.2);
        }

        /* Login Button */
        .login-btn {
            width: 100%;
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
            margin-top: 10px;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(197, 179, 88, 0.4);
        }

        .login-btn:active {
            transform: translateY(0);
        }

        /* Divider */
        .divider {
            text-align: center;
            margin: 30px 0;
            color: rgba(255, 255, 255, 0.5);
            font-size: 0.9rem;
        }

        /* Register Link */
        .register-section {
            text-align: center;
        }

        .register-link {
            display: inline-block;
            padding: 12px 30px;
            background: rgba(255, 255, 255, 0.1);
            color: #C5B358;
            border: 2px solid #C5B358;
            border-radius: 10px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s ease;
            width: 100%;
            text-align: center;
            font-size: 0.95rem;
            letter-spacing: 0.5px;
        }

        .register-link:hover {
            background: rgba(197, 179, 88, 0.2);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(197, 179, 88, 0.3);
        }

        /* Footer */
        .login-footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid rgba(197, 179, 88, 0.2);
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.85rem;
        }

        .login-footer a {
            color: #C5B358;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .login-footer a:hover {
            color: #dfc851;
        }

        /* Responsive */
        @media (max-width: 480px) {
            .login-card {
                padding: 35px 25px;
            }

            .login-header h1 {
                font-size: 1.5rem;
            }

            .login-icon {
                font-size: 3rem;
            }

            .input-group input {
                padding: 12px 14px;
                font-size: 0.9rem;
            }
        }

        /* Loading State */
        .login-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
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
    </style>
</head>
<body>
    <div class="container">
        <div class="login-card">
            <!-- Header -->
            <div class="login-header">
                <h1>Welcome Back</h1>
                <p>Academic Evaluation System</p>
            </div>

            <!-- Success Message -->
            <?php if(isset($_GET['registered'])): ?>
                <div class="alert alert-success">
                    ✓ Registration successful! Your account is pending Admin approval. Please check back later.
                </div>
            <?php endif; ?>

            <!-- Error Message -->
            <?php if($error): ?>
                <div class="alert alert-error">
                    ✕ <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <!-- Info Box -->
            <div class="info-box">
                💡 Use your registered email and password to login to your account.
            </div>

            <!-- Login Form -->
            <form method="POST" action="">
                <!-- Email Input -->
                <div class="input-group">
                    <label for="u_email">Email Address</label>
                    <input 
                        type="email" 
                        id="u_email"
                        name="u_email" 
                        placeholder="Enter your email"
                        required
                        autocomplete="email"
                    >
                </div>

                <!-- Password Input -->
                <div class="input-group">
                    <label for="u_password">Password</label>
                    <input 
                        type="password" 
                        id="u_password"
                        name="u_password" 
                        placeholder="Enter your password"
                        required
                        autocomplete="current-password"
                    >
                </div>

                <!-- Login Button -->
                <button type="submit" class="login-btn">
                    Login to Your Account
                </button>
            </form>

            <!-- Divider -->
            <div class="divider">
                Don't have an account yet?
            </div>

            <!-- Register Link -->
            <div class="register-section">
                <a href="register.php" class="register-link">
                    Create New Account
                </a>
            </div>

            <!-- Footer -->
            <div class="login-footer">
                <p>Campaner State University - Cebu Campus</p>
            </div>
        </div>
    </div>
</body>
</html>