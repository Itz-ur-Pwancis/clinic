<?php
session_start();

// Check if user is logged in as physician
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'physician') {
    header('Location: login.html');
    exit;
}

$userName = $_SESSION['user_name'];
$userId = $_SESSION['user_id'];

// Database connection
require_once 'db_connection.php';

// Get dashboard statistics
$pdo = getDBConnection();

if ($pdo) {
    // 1. Pending Medical Clearance count
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM medical_clearance WHERE status = 'pending'");
    $pendingClearanceCount = $stmt->fetch()['count'];
    
    // 2. Need Diagnosis count - triage records without diagnosis
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM triage_records WHERE id NOT IN (SELECT COALESCE(triage_id, 0) FROM medical_records WHERE triage_id IS NOT NULL)");
    $needDiagnosisCount = $stmt->fetch()['count'];
    
    // 3. Completed Today - medical records created today
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM medical_records WHERE DATE(created_at) = CURDATE()");
    $completedTodayCount = $stmt->fetch()['count'];
    
    // 4. Patients This Week - triage records from current week
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM triage_records WHERE YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)");
    $patientsThisWeekCount = $stmt->fetch()['count'];
    
    // Get pending clearances for table
    $stmt = $pdo->query("SELECT * FROM medical_clearance WHERE status = 'pending' ORDER BY created_at DESC LIMIT 5");
    $pendingClearances = $stmt->fetchAll();
    
    // Get patients needing diagnosis (triage without medical record)
    $stmt = $pdo->query("SELECT t.* FROM triage_records t LEFT JOIN medical_records m ON t.id = m.triage_id WHERE m.id IS NULL ORDER BY t.created_at DESC LIMIT 5");
    $pendingDiagnoses = $stmt->fetchAll();
} else {
    // Fallback values if database connection fails
    $pendingClearanceCount = 0;
    $needDiagnosisCount = 0;
    $completedTodayCount = 0;
    $patientsThisWeekCount = 0;
    $pendingClearances = [];
    $pendingDiagnoses = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BCP Clinic - Physician Dashboard</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background-color: #f3f4f6;
        }

        .container {
            display: flex;
            width: 100%;
        }

        .sidebar {
            width: 260px;
            background-color: #0b1a4a;
            color: white;
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100vh;
            left: 0;
            top: 0;
            z-index: 1000;
            transition: transform 0.3s ease;
        }

        .sidebar.collapsed {
            transform: translateX(-260px);
        }

        .logo-section {
            padding: 20px 24px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .logo-img {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #1c33cc, #8b5cf6);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            font-size: 24px;
        }

        .logo-text {
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 1px;
        }

        .logo-subtext {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 2px;
            color: #14b8a6;
            margin-top: 2px;
        }

        .menu {
            list-style: none;
            padding: 16px;
            flex-grow: 1;
        }

        .menu li {
            margin-bottom: 4px;
        }

        .menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .menu a i {
            width: 20px;
            text-align: center;
            font-size: 16px;
        }

        .menu a:hover {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
            transform: translateX(4px);
        }

        .menu a.active {
            background: linear-gradient(135deg, #1c33cc, #8b5cf6);
            color: white;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .sign-out {
            padding: 16px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sign-out button {
            background-color: rgba(239, 68, 68, 0.2);
            color: #fca5a5;
            border: 1px solid rgba(239, 68, 68, 0.3);
            padding: 12px 16px;
            border-radius: 10px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .sign-out button:hover {
            background-color: #ef4444;
            color: white;
            border-color: #ef4444;
        }

        .main {
            flex-grow: 1;
            margin-left: 260px;
            display: flex;
            flex-direction: column;
            transition: margin-left 0.3s ease;
        }

        .main.shifted {
            margin-left: 0;
        }

        .top-header {
            background-color: white;
            padding: 16px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .header-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #8b5cf6, #1c33cc);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
        }

        .page-title {
            font-size: 20px;
            font-weight: 700;
            color: #0b1a4a;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 24px;
        }

        .notification-bell {
            position: relative;
            cursor: pointer;
            font-size: 20px;
            color: #6b7280;
            transition: color 0.3s;
        }

        .notification-bell:hover {
            color: #8b5cf6;
        }

        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            width: 18px;
            height: 18px;
            background-color: #ef4444;
            color: white;
            font-size: 10px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .user-info {
            text-align: right;
        }

        .user-name {
            font-weight: 600;
            color: #1f2937;
            font-size: 14px;
        }

        .user-role {
            color: #14b8a6;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .user-role::before {
            content: '';
            width: 8px;
            height: 8px;
            background-color: #10b981;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .content {
            padding: 24px;
            flex-grow: 1;
        }

        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, #0b1a4a 0%, #1c33cc 100%);
            color: white;
            padding: 24px;
            border-radius: 16px;
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .welcome-text h2 {
            font-size: 24px;
            margin-bottom: 4px;
        }

        .welcome-text p {
            opacity: 0.8;
            font-size: 14px;
        }

        .welcome-badge {
            background: rgba(255, 255, 255, 0.2);
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
            display: flex;
            align-items: center;
            gap: 16px;
            transition: all 0.3s ease;
            border-left: 4px solid #8b5cf6;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
        }

        .stat-card.danger { border-left-color: #ef4444; }
        .stat-card.warning { border-left-color: #f59e0b; }
        .stat-card.success { border-left-color: #10b981; }
        .stat-card.info { border-left-color: #3b82f6; }
        .stat-card.primary { border-left-color: #8b5cf6; }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: white;
        }

        .stat-icon.danger { background: linear-gradient(135deg, #f87171, #ef4444); }
        .stat-icon.warning { background: linear-gradient(135deg, #fbbf24, #f59e0b); }
        .stat-icon.success { background: linear-gradient(135deg, #34d399, #10b981); }
        .stat-icon.info { background: linear-gradient(135deg, #60a5fa, #3b82f6); }
        .stat-icon.primary { background: linear-gradient(135deg, #a78bfa, #8b5cf6); }

        .stat-content {
            flex: 1;
        }

        .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: #1f2937;
            line-height: 1;
        }

        .stat-label {
            font-size: 13px;
            color: #6b7280;
            margin-top: 4px;
        }

        .stat-link {
            font-size: 12px;
            color: #8b5cf6;
            text-decoration: none;
            margin-top: 4px;
            display: block;
        }

        .stat-link:hover {
            text-decoration: underline;
        }

        /* Cards */
        .card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
            padding: 24px;
            margin-bottom: 24px;
            transition: all 0.3s ease;
        }

        .card:hover {
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 16px;
            border-bottom: 1px solid #e5e7eb;
        }

        .card-title {
            font-size: 18px;
            font-weight: 700;
            color: #0b1a4a;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Grid Layout */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
        }

        /* Table */
        .table-container {
            overflow-x: auto;
        }

        .search-input {
            padding: 10px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
            width: 200px;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th {
            text-align: left;
            padding: 14px 16px;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6b7280;
            font-weight: 600;
            background-color: #f9fafb;
            border-bottom: 2px solid #e5e7eb;
        }

        .table td {
            padding: 16px;
            border-bottom: 1px solid #f3f4f6;
            font-size: 14px;
        }

        .table tbody tr {
            transition: all 0.3s ease;
        }

        .table tbody tr:hover {
            background-color: #f9fafb;
        }

        .status-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-badge.pending {
            background-color: #fee2e2;
            color: #dc2626;
        }

        .status-badge.approved {
            background-color: #d1fae5;
            color: #059669;
        }

        .status-badge.diagnosed {
            background-color: #dbeafe;
            color: #2563eb;
        }

        .action-btn {
            padding: 8px 14px;
            border: none;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .action-btn.primary {
            background: #8b5cf6;
            color: white;
        }

        .action-btn.primary:hover {
            background: #7c3aed;
        }

        .action-btn.success {
            background: #10b981;
            color: white;
        }

        .action-btn.success:hover {
            background: #059669;
        }

        /* Clearance Card */
        .clearance-card {
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            color: white;
            text-align: center;
            padding: 24px;
        }

        .clearance-number {
            font-size: 48px;
            font-weight: 700;
            margin: 16px 0;
        }

        .clearance-subtitle {
            font-size: 14px;
            opacity: 0.9;
            margin-bottom: 16px;
        }

        .clearance-btn {
            background: white;
            color: #3b82f6;
            border: none;
            padding: 12px 24px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .clearance-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        .quick-action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            padding: 20px;
            background: #f9fafb;
            border: 2px solid transparent;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .quick-action-btn:hover {
            border-color: #8b5cf6;
            background: white;
        }

        .quick-action-btn i {
            font-size: 24px;
            color: #8b5cf6;
        }

        .quick-action-btn span {
            font-size: 13px;
            font-weight: 600;
            color: #374151;
        }

        /* Hamburger */
        .hamburger {
            display: none;
            position: fixed;
            top: 16px;
            left: 16px;
            z-index: 1001;
            background-color: #0b1a4a;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 10px;
            cursor: pointer;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 1024px) {
            .sidebar {
                transform: translateX(-260px);
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main {
                margin-left: 0;
            }

            .hamburger {
                display: block;
            }
        }

        @media (max-width: 768px) {
            .content {
                padding: 16px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .welcome-banner {
                flex-direction: column;
                text-align: center;
                gap: 16px;
            }

            .quick-actions {
                grid-template-columns: 1fr;
            }
        }

        /* Animations */
        .fade-in {
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <button class="hamburger" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>
    
    <div class="container">
        <nav class="sidebar" id="sidebar">
            <div class="logo-section">
                <div class="logo-img">
                    <i class="fas fa-hospital-user"></i>
                </div>
                <div class="logo-text">BCP CLINIC</div>
                <div class="logo-subtext">Physician Portal</div>
            </div>
            
            <ul class="menu">
                <li><a href="#" class="active" onclick="setActive(this)">
                    <i class="fas fa-th-large"></i>
                    Dashboard
                </a></li>
                <li><a href="student_record.php" onclick="setActive(this)">
                    <i class="fas fa-user-graduate"></i>
                    Student Records
                </a></li>
                <li><a href="smart_triage.php" onclick="setActive(this)">
                    <i class="fas fa-stethoscope"></i>
                    Consultation/Triage
                </a></li>
                <li><a href="medicine_inventory.php" onclick="setActive(this)">
                    <i class="fas fa-pills"></i>
                    Inventory
                </a></li>
                <li><a href="medical_clearance.php" onclick="setActive(this)">
                    <i class="fas fa-file-medical-alt"></i>
                    Medical Clearance
                </a></li>
                <li><a href="analytics.php" onclick="setActive(this)">
                    <i class="fas fa-chart-line"></i>
                    Analytics
                </a></li>
            </ul>
            
            <div class="sign-out">
                <button onclick="signOut()">
                    <i class="fas fa-sign-out-alt"></i>
                    Sign Out
                </button>
            </div>
        </nav>

        <main class="main" id="main">
            <header class="top-header">
                <div class="header-left">
                    <div class="header-icon">
                        <i class="fas fa-user-md"></i>
                    </div>
                    <span class="page-title">PHYSICIAN DASHBOARD</span>
                </div>
                
                <div class="header-right">
                    <div class="notification-bell">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge">3</span>
                    </div>
                    
                    <div class="user-info">
                        <div class="user-name"><?php echo htmlspecialchars($userName); ?></div>
                        <div class="user-role">Physician</div>
                    </div>
                </div>
            </header>

            <div class="content">
                <!-- Welcome Banner -->
                <div class="welcome-banner fade-in">
                    <div class="welcome-text">
                        <h2>Welcome, Dr. <?php echo explode(' ', $userName)[1] ?? $userName; ?></h2>
                        <p>You have pending tasks that require your attention</p>
                    </div>
                    <div class="welcome-badge">
                        <i class="fas fa-user-md"></i>
                        Physician Access
                    </div>
                </div>

                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card danger fade-in" style="animation-delay: 0.1s">
                        <div class="stat-icon danger">
                            <i class="fas fa-file-signature"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value" id="pendingClearanceCount"><?php echo str_pad($pendingClearanceCount, 2, '0', STR_PAD_LEFT); ?></div>
                            <div class="stat-label">Pending Medical Clearance</div>
                            <a href="medical_clearance.php" class="stat-link">View All</a>
                        </div>
                    </div>
                    
                    <div class="stat-card warning fade-in" style="animation-delay: 0.2s">
                        <div class="stat-icon warning">
                            <i class="fas fa-user-injured"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value" id="pendingDiagnosisCount"><?php echo str_pad($needDiagnosisCount, 2, '0', STR_PAD_LEFT); ?></div>
                            <div class="stat-label">Need Diagnosis</div>
                            <a href="smart_triage.php" class="stat-link">View All</a>
                        </div>
                    </div>
                    
                    <div class="stat-card primary fade-in" style="animation-delay: 0.3s">
                        <div class="stat-icon primary">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value"><?php echo str_pad($completedTodayCount, 2, '0', STR_PAD_LEFT); ?></div>
                            <div class="stat-label">Completed Today</div>
                        </div>
                    </div>
                    
                    <div class="stat-card success fade-in" style="animation-delay: 0.4s">
                        <div class="stat-icon success">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value"><?php echo str_pad($patientsThisWeekCount, 2, '0', STR_PAD_LEFT); ?></div>
                            <div class="stat-label">Patients This Week</div>
                        </div>
                    </div>
                </div>

                <div class="dashboard-grid">
                    <!-- Left Column -->
                    <div class="left-column">
                        <!-- Pending Clearances -->
                        <div class="card fade-in">
                            <div class="card-header">
                                <div class="card-title">
                                    <i class="fas fa-file-signature" style="color: #8b5cf6; margin-right: 8px;"></i>
                                    Pending Medical Clearances
                                </div>
                                <a href="medical_clearance.php" class="action-btn primary">View All</a>
                            </div>
                            
                            <div class="table-container">
                                <table class="table" id="clearanceTable">
                                    <thead>
                                        <tr>
                                            <th>Student ID</th>
                                            <th>Name</th>
                                            <th>Purpose</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (count($pendingClearances) > 0): ?>
                                            <?php foreach ($pendingClearances as $clearance): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($clearance['student_id']); ?></td>
                                                    <td><strong><?php echo htmlspecialchars($clearance['student_name']); ?></strong></td>
                                                    <td><?php echo htmlspecialchars($clearance['purpose']); ?></td>
                                                    <td><span class="status-badge pending">Pending</span></td>
                                                    <td><button class="action-btn success" onclick="approveClearance(this)"><i class="fas fa-check"></i> Approve</button></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" style="text-align: center; color: #6b7280;">No pending clearances</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Patients Needing Diagnosis -->
                        <div class="card fade-in">
                            <div class="card-header">
                                <div class="card-title">
                                    <i class="fas fa-stethoscope" style="color: #f59e0b; margin-right: 8px;"></i>
                                    Patients Needing Diagnosis
                                </div>
                                <a href="smart_triage.php" class="action-btn primary">Go to Triage</a>
                            </div>
                            
                            <div class="table-container">
                                <table class="table" id="diagnosisTable">
                                    <thead>
                                        <tr>
                                            <th>Student ID</th>
                                            <th>Name</th>
                                            <th>Complaint</th>
                                            <th>Priority</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (count($pendingDiagnoses) > 0): ?>
                                            <?php foreach ($pendingDiagnoses as $diagnosis): ?>
                                                <?php 
                                                    $priorityClass = '';
                                                    $priorityText = '';
                                                    switch($diagnosis['triage_level']) {
                                                        case 'emergency':
                                                            $priorityClass = 'pending';
                                                            $priorityText = 'Critical';
                                                            break;
                                                        case 'urgent':
                                                            $priorityClass = 'pending';
                                                            $priorityText = 'Urgent';
                                                            break;
                                                        default:
                                                            $priorityClass = 'diagnosed';
                                                            $priorityText = 'Stable';
                                                    }
                                                ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($diagnosis['student_id']); ?></td>
                                                    <td><strong><?php echo htmlspecialchars($diagnosis['student_name']); ?></strong></td>
                                                    <td><?php echo htmlspecialchars($diagnosis['complaint']); ?></td>
                                                    <td><span class="status-badge <?php echo $priorityClass; ?>"><?php echo $priorityText; ?></span></td>
                                                    <td><button class="action-btn primary" onclick="addDiagnosis('<?php echo htmlspecialchars($diagnosis['student_name']); ?>')"><i class="fas fa-notes-medical"></i> Diagnose</button></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" style="text-align: center; color: #6b7280;">No patients need diagnosis</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column -->
                    <div class="right-column">
                        <!-- Quick Actions -->
                        <div class="card">
                            <div class="card-header">
                                <div class="card-title">
                                    <i class="fas fa-bolt" style="color: #8b5cf6; margin-right: 8px;"></i>
                                    Quick Actions
                                </div>
                            </div>
                            
                            <div class="quick-actions">
                                <a href="medical_clearance.php" class="quick-action-btn">
                                    <i class="fas fa-file-signature"></i>
                                    <span>Review Clearance</span>
                                </a>
                                <a href="smart_triage.php" class="quick-action-btn">
                                    <i class="fas fa-stethoscope"></i>
                                    <span>Add Diagnosis</span>
                                </a>
                                <a href="student_record.php" class="quick-action-btn">
                                    <i class="fas fa-user-graduate"></i>
                                    <span>View Records</span>
                                </a>
                                <a href="analytics.php" class="quick-action-btn">
                                    <i class="fas fa-chart-bar"></i>
                                    <span>View Analytics</span>
                                </a>
                            </div>
                        </div>

                        <!-- Medical Clearance Summary -->
                        <div class="card clearance-card">
                            <i class="fas fa-file-medical" style="font-size: 32px; opacity: 0.9;"></i>
                            <h3>Medical Clearance</h3>
                            <div class="clearance-number" id="clearanceNumber"><?php echo $pendingClearanceCount; ?></div>
                            <div class="clearance-subtitle">Pending approvals</div>
                            <button class="clearance-btn" onclick="window.location.href='medical_clearance.php'">Review All</button>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Sidebar Toggle
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const main = document.getElementById('main');
            sidebar.classList.toggle('active');
            main.classList.toggle('shifted');
        }

        // Set Active Menu
        function setActive(element) {
            const links = document.querySelectorAll('.menu a');
            links.forEach(link => link.classList.remove('active'));
            element.classList.add('active');
        }

        // Sign Out
        function signOut() {
            if (confirm('Are you sure you want to sign out?')) {
                window.location.href = 'logout.php';
            }
        }

        // Approve Clearance
        function approveClearance(btn) {
            if (confirm('Approve this medical clearance request?')) {
                const row = btn.closest('tr');
                const statusCell = row.querySelector('.status-badge');
                statusCell.textContent = 'Approved';
                statusCell.className = 'status-badge approved';
                btn.remove();
                
                // Update counts
                updateCounts();
            }
        }

        // Add Diagnosis
        function addDiagnosis(name) {
            const diagnosis = prompt('Enter diagnosis for ' + name + ':');
            if (diagnosis) {
                alert('Diagnosis added successfully for ' + name);
                window.location.href = 'smart_triage.php';
            }
        }

        // Update Counts
        function updateCounts() {
            const clearanceTable = document.getElementById('clearanceTable');
            const pendingRows = clearanceTable.querySelectorAll('.status-badge.pending');
            const count = pendingRows.length;
            
            document.getElementById('pendingClearanceCount').textContent = count.toString().padStart(2, '0');
            document.getElementById('clearanceNumber').textContent = count;
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            updateCounts();
        });
    </script>
</body>
</html>

