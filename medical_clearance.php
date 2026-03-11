<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header('Location: login.html');
    exit;
}

// Include database functions
require_once 'db_functions.php';

$userName = $_SESSION['user_name'];
$userRole = $_SESSION['role'];
$userId = $_SESSION['user_id'];

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    $pdo = getDBConnection();
    
    if (!$pdo) {
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        exit;
    }
    
    try {
        switch ($_POST['action']) {
            case 'add_clearance':
                // Nurse adding new clearance request
                $student_id = $_POST['student_id'] ?? '';
                $student_name = $_POST['student_name'] ?? '';
                $purpose = $_POST['purpose'] ?? '';
                
                if (empty($student_id) || empty($student_name) || empty($purpose)) {
                    echo json_encode(['success' => false, 'message' => 'All fields are required']);
                    exit;
                }
                
                $stmt = $pdo->prepare("INSERT INTO medical_clearance (student_id, student_name, purpose, status, requested_by) VALUES (?, ?, ?, 'pending', ?)");
                $stmt->execute([$student_id, $student_name, $purpose, $userName]);
                
                echo json_encode(['success' => true, 'message' => 'Clearance request submitted successfully!']);
                break;
                
            case 'update_status':
                // Physician approving/rejecting clearance
                $id = $_POST['id'] ?? 0;
                $status = $_POST['status'] ?? '';
                $notes = $_POST['notes'] ?? '';
                
                if (empty($id) || empty($status)) {
                    echo json_encode(['success' => false, 'message' => 'Invalid request']);
                    exit;
                }
                
                $stmt = $pdo->prepare("UPDATE medical_clearance SET status = ?, approved_by = ?, notes = ? WHERE id = ?");
                $stmt->execute([$status, $userName, $notes, $id]);
                
                echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
                break;
                
            case 'delete_clearance':
                // Delete clearance record
                $id = $_POST['id'] ?? 0;
                
                if (empty($id)) {
                    echo json_encode(['success' => false, 'message' => 'Invalid request']);
                    exit;
                }
                
                $stmt = $pdo->prepare("DELETE FROM medical_clearance WHERE id = ?");
                $stmt->execute([$id]);
                
                echo json_encode(['success' => true, 'message' => 'Record deleted successfully']);
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Unknown action']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

// Fetch clearance records from database
$clearanceRecords = getAllClearanceRecords();

// Separate pending and processed records for physician view
$pendingRecords = array_filter($clearanceRecords, function($r) {
    return $r['status'] === 'pending';
});
$processedRecords = array_filter($clearanceRecords, function($r) {
    return $r['status'] !== 'pending';
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BCP Clinic - Medical Clearance</title>
    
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

        /* Role Banner */
        .role-banner {
            padding: 16px 24px;
            border-radius: 12px;
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .role-banner.physician {
            background: linear-gradient(135deg, #dc2626, #ef4444);
            color: white;
        }

        .role-banner.nurse {
            background: linear-gradient(135deg, #059669, #10b981);
            color: white;
        }

        .role-banner h3 {
            font-size: 18px;
            margin-bottom: 4px;
        }

        .role-banner p {
            font-size: 14px;
            opacity: 0.9;
        }

        /* Card */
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

        .card-title {
            font-size: 18px;
            font-weight: 700;
            color: #8b5cf6;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        /* Form */
        .form-group {
            margin-bottom: 16px;
        }

        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-input, .form-select {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            background-color: #f9fafb;
        }

        .form-input:focus, .form-select:focus {
            outline: none;
            border-color: #8b5cf6;
            background-color: white;
            box-shadow: 0 0 0 4px rgba(139, 92, 246, 0.1);
        }

        .verify-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #1c33cc, #8b5cf6);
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
            box-shadow: 0 4px 14px rgba(28, 51, 204, 0.4);
        }

        .verify-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(28, 51, 204, 0.5);
        }

        /* Layout */
        .clearance-container {
            display: grid;
            grid-template-columns: 40% 60%;
            gap: 24px;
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
            border-color: #8b5cf6;
            background-color: white;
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
            padding: 6px 12px;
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

        .status-badge.rejected {
            background-color: #f3f4f6;
            color: #6b7280;
        }

        .action-btns {
            display: flex;
            gap: 8px;
        }

        .delete-btn, .approve-btn, .reject-btn {
            padding: 8px 14px;
            border: none;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .delete-btn {
            background: #ef4444;
            color: white;
        }

        .delete-btn:hover {
            background: #dc2626;
        }

        .approve-btn {
            background: #10b981;
            color: white;
        }

        .approve-btn:hover {
            background: #059669;
        }

        .reject-btn {
            background: #6b7280;
            color: white;
        }

        .reject-btn:hover {
            background: #4b5563;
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

            .clearance-container {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .content {
                padding: 16px;
            }

            .card {
                padding: 16px;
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
                <?php if ($userRole === 'physician'): ?>
                <li><a href="physician_dashboard.php" onclick="setActive(this)">
                    <i class="fas fa-th-large"></i>
                    Dashboard
                </a></li>
                <?php else: ?>
                <li><a href="nurse_dashboard.php" onclick="setActive(this)">
                    <i class="fas fa-th-large"></i>
                    Dashboard
                </a></li>
                <?php endif; ?>
                <li><a href="student_record.php" onclick="setActive(this)">
                    <i class="fas fa-user-graduate"></i>
                    Student Records
                </a></li>
                <li><a href="smart_triage.php" onclick="setActive(this)">
                    <i class="fas fa-stethoscope"></i>
                    <?php echo $userRole === 'physician' ? 'Consultation' : 'Smart Triage'; ?>
                </a></li>
                <li><a href="medicine_inventory.php" onclick="setActive(this)">
                    <i class="fas fa-pills"></i>
                    <?php echo $userRole === 'physician' ? 'Inventory' : 'Medicine Inventory'; ?>
                </a></li>
                <li><a href="#" class="active" onclick="setActive(this)">
                    <i class="fas fa-file-medical-alt"></i>
                    Medical Clearance
                </a></li>
                <li><a href="analytics.php" onclick="setActive(this)">
                    <i class="fas fa-chart-line"></i>
                    <?php echo $userRole === 'physician' ? 'Analytics' : 'Detailed Analytics'; ?>
                </a></li>
                <?php if ($userRole === 'nurse'): ?>
                <li><a href="health_incident.php" onclick="setActive(this)">
                    <i class="fas fa-exclamation-triangle"></i>
                    Health Incident
                </a></li>
                <li><a href="clinic_staff.php" onclick="setActive(this)">
                    <i class="fas fa-user-md"></i>
                    Clinic Staff
                </a></li>
                <?php endif; ?>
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
                        <i class="fas fa-file-medical-alt"></i>
                    </div>
                    <span class="page-title">MEDICAL CLEARANCE</span>
                </div>
                
                <div class="header-right">
                    <div class="notification-bell">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge">3</span>
                    </div>
                    
                    <div class="user-info">
                        <div class="user-name"><?php echo htmlspecialchars($userName); ?></div>
                        <div class="user-role"><?php echo ucfirst($userRole); ?></div>
                    </div>
                </div>
            </header>

            <div class="content">
                <!-- Role Banner -->
                <?php if ($userRole === 'physician'): ?>
                <div class="role-banner physician fade-in">
                    <div>
                        <h3><i class="fas fa-user-md"></i> Physician Access</h3>
                        <p>Review and approve pending medical clearance requests</p>
                    </div>
                </div>
                <?php else: ?>
                <div class="role-banner nurse fade-in">
                    <div>
                        <h3><i class="fas fa-user-nurse"></i> Nurse Access</h3>
                        <p>Request and issue medical clearance certificates</p>
                    </div>
                </div>
                <?php endif; ?>

                <div class="clearance-container">
                    <!-- Issuance Card (Nurse Only) -->
                    <?php if ($userRole === 'nurse'): ?>
                    <div class="card fade-in">
                        <div class="card-title">
                            <i class="fas fa-file-signature"></i>
                            Issuance Portal
                        </div>
                        
                        <form id="clearanceForm">
                            <div class="form-group">
                                <label class="form-label">Student ID</label>
                                <input type="text" id="studentId" class="form-input" placeholder="Enter Student ID" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Full Name</label>
                                <input type="text" id="fullName" class="form-input" placeholder="Enter Full Name" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Purpose</label>
                                <select id="purpose" class="form-select" required>
                                    <option value="">Select Purpose</option>
                                    <option value="Enrollment Validation">Enrollment Validation</option>
                                    <option value="Camping">Camping</option>
                                    <option value="OJT Requirement">OJT Requirement</option>
                                    <option value="Sports Participation">Sports Participation</option>
                                    <option value="Travel Clearance">Travel Clearance</option>
                                </select>
                            </div>
                            
                            <button type="submit" class="verify-btn">
                                <i class="fas fa-check-circle"></i>
                                Verify & Request
                            </button>
                        </form>
                    </div>
                    <?php endif; ?>

                    <!-- Approval Card (Physician Only) -->
                    <?php if ($userRole === 'physician'): ?>
                    <div class="card fade-in" style="<?php echo $userRole === 'physician' ? 'grid-column: span 2;' : ''; ?>">
                        <div class="card-title">
                            <i class="fas fa-gavel"></i>
                            Physician Approval Panel
                            <span class="pending-count" style="margin-left: auto; font-size: 14px; color: #dc2626;">
                                <i class="fas fa-clock"></i> <?php echo count($pendingRecords); ?> Pending
                            </span>
                        </div>
                        
                        <input type="text" class="search-input" placeholder="Search clearance records..." onkeyup="searchClearance()">
                        
                        <div class="table-container">
                            <table class="table" id="clearanceTable">
                                <thead>
                                    <tr>
                                        <th>Student Details</th>
                                        <th>Purpose</th>
                                        <th>Requested By</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($pendingRecords) > 0): ?>
                                        <?php foreach ($pendingRecords as $record): ?>
                                        <tr data-id="<?php echo $record['id']; ?>">
                                            <td>
                                                <strong><?php echo htmlspecialchars($record['student_name']); ?></strong><br>
                                                <small style="color: #6b7280;">ID: <?php echo htmlspecialchars($record['student_id']); ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($record['purpose']); ?></td>
                                            <td><?php echo htmlspecialchars($record['requested_by']); ?></td>
                                            <td><span class="status-badge <?php echo strtolower($record['status']); ?>"><?php echo ucfirst($record['status']); ?></span></td>
                                            <td><?php echo date('m/d/y', strtotime($record['created_at'])); ?></td>
                                            <td class="action-btns">
                                                <button class="approve-btn" onclick="approveClearance(<?php echo $record['id']; ?>, this)">
                                                    <i class="fas fa-check"></i> Approve
                                                </button>
                                                <button class="reject-btn" onclick="rejectClearance(<?php echo $record['id']; ?>, this)">
                                                    <i class="fas fa-times"></i> Reject
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" style="text-align: center; padding: 30px; color: #6b7280;">
                                                <i class="fas fa-check-circle" style="font-size: 32px; color: #10b981; margin-bottom: 10px;"></i><br>
                                                No pending clearance requests
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- History Card (Both Roles) - Shows only Approved/Rejected records -->
                    <div class="card fade-in" style="<?php echo $userRole === 'physician' ? 'grid-column: span 2;' : ''; ?>">
                        <div class="card-title">
                            <i class="fas fa-history"></i>
                            Medical Clearance History
                        </div>
                        
                        <input type="text" class="search-input" placeholder="Search clearance records..." onkeyup="searchHistory()">
                        
                        <div class="table-container">
                            <table class="table" id="historyTable">
                                <thead>
                                    <tr>
                                        <th>Student Details</th>
                                        <th>Purpose</th>
                                        <th>Status</th>
                                        <th>Date Issued</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($processedRecords) > 0): ?>
                                        <?php foreach ($processedRecords as $record): ?>
                                        <tr data-id="<?php echo $record['id']; ?>">
                                            <td>
                                                <strong><?php echo htmlspecialchars($record['student_name']); ?></strong><br>
                                                <small style="color: #6b7280;">ID: <?php echo htmlspecialchars($record['student_id']); ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($record['purpose']); ?></td>
                                            <td><span class="status-badge <?php echo strtolower($record['status']); ?>"><?php echo ucfirst($record['status']); ?></span></td>
                                            <td><?php echo date('m/d/y', strtotime($record['created_at'])); ?></td>
                                            <td class="action-btns">
                                                <span style="color: #9ca3af; font-size: 12px;">Cannot be deleted</span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" style="text-align: center; padding: 30px; color: #6b7280;">
                                                <i class="fas fa-folder-open" style="font-size: 32px; margin-bottom: 10px;"></i><br>
                                                No processed clearance records found
                                            </td>
                                        </tr>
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

        // Add Clearance (Nurse) - Updated to use AJAX
        <?php if ($userRole === 'nurse'): ?>
        document.getElementById('clearanceForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const student_id = document.getElementById('studentId').value;
            const student_name = document.getElementById('fullName').value;
            const purpose = document.getElementById('purpose').value;

            if (!student_id || !student_name || !purpose) {
                alert('Please fill in all fields.');
                return;
            }

            // Use AJAX to submit to database
            const formData = new FormData();
            formData.append('action', 'add_clearance');
            formData.append('student_id', student_id);
            formData.append('student_name', student_name);
            formData.append('purpose', purpose);

            fetch('medical_clearance.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    document.getElementById('clearanceForm').reset();
                    // Reload page to show new record in history
                    location.reload();
                } else {
                    alert(data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            });
        });
        <?php endif; ?>

        // Delete Clearance - Uses AJAX
        function deleteClearance(id, btn) {
            if (!confirm('Are you sure you want to delete this record?')) {
                return;
            }

            const formData = new FormData();
            formData.append('action', 'delete_clearance');
            formData.append('id', id);

            fetch('medical_clearance.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Remove row from table
                    const row = btn.closest('tr');
                    row.remove();
                    alert(data.message);
                } else {
                    alert(data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            });
        }

        // Approve Clearance (Physician) - Uses AJAX
        function approveClearance(id, btn) {
            if (!confirm('Approve this medical clearance request?')) {
                return;
            }

            const formData = new FormData();
            formData.append('action', 'update_status');
            formData.append('id', id);
            formData.append('status', 'approved');
            formData.append('notes', 'Approved by physician');

            fetch('medical_clearance.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Remove row from table (moves to history)
                    const row = btn.closest('tr');
                    row.remove();
                    
                    alert('Medical clearance approved!');
                    
                    // Update pending count in header if exists
                    const pendingCount = document.querySelector('.pending-count');
                    if (pendingCount) {
                        const currentCount = parseInt(pendingCount.textContent) || 0;
                        pendingCount.innerHTML = '<i class="fas fa-clock"></i> ' + Math.max(0, currentCount - 1) + ' Pending';
                    }
                    
                    // Reload to show in history table
                    setTimeout(() => {
                        location.reload();
                    }, 500);
                } else {
                    alert(data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            });
        }

        // Reject Clearance (Physician) - Uses AJAX
        function rejectClearance(id, btn) {
            if (!confirm('Reject this medical clearance request?')) {
                return;
            }

            const formData = new FormData();
            formData.append('action', 'update_status');
            formData.append('id', id);
            formData.append('status', 'rejected');
            formData.append('notes', 'Rejected by physician');

            fetch('medical_clearance.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Remove row from table (moves to history)
                    const row = btn.closest('tr');
                    row.remove();
                    
                    alert('Medical clearance rejected!');
                    
                    // Update pending count in header if exists
                    const pendingCount = document.querySelector('.pending-count');
                    if (pendingCount) {
                        const currentCount = parseInt(pendingCount.textContent) || 0;
                        pendingCount.innerHTML = '<i class="fas fa-clock"></i> ' + Math.max(0, currentCount - 1) + ' Pending';
                    }
                    
                    // Reload to show in history table
                    setTimeout(() => {
                        location.reload();
                    }, 500);
                } else {
                    alert(data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            });
        }

        // Delete Row (legacy function for compatibility)
        function deleteRow(btn) {
            const row = btn.closest('tr');
            const id = row.getAttribute('data-id');
            
            if (id) {
                deleteClearance(id, btn);
            } else {
                if (confirm('Are you sure you want to delete this record?')) {
                    row.remove();
                }
            }
        }

        // Approve Row (legacy function for compatibility)
        function approveRow(btn) {
            const row = btn.closest('tr');
            const id = row.getAttribute('data-id');
            
            if (id) {
                approveClearance(id, btn);
            }
        }

        // Reject Row (legacy function for compatibility)
        function rejectRow(btn) {
            const row = btn.closest('tr');
            const id = row.getAttribute('data-id');
            
            if (id) {
                rejectClearance(id, btn);
            }
        }

        // Search
        function searchClearance() {
            const input = document.querySelector('#clearanceTable').parentElement.querySelector('.search-input');
            const filter = input.value.toUpperCase();
            const rows = document.querySelectorAll('#clearanceTable tbody tr');

            rows.forEach(row => {
                const text = row.innerText.toUpperCase();
                row.style.display = text.includes(filter) ? '' : 'none';
            });
        }

        function searchHistory() {
            const input = document.querySelector('#historyTable').parentElement.querySelector('.search-input');
            const filter = input.value.toUpperCase();
            const rows = document.querySelectorAll('#historyTable tbody tr');

            rows.forEach(row => {
                const text = row.innerText.toUpperCase();
                row.style.display = text.includes(filter) ? '' : 'none';
            });
        }
    </script>
</body>
</html>

