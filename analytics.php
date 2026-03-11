<?php
session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header('Location: login.html');
    exit;
}

$userName = $_SESSION['user_name'];
$userRole = $_SESSION['role'];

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

// Get current month and year
$currentMonth = date('m');
$currentYear = date('Y');

// Total Patients This Month (from triage_records)
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM triage_records WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?");
$stmt->execute([$currentMonth, $currentYear]);
$totalPatients = $stmt->fetch()['count'];

// Total Medical Clearances (all time)
$stmt = $pdo->query("SELECT COUNT(*) as count FROM medical_clearance");
$totalClearances = $stmt->fetch()['count'];

// Pending Clearances
$stmt = $pdo->query("SELECT COUNT(*) as count FROM medical_clearance WHERE status = 'pending'");
$pendingClearances = $stmt->fetch()['count'];

// Approved Clearances
$stmt = $pdo->query("SELECT COUNT(*) as count FROM medical_clearance WHERE status = 'approved'");
$approvedClearances = $stmt->fetch()['count'];

// Emergency Cases This Month
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM triage_records WHERE triage_level = 'emergency' AND MONTH(created_at) = ? AND YEAR(created_at) = ?");
$stmt->execute([$currentMonth, $currentYear]);
$emergencyCases = $stmt->fetch()['count'];

// Urgent Cases This Month
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM triage_records WHERE triage_level = 'urgent' AND MONTH(created_at) = ? AND YEAR(created_at) = ?");
$stmt->execute([$currentMonth, $currentYear]);
$urgentCases = $stmt->fetch()['count'];

// Stable Cases This Month
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM triage_records WHERE triage_level = 'stable' AND MONTH(created_at) = ? AND YEAR(created_at) = ?");
$stmt->execute([$currentMonth, $currentYear]);
$stableCases = $stmt->fetch()['count'];

// Total Health Incidents
$stmt = $pdo->query("SELECT COUNT(*) as count FROM health_incidents");
$totalIncidents = $stmt->fetch()['count'];

// Hospital Transfers
$stmt = $pdo->query("SELECT SUM(hospital_transfer) as count FROM health_incidents");
$hospitalTransfers = $stmt->fetch()['count'] ?? 0;

// Total Medicines
$stmt = $pdo->query("SELECT COUNT(*) as count FROM medicines");
$totalMedicines = $stmt->fetch()['count'];

// Low Stock Medicines
$stmt = $pdo->query("SELECT COUNT(*) as count FROM medicines WHERE quantity <= min_stock");
$lowStockMedicines = $stmt->fetch()['count'];

// Weekly Patient Traffic (last 7 days)
$weeklyData = [];
$dayLabels = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $dayName = date('D', strtotime($date));
    $dayLabels[] = $dayName;
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM triage_records WHERE DATE(created_at) = ?");
    $stmt->execute([$date]);
    $weeklyData[] = $stmt->fetch()['count'];
}

// Triage Level Distribution
$triageDistribution = [
    'emergency' => $emergencyCases,
    'urgent' => $urgentCases,
    'stable' => $stableCases
];

// Monthly trend (last 6 months)
$monthlyLabels = [];
$monthlyData = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('m', strtotime("-$i months"));
    $year = date('Y', strtotime("-$i months"));
    $monthName = date('M', strtotime("-$i months"));
    $monthlyLabels[] = $monthName;
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM triage_records WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?");
    $stmt->execute([$month, $year]);
    $monthlyData[] = $stmt->fetch()['count'];
}

// Top diseases/conditions from complaints
$stmt = $pdo->query("SELECT complaint, COUNT(*) as count FROM triage_records GROUP BY complaint ORDER BY count DESC LIMIT 5");
$topComplaints = $stmt->fetchAll();

