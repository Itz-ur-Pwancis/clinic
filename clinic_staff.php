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

// Add new user (staff)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $userData = [
        'username' => $_POST['username'] ?? '',
        'password' => $_POST['password'] ?? '',
        'full_name' => $_POST['full_name'] ?? '',
        'role' => $_POST['role'] ?? '',
        'email' => $_POST['email'] ?? ''
    ];
    
    if (addUser($userData)) {
        $message = 'Staff member added successfully!';
        $messageType = 'success';
    } else {
        $message = 'Error adding staff member. Username may already exist.';
        $messageType = 'error';
    }
}

// Update user (staff)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $userId = $_POST['user_id'] ?? '';
    $userData = [
        'username' => $_POST['username'] ?? '',
        'password' => $_POST['password'] ?? '', // Optional - empty means no change
        'full_name' => $_POST['full_name'] ?? '',
        'role' => $_POST['role'] ?? '',
        'email' => $_POST['email'] ?? ''
    ];
    
    if (updateUser($userId, $userData)) {
        $message = 'Staff member updated successfully!';
        $messageType = 'success';
    } else {
        $message = 'Error updating staff member.';
        $messageType = 'error';
    }
}

// Delete user (staff)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $userId = $_POST['user_id'] ?? '';
    
    if (deleteUser($userId)) {
        $message = 'Staff member deleted successfully!';
        $messageType = 'success';
    } else {
        $message = 'Error deleting staff member.';
        $messageType = 'error';
    }
}

// Get all users (staff members)
$staffMembers = getAllUsers();

