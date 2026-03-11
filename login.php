<?php
session_start();

// Include database connection and functions
require_once 'db_connection.php';
require_once 'db_functions.php';

// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'physician') {
        header('Location: physician_dashboard.php');
    } elseif ($_SESSION['role'] === 'nurse') {
        header('Location: nurse_dashboard.php');
    } else {
        header('Location: index.html');
    }
    exit;
}

$error = '';
$db_status = '';

// Check database connection
if (!isDBConnected()) {
    $db_status = 'Database connection failed. Please ensure the database is set up.';
} else {
    $db_status = 'Database connected successfully!';
}

// Process login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Validate inputs
    if (empty($username) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        // Check database connection first
        if (!isDBConnected()) {
            $error = 'Database connection failed. Please contact administrator.';
        } else {
            // Authenticate using database
            $user = authenticateUser($username, $password);
            
            if ($user) {
                // Set session variables - role is auto-detected from database
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];
                
                // Redirect based on role (auto-detected from database)
                if ($user['role'] === 'physician') {
                    header('Location: physician_dashboard.php');
                } elseif ($user['role'] === 'nurse') {
                    header('Location: nurse_dashboard.php');
                } else {
                    // For clinic_staff or any other role, redirect to index
                    header('Location: index.html');
                }
                exit;
            } else {
                $error = 'Invalid username or password.';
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
    <title>BCP Clinic - Login</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #0b1a4a 0%, #1c33cc 50%, #8b5cf6 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }

        /* Animated background shapes */
        body::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 60%);
            animation: rotate 20s linear infinite;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .login-container {
            display: flex;
            width: 900px;
            max-width: 100%;
            background: white;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            position: relative;
            z-index: 1;
        }

        /* Left Side - Branding */
        .login-brand {
            flex: 1;
            background: linear-gradient(135deg, #0b1a4a 0%, #1c33cc 100%);
            padding: 48px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .login-brand::after {
            content: '';
            position: absolute;
            bottom: -50px;
            right: -50px;
            width: 200px;
            height: 200px;
            background: rgba(139, 92, 246, 0.3);
            border-radius: 50%;
        }

        .brand-logo {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #8b5cf6, #a78bfa);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            margin-bottom: 24px;
            box-shadow: 0 10px 30px rgba(139, 92, 246, 0.4);
        }

        .brand-title {
            font-size: 36px;
            font-weight: 700;
            letter-spacing: 2px;
            margin-bottom: 8px;
        }

        .brand-subtitle {
            font-size: 16px;
            opacity: 0.8;
            margin-bottom: 32px;
        }

        .brand-features {
            list-style: none;
        }

        .brand-features li {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
            font-size: 14px;
            opacity: 0.9;
        }

        .brand-features li i {
            width: 24px;
            height: 24px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
        }

        /* Right Side - Login Form */
        .login-form {
            flex: 1;
            padding: 48px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-header {
            margin-bottom: 32px;
        }

        .form-title {
            font-size: 28px;
            font-weight: 700;
            color: #0b1a4a;
            margin-bottom: 8px;
        }

        .form-subtitle {
            color: #6b7280;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 16px;
            transition: color 0.3s;
        }

        .form-input {
            width: 100%;
            padding: 14px 16px 14px 48px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 15px;
            transition: all 0.3s;
            background: #f9fafb;
        }

        .form-input:focus {
            outline: none;
            border-color: #8b5cf6;
            background: white;
            box-shadow: 0 0 0 4px rgba(139, 92, 246, 0.1);
        }

        .form-input:focus + i {
            color: #8b5cf6;
        }

        .form-input::placeholder {
            color: #9ca3af;
        }

        .options-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            font-size: 13px;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #6b7280;
            cursor: pointer;
        }

        .remember-me input {
            width: 16px;
            height: 16px;
            accent-color: #8b5cf6;
        }

        .forgot-password {
            color: #8b5cf6;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }

        .forgot-password:hover {
            color: #7c3aed;
        }

        .login-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #1c33cc, #8b5cf6);
            border: none;
            border-radius: 12px;
            color: white;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 4px 14px rgba(28, 51,0.4);
     }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(28, 51, 204, 0.5);
        }

        .login-btn:active {
            transform: translateY(0);
        }

        /* Error Message */
        .error-message {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 12px;
            padding: 12px 16px;
            margin-bottom: 20px;
            color: #dc2626;
            font-size: 14px;
            display: none;
        }

        .error-message.show {
            display: block;
        }

        /* Demo credentials */
        .demo-credentials {
            margin-top: 24px;
            padding: 16px;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 12px;
            font-size: 12px;
            color: #166534;
        }

        .demo-credentials strong {
            display: block;
            margin-bottom: 8px;
        }

        .demo-credentials .cred-item {
            display: flex;
            justify-content: space-between;
            margin-top: 4px;
        }

        /* Alert Box */
        .alert-box {
            margin-top: 20px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 12px;
            padding: 16px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .alert-box i {
            color: #ef4444;
            font-size: 18px;
            margin-top: 2px;
        }

        .alert-content {
            flex: 1;
        }

        .alert-title {
            font-size: 13px;
            font-weight: 600;
            color: #dc2626;
            margin-bottom: 4px;
        }

        .alert-message {
            font-size: 13px;
            color: #7f1d1d;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .login-container {
                flex-direction: column;
            }

            .login-brand {
                padding: 32px;
                text-align: center;
            }

            .brand-features {
                display: none;
            }

            .login-form {
                padding: 32px;
            }

            .brand-title {
                font-size: 28px;
            }
        }
    </style>
</head>
<body>

<div class="login-container">
    <!-- Left Side - Branding -->
    <div class="login-brand">
        <div class="brand-logo">
            <i class="fas fa-hospital-user"></i>
        </div>
        <h1 class="brand-title">BCP CLINIC</h1>
        <p class="brand-subtitle">Clinic & Medical Services System</p>
        
        <ul class="brand-features">
            <li>
                <i class="fas fa-check"></i>
                <span>Smart Patient Triage System</span>
            </li>
            <li>
                <i class="fas fa-check"></i>
                <span>Digital Medical Records</span>
            </li>
            <li>
                <i class="fas fa-check"></i>
                <span>Real-time Inventory Management</span>
            </li>
            <li>
                <i class="fas fa-check"></i>
                <span>Comprehensive Analytics</span>
            </li>
        </ul>
    </div>

    <!-- Right Side - Login Form -->
    <div class="login-form">
        <div class="form-header">
            <h2 class="form-title">Welcome Back</h2>
            <p class="form-subtitle">Please sign in to access the clinic system</p>
        </div>

        <?php if ($error): ?>
        <div class="error-message show">
            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>

        <form id="loginForm" method="POST" action="login.php">
            <div class="form-group">
                <label class="form-label">Username</label>
                <div class="input-wrapper">
                    <input type="text" id="username" name="username" class="form-input" placeholder="Enter your username" required>
                    <i class="fas fa-user"></i>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <div class="input-wrapper">
                    <input type="password" id="password" name="password" class="form-input" placeholder="Enter your password" required>
                    <i class="fas fa-lock"></i>
                </div>
            </div>

            <div class="options-row">
                <label class="remember-me">
                    <input type="checkbox" id="remember">
                    <span>Remember me</span>
                </label>
                <a href="#" class="forgot-password">Forgot password?</a>
            </div>

            <button type="submit" class="login-btn">
                <i class="fas fa-sign-in-alt"></i>
                Sign In
            </button>
        </form>

        

        
    </div>
</div>

</body>
</html>