// Incident types distribution
$stmt = $pdo->query("SELECT incident_type, COUNT(*) as count FROM health_incidents GROUP BY incident_type ORDER BY count DESC");
$incidentTypes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BCP Clinic - Analytics</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        .sign-out button:hover { background-color: #ef4444; color: white; }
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
        
        /* Stats Grid */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 24px; }
        .stat-card { background: white; border-radius: 16px; padding: 20px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07); transition: all 0.3s; }
        .stat-card:hover { transform: translateY(-4px); box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1); }
        .stat-icon { width: 45px; height: 45px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; color: white; margin-bottom: 12px; }
        .stat-icon.purple { background: linear-gradient(135deg, #8b5cf6, #6d28d9); }
        .stat-icon.green { background: linear-gradient(135deg, #10b981, #059669); }
        .stat-icon.red { background: linear-gradient(135deg, #ef4444, #dc2626); }
        .stat-icon.yellow { background: linear-gradient(135deg, #f59e0b, #d97706); }
        .stat-icon.blue { background: linear-gradient(135deg, #3b82f6, #2563eb); }
        .stat-icon.teal { background: linear-gradient(135deg, #14b8a6, #0d9488); }
        .stat-value { font-size: 28px; font-weight: 700; color: #1f2937; }
        .stat-label { font-size: 13px; color: #6b7280; margin-top: 4px; }
        
        /* Cards */
        .card { background: white; border-radius: 16px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07); padding: 24px; margin-bottom: 24px; }
        .card-title { font-size: 18px; font-weight: 700; color: #0b1a4a; margin-bottom: 20px; display: flex; align-items: center; gap: 8px; }
        .chart-container { position: relative; height: 300px; }
        .chart-row { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
        
        /* Tables */
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th { text-align: left; padding: 12px; font-size: 12px; text-transform: uppercase; color: #6b7280; font-weight: 600; background-color: #f9fafb; border-bottom: 2px solid #e5e7eb; }
        .data-table td { padding: 12px; font-size: 14px; border-bottom: 1px solid #f3f4f6; }
        .data-table tbody tr:hover { background-color: #f9fafb; }
        
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .badge.danger { background-color: #fee2e2; color: #dc2626; }
        .badge.warning { background-color: #fef3c7; color: #d97706; }
        .badge.success { background-color: #d1fae5; color: #059669; }
        .badge.info { background-color: #dbeafe; color: #2563eb; }
        
        @media (max-width: 1024px) {
            .sidebar { transform: translateX(-260px); }
            .main { margin-left: 0; }
            .chart-row { grid-template-columns: 1fr; }
        }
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
                <li><a href="student_record.php"><i class="fas fa-user-graduate"></i> Student Records</a></li>
                <li><a href="smart_triage.php"><i class="fas fa-stethoscope"></i> <?php echo $userRole === 'physician' ? 'Consultation' : 'Smart Triage'; ?></a></li>
                <li><a href="medicine_inventory.php"><i class="fas fa-pills"></i> <?php echo $userRole === 'physician' ? 'Inventory' : 'Medicine Inventory'; ?></a></li>
                <li><a href="medical_clearance.php"><i class="fas fa-file-medical-alt"></i> Medical Clearance</a></li>
                <li><a href="#" class="active"><i class="fas fa-chart-line"></i> <?php echo $userRole === 'physician' ? 'Analytics' : 'Detailed Analytics'; ?></a></li>
                <?php if ($userRole === 'nurse'): ?>
                <li><a href="health_incident.php"><i class="fas fa-exclamation-triangle"></i> Health Incident</a></li>
                <li><a href="clinic_staff.php"><i class="fas fa-user-md"></i> Clinic Staff</a></li>
                <?php endif; ?>
            </ul>
            <div class="sign-out"><button onclick="window.location.href='logout.php'"><i class="fas fa-sign-out-alt"></i> Sign Out</button></div>
        </nav>
        <main class="main">
            <header class="top-header">
                <div class="header-left"><div class="header-icon"><i class="fas fa-chart-line"></i></div><span class="page-title"><?php echo $userRole === 'physician' ? 'ANALYTICS' : 'DETAILED ANALYTICS'; ?></span></div>
                <div class="header-right">
                    <div class="user-info"><div class="user-name"><?php echo htmlspecialchars($userName); ?></div><div class="user-role"><?php echo ucfirst($userRole); ?></div></div>
                </div>
            </header>
            <div class="content">
                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon purple"><i class="fas fa-users"></i></div>
                        <div class="stat-value"><?php echo $totalPatients; ?></div>
                        <div class="stat-label">Patients This Month</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon green"><i class="fas fa-file-medical"></i></div>
                        <div class="stat-value"><?php echo $totalClearances; ?></div>
                        <div class="stat-label">Total Clearances</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon yellow"><i class="fas fa-clock"></i></div>
                        <div class="stat-value"><?php echo $pendingClearances; ?></div>
                        <div class="stat-label">Pending Clearances</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon red"><i class="fas fa-exclamation-circle"></i></div>
                        <div class="stat-value"><?php echo $emergencyCases; ?></div>
                        <div class="stat-label">Emergency Cases</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon blue"><i class="fas fa-user-injured"></i></div>
                        <div class="stat-value"><?php echo $urgentCases; ?></div>
                        <div class="stat-label">Urgent Cases</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon teal"><i class="fas fa-check-circle"></i></div>
                        <div class="stat-value"><?php echo $stableCases; ?></div>
                        <div class="stat-label">Stable Cases</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon red"><i class="fas fa-ambulance"></i></div>
                        <div class="stat-value"><?php echo $hospitalTransfers; ?></div>
                        <div class="stat-label">Hospital Transfers</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon yellow"><i class="fas fa-exclamation-triangle"></i></div>
                        <div class="stat-value"><?php echo $totalIncidents; ?></div>
                        <div class="stat-label">Health Incidents</div>
                    </div>
                </div>
                
                <!-- Charts Row -->
                <div class="chart-row">
                    <div class="card">
                        <div class="card-title"><i class="fas fa-chart-bar" style="color: #8b5cf6;"></i> Weekly Patient Traffic</div>
                        <div class="chart-container">
                            <canvas id="weeklyChart"></canvas>
                        </div>
                    </div>
                    <div class="card">
                        <div class="card-title"><i class="fas fa-chart-pie" style="color: #8b5cf6;"></i> Triage Level Distribution</div>
                        <div class="chart-container">
                            <canvas id="triageChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Monthly Trend -->
                <div class="card">
                    <div class="card-title"><i class="fas fa-chart-line" style="color: #8b5cf6;"></i> Monthly Patient Trend (Last 6 Months)</div>
                    <div class="chart-container">
                        <canvas id="monthlyChart"></canvas>
                    </div>
                </div>
                
                <!-- Bottom Row -->
                <div class="chart-row">
                    <div class="card">
                        <div class="card-title"><i class="fas fa-list" style="color: #8b5cf6;"></i> Top Complaints</div>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Complaint</th>
                                    <th>Count</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topComplaints as $complaint): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($complaint['complaint']); ?></td>
                                    <td><span class="badge info"><?php echo $complaint['count']; ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="card">
                        <div class="card-title"><i class="fas fa-list" style="color: #8b5cf6;"></i> Incident Types</div>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Count</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($incidentTypes as $type): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($type['incident_type']); ?></td>
                                    <td><span class="badge danger"><?php echo $type['count']; ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        // Weekly Patient Traffic Chart
        const weeklyCtx = document.getElementById('weeklyChart').getContext('2d');
        new Chart(weeklyCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($dayLabels); ?>,
                datasets: [{
                    label: 'Patient Visits',
                    data: <?php echo json_encode($weeklyData); ?>,
                    backgroundColor: 'rgba(139, 92, 246, 0.8)',
                    borderColor: '#8b5cf6',
                    borderWidth: 1,
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            }
        });
        
        // Triage Distribution Chart
        const triageCtx = document.getElementById('triageChart').getContext('2d');
        new Chart(triageCtx, {
            type: 'doughnut',
            data: {
                labels: ['Emergency', 'Urgent', 'Stable'],
                datasets: [{
                    data: [<?php echo $emergencyCases; ?>, <?php echo $urgentCases; ?>, <?php echo $stableCases; ?>],
                    backgroundColor: ['#ef4444', '#f59e0b', '#10b981'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
        
        // Monthly Trend Chart
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        new Chart(monthlyCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($monthlyLabels); ?>,
                datasets: [{
                    label: 'Total Patients',
                    data: <?php echo json_encode($monthlyData); ?>,
                    borderColor: '#8b5cf6',
                    backgroundColor: 'rgba(139, 92, 246, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            }
        });
    </script>
</body>
</html>

