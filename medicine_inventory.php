<?php
session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header('Location: login.html');
    exit;
}

$userName = $_SESSION['user_name'];
$userRole = $_SESSION['role'];

// Include database functions
require_once 'db_functions.php';

// Get medicines data from database
$medicines = getAllMedicines();
$lowStockMedicines = getLowStockMedicines();

// Calculate statistics
$totalMedicines = count($medicines);
$lowStockCount = count($lowStockMedicines);
$inStockCount = $totalMedicines - $lowStockCount;

// Calculate expiry alerts (medicines expiring within 30 days)
$expiryAlertCount = 0;
$today = new DateTime();
$today->setTime(0, 0, 0);
$expiryThreshold = clone $today;
$expiryThreshold->modify('+30 days');

foreach ($medicines as $medicine) {
    if ($medicine['expiry_date']) {
        $expiryDate = new DateTime($medicine['expiry_date']);
        $expiryDate->setTime(0, 0, 0);
        if ($expiryDate <= $expiryThreshold && $expiryDate >= $today) {
            $expiryAlertCount++;
        } elseif ($expiryDate < $today) {
            // Already expired - also count as alert
            $expiryAlertCount++;
        }
    }
}

// Search functionality
$searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';
if (!empty($searchTerm)) {
    $medicines = array_filter($medicines, function($med) use ($searchTerm) {
        return stripos($med['medicine_name'], $searchTerm) !== false || 
               stripos($med['category'], $searchTerm) !== false;
    });
}

// Function to determine stock status
function getStockStatus($quantity, $min_stock) {
    if ($quantity <= $min_stock) {
        return ['class' => 'low', 'label' => 'Low Stock'];
    }
    return ['class' => 'good', 'label' => 'In Stock'];
}

// Function to format expiry date
function formatExpiryDate($expiry_date) {
    if (empty($expiry_date)) {
        return 'N/A';
    }
    $date = new DateTime($expiry_date);
    return $date->format('m/Y');
}

