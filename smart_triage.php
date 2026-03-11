<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header('Location: login.html');
    exit;
}

require_once 'db_connection.php';
require_once 'db_functions.php';

$userName = $_SESSION['user_name'];
$userRole = $_SESSION['role'];
$userId = $_SESSION['user_id'];

// Handle triage form submission (nurse only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'triage') {
    $student_id = trim($_POST['student_id'] ?? '');
    $section = trim($_POST['section'] ?? '');
    $student_name = trim($_POST['student_name'] ?? '');
    $temperature = floatval($_POST['temperature'] ?? 0);
    $pain_scale = intval($_POST['pain_scale'] ?? 0);
    $complaint = trim($_POST['complaint'] ?? '');
    
    $triage_level = calculateTriageLevel($temperature, $pain_scale);
    
    $triage_data = [
        'student_id' => $student_id,
        'student_name' => $student_name,
        'section' => $section,
        'temperature' => $temperature,
        'pain_scale' => $pain_scale,
        'complaint' => $complaint,
        'triage_level' => $triage_level,
        'assessed_by' => $userName
    ];
    
    addTriageRecord($triage_data);
}

// Handle student search (for auto-fill)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'search_student') {
    header('Content-Type: application/json');
    
    $student_id = trim($_POST['student_id'] ?? '');
    
    if (empty($student_id)) {
        echo json_encode(['found' => false, 'message' => 'Student ID is required']);
        exit;
    }
    
    $student = getStudentById($student_id);
    
    if ($student) {
        $fullName = $student['first_name'] . ' ' . $student['last_name'];
        echo json_encode([
            'found' => true,
            'student_name' => $fullName,
            'section' => $student['section'] ?? '',
            'course' => $student['course'] ?? ''
        ]);
    } else {
        echo json_encode(['found' => false, 'message' => 'Student not found']);
    }
    exit;
}

// Handle diagnosis submission (physician only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'diagnosis') {
    header('Content-Type: application/json');
    
    $student_id = trim($_POST['student_id'] ?? '');
    $triage_id = intval($_POST['triage_id'] ?? 0);
    $diagnosis = trim($_POST['diagnosis'] ?? '');
    $prescription = trim($_POST['prescription'] ?? '');
    $medical_notes = trim($_POST['medical_notes'] ?? '');
    
    if (empty($student_id) || empty($diagnosis)) {
        echo json_encode(['success' => false, 'message' => 'Student ID and diagnosis are required']);
        exit;
    }
    
    $medical_data = [
        'student_id' => $student_id,
        'triage_id' => $triage_id,
        'diagnosis' => $diagnosis,
        'prescription' => $prescription,
        'medical_notes' => $medical_notes,
        'treated_by' => $userName
    ];
    
    if (addMedicalRecord($medical_data)) {
        // Delete the triage record after saving diagnosis
        if ($triage_id > 0) {
            deleteTriageRecord($triage_id);
        }
        echo json_encode(['success' => true, 'message' => 'Diagnosis saved successfully to medical record', 'triage_id' => $triage_id]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to save diagnosis']);
    }
    exit;
}

