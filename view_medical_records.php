<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header('Location: login.html');
    exit;
}

// Include database connection and functions
require_once 'db_connection.php';
require_once 'db_functions.php';

$userName = $_SESSION['user_name'];
$userRole = $_SESSION['role'];

// Get student ID from URL
$student_id = $_GET['student_id'] ?? '';

// Get student information
$student = getStudentById($student_id);

// Get medical records for this student
$medical_records = getMedicalRecordsByStudent($student_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BCP Clinic - Medical Records</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { background-color: #f3f4f6; }
        .container { display: flex; width: 100%; }
        .sidebar { width: 260px; background-color: #0b1a4a; color: white; display: flex; flex-direction: column; position: fixed; height: 100vh; left: 0; top: 0; z-index: 1000; }
        .logo-section { padding: 20px 24px; text-align: center; border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
        .logo-img { width: 60px; height: 60px; background: linear-gradient(135deg, #1c33cc, #8b5cf6); border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 12px; font-size: 24px; }
        .logo-text { font-size: 18px; font-weight: 700; letter-spacing: 1px; }
        .logo-subtext { font-size: 10px; text-transform: uppercase; letter-spacing: 2px; color: #14b8a6; margin-top: 2px; }
        .menu { list-style: none; padding: 16px; flex-grow: 1; }
        .menu li { margin-bottom: 4px; }
        .menu a { display: flex; align-items: center; gap: 12px; padding: 12px 16px; color: rgba(255, 255, 255, 0.8); text-decoration: none; border-radius: 10px; transition: all 0.3s; font-size: 14px; }
        .menu a:hover { background-color: rgba(255, 255, 255, 0.1); color: white; }
        .menu a.active { background: linear-gradient(135deg, #1c33cc, #8b5cf6); color: white; }
        .sign-out { padding: 16px; border-top: 1px solid rgba(255, 255, 255, 0.1); }
        .sign-out button { background-color: rgba(239, 68, 68, 0.2); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.3); padding: 12px 16px; border-radius: 10px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; font-size: 14px; }
        .main { flex-grow: 1; margin-left: 260px; }
        .top-header { background-color: white; padding: 16px 24px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1); position: sticky; top: 0; z-index: 100; }
        .header-left { display: flex; align-items: center; gap: 16px; }
        .header-icon { width: 40px; height: 40px; background: linear-gradient(135deg, #8b5cf6, #1c33cc); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: white; font-size: 18px; }
        .page-title { font-size: 20px; font-weight: 700; color: #0b1a4a; }
        .header-right { display: flex; align-items: center; gap: 24px; }
        .user-info { text-align: right; }
        .user-name { font-weight: 600; color: #1f2937; font-size: 14px; }
        .user-role { color: #14b8a6; font-size: 12px; }
        .content { padding: 24px; }
        .card { background: white; border-radius: 16px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07); padding: 24px; margin-bottom: 24px; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .card-title { font-size: 18px; font-weight: 700; color: #0b1a4a; }
        .back-btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 16px; background-color: #f3f4f6; color: #6b7280; border-radius: 8px; text-decoration: none; font-size: 14px; transition: all 0.3s; }
        .back-btn:hover { background-color: #e5e7eb; color: #374151; }
        .student-info { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .info-item { background-color: #f9fafb; padding: 16px; border-radius: 10px; }
        .info-label { font-size: 12px; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px; }
        .info-value { font-size: 16px; font-weight: 600; color: #1f2937; }
        .table { width: 100%; border-collapse: collapse; }
        .table th { text-align: left; padding: 14px 16px; font-size: 12px; text-transform: uppercase; color: #6b7280; font-weight: 600; background-color: #f9fafb; border-bottom: 2px solid #e5e7eb; }
        .table td { padding: 16px; border-bottom: 1px solid #f3f4f6; font-size: 14px; vertical-align: top; }
        .table tbody tr:hover { background-color: #f9fafb; }
        .empty-state { text-align: center; padding: 40px 20px; color: #6b7280; }
        .empty-state i { font-size: 48px; color: #d1d5db; margin-bottom: 16px; }
        .empty-state p { font-size: 16px; }
        .record-date { font-size: 12px; color: #6b7280; }
        .diagnosis-text { color: #1f2937; font-weight: 500; }
        .prescription-text { color: #059669; font-size: 13px; }
        .notes-text { color: #6b7280; font-size: 13px; font-style: italic; }
        .treated-by { font-size: 13px; color: #8b5cf6; }
    </style>
</head>
<body>
    <div class="container">
        <nav class="sidebar">
            <div class="logo-section">
                <div class="logo-img"><i class="fas fa-hospital-user"></i></div>
                <div class="logo-text">BCP CLINIC</div>
                <div class="logo-subtext"><?php echo $userRole === 'physician' ? 'Physician Portal' : 'Nurse Portal'; ?></div>
            </div>
            <ul class="menu">
                <li><a href="<?php echo $userRole === 'physician' ? 'physician_dashboard.php' : 'nurse_dashboard.php'; ?>"><i class="fas fa-th-large"></i> Dashboard</a></li>
                <li><a href="student_record.php" class="active"><i class="fas fa-user-graduate"></i> Student Records</a></li>
                <li><a href="smart_triage.php"><i class="fas fa-stethoscope"></i> <?php echo $userRole === 'physician' ? 'Consultation' : 'Smart Triage'; ?></a></li>
                <li><a href="medicine_inventory.php"><i class="fas fa-pills"></i> <?php echo $userRole === 'physician' ? 'Inventory' : 'Medicine Inventory'; ?></a></li>
                <li><a href="medical_clearance.php"><i class="fas fa-file-medical-alt"></i> Medical Clearance</a></li>
                <li><a href="analytics.php"><i class="fas fa-chart-line"></i> <?php echo $userRole === 'physician' ? 'Analytics' : 'Detailed Analytics'; ?></a></li>
                <?php if ($userRole === 'nurse'): ?>
                <li><a href="health_incident.php"><i class="fas fa-exclamation-triangle"></i> Health Incident</a></li>
                <li><a href="clinic_staff.php"><i class="fas fa-user-md"></i> Clinic Staff</a></li>
                <?php endif; ?>
            </ul>
            <div class="sign-out"><button onclick="window.location.href='logout.php'"><i class="fas fa-sign-out-alt"></i> Sign Out</button></div>
        </nav>
        <main class="main">
            <header class="top-header">
                <div class="header-left">
                    <div class="header-icon"><i class="fas fa-file-medical-alt"></i></div>
                    <span class="page-title">MEDICAL RECORDS</span>
                </div>
                <div class="header-right">
                    <div class="user-info"><div class="user-name"><?php echo htmlspecialchars($userName); ?></div><div class="user-role"><?php echo ucfirst($userRole); ?></div></div>
                </div>
            </header>
            <div class="content">
                <a href="student_record.php" class="back-btn" style="margin-bottom: 20px; display: inline-flex;">
                    <i class="fas fa-arrow-left"></i> Back to Student Records
                </a>
                
                <?php if ($student): ?>
                <div class="card">
                    <div class="card-header">
                        <div class="card-title"><i class="fas fa-user-graduate" style="color: #8b5cf6; margin-right: 8px;"></i> Student Information</div>
                    </div>
                    <div class="student-info">
                        <div class="info-item">
                            <div class="info-label">Student ID</div>
                            <div class="info-value"><?php echo htmlspecialchars($student['student_id']); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Name</div>
                            <div class="info-value"><?php echo htmlspecialchars($student['last_name'] . ', ' . $student['first_name']); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Course</div>
                            <div class="info-value"><?php echo htmlspecialchars($student['course'] ?? '-'); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Year & Section</div>
                            <div class="info-value"><?php echo htmlspecialchars(($student['year_level'] ?? '-') . ' - ' . ($student['section'] ?? '-')); ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <div class="card-title"><i class="fas fa-notes-medical" style="color: #8b5cf6; margin-right: 8px;"></i> Medical History</div>
                    </div>
                    
                    <?php if (count($medical_records) > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Diagnosis</th>
                                <th>Prescription</th>
                                <th>Notes</th>
                                <th>Treated By</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($medical_records as $record): ?>
                            <tr>
                                <td>
                                    <div class="record-date"><?php echo date('M d, Y', strtotime($record['created_at'])); ?></div>
                                    <div class="record-date"><?php echo date('h:i A', strtotime($record['created_at'])); ?></div>
                                </td>
                                <td>
                                    <div class="diagnosis-text"><?php echo htmlspecialchars($record['diagnosis'] ?? '-'); ?></div>
                                </td>
                                <td>
                                    <div class="prescription-text"><?php echo nl2br(htmlspecialchars($record['prescription'] ?? '-')); ?></div>
                                </td>
                                <td>
                                    <div class="notes-text"><?php echo nl2br(htmlspecialchars($record['medical_notes'] ?? '-')); ?></div>
                                </td>
                                <td>
                                    <div class="treated-by"><?php echo htmlspecialchars($record['treated_by'] ?? '-'); ?></div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-folder-open"></i>
                        <p>No medical records found for this student.</p>
                    </div>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                <div class="card">
                    <div class="empty-state">
                        <i class="fas fa-user-times"></i>
                        <p>Student not found.</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>