// Handle add medicine form submission
$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_medicine'])) {
    $medicine_name = trim($_POST['medicine_name'] ?? '');
    $brand_name = trim($_POST['brand_name'] ?? '');
    $dosage_mg = trim($_POST['dosage_mg'] ?? '');
    $form_type = $_POST['form_type'] ?? 'tablet';
    $category = trim($_POST['category'] ?? '');
    $quantity = intval($_POST['quantity'] ?? 0);
    $unit = $_POST['unit'] ?? 'pcs';
    $date_stocked = $_POST['date_stocked'] ?? date('Y-m-d');
    $expiry_date = $_POST['expiry_date'] ?? null;
    $min_stock = intval($_POST['min_stock'] ?? 10);
    
    if (empty($medicine_name)) {
        $errorMessage = 'Medicine name is required.';
    } else {
        // Combine medicine name with dosage and form type
        $fullMedicineName = $medicine_name;
        if (!empty($dosage_mg)) {
            $fullMedicineName .= ' ' . $dosage_mg . 'mg';
        }
        if (!empty($brand_name)) {
            $fullMedicineName .= ' (' . $brand_name . ')';
        }
        
        $data = [
            'medicine_name' => $fullMedicineName,
            'category' => $category,
            'quantity' => $quantity,
            'unit' => $unit,
            'expiry_date' => $expiry_date,
            'min_stock' => $min_stock
        ];
        
        if (addMedicine($data)) {
            $successMessage = 'Medicine added successfully!';
            // Refresh medicines list
            $medicines = getAllMedicines();
            $lowStockMedicines = getLowStockMedicines();
            $totalMedicines = count($medicines);
            $lowStockCount = count($lowStockMedicines);
            $inStockCount = $totalMedicines - $lowStockCount;
            
            // Recalculate expiry alerts
            $expiryAlertCount = 0;
            foreach ($medicines as $medicine) {
                if ($medicine['expiry_date']) {
                    $expiryDate = new DateTime($medicine['expiry_date']);
                    $expiryDate->setTime(0, 0, 0);
                    if ($expiryDate <= $expiryThreshold && $expiryDate >= $today) {
                        $expiryAlertCount++;
                    } elseif ($expiryDate < $today) {
                        $expiryAlertCount++;
                    }
                }
            }
        } else {
            $errorMessage = 'Failed to add medicine. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BCP Clinic - Medicine Inventory</title>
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
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 24px; }
        .stat-card { background: white; border-radius: 16px; padding: 20px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07); display: flex; align-items: center; gap: 16px; }
        .stat-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 22px; color: white; }
        .stat-icon.warning { background: linear-gradient(135deg, #fbbf24, #f59e0b); }
        .stat-icon.success { background: linear-gradient(135deg, #34d399, #10b981); }
        .stat-icon.danger { background: linear-gradient(135deg, #f87171, #ef4444); }
        .stat-value { font-size: 28px; font-weight: 700; color: #1f2937; }
        .stat-label { font-size: 13px; color: #6b7280; margin-top: 4px; }
        .card { background: white; border-radius: 16px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07); padding: 24px; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .card-title { font-size: 18px; font-weight: 700; color: #0b1a4a; }
        .search-input { padding: 10px 16px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 14px; width: 300px; }
        .table { width: 100%; border-collapse: collapse; }
        .table th { text-align: left; padding: 14px 16px; font-size: 12px; text-transform: uppercase; color: #6b7280; font-weight: 600; background-color: #f9fafb; border-bottom: 2px solid #e5e7eb; }
        .table td { padding: 16px; border-bottom: 1px solid #f3f4f6; font-size: 14px; }
        .table tbody tr:hover { background-color: #f9fafb; }
        .stock-badge { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .stock-badge.low { background-color: #fee2e2; color: #dc2626; }
        .stock-badge.good { background-color: #d1fae5; color: #059669; }
        
        /* Add Medicine Button */
        .btn-add { background: linear-gradient(135deg, #8b5cf6, #1c33cc); color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 500; display: flex; align-items: center; gap: 8px; transition: all 0.3s; }
        .btn-add:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(139, 92, 246, 0.4); }
        
        /* Modal Styles */
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5); z-index: 2000; justify-content: center; align-items: center; }
        .modal-overlay.active { display: flex; }
        .modal { background: white; border-radius: 16px; padding: 24px; width: 90%; max-width: 500px; max-height: 90vh; overflow-y: auto; box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px solid #e5e7eb; }
        .modal-title { font-size: 18px; font-weight: 700; color: #0b1a4a; }
        .modal-close { background: none; border: none; font-size: 24px; color: #6b7280; cursor: pointer; padding: 0; line-height: 1; }
        .modal-close:hover { color: #1f2937; }
        .form-group { margin-bottom: 16px; }
        .form-label { display: block; font-size: 14px; font-weight: 500; color: #374151; margin-bottom: 6px; }
        .form-input, .form-select { width: 100%; padding: 10px 14px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 14px; transition: border-color 0.3s; }
        .form-input:focus, .form-select:focus { outline: none; border-color: #8b5cf6; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .btn-submit { background: linear-gradient(135deg, #8b5cf6, #1c33cc); color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 600; width: 100%; margin-top: 8px; }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(139, 92, 246, 0.4); }
        
        /* Alert Messages */
        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; }
        .alert-success { background: #d1fae5; color: #059669; border: 1px solid #a7f3d0; }
        .alert-error { background: #fee2e2; color: #dc2626; border: 1px solid #fecaca; }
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
                <li><a href="#" class="active"><i class="fas fa-pills"></i> <?php echo $userRole === 'physician' ? 'Inventory' : 'Medicine Inventory'; ?></a></li>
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
                <div class="header-left"><div class="header-icon"><i class="fas fa-pills"></i></div><span class="page-title"><?php echo $userRole === 'physician' ? 'INVENTORY' : 'MEDICINE INVENTORY'; ?></span></div>
                <div class="header-right">
                    <div class="user-info"><div class="user-name"><?php echo htmlspecialchars($userName); ?></div><div class="user-role"><?php echo ucfirst($userRole); ?></div></div>
                </div>
            </header>
            <div class="content">
                <div class="stats-grid">
                    <div class="stat-card"><div class="stat-icon warning"><i class="fas fa-exclamation-triangle"></i></div><div><div class="stat-value"><?php echo $lowStockCount; ?></div><div class="stat-label">Low Stock</div></div></div>
                    <div class="stat-card"><div class="stat-icon success"><i class="fas fa-check-circle"></i></div><div><div class="stat-value"><?php echo $inStockCount; ?></div><div class="stat-label">In Stock</div></div></div>
                    <div class="stat-card"><div class="stat-icon danger"><i class="fas fa-calendar-exclamation"></i></div><div><div class="stat-value"><?php echo $expiryAlertCount; ?></div><div class="stat-label">Expiry Alert (<30 days)</div></div></div>
                </div>
                <div class="card">
                    <div class="card-header">
                        <div class="card-title"><i class="fas fa-pills" style="color: #8b5cf6; margin-right: 8px;"></i> Medicine Inventory</div>
                        <div style="display: flex; gap: 8px; align-items: center;">
                            <form method="GET" action="" style="display: flex; gap: 8px;">
                                <input type="text" name="search" class="search-input" placeholder="Search medicines..." value="<?php echo htmlspecialchars($searchTerm); ?>">
                                <?php if (!empty($searchTerm)): ?>
                                    <a href="medicine_inventory.php" style="display: flex; align-items: center; padding: 10px 16px; background: #e5e7eb; border-radius: 8px; text-decoration: none; color: #6b7280; font-size: 14px;"><i class="fas fa-times"></i></a>
                                <?php endif; ?>
                            </form>
                            <button type="button" class="btn-add" onclick="document.getElementById('addMedicineModal').classList.add('active')">
                                <i class="fas fa-plus"></i> Add Medicine
                            </button>
                        </div>
                    </div>
                    <table class="table">
                        <thead><tr><th>Medicine Name</th><th>Category</th><th>Quantity</th><th>Expiry Date</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php if (count($medicines) > 0): ?>
                                <?php foreach ($medicines as $medicine): ?>
                                    <?php 
                                        $status = getStockStatus($medicine['quantity'], $medicine['min_stock']);
                                        $expiryDisplay = formatExpiryDate($medicine['expiry_date']);
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($medicine['medicine_name']); ?></td>
                                        <td><?php echo htmlspecialchars($medicine['category'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($medicine['quantity'] . ' ' . ($medicine['unit'] ?? 'pcs')); ?></td>
                                        <td><?php echo htmlspecialchars($expiryDisplay); ?></td>
                                        <td><span class="stock-badge <?php echo $status['class']; ?>"><?php echo $status['label']; ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" style="text-align: center; padding: 30px; color: #6b7280;">No medicines found in inventory.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Add Medicine Modal -->
    <div id="addMedicineModal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <div class="modal-title"><i class="fas fa-plus-circle" style="color: #8b5cf6; margin-right: 8px;"></i>Add New Medicine</div>
                <button type="button" class="modal-close" onclick="document.getElementById('addMedicineModal').classList.remove('active')">&times;</button>
            </div>
            
            <?php if (!empty($successMessage)): ?>
                <div class="alert alert-success"><?php echo $successMessage; ?></div>
            <?php endif; ?>
            
            <?php if (!empty($errorMessage)): ?>
                <div class="alert alert-error"><?php echo $errorMessage; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">Medicine Name *</label>
                    <input type="text" name="medicine_name" class="form-input" placeholder="e.g., Paracetamol, Amoxicillin" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Brand Name</label>
                    <input type="text" name="brand_name" class="form-input" placeholder="e.g., Biogesic, Alaxan">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Dosage (mg)</label>
                        <input type="text" name="dosage_mg" class="form-input" placeholder="e.g., 500">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Form Type</label>
                        <select name="form_type" class="form-select">
                            <option value="tablet">Tablet</option>
                            <option value="capsule">Capsule</option>
                            <option value="syrup">Syrup</option>
                            <option value="injection">Injection</option>
                            <option value="ointment">Ointment</option>
                            <option value="drops">Drops</option>
                            <option value="powder">Powder</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Category</label>
                    <select name="category" class="form-select">
                        <option value="">Select Category</option>
                        <option value="Pain Relief">Pain Relief</option>
                        <option value="Antibiotic">Antibiotic</option>
                        <option value="Antihistamine">Antihistamine</option>
                        <option value="Anti-inflammatory">Anti-inflammatory</option>
                        <option value="Hydration">Hydration</option>
                        <option value="Antiseptic">Antiseptic</option>
                        <option value="Medical Supplies">Medical Supplies</option>
                        <option value="Supplements">Supplements</option>
                        <option value="Anti-diarrheal">Anti-diarrheal</option>
                        <option value="Equipment">Equipment</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Quantity</label>
                        <input type="number" name="quantity" class="form-input" placeholder="0" min="0" value="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Unit</label>
                        <select name="unit" class="form-select">
                            <option value="pcs">Pieces (pcs)</option>
                            <option value="boxes">Boxes</option>
                            <option value="bottles">Bottles</option>
                            <option value="sachets">Sachets</option>
                            <option value="capsules">Capsules</option>
                            <option value="tablets">Tablets</option>
                            <option value="rolls">Rolls</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Date Stocked</label>
                        <input type="date" name="date_stocked" class="form-input" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Expiry Date</label>
                        <input type="date" name="expiry_date" class="form-input">
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Minimum Stock Level</label>
                    <input type="number" name="min_stock" class="form-input" placeholder="10" min="0" value="10">
                </div>
                
                <button type="submit" name="add_medicine" class="btn-submit">
                    <i class="fas fa-save"></i> Save Medicine
                </button>
            </form>
        </div>
    </div>
</body>
</html>