$today_triage = getTodayTriageRecords();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BCP Clinic - <?php echo $userRole === 'physician' ? 'Consultation' : 'Smart Triage'; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { background-color: #f3f4f6; }
        .container { display: flex; width: 100%; }
        .sidebar { width: 260px; background-color: #0b1a4a; color: white; display: flex; flex-direction: column; position: fixed; height: 100vh; left: 0; top: 0; z-index: 1000; }
        .sidebar.collapsed, .sidebar.active { transform: translateX(-260px); }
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
        .sign-out button:hover { background-color: #ef4444; color: white; }
        .main { flex-grow: 1; margin-left: 260px; display: flex; flex-direction: column; }
        .main.shifted { margin-left: 0; }
        .top-header { background-color: white; padding: 16px 24px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1); position: sticky; top: 0; z-index: 100; }
        .header-left { display: flex; align-items: center; gap: 16px; }
        .header-icon { width: 40px; height: 40px; background: linear-gradient(135deg, #8b5cf6, #1c33cc); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: white; font-size: 18px; }
        .page-title { font-size: 20px; font-weight: 700; color: #0b1a4a; }
        .header-right { display: flex; align-items: center; gap: 24px; }
        .notification-bell { position: relative; cursor: pointer; font-size: 20px; color: #6b7280; }
        .notification-badge { position: absolute; top: -5px; right: -5px; width: 18px; height: 18px; background-color: #ef4444; color: white; font-size: 10px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }
        .user-info { text-align: right; }
        .user-name { font-weight: 600; color: #1f2937; font-size: 14px; }
        .user-role { color: #14b8a6; font-size: 12px; display: flex; align-items: center; gap: 4px; }
        .content { padding: 24px; flex-grow: 1; display: flex; gap: 24px; }
        .left-column, .right-column { flex: 1; }
        .role-banner { padding: 12px 20px; border-radius: 10px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .role-banner.physician { background: linear-gradient(135deg, #dc2626, #ef4444); color: white; }
        .role-banner.nurse { background: linear-gradient(135deg, #059669, #10b981); color: white; }
        .card { background: white; border-radius: 16px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07); padding: 24px; margin-bottom: 24px; }
        .card-title { font-size: 20px; font-weight: 700; color: #8b5cf6; margin-bottom: 20px; display: flex; align-items: center; gap: 12px; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .form-full { grid-column: span 2; }
        .form-group { display: flex; flex-direction: column; }
        .form-label { font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-input, .form-textarea { padding: 14px 16px; border: 2px solid #e5e7eb; border-radius: 10px; font-size: 14px; background-color: #f9fafb; }
        .form-input:focus, .form-textarea:focus { outline: none; border-color: #8b5cf6; background-color: white; }
        .form-textarea { resize: vertical; min-height: 100px; }
        .assess-btn { width: 100%; padding: 16px; background: linear-gradient(135deg, #1c33cc, #8b5cf6); color: white; border: none; border-radius: 12px; font-size: 16px; font-weight: 600; cursor: pointer; margin-top: 20px; display: flex; align-items: center; justify-content: center; gap: 10px; }
        .recommendation-card { background: linear-gradient(135deg, #0b1a4a, #1c33cc); color: white; }
        .recommendation-card .card-title { color: white; }
        .recommendation-icon { width: 60px; height: 60px; background: rgba(255, 255, 255, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px; margin-bottom: 16px; }
        .recommendation-label { font-size: 14px; opacity: 0.8; margin-bottom: 8px; }
        .recommendation-text { font-size: 16px; line-height: 1.6; }
        .recommendation-badge { display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; border-radius: 20px; font-size: 14px; font-weight: 600; margin-top: 16px; }
        .recommendation-badge.emergency { background: #fee2e2; color: #dc2626; }
        .recommendation-badge.urgent { background: #fef3c7; color: #d97706; }
        .recommendation-badge.stable { background: #d1fae5; color: #059669; }
        .queue-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .queue-title { font-size: 20px; font-weight: 700; color: #8b5cf6; }
        .legend { display: flex; gap: 12px; }
        .legend-item { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .legend-item.emergency { background-color: #fee2e2; color: #dc2626; }
        .legend-item.urgent { background-color: #fef3c7; color: #d97706; }
        .legend-item.stable { background-color: #d1fae5; color: #059669; }
        .queue-table-header { display: flex; background-color: #f9fafb; padding: 14px 16px; border-radius: 10px; margin-bottom: 16px; }
        .queue-table-header div { flex: 1; font-size: 12px; text-transform: uppercase; color: #6b7280; font-weight: 600; }
        .queue-row { display: flex; padding: 16px 0; border-bottom: 1px solid #f3f4f6; gap: 16px; }
        .queue-col { flex: 1; display: flex; flex-direction: column; justify-content: center; }
        .queue-date { font-size: 13px; color: #6b7280; }
        .queue-student-id { font-weight: 600; color: #3b82f6; font-size: 14px; }
        .queue-student-name { font-weight: 700; color: #1f2937; margin: 4px 0; font-size: 15px; }
        .queue-subtext { font-size: 13px; color: #6b7280; }
        .queue-vitals { font-size: 14px; }
        .queue-temp { color: #3b82f6; font-weight: 600; }
        .queue-pain { color: #f59e0b; font-weight: 600; }
        .queue-level { padding: 8px 16px; border-radius: 20px; font-size: 12px; font-weight: 700; text-align: center; text-transform: uppercase; }
        .queue-level.emergency { background-color: #fee2e2; color: #dc2626; }
        .queue-level.urgent { background-color: #fef3c7; color: #d97706; }
        .queue-level.stable { background-color: #d1fae5; color: #059669; }
        .queue-actions { display: flex; gap: 8px; }
        .action-btn { padding: 6px 12px; border: none; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; }
        .action-btn.primary { background: #8b5cf6; color: white; }
        .modal { display: none; position: fixed; z-index: 2000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); }
        .modal-content { background-color: white; margin: 5% auto; padding: 24px; border-radius: 16px; width: 90%; max-width: 500px; }
        .prescription-item { background: white; padding: 12px; border-radius: 8px; margin-bottom: 10px; display: flex; gap: 10px; align-items: center; border: 1px solid #e5e7eb; }
        @media (max-width: 1024px) { .content { flex-direction: column; } .sidebar { transform: translateX(-260px); } .sidebar.active { transform: translateX(0); } .main { margin-left: 0; } .form-grid { grid-template-columns: 1fr; } .form-full { grid-column: span 1; } }
    </style>
</head>
<body>
    <div class="container">
        <nav class="sidebar" id="sidebar">
            <div class="logo-section">
                <div class="logo-img"><i class="fas fa-hospital-user"></i></div>
                <div class="logo-text">BCP CLINIC</div>
                <div class="logo-subtext">Medical Services</div>
            </div>
            <ul class="menu">
                <li><a href="<?php echo $userRole === 'physician' ? 'physician_dashboard.php' : 'nurse_dashboard.php'; ?>"><i class="fas fa-th-large"></i> Dashboard</a></li>
                <li><a href="student_record.php"><i class="fas fa-user-graduate"></i> Student Records</a></li>
                <li><a href="#" class="active"><i class="fas fa-stethoscope"></i> <?php echo $userRole === 'physician' ? 'Consultation' : 'Smart Triage'; ?></a></li>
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
                <div class="header-left"><div class="header-icon"><i class="fas fa-stethoscope"></i></div><span class="page-title"><?php echo $userRole === 'physician' ? 'CONSULTATION/TRIAGE' : 'SMART TRIAGE'; ?></span></div>
                <div class="header-right">
                    <div class="user-info"><div class="user-name"><?php echo htmlspecialchars($userName); ?></div><div class="user-role"><?php echo ucfirst($userRole); ?></div></div>
                </div>
            </header>


            <div class="content">
                <div class="main-column" style="max-width: 900px; margin: 0 auto; width: 100%;">
                    <?php if ($userRole === 'physician'): ?>
                    <div class="role-banner physician"><i class="fas fa-user-md"></i><span>Physician Mode - Review queue and add diagnosis</span></div>
                    <?php else: ?>
                    <div class="role-banner nurse"><i class="fas fa-user-nurse"></i><span>Nurse Mode - Perform triage assessment</span></div>
                    <?php endif; ?>

                    <?php if ($userRole === 'nurse'): ?>
                    <div class="card">
                        <div class="card-title"><i class="fas fa-user-nurse"></i>Patient Assessment</div>
                        <form id="assessmentForm" onsubmit="assessPatient(event)">
                            <div class="form-grid">
                                <div class="form-group"><label class="form-label">Student ID</label><input type="text" id="studentId" class="form-input" placeholder="Enter Student ID" required></div>
                                <div class="form-group"><label class="form-label">Section</label><input type="text" id="section" class="form-input" placeholder="e.g. BSIT 3-A" required></div>
                                <div class="form-group form-full"><label class="form-label">Student Name</label><input type="text" id="studentName" class="form-input" placeholder="Enter Full Name" required></div>
                                <div class="form-group"><label class="form-label">Temperature (°C)</label><input type="number" id="temperature" class="form-input" step="0.1" placeholder="e.g. 36.5" required></div>
                                <div class="form-group"><label class="form-label">Pain Scale (1-10)</label><input type="number" id="painScale" class="form-input" min="1" max="10" placeholder="e.g. 5" required></div>
                                <div class="form-group form-full"><label class="form-label">Complaint / Symptoms</label><textarea id="complaint" class="form-textarea" placeholder="What is the student feeling?" required></textarea></div>
                            </div>
                            <button type="submit" class="assess-btn"><i class="fas fa-clipboard-check"></i> Assess & Log Patient</button>
                        </form>
                    </div>
                    <?php endif; ?>
                    
                    <div class="card">
                        <div class="queue-header"><div class="queue-title"><i class="fas fa-users"></i> Current Patient Queue</div></div>
                        <div class="legend">
                            <div class="legend-item emergency"><i class="fas fa-exclamation-circle"></i> Emergency</div>
                            <div class="legend-item urgent"><i class="fas fa-exclamation-triangle"></i> Urgent</div>
                            <div class="legend-item stable"><i class="fas fa-check-circle"></i> Stable</div>
                        </div>
                        <div class="queue-table-header">
                            <div>Date & Time</div>
                            <div>Student Info</div>
                            <div>Vitals/Pain</div>
                            <div>Level</div>
                            <?php if ($userRole === 'physician'): ?><div>Action</div><?php endif; ?>
                        </div>
                        <div id="queueList">
                            <?php if (!empty($today_triage)): ?>
                                <?php foreach ($today_triage as $record): ?>
                                <?php $createdAt = new DateTime($record['created_at']); ?>
                                <div class="queue-row">
                                    <div class="queue-col"><div class="queue-date"><?php echo $createdAt->format('M j, Y'); ?><br><?php echo $createdAt->format('h:i A'); ?></div></div>
                                    <div class="queue-col"><div class="queue-student-id"><?php echo htmlspecialchars($record['student_id']); ?></div><div class="queue-student-name"><?php echo htmlspecialchars($record['student_name']); ?></div></div>
                                    <div class="queue-col"><div class="queue-vitals"><span class="queue-temp"><?php echo htmlspecialchars($record['temperature']); ?>°C</span> | Pain: <span class="queue-pain"><?php echo htmlspecialchars($record['pain_scale']); ?>/10</span></div></div>
                                    <div class="queue-col"><div class="queue-level <?php echo htmlspecialchars($record['triage_level']); ?>"><?php echo strtoupper($record['triage_level']); ?></div></div>
                                    <?php if ($userRole === 'physician'): ?>
                                    <div class="queue-col"><div class="queue-actions"><button class="action-btn primary" onclick="addDiagnosis('<?php echo htmlspecialchars(addslashes($record['student_name'])); ?>', '<?php echo htmlspecialchars($record['student_id']); ?>', <?php echo $record['id']; ?>)"><i class="fas fa-notes-medical"></i> Diagnose</button></div></div>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="queue-row"><div class="queue-col" style="text-align:center;padding:20px;"><div class="queue-subtext">No patients in queue today.</div></div></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Diagnosis Modal (Physician Only) -->
    <?php if ($userRole === 'physician'): ?>
    <div id="diagnosisModal" class="modal">
        <div class="modal-content">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #e5e7eb;">
                <h3 style="color:#0b1a4a;font-size:20px;font-weight:700;"><i class="fas fa-stethoscope" style="color:#8b5cf6;margin-right:10px;"></i>Add Diagnosis</h3>
                <button onclick="closeDiagnosisModal()" style="background:none;border:none;font-size:24px;cursor:pointer;color:#6b7280;">&times;</button>
            </div>
            <form id="diagnosisForm" onsubmit="submitDiagnosis(event)">
                <input type="hidden" id="diagStudentId" name="student_id">
                <input type="hidden" name="triage_id" value="0">
                <input type="hidden" name="action" value="diagnosis">
                <div style="background:#f9fafb;padding:16px;border-radius:10px;margin-bottom:20px;">
                    <p style="font-size:14px;color:#6b7280;margin-bottom:4px;">Patient Name</p>
                    <p id="diagPatientName" style="font-size:16px;font-weight:600;color:#1f2937;"></p>
                </div>
                <div class="form-group" style="margin-bottom:16px;">
                    <label class="form-label">Diagnosis *</label>
                    <textarea id="diagnosis" name="diagnosis" class="form-textarea" placeholder="Enter your diagnosis..." required style="width:100%;min-height:100px;"></textarea>
                </div>
                <div class="form-group" style="margin-bottom:16px;">
                    <label class="form-label">Prescription</label>
                    <div id="prescriptionList">
                        <div class="prescription-item">
                            <input type="text" name="medicine_name[]" class="form-input" placeholder="Medicine name" style="flex:1;">
                            <input type="text" name="dosage[]" class="form-input" placeholder="Dosage" style="width:100px;">
                        </div>
                    </div>
                    <button type="button" onclick="addDiagnosisPrescription()" style="background:#f59e0b;color:white;border:none;padding:10px 16px;border-radius:8px;cursor:pointer;font-weight:600;margin-top:10px;"><i class="fas fa-plus"></i> Add Medicine</button>
                </div>
                <div class="form-group" style="margin-bottom:20px;">
                    <label class="form-label">Medical Notes</label>
                    <textarea id="medicalNotes" name="medical_notes" class="form-textarea" placeholder="Additional medical notes..." style="width:100%;min-height:80px;"></textarea>
                </div>
                <button type="submit" class="assess-btn"><i class="fas fa-save"></i> Save to Medical Record</button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <script>
        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('active'); document.getElementById('main').classList.toggle('shifted'); }
        function setActive(element) { document.querySelectorAll('.menu a').forEach(link => link.classList.remove('active')); element.classList.add('active'); }
        function signOut() { if (confirm('Are you sure you want to sign out?')) window.location.href = 'logout.php'; }
        
        function calculateTriageLevel(temp, pain) {
            if (temp >= 39 || pain >= 8) return 'emergency';
            else if ((temp >= 37.5 && temp <= 38.9) || (pain >= 6 && pain <= 7)) return 'urgent';
            else return 'stable';
        }
        
        function updateRecommendation(level) {
            const recommendationText = document.getElementById('recommendationText');
            const recommendationBadge = document.getElementById('recommendationBadge');
            const badgeText = document.getElementById('badgeText');
            recommendationBadge.style.display = 'inline-flex';
            if (level === 'emergency') { recommendationText.textContent = 'IMMEDIATE ATTENTION REQUIRED'; recommendationBadge.className = 'recommendation-badge emergency'; badgeText.textContent = 'EMERGENCY'; }
            else if (level === 'urgent') { recommendationText.textContent = 'URGENT CARE NEEDED'; recommendationBadge.className = 'recommendation-badge urgent'; badgeText.textContent = 'URGENT'; }
            else { recommendationText.textContent = 'STABLE CONDITION'; recommendationBadge.className = 'recommendation-badge stable'; badgeText.textContent = 'STABLE'; }
        }




        function addDiagnosis(name, studentId, triageId) {
            document.getElementById('diagPatientName').textContent = name;
            document.getElementById('diagStudentId').value = studentId;
            document.querySelector('input[name="triage_id"]').value = triageId;
            document.getElementById('diagnosisModal').style.display = 'block';
        }

        function closeDiagnosisModal() {
            document.getElementById('diagnosisModal').style.display = 'none';
            document.getElementById('diagnosisForm').reset();
        }

        function addDiagnosisPrescription() {
            const list = document.getElementById('prescriptionList');
            const item = document.createElement('div');
            item.className = 'prescription-item';
            item.innerHTML = '<input type="text" name="medicine_name[]" class="form-input" placeholder="Medicine name" style="flex:1;"><input type="text" name="dosage[]" class="form-input" placeholder="Dosage" style="width:100px;">';
            list.appendChild(item);
        }

        function submitDiagnosis(event) {
            event.preventDefault();
            const form = document.getElementById('diagnosisForm');
            const formData = new FormData(form);
            const medicineNames = formData.getAll('medicine_name[]');
            const dosages = formData.getAll('dosage[]');
            let prescriptionText = '';
            for (let i = 0; i < medicineNames.length; i++) {
                if (medicineNames[i]) {
                    prescriptionText += medicineNames[i];
                    if (dosages[i]) prescriptionText += ' - ' + dosages[i];
                    if (i < medicineNames.length - 1) prescriptionText += ', ';
                }
            }
            formData.set('prescription', prescriptionText);
            fetch('smart_triage.php', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if (data.success) { alert(data.message); closeDiagnosisModal(); location.reload(); }
                else { alert('Error: ' + data.message); }
            })
            .catch(error => { console.error('Error:', error); alert('An error occurred.'); });
        }

        function assessPatient(event) {
            event.preventDefault();
            const studentId = document.getElementById('studentId').value;
            const section = document.getElementById('section').value;
            const studentName = document.getElementById('studentName').value;
            const temperature = parseFloat(document.getElementById('temperature').value);
            const painScale = parseInt(document.getElementById('painScale').value);
            const complaint = document.getElementById('complaint').value;
            
            if (!studentId || !section || !studentName || isNaN(temperature) || isNaN(painScale)) {
                alert('Please fill in all required fields correctly.');
                return;
            }
            
            const triageLevel = calculateTriageLevel(temperature, painScale);
            
            const formData = new FormData();
            formData.append('action', 'triage');
            formData.append('student_id', studentId);
            formData.append('section', section);
            formData.append('student_name', studentName);
            formData.append('temperature', temperature);
            formData.append('pain_scale', painScale);
            formData.append('complaint', complaint);
            
            fetch('smart_triage.php', { method: 'POST', body: formData })
            .then(() => {
                alert('Patient assessed successfully! Added to queue.');
                location.reload();
            });
        }

        // Auto-fill student information when Student ID is entered
        const studentIdInput = document.getElementById('studentId');
        const sectionInput = document.getElementById('section');
        const studentNameInput = document.getElementById('studentName');
        
        if (studentIdInput) {
            studentIdInput.addEventListener('blur', function() {
                const studentId = this.value.trim();
                
                if (studentId.length < 2) return;
                
                // Don't search if fields are already filled manually
                if (studentNameInput.value && sectionInput.value) return;
                
                const formData = new FormData();
                formData.append('action', 'search_student');
                formData.append('student_id', studentId);
                
                fetch('smart_triage.php', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    if (data.found) {
                        // Auto-fill the fields
                        if (!studentNameInput.value) {
                            studentNameInput.value = data.student_name;
                        }
                        if (!sectionInput.value && data.section) {
                            sectionInput.value = data.section;
                        }
                    }
                })
                .catch(error => { console.error('Error:', error); });
            });
        }
    </script>
</body>
</html>