// Search functionality
$search = $_GET['search'] ?? '';
if ($search) {
    $staffMembers = searchUsers($search);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BCP Clinic - Staff Management</title>
    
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

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid #e5e7eb;
        }

        .card-title {
            font-size: 20px;
            font-weight: 700;
            color: #0b1a4a;
        }

        .card-subtitle {
            font-size: 13px;
            color: #6b7280;
            margin-top: 4px;
        }

        .controls {
            display: flex;
            gap: 16px;
            align-items: center;
        }

        .search-input {
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 14px;
            width: 280px;
            transition: all 0.3s ease;
            background-color: #f9fafb;
        }

        .search-input:focus {
            outline: none;
            border-color: #8b5cf6;
            background-color: white;
            width: 320px;
        }

        .register-btn {
            padding: 12px 20px;
            background: linear-gradient(135deg, #1c33cc, #8b5cf6);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 14px rgba(28, 51, 204, 0.3);
        }

        .register-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(28, 51, 204, 0.4);
        }

        /* Table */
        .table-container {
            overflow-x: auto;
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

        /* Staff Info */
        .staff-info {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .avatar {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: white;
            font-size: 14px;
        }

        .avatar.physician {
            background: linear-gradient(135deg, #60a5fa, #3b82f6);
        }

        .avatar.nurse {
            background: linear-gradient(135deg, #c084fc, #8b5cf6);
        }

        .avatar.clinic_staff {
            background: linear-gradient(135deg, #34d399, #10b981);
        }

        .staff-details strong {
            color: #1f2937;
            font-size: 14px;
        }

        .staff-details small {
            color: #6b7280;
            font-size: 12px;
        }

        .role-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            background: #ede9fe;
            color: #7c3aed;
        }

        .contact {
            font-size: 13px;
            color: #6b7280;
        }

        .action-btns {
            display: flex;
            gap: 8px;
        }

        .edit-btn {
            background: none;
            border: none;
            font-size: 16px;
            cursor: pointer;
            color: #6b7280;
            transition: color 0.3s;
            padding: 8px;
        }

        .edit-btn:hover {
            color: #8b5cf6;
        }

        .delete-btn {
            background: none;
            border: none;
            font-size: 16px;
            cursor: pointer;
            color: #6b7280;
            transition: color 0.3s;
            padding: 8px;
        }

        .delete-btn:hover {
            color: #ef4444;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 16px;
            padding: 32px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }

        .modal-title {
            font-size: 20px;
            font-weight: 700;
            color: #0b1a4a;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #6b7280;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-full {
            grid-column: span 2;
        }

        .form-label {
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
        }

        .form-input {
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            background-color: #f9fafb;
        }

        .form-input:focus {
            outline: none;
            border-color: #8b5cf6;
            background-color: white;
        }

        .form-select {
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            background-color: #f9fafb;
        }

        .form-select:focus {
            outline: none;
            border-color: #8b5cf6;
            background-color: white;
        }

        .submit-btn {
            grid-column: span 2;
            padding: 14px;
            background: linear-gradient(135deg, #1c33cc, #8b5cf6);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 8px;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(28, 51, 204, 0.4);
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
        }

        @media (max-width: 768px) {
            .content {
                padding: 16px;
            }

            .card-header {
                flex-direction: column;
                gap: 16px;
                align-items: stretch;
            }

            .controls {
                flex-direction: column;
            }

            .search-input {
                width: 100%;
            }

            .search-input:focus {
                width: 100%;
            }

            .register-btn {
                width: 100%;
                justify-content: center;
            }

            .table th, .table td {
                padding: 12px 8px;
                font-size: 13px;
            }

            .staff-info {
                flex-direction: column;
                align-items: flex-start;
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
                <li><a href="index.html" onclick="setActive(this)">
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
                <li><a href="#" class="active" onclick="setActive(this)">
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
                        <i class="fas fa-user-md"></i>
                    </div>
                    <span class="page-title">CLINIC STAFF</span>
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

                <div class="card">
                    <div class="card-header">
                        <div>
                            <div class="card-title">
                                <i class="fas fa-users" style="color: #8b5cf6; margin-right: 8px;"></i>
                                User Management
                            </div>
                            <div class="card-subtitle">Manage clinic personnel & system access</div>
                        </div>
                        <div class="controls">
                            <form method="GET" action="">
                                <input type="text" name="search" class="search-input" placeholder="Search staff..." value="<?php echo htmlspecialchars($search); ?>">
                            </form>
                            <button class="register-btn" onclick="openModal('add')">
                                <i class="fas fa-plus"></i>
                                Register New Staff
                            </button>
                        </div>
                    </div>

                    <div class="table-container">
                        <table class="table" id="staffTable">
                            <thead>
                                <tr>
                                    <th>Personnel Name</th>
                                    <th>Username</th>
                                    <th>Role</th>
                                    <th>Email</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($staffMembers)): ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; color: #6b7280; padding: 32px;">
                                        No staff members found.
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($staffMembers as $staff): ?>
                                <?php 
                                    $nameParts = explode(' ', $staff['full_name']);
                                    $initials = strtoupper(substr($nameParts[0] ?? '', 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));
                                    $avatarClass = $staff['role'];
                                ?>
                                <tr>
                                    <td>
                                        <div class="staff-info">
                                            <div class="avatar <?php echo $avatarClass; ?>"><?php echo $initials; ?></div>
                                            <div class="staff-details">
                                                <strong><?php echo htmlspecialchars($staff['full_name']); ?></strong><br>
                                                <small>ID: <?php echo htmlspecialchars($staff['id']); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($staff['username']); ?></td>
                                    <td><span class="role-badge"><?php echo htmlspecialchars(ucfirst($staff['role'])); ?></span></td>
                                    <td class="contact"><?php echo htmlspecialchars($staff['email'] ?? 'N/A'); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($staff['created_at'])); ?></td>
                                    <td>
                                        <div class="action-btns">
                                            <button class="edit-btn" onclick="openModal('edit', <?php echo $staff['id']; ?>, '<?php echo htmlspecialchars($staff['username']); ?>', '<?php echo htmlspecialchars($staff['full_name']); ?>', '<?php echo htmlspecialchars($staff['role']); ?>', '<?php echo htmlspecialchars($staff['email'] ?? ''); ?>')">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this staff member?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($staff['id']); ?>">
                                                <button type="submit" class="delete-btn">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Add/Edit Staff Modal -->
    <div class="modal" id="staffModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="modalTitle">Register New Staff</h3>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <form method="POST" class="form-grid" id="staffForm">
                <input type="hidden" name="action" value="add" id="formAction">
                <input type="hidden" name="user_id" value="" id="userId">
                
                <div class="form-group form-full">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" id="username" class="form-input" required placeholder="e.g., john_doe">
                </div>
                
                <div class="form-group form-full">
                    <label class="form-label">Password <?php echo '<span id="passwordHint" style="font-weight:normal; color:#6b7280;">(leave empty to keep current)</span>'; ?></label>
                    <input type="password" name="password" id="password" class="form-input" placeholder="Enter password">
                </div>
                
                <div class="form-group form-full">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="full_name" id="full_name" class="form-input" required placeholder="e.g., John Doe">
                </div>
                
                <div class="form-group form-full">
                    <label class="form-label">Role</label>
                    <select name="role" id="role" class="form-select" required>
                        <option value="">Select Role</option>
                        <option value="physician">Physician</option>
                        <option value="nurse">Nurse</option>
                        <option value="clinic_staff">Clinic Staff</option>
                    </select>
                </div>
                
                <div class="form-group form-full">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" id="email" class="form-input" placeholder="email@bcp.edu">
                </div>
                
                <button type="submit" class="submit-btn" id="submitBtn">
                    <i class="fas fa-plus"></i>
                    Add Staff Member
                </button>
            </form>
        </div>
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

        // Modal Functions
        function openModal(mode, id = '', username = '', fullName = '', role = '', email = '') {
            const modal = document.getElementById('staffModal');
            const modalTitle = document.getElementById('modalTitle');
            const formAction = document.getElementById('formAction');
            const submitBtn = document.getElementById('submitBtn');
            const userIdInput = document.getElementById('userId');
            const passwordInput = document.getElementById('password');
            const passwordHint = document.getElementById('passwordHint');
            
            document.getElementById('username').value = username;
            document.getElementById('full_name').value = fullName;
            document.getElementById('role').value = role;
            document.getElementById('email').value = email;
            
            if (mode === 'edit') {
                modalTitle.textContent = 'Edit Staff Member';
                formAction.value = 'edit';
                userIdInput.value = id;
                submitBtn.innerHTML = '<i class="fas fa-save"></i> Update Staff Member';
                passwordInput.required = false;
                passwordHint.style.display = 'inline';
            } else {
                modalTitle.textContent = 'Register New Staff';
                formAction.value = 'add';
                userIdInput.value = '';
                passwordInput.value = '';
                passwordInput.required = true;
                passwordHint.style.display = 'none';
            }
            
            modal.classList.add('show');
        }

        function closeModal() {
            document.getElementById('staffModal').classList.remove('show');
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('staffModal');
            if (event.target === modal) {
                modal.classList.remove('show');
            }
        }
    </script>
</body>
</html>

