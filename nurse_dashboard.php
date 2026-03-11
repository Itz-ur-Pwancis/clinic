<?php
session_start();

// Check if user is logged in as nurse
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'nurse') {
    header('Location: login.html');
    exit;
}

$userName = $_SESSION['user_name'];
$userId = $_SESSION['user_id'];

// Database connection
$host = 'localhost';
$db   = 'bcp_clinic';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    throw new \PDOException($e->getMessage(), (int)$e->getCode());
}

// Get today's date
$today = date('Y-m-d');

// Get Emergency Cases (today)
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM triage_records WHERE triage_level = 'emergency' AND DATE(created_at) = ?");
$stmt->execute([$today]);
$emergencyCases = $stmt->fetch()['count'];

// Get Urgent Cases (today)
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM triage_records WHERE triage_level = 'urgent' AND DATE(created_at) = ?");
$stmt->execute([$today]);
$urgentCases = $stmt->fetch()['count'];

// Calculate Referral Rate (percentage of hospital transfers from total incidents this month)
$stmt = $pdo->query("SELECT 
    COUNT(*) as total_incidents,
    SUM(hospital_transfer) as transfers 
    FROM health_incidents 
    WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
$result = $stmt->fetch();
$referralRate = ($result['total_incidents'] > 0) ? round(($result['transfers'] / $result['total_incidents']) * 100, 1) : 0;

// Get Expiry Alert (<30 days)
$stmt = $pdo->query("SELECT COUNT(*) as count FROM medicines WHERE expiry_date IS NOT NULL AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) AND expiry_date >= CURDATE()");
$expiryAlert = $stmt->fetch()['count'];

// Get Active Patient Queue from triage_records
$stmt = $pdo->query("SELECT * FROM triage_records ORDER BY 
    CASE triage_level 
        WHEN 'emergency' THEN 1 
        WHEN 'urgent' THEN 2 
        WHEN 'stable' THEN 3 
    END, 
    created_at DESC");
$patientQueue = $stmt->fetchAll();

// Get Recent Incident Reports from health_incidents
$stmt = $pdo->query("SELECT * FROM health_incidents ORDER BY created_at DESC LIMIT 5");
$recentIncidents = $stmt->fetchAll();

// Get Pharmacy Inventory from medicines (top 5 items sorted by quantity ascending to show low stock first)
$stmt = $pdo->query("SELECT * FROM medicines ORDER BY quantity ASC LIMIT 5");
$medicines = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BCP Clinic - Nurse Dashboard</title>
    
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
            background: linear-gradient(135deg, #059669 0%, #10b981 100%);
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
        .stat-card.teal { border-left-color: #14b8a6; }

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
        .stat-icon.teal { background: linear-gradient(135deg, #2dd4bf, #14b8a6); }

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

        .vital-badge {
            background-color: #fef3c7;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            color: #d97706;
        }

        .status-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-badge.critical {
            background-color: #fee2e2;
            color: #dc2626;
        }

        .status-badge.urgent {
            background-color: #fef3c7;
            color: #d97706;
        }

        .status-badge.stable {
            background-color: #d1fae5;
            color: #059669;
        }

        .status-badge.pending {
            background-color: #fee2e2;
            color: #dc2626;
        }

        .status-badge.approved {
            background-color: #d1fae5;
            color: #059669;
        }

        .action-link {
            color: #3b82f6;
            cursor: pointer;
            text-decoration: underline;
            font-weight: 500;
            transition: color 0.3s;
        }

        .action-link:hover {
            color: #1d4ed8;
        }

        /* Incident */
        .incident-item {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 16px;
            background: #f9fafb;
            border-radius: 12px;
            margin-bottom: 12px;
            transition: all 0.3s ease;
        }

        .incident-item:hover {
            background: #f3f4f6;
            transform: translateX(4px);
        }

        .incident-icon {
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, #fecaca, #ef4444);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
        }

        .incident-content {
            flex: 1;
        }

        .incident-title {
            font-weight: 600;
            color: #1f2937;
            font-size: 14px;
        }

        .incident-meta {
            font-size: 12px;
            color: #6b7280;
            margin-top: 4px;
        }

        /* Pharmacy */
        .pharmacy-item {
            padding: 16px;
            background: #f9fafb;
            border-radius: 12px;
            margin-bottom: 12px;
        }

        .pharmacy-item-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }

        .pharmacy-item-name {
            font-weight: 600;
            color: #1f2937;
        }

        .stock-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .stock-badge.low {
            background-color: #fee2e2;
            color: #dc2626;
        }

        .stock-badge.good {
            background-color: #d1fae5;
            color: #059669;
        }

        .pharmacy-item-category {
            font-size: 12px;
            color: #6b7280;
        }

        .restock-btn {
            width: 100%;
            padding: 12px;
            background: #0b1a4a;
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 16px;
        }

        .restock-btn:hover {
            background: #1c33cc;
        }

        /* Clearance Card */
        .clearance-card {
            background: linear-gradient(135deg, #14b8a6, #059669);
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
            color: #059669;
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
            text-decoration: none;
        }

        .quick-action-btn:hover {
            border-color: #14b8a6;
            background: white;
        }

        .quick-action-btn i {
            font-size: 24px;
            color: #14b8a6;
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
                <div class="logo-subtext">Nurse Portal</div>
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
                    Smart Triage
                </a></li>
                <li><a href="medicine_inventory.php" onclick="setActive(this)">
                    <i class="fas fa-pills"></i>
                    Medicine Inventory
                </a></li>
                <li><a href="medical_clearance.php" onclick="setActive(this)">
                    <i class="fas fa-file-medical-alt"></i>
                    Medical Clearance
                </a></li>
                <li><a href="analytics.php" onclick="setActive(this)">
                    <i class="fas fa-chart-line"></i>
                    Detailed Analytics
                </a></li>
                <li><a href="health_incident.php" onclick="setActive(this)">
                    <i class="fas fa-exclamation-triangle"></i>
                    Health Incident
                </a></li>
                <li><a href="clinic_staff.php" onclick="setActive(this)">
                    <i class="fas fa-user-md"></i>
                    Clinic Staff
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
                        <i class="fas fa-user-nurse"></i>
                    </div>
                    <span class="page-title">NURSE DASHBOARD</span>
                </div>
                
                <div class="header-right">
                    <div class="notification-bell">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge">3</span>
                    </div>
                    
                    <div class="user-info">
                        <div class="user-name"><?php echo htmlspecialchars($userName); ?></div>
                        <div class="user-role">Station 01 Online</div>
                    </div>
                </div>
            </header>

            <div class="content">
                <!-- Welcome Banner -->
                <div class="welcome-banner fade-in">
                    <div class="welcome-text">
                        <h2>Welcome, <?php echo explode(' ', $userName)[0] ?? $userName; ?></h2>
                        <p>Here's what's happening at the clinic today</p>
                    </div>
                    <div class="welcome-badge">
                        <i class="fas fa-user-nurse"></i>
                        Nurse Access
                    </div>
                </div>

                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card danger fade-in" style="animation-delay: 0.1s">
                        <div class="stat-icon danger">
                            <i class="fas fa-exclamation-circle"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value"><?php echo $emergencyCases; ?></div>
                            <div class="stat-label">Emergency Cases</div>
                        </div>
                    </div>
                    
                    <div class="stat-card warning fade-in" style="animation-delay: 0.2s">
                        <div class="stat-icon warning">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value"><?php echo $urgentCases; ?></div>
                            <div class="stat-label">Urgent Cases</div>
                        </div>
                    </div>
                    
                    <div class="stat-card teal fade-in" style="animation-delay: 0.3s">
                        <div class="stat-icon teal">
                            <i class="fas fa-ambulance"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value"><?php echo $referralRate; ?>%</div>
                            <div class="stat-label">Referral Rate</div>
                        </div>
                    </div>
                    
                    <div class="stat-card danger fade-in" style="animation-delay: 0.4s">
                        <div class="stat-icon danger">
                            <i class="fas fa-calendar-exclamation"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value"><?php echo $expiryAlert; ?></div>
                            <div class="stat-label">Expiry Alert (<30 days)</div>
                        </div>
                    </div>
                </div>

                <div class="dashboard-grid">
                    <!-- Left Column -->
                    <div class="left-column">
                        <!-- Patient Queue -->
                        <div class="card fade-in">
                            <div class="card-header">
                                <div class="card-title">
                                    <i class="fas fa-users" style="color: #8b5cf6; margin-right: 8px;"></i>
                                    Active Patient Queue
                                </div>
                                <input type="text" class="search-input" placeholder="Search patient..." 
                                       onkeyup="filterTable()">
                            </div>
                            
                            <div class="table-container">
                                <table class="table" id="patientTable">
                                    <thead>
                                        <tr>
                                            <th>Student ID</th>
                                            <th>Name</th>
                                            <th>Reason/Diagnosis</th>
                                            <th>Vital Sign</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($patientQueue)): ?>
                                            <?php foreach ($patientQueue as $patient): ?>
                                                <?php 
                                                // Determine status badge class based on triage level
                                                $statusClass = '';
                                                $statusText = '';
                                                switch($patient['triage_level']) {
                                                    case 'emergency':
                                                        $statusClass = 'critical';
                                                        $statusText = 'Critical';
                                                        break;
                                                    case 'urgent':
                                                        $statusClass = 'urgent';
                                                        $statusText = 'Urgent';
                                                        break;
                                                    case 'stable':
                                                        $statusClass = 'stable';
                                                        $statusText = 'Stable';
                                                        break;
                                                }
                                                
                                                // Style for emergency complaints
                                                $complaintStyle = ($patient['triage_level'] === 'emergency') ? 'color: #dc2626; font-weight: 500;' : '';
                                                ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($patient['student_id']); ?></td>
                                                    <td><strong><?php echo htmlspecialchars($patient['student_name']); ?></strong></td>
                                                    <td style="<?php echo $complaintStyle; ?>"><?php echo htmlspecialchars($patient['complaint']); ?></td>
                                                    <td><span class="vital-badge"><?php echo htmlspecialchars($patient['temperature']); ?>°C | Pain: <?php echo htmlspecialchars($patient['pain_scale']); ?>/10</span></td>
                                                    <td><span class="status-badge <?php echo $statusClass; ?>"><?php echo $statusText; ?></span></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" style="text-align: center; padding: 20px; color: #6b7280;">No patients in queue</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Recent Incidents -->
                        <div class="card">
                            <div class="card-header">
                                <div class="card-title">
                                    <i class="fas fa-incident" style="color: #ef4444; margin-right: 8px;"></i>
                                    Recent Incident Reports
                                </div>
                            </div>
                            
                            <?php if (!empty($recentIncidents)): ?>
                                <?php foreach ($recentIncidents as $incident): ?>
                                    <?php 
                                    // Format the date
                                    $incidentDate = new DateTime($incident['created_at']);
                                    $formattedDate = $incidentDate->format('M j, Y');
                                    
                                    // Determine icon based on incident type
                                    $iconClass = 'fa-exclamation-circle';
                                    $iconStyle = '';
                                    if (stripos($incident['incident_type'], 'sports') !== false || stripos($incident['incident_type'], 'injury') !== false) {
                                        $iconClass = 'fa-basketball';
                                    } elseif (stripos($incident['incident_type'], 'fever') !== false || stripos($incident['incident_type'], 'temperature') !== false) {
                                        $iconClass = 'fa-thermometer-half';
                                        $iconStyle = 'background: linear-gradient(135deg, #fbbf24, #f59e0b);';
                                    } elseif (stripos($incident['incident_type'], 'seizure') !== false) {
                                        $iconClass = 'fa-user-injured';
                                    }
                                    ?>
                                    <div class="incident-item">
                                        <div class="incident-icon" style="<?php echo $iconStyle; ?>">
                                            <i class="fas <?php echo $iconClass; ?>"></i>
                                        </div>
                                        <div class="incident-content">
                                            <div class="incident-title"><?php echo htmlspecialchars($incident['incident_type']); ?></div>
                                            <div class="incident-meta"><?php echo $formattedDate; ?> | ID: <?php echo htmlspecialchars($incident['student_id']); ?> | <?php echo htmlspecialchars($incident['student_name']); ?></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="incident-item">
                                    <div class="incident-content">
                                        <div class="incident-title" style="color: #6b7280;">No recent incidents</div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Right Column -->
                    <div class="right-column">
                        <!-- Quick Actions -->
                        

                        <!-- Pharmacy Inventory -->
                        <div class="card">
                            <div class="card-header">
                                <div class="card-title">
                                    <i class="fas fa-pills" style="color: #8b5cf6; margin-right: 8px;"></i>
                                    Medicine Inventory
                                </div>
                            </div>
                            
                            <?php if (!empty($medicines)): ?>
                                <?php foreach ($medicines as $med): ?>
                                    <?php 
                                    // Determine stock status
                                    $stockClass = ($med['quantity'] <= $med['min_stock']) ? 'low' : 'good';
                                    $stockText = ($med['quantity'] <= $med['min_stock']) ? 'Low Stock' : 'In Stock';
                                    ?>
                                    <div class="pharmacy-item">
                                        <div class="pharmacy-item-header">
                                            <span class="pharmacy-item-name"><?php echo htmlspecialchars($med['medicine_name']); ?></span>
                                            <span class="stock-badge <?php echo $stockClass; ?>"><?php echo $stockText; ?></span>
                                        </div>
                                        <div class="pharmacy-item-category"><?php echo htmlspecialchars($med['category']); ?> | Qty: <?php echo htmlspecialchars($med['quantity']); ?></div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="pharmacy-item">
                                    <div class="pharmacy-item-header">
                                        <span class="pharmacy-item-name" style="color: #6b7280;">No medicines in inventory</span>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <button class="restock-btn">
                                <i class="fas fa-boxes"></i><a href="medicine_inventory.php" style="color: white; text-decoration: none; margin-left: 8px;">Restock Medicines</a>
                            </button>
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

        // Filter Table
        function filterTable() {
            const input = document.querySelector('.search-input');
            const filter = input.value.toUpperCase();
            const table = document.getElementById('patientTable');
            const rows = table.getElementsByTagName('tr');

            for (let i = 1; i < rows.length; i++) {
                const cells = rows[i].getElementsByTagName('td');
                let match = false;
                
                for (let j = 0; j < cells.length; j++) {
                    if (cells[j].innerText.toUpperCase().indexOf(filter) > -1) {
                        match = true;
                        break;
                    }
                }
                rows[i].style.display = match ? '' : 'none';
            }
        }

        // Process Record
        function processRecord(name) {
            alert('Processing record for: ' + name);
        }

        // Restock Medicine
        function restockMedicine() {
            alert('Opening restock form...');
        }
    </script>
</body>
</html>

