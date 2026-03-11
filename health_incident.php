<?php
session_start();

// Include database connection and functions
require_once 'db_connection.php';
require_once 'db_functions.php';
require_once 'auth.php';

// Check if user is logged in
requireLogin();

// Get current user info
$userInfo = getUserInfo();

// Handle form submissions
$message = '';
$messageType = '';

// Add new incident
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $incidentData = [
        'incident_no' => $_POST['incident_no'] ?? '',
        'student_id' => $_POST['student_id'] ?? '',
        'student_name' => $_POST['student_name'] ?? '',
        'incident_type' => $_POST['incident_type'] ?? '',
        'temperature' => $_POST['temperature'] ?? null,
        'description' => $_POST['description'] ?? '',
        'action_taken' => $_POST['action_taken'] ?? '',
        'hospital_transfer' => isset($_POST['hospital_transfer']) ? 1 : 0,
        'reported_by' => $userInfo['name']
    ];
    
    if (addHealthIncident($incidentData)) {
        $message = 'Incident report submitted successfully!';
        $messageType = 'success';
    } else {
        $message = 'Error submitting incident report.';
        $messageType = 'error';
    }
}

// Get all incidents
$incidents = getAllHealthIncidents();

// Search functionality
$search = $_GET['search'] ?? '';
if ($search) {
    $incidents = searchHealthIncidents($search);
}

