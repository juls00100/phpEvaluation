<?php
include 'db.php';
session_start();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academic Evaluation System</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
        /* This only affects index.php */
        background: linear-gradient(rgba(0, 33, 71, 0.75), rgba(0, 33, 71, 0.75)), 
                    url('images/bg3.jpg') no-repeat center center fixed !important;
        background-size: cover !important;
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        min-height: 100vh;
        font-family: 'Calibri', 'Arial', sans-serif;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

        .container {
            max-width: 1200px;
            width: 100%;
        }

        /* Header Section */
        header {
            text-align: center;
            margin-bottom: 60px;
            animation: fadeInDown 0.8s ease;
        }

        .logo-section {
            margin-bottom: 30px;
        }

        .logo-icon {
            font-size: 4rem;
            margin-bottom: 15px;
        }

        header h1 {
            font-size: 3rem;
            color: #C5B358;
            font-weight: bold;
            margin-bottom: 10px;
            letter-spacing: 1px;
        }

        header .tagline {
            font-size: 1.3rem;
            color: rgba(255, 255, 255, 0.7);
            font-weight: 300;
            letter-spacing: 2px;
        }

        header .description {
            font-size: 1rem;
            color: rgba(255, 255, 255, 0.6);
            margin-top: 15px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        /* Features Grid */
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 60px;
        }

        .feature {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(197, 179, 88, 0.3);
            border-radius: 15px;
            padding: 35px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
            backdrop-filter: blur(10px);
        }

        .feature:hover {
            background: rgba(255, 255, 255, 0.12);
            border-color: #C5B358;
            transform: translateY(-10px);
            box-shadow: 0 10px 30px rgba(197, 179, 88, 0.2);
        }

        .feature-icon {
            font-size: 3rem;
            margin-bottom: 15px;
        }

        .feature h3 {
            color: #C5B358;
            font-size: 1.5rem;
            margin-bottom: 12px;
            font-weight: bold;
        }

        .feature p {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.95rem;
            line-height: 1.6;
        }

        /* Button Group */
        .button-group {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
            margin-bottom: 40px;
        }

        .btn-a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 16px 40px;
            border: none;
            border-radius: 10px;
            font-weight: bold;
            font-size: 1.05rem;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s ease;
            min-width: 180px;
            letter-spacing: 0.5px;
        }

        .btn-login {
            background: #C5B358;
            color: #002147;
        }

        .btn-login:hover {
            background: #dfc851;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(197, 179, 88, 0.4);
        }

        .btn-register {
            background: rgba(255, 255, 255, 0.15);
            color: #C5B358;
            border: 2px solid #C5B358;
        }

        .btn-register:hover {
            background: rgba(197, 179, 88, 0.2);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(197, 179, 88, 0.3);
        }

        /* Stats Section */
        .stats-section {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(197, 179, 88, 0.3);
            border-radius: 15px;
            padding: 40px;
            margin-top: 60px;
            backdrop-filter: blur(10px);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
            text-align: center;
        }

        .stat-item h4 {
            color: #C5B358;
            font-size: 2rem;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .stat-item p {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.95rem;
        }

        /* Footer */
        footer {
            text-align: center;
            margin-top: 60px;
            padding-top: 30px;
            border-top: 1px solid rgba(197, 179, 88, 0.3);
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.9rem;
        }

        /* Animations */
        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .features-grid {
            animation: fadeInUp 0.8s ease 0.2s backwards;
        }

        .button-group {
            animation: fadeInUp 0.8s ease 0.4s backwards;
        }

        .stats-section {
            animation: fadeInUp 0.8s ease 0.6s backwards;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            header h1 {
                font-size: 2rem;
            }

            header .tagline {
                font-size: 1rem;
            }

            .features-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .feature {
                padding: 25px;
            }

            .button-group {
                flex-direction: column;
                gap: 12px;
            }

            .btn-a {
                width: 100%;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            header h1 {
                font-size: 1.8rem;
            }

            .logo-icon {
                font-size: 3rem;
            }

            .feature h3 {
                font-size: 1.2rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Glow Effect */
        .glow {
            position: relative;
            overflow: hidden;
        }

        .glow::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(197, 179, 88, 0.1) 0%, transparent 70%);
            animation: glow 3s ease-in-out infinite;
        }

        @keyframes glow {
            0%, 100% {
                transform: translate(0, 0);
            }
            50% {
                transform: translate(50px, 50px);
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header Section -->
        <header>
            <div class="logo-section">
                <div class="logo-icon">🎓</div>
                <h1>Academic Evaluation System</h1>
                <p class="tagline">Elevating Education Through Feedback</p>
                <p class="description">A comprehensive platform for students, teachers, and administrators to manage academic evaluations efficiently and transparently.</p>
            </div>
        </header>

        <!-- Features Grid -->
        <div class="features-grid">
            <!-- Students Feature -->
            <div class="feature">
                <div class="feature-icon">👨‍🎓</div>
                <h3>For Students</h3>
                <p>
                    <strong>Track your progress</strong> through comprehensive evaluations. 
                    <strong>Submit honest feedback</strong> about your teachers and courses to help improve the learning experience.
                </p>
            </div>

            <!-- Teachers Feature -->
            <div class="feature">
                <div class="feature-icon">👨‍🏫</div>
                <h3>For Teachers</h3>
                <p>
                    <strong>Access detailed analytics</strong> of student evaluations. 
                    <strong>Monitor performance</strong> and gain insights to enhance teaching effectiveness.
                </p>
            </div>

            <!-- Admins Feature -->
            <div class="feature">
                <div class="feature-icon">⚙️</div>
                <h3>For Administrators</h3>
                <p>
                    <strong>Manage all system data</strong> with comprehensive oversight. 
                    <strong>Approve evaluations</strong> and maintain academic integrity across the institution.
                </p>
            </div>
        </div>

        <!-- Call to Action Buttons -->
        <div class="button-group">
            <a href="login.php" class="btn-a btn-login">Login to Your Account</a>
            <a href="register.php" class="btn-a btn-register">Create New Account</a>
        </div>

        <!-- Stats Section -->
        <div class="stats-section">
            <div class="stats-grid">
                <div class="stat-item">
                    <h4>100%</h4>
                    <p>Secure & Confidential</p>
                </div>
                <div class="stat-item">
                    <h4>Real-time</h4>
                    <p>Data Processing</p>
                </div>
                <div class="stat-item">
                    <h4>24/7</h4>
                    <p>System Availability</p>
                </div>
                <div class="stat-item">
                    <h4>Easy</h4>
                    <p>User Interface</p>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <footer>
            <p>&copy; 2026 Academic Evaluation System. All rights reserved. | Campaner State University - Cebu Campus</p>
        </footer>
    </div>
</body>
</html>