// Get next incident number
$nextIncidentNo = getNextIncidentNo();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BCP Clinic - Health Incident</title>
    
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

        .sidebar.collapsed, .sidebar.active {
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
            background: linear-gradient(135deg, #ef4444, #dc2626);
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

        /* Card */
        .card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
            padding: 24px;
            transition: all 0.3s ease;
        }

        .card:hover {
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
        }

        .card-title {
            font-size: 18px;
            font-weight: 700;
            color: #ef4444;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        /* Layout */
        .container-layout {
            display: grid;
            grid-template-columns: 65% 35%;
            gap: 24px;
        }

        /* Form */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .form-full {
            grid-column: span 2;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-label {
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-input, .form-textarea {
            padding: 14px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 14px;
            transition: all 0.3s ease;
            background-color: #f9fafb;
        }

        .form-input:focus, .form-textarea:focus {
            outline: none;
            border-color: #ef4444;
            background-color: white;
            box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.1);
        }

        .form-textarea {
            grid-column: span 2;
            min-height: 120px;
            resize: vertical;
        }

        .transfer-bar {
            grid-column: span 2;
            background: #fee2e2;
            padding: 16px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 600;
            color: #dc2626;
        }

        .transfer-bar input {
            width: 20px;
            height: 20px;
            accent-color: #ef4444;
        }

        .submit-btn {
            grid-column: span 2;
            padding: 16px;
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 4px 14px rgba(239, 68, 68, 0.4);
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(239, 68, 68, 0.5);
        }

        /* Table */
        .table-container {
            overflow-x: auto;
        }

        .search-input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 14px;
            margin-bottom: 16px;
            transition: all 0.3s ease;
            background-color: #f9fafb;
        }

        .search-input:focus {
            outline: none;
            border-color: #ef4444;
            background-color: white;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th {
            text-align: left;
            padding: 12px;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6b7280;
            font-weight: 600;
            background-color: #f9fafb;
            border-bottom: 2px solid #e5e7eb;
        }

        .table td {
            padding: 14px 12px;
            border-bottom: 1px solid #f3f4f6;
            font-size: 13px;
        }

        .incident-no {
            color: #ef4444;
            font-weight: 700;
        }

        .action-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .action-badge.emergency {
            background: #fee2e2;
            color: #dc2626;
        }

        .action-badge.internal {
            background: #e5e7eb;
            color: #6b7280;
        }

        /* Message */
        .message {
            padding: 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .message.success {
            background: #d1fae5;
            color: #059669;
            border: 1px solid #a7f3d0;
        }

        .message.error {
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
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

            .container-layout {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .content {
                padding: 16px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-full, .form-textarea, .transfer-bar, .submit-btn {
                grid-column: span 1;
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
                <div class="logo-subtext">Medical Services</div>
            </div>
            
            <ul class="menu">
                <li><a href="nurse_dashboard.php" onclick="setActive(this)">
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
                <li><a href="#" class="active" onclick="setActive(this)">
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
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <span class="page-title">HEALTH INCIDENT REPORTING</span>
                </div>
                
                <div class="header-right">
                    <div class="notification-bell">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge">3</span>
                    </div>
                    
                    <div class="user-info">
                        <div class="user-name"><?php echo htmlspecialchars($userInfo['name']); ?></div>
                        <div class="user-role"><?php echo ucfirst(htmlspecialchars($userInfo['role'])); ?></div>
                    </div>
                </div>
            </header>

            <div class="content">
                <?php if ($message): ?>
                <div class="message <?php echo $messageType; ?>">
                    <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
                <?php endif; ?>

                <div class="container-layout">
                    <!-- Form Card -->
                    <div class="card fade-in">
                        <div class="card-title">
                            <i class="fas fa-file-medical"></i>
                            Incident Report Form
                        </div>
                        
                        <form class="form-grid" id="incidentForm" method="POST">
                            <input type="hidden" name="action" value="add">
                            
                            <div class="form-group">
                                <label class="form-label">Incident No.</label>
                                <input type="text" id="incidentNo" name="incident_no" class="form-input" readonly value="<?php echo htmlspecialchars($nextIncidentNo); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Date/Time</label>
                                <input type="text" id="dateTime" class="form-input" readonly value="<?php echo date('M d, Y h:i A'); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Student Name</label>
                                <input type="text" id="studentName" name="student_name" class="form-input" placeholder="Full Name" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Student Number</label>
                                <input type="text" id="studentNumber" name="student_id" class="form-input" placeholder="s230..." required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Type of Incident</label>
                                <input type="text" id="incidentType" name="incident_type" class="form-input" placeholder="e.g. Fainting, Seizure, Injury" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Temperature (°C)</label>
                                <input type="text" id="vitals" name="temperature" class="form-input" placeholder="e.g. 36.5 to 37.3">
                            </div>
                            
                            <div class="form-group form-full">
                                <label class="form-label">Description & Action Taken</label>
                                <textarea id="description" name="description" class="form-textarea" placeholder="Describe the incident and actions taken..." required></textarea>
                            </div>
                            
                            <div class="form-group form-full">
                                <label class="form-label">Action Taken</label>
                                <textarea id="actionTaken" name="action_taken" class="form-textarea" placeholder="Describe the actions taken..."></textarea>
                            </div>
                            
                            <div class="transfer-bar">
                                <input type="checkbox" id="transfer" name="hospital_transfer">
                                <i class="fas fa-ambulance"></i>
                                Require Hospital Transfer
                            </div>
                            
                            <button type="submit" class="submit-btn">
                                <i class="fas fa-paper-plane"></i>
                                Submit Report
                            </button>
                        </form>
                    </div>

                    <!-- Reports Card -->
                    <div class="card fade-in">
                        <div class="card-title">
                            <i class="fas fa-list"></i>
                            Submitted Reports
                        </div>
                        
                        <form method="GET" action="">
                            <input type="text" name="search" class="search-input" placeholder="Search reports..." value="<?php echo htmlspecialchars($search); ?>">
                        </form>
                        
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>No. & Date</th>
                                        <th>Student</th>
                                        <th>Vital</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($incidents)): ?>
                                    <tr>
                                        <td colspan="4" style="text-align: center; color: #6b7280; padding: 32px;">
                                            No incident reports found.
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                    <?php foreach ($incidents as $incident): ?>
                                    <tr>
                                        <td>
                                            <div class="incident-no"><?php echo htmlspecialchars($incident['incident_no']); ?></div>
                                            <?php echo date('M d, Y h:i A', strtotime($incident['created_at'])); ?>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($incident['student_name']); ?></strong><br>
                                            <small style="color: #6b7280;">ID: <?php echo htmlspecialchars($incident['student_id']); ?></small>
                                        </td>
                                        <td><?php echo $incident['temperature'] ? htmlspecialchars($incident['temperature']) . '°C' : '-'; ?></td>
                                        <td>
                                            <?php if ($incident['hospital_transfer']): ?>
                                            <span class="action-badge emergency"><i class="fas fa-ambulance"></i> Emergency</span>
                                            <?php else: ?>
                                            <span class="action-badge internal">Internal Case</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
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

        // Auto-refresh incident number after form submission
        <?php if ($messageType === 'success'): ?>
        setTimeout(function() {
            window.location.href = 'health_incident.php';
        }, 1500);
        <?php endif; ?>
    </script>
</body>
</html>

