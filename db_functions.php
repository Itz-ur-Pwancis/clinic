<?php
/**
 * Database Functions
 * BCP Clinic Management System
 * 
 * Contains all CRUD operations for the database
 */

require_once 'db_connection.php';

// ==================== USER FUNCTIONS ====================

/**
 * Authenticate user with username and password
 * @param string $username
 * @param string $password
 * @return array|false
 */
function authenticateUser($username, $password) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        return false;
    } catch (PDOException $e) {
        error_log("Authentication Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get user by username
 * @param string $username
 * @return array|false
 */
function getUserByUsername($username) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get all users
 * @return array
 */
function getAllUsers() {
    $pdo = getDBConnection();
    if (!$pdo) return [];
    
    try {
        $stmt = $pdo->query("SELECT id, username, full_name, role, email, created_at FROM users ORDER BY full_name");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Search users
 * @param string $search
 * @return array
 */
function searchUsers($search) {
    $pdo = getDBConnection();
    if (!$pdo) return [];
    
    try {
        $stmt = $pdo->prepare("SELECT id, username, full_name, role, email, created_at FROM users WHERE 
            username LIKE ? OR 
            full_name LIKE ? OR 
            role LIKE ? OR 
            email LIKE ? 
            ORDER BY full_name");
        $searchTerm = "%$search%";
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Add new user
 * @param array $data
 * @return bool
 */
function addUser($data) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        // Hash the password
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("INSERT INTO users 
            (username, password, full_name, role, email) 
            VALUES (?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['username'],
            $hashedPassword,
            $data['full_name'],
            $data['role'],
            $data['email'] ?? null
        ]);
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Update user
 * @param int $id
 * @param array $data
 * @return bool
 */
function updateUser($id, $data) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        // If password is provided, hash it and update; otherwise keep existing
        if (!empty($data['password'])) {
            $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET 
                username = ?, password = ?, full_name = ?, role = ?, email = ? 
                WHERE id = ?");
            return $stmt->execute([
                $data['username'],
                $hashedPassword,
                $data['full_name'],
                $data['role'],
                $data['email'] ?? null,
                $id
            ]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET 
                username = ?, full_name = ?, role = ?, email = ? 
                WHERE id = ?");
            return $stmt->execute([
                $data['username'],
                $data['full_name'],
                $data['role'],
                $data['email'] ?? null,
                $id
            ]);
        }
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Delete user
 * @param int $id
 * @return bool
 */
function deleteUser($id) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        return $stmt->execute([$id]);
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

// ==================== STUDENT FUNCTIONS ====================

/**
 * Get all students
 * @return array
 */
function getAllStudents() {
    $pdo = getDBConnection();
    if (!$pdo) return [];
    
    try {
        $stmt = $pdo->query("SELECT * FROM students ORDER BY last_name, first_name");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get student by ID
 * @param string $student_id
 * @return array|false
 */
function getStudentById($student_id) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ?");
        $stmt->execute([$student_id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Search students
 * @param string $search
 * @return array
 */
function searchStudents($search) {
    $pdo = getDBConnection();
    if (!$pdo) return [];
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM students WHERE 
            student_id LIKE ? OR 
            first_name LIKE ? OR 
            last_name LIKE ? OR 
            course LIKE ? 
            ORDER BY last_name, first_name");
        $searchTerm = "%$search%";
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Add new student
 * @param array $data
 * @return bool
 */
function addStudent($data) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("INSERT INTO students (student_id, first_name, last_name, email, course, year_level, section, phone, address, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['student_id'],
            $data['first_name'],
            $data['last_name'],
            $data['email'] ?? null,
            $data['course'] ?? null,
            $data['year_level'] ?? null,
            $data['section'] ?? null,
            $data['phone'] ?? null,
            $data['address'] ?? null,
            $data['status'] ?? 'active'
        ]);
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Update student
 * @param string $student_id
 * @param array $data
 * @return bool
 */
function updateStudent($student_id, $data) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("UPDATE students SET 
            first_name = ?, last_name = ?, email = ?, course = ?, 
            year_level = ?, section = ?, phone = ?, address = ?, status = ? 
            WHERE student_id = ?");
        return $stmt->execute([
            $data['first_name'],
            $data['last_name'],
            $data['email'],
            $data['course'],
            $data['year_level'],
            $data['section'],
            $data['phone'],
            $data['address'],
            $data['status'],
            $student_id
        ]);
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

// ==================== TRIAGE FUNCTIONS ====================

/**
 * Get all triage records
 * @return array
 */
function getAllTriageRecords() {
    $pdo = getDBConnection();
    if (!$pdo) return [];
    
    try {
        $stmt = $pdo->query("SELECT * FROM triage_records ORDER BY created_at DESC");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get triage record by ID
 * @param int $id
 * @return array|false
 */
function getTriageById($id) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM triage_records WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Add triage record
 * @param array $data
 * @return bool
 */
function addTriageRecord($data) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("INSERT INTO triage_records 
            (student_id, student_name, section, temperature, pain_scale, complaint, triage_level, assessed_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['student_id'],
            $data['student_name'],
            $data['section'],
            $data['temperature'],
            $data['pain_scale'],
            $data['complaint'],
            $data['triage_level'],
            $data['assessed_by']
        ]);
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Delete triage record
 * @param int $id
 * @return bool
 */
function deleteTriageRecord($id) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("DELETE FROM triage_records WHERE id = ?");
        return $stmt->execute([$id]);
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get today's triage records
 * @return array
 */
function getTodayTriageRecords() {
    $pdo = getDBConnection();
    if (!$pdo) return [];
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM triage_records WHERE DATE(created_at) = CURDATE() ORDER BY created_at DESC");
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Calculate triage level based on vitals
 * @param float $temperature
 * @param int $painScale
 * @return string
 */
function calculateTriageLevel($temperature, $painScale) {
    if ($temperature >= 39 || $painScale >= 8) {
        return 'emergency';
    } elseif (($temperature >= 37.5 && $temperature <= 38.9) || ($painScale >= 6 && $painScale <= 7)) {
        return 'urgent';
    } else {
        return 'stable';
    }
}

// ==================== MEDICAL RECORD FUNCTIONS ====================

/**
 * Get all medical records
 * @return array
 */
function getAllMedicalRecords() {
    $pdo = getDBConnection();
    if (!$pdo) return [];
    
    try {
        $stmt = $pdo->query("SELECT * FROM medical_records ORDER BY created_at DESC");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get medical record by ID
 * @param int $id
 * @return array|false
 */
function getMedicalRecordById($id) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM medical_records WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Add medical record
 * @param array $data
 * @return bool
 */
function addMedicalRecord($data) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("INSERT INTO medical_records 
            (student_id, triage_id, diagnosis, prescription, medical_notes, treated_by) 
            VALUES (?, ?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['student_id'],
            $data['triage_id'] ?? null,
            $data['diagnosis'] ?? null,
            $data['prescription'] ?? null,
            $data['medical_notes'] ?? null,
            $data['treated_by']
        ]);
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get medical records by student ID
 * @param string $student_id
 * @return array
 */
function getMedicalRecordsByStudent($student_id) {
    $pdo = getDBConnection();
    if (!$pdo) return [];
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM medical_records WHERE student_id = ? ORDER BY created_at DESC");
        $stmt->execute([$student_id]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return [];
    }
}

// ==================== MEDICAL CLEARANCE FUNCTIONS ====================

/**
 * Get all clearance records
 * @return array
 */
function getAllClearanceRecords() {
    $pdo = getDBConnection();
    if (!$pdo) return [];
    
    try {
        $stmt = $pdo->query("SELECT * FROM medical_clearance ORDER BY created_at DESC");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get clearance by ID
 * @param int $id
 * @return array|false
 */
function getClearanceById($id) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM medical_clearance WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Add clearance request
 * @param array $data
 * @return bool
 */
function addClearanceRequest($data) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("INSERT INTO medical_clearance 
            (student_id, student_name, purpose, status, requested_by) 
            VALUES (?, ?, ?, 'pending', ?)");
        return $stmt->execute([
            $data['student_id'],
            $data['student_name'],
            $data['purpose'],
            $data['requested_by']
        ]);
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Update clearance status
 * @param int $id
 * @param string $status
 * @param string $approved_by
 * @param string $notes
 * @return bool
 */
function updateClearanceStatus($id, $status, $approved_by, $notes = '') {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("UPDATE medical_clearance SET status = ?, approved_by = ?, notes = ? WHERE id = ?");
        return $stmt->execute([$status, $approved_by, $notes, $id]);
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get pending clearances count
 * @return int
 */
function getPendingClearancesCount() {
    $pdo = getDBConnection();
    if (!$pdo) return 0;
    
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM medical_clearance WHERE status = 'pending'");
        $result = $stmt->fetch();
        return $result['count'];
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return 0;
    }
}

// ==================== MEDICINE FUNCTIONS ====================

/**
 * Get all medicines
 * @return array
 */
function getAllMedicines() {
    $pdo = getDBConnection();
    if (!$pdo) return [];
    
    try {
        $stmt = $pdo->query("SELECT * FROM medicines ORDER BY medicine_name");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get medicine by ID
 * @param int $id
 * @return array|false
 */
function getMedicineById($id) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM medicines WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Add new medicine
 * @param array $data
 * @return bool
 */
function addMedicine($data) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("INSERT INTO medicines 
            (medicine_name, category, quantity, unit, expiry_date, min_stock) 
            VALUES (?, ?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['medicine_name'],
            $data['category'] ?? null,
            $data['quantity'] ?? 0,
            $data['unit'] ?? 'pcs',
            $data['expiry_date'] ?? null,
            $data['min_stock'] ?? 10
        ]);
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Update medicine
 * @param int $id
 * @param array $data
 * @return bool
 */
function updateMedicine($id, $data) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("UPDATE medicines SET 
            medicine_name = ?, category = ?, quantity = ?, unit = ?, 
            expiry_date = ?, min_stock = ? 
            WHERE id = ?");
        return $stmt->execute([
            $data['medicine_name'],
            $data['category'],
            $data['quantity'],
            $data['unit'],
            $data['expiry_date'],
            $data['min_stock'],
            $id
        ]);
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Delete medicine
 * @param int $id
 * @return bool
 */
function deleteMedicine($id) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("DELETE FROM medicines WHERE id = ?");
        return $stmt->execute([$id]);
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get low stock medicines
 * @return array
 */
function getLowStockMedicines() {
    $pdo = getDBConnection();
    if (!$pdo) return [];
    
    try {
        $stmt = $pdo->query("SELECT * FROM medicines WHERE quantity <= min_stock ORDER BY quantity");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Update medicine quantity
 * @param int $id
 * @param int $quantity
 * @return bool
 */
function updateMedicineQuantity($id, $quantity) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("UPDATE medicines SET quantity = quantity + ? WHERE id = ?");
        return $stmt->execute([$quantity, $id]);
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

// ==================== PRESCRIPTION FUNCTIONS ====================

/**
 * Add prescription
 * @param array $data
 * @return bool
 */
function addPrescription($data) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("INSERT INTO prescriptions 
            (medical_record_id, medicine_name, dosage, quantity, notes) 
            VALUES (?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['medical_record_id'],
            $data['medicine_name'],
            $data['dosage'],
            $data['quantity'] ?? null,
            $data['notes'] ?? null
        ]);
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get prescriptions by medical record
 * @param int $medical_record_id
 * @return array
 */
function getPrescriptionsByRecord($medical_record_id) {
    $pdo = getDBConnection();
    if (!$pdo) return [];
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM prescriptions WHERE medical_record_id = ?");
        $stmt->execute([$medical_record_id]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return [];
    }
}

// ==================== ANALYTICS FUNCTIONS ====================

/**
 * Get dashboard statistics
 * @return array
 */
function getDashboardStats() {
    $pdo = getDBConnection();
    if (!$pdo) return [];
    
    try {
        $stats = [];
        
        // Total students
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM students WHERE status = 'active'");
        $stats['total_students'] = $stmt->fetch()['count'];
        
        // Today's triage
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM triage_records WHERE DATE(created_at) = CURDATE()");
        $stats['today_triage'] = $stmt->fetch()['count'];
        
        // Emergency cases today
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM triage_records WHERE triage_level = 'emergency' AND DATE(created_at) = CURDATE()");
        $stats['emergency_today'] = $stmt->fetch()['count'];
        
        // Urgent cases today
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM triage_records WHERE triage_level = 'urgent' AND DATE(created_at) = CURDATE()");
        $stats['urgent_today'] = $stmt->fetch()['count'];
        
        // Stable cases today
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM triage_records WHERE triage_level = 'stable' AND DATE(created_at) = CURDATE()");
        $stats['stable_today'] = $stmt->fetch()['count'];
        
        // Pending clearances
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM medical_clearance WHERE status = 'pending'");
        $stats['pending_clearances'] = $stmt->fetch()['count'];
        
        // Low stock medicines
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM medicines WHERE quantity <= min_stock");
        $stats['low_stock'] = $stmt->fetch()['count'];
        
        // Total medicines
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM medicines");
        $stats['total_medicines'] = $stmt->fetch()['count'];
        
        return $stats;
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get triage statistics for analytics
 * @param string $startDate
 * @param string $endDate
 * @return array
 */
function getTriageStats($startDate = null, $endDate = null) {
    $pdo = getDBConnection();
    if (!$pdo) return [];
    
    try {
        $query = "SELECT 
            DATE(created_at) as date,
            COUNT(*) as total,
            SUM(CASE WHEN triage_level = 'emergency' THEN 1 ELSE 0 END) as emergency,
            SUM(CASE WHEN triage_level = 'urgent' THEN 1 ELSE 0 END) as urgent,
            SUM(CASE WHEN triage_level = 'stable' THEN 1 ELSE 0 END) as stable
            FROM triage_records";
        
        $params = [];
        if ($startDate && $endDate) {
            $query .= " WHERE DATE(created_at) BETWEEN ? AND ?";
            $params = [$startDate, $endDate];
        }
        
        $query .= " GROUP BY DATE(created_at) ORDER BY date DESC";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get medicine usage statistics
 * @return array
 */
function getMedicineStats() {
    $pdo = getDBConnection();
    if (!$pdo) return [];
    
    try {
        $stmt = $pdo->query("SELECT category, COUNT(*) as count, SUM(quantity) as total_quantity FROM medicines GROUP BY category");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return [];
    }
}

// ==================== CLINIC STAFF FUNCTIONS ====================

/**
 * Get all clinic staff members
 * @return array
 */
function getAllClinicStaff() {
    $pdo = getDBConnection();
    if (!$pdo) return [];
    
    try {
        $stmt = $pdo->query("SELECT * FROM clinic_staff ORDER BY last_name, first_name");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get clinic staff by ID
 * @param string $staff_id
 * @return array|false
 */
function getClinicStaffById($staff_id) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM clinic_staff WHERE staff_id = ?");
        $stmt->execute([$staff_id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Add new clinic staff member
 * @param array $data
 * @return bool
 */
function addClinicStaff($data) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("INSERT INTO clinic_staff 
            (staff_id, first_name, last_name, role, shift_start, shift_end, phone, email, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['staff_id'],
            $data['first_name'],
            $data['last_name'],
            $data['role'],
            $data['shift_start'] ?? null,
            $data['shift_end'] ?? null,
            $data['phone'] ?? null,
            $data['email'] ?? null,
            $data['status'] ?? 'active'
        ]);
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Update clinic staff
 * @param string $staff_id
 * @param array $data
 * @return bool
 */
function updateClinicStaff($staff_id, $data) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("UPDATE clinic_staff SET 
            first_name = ?, last_name = ?, role = ?, shift_start = ?, shift_end = ?, 
            phone = ?, email = ?, status = ? 
            WHERE staff_id = ?");
        return $stmt->execute([
            $data['first_name'],
            $data['last_name'],
            $data['role'],
            $data['shift_start'],
            $data['shift_end'],
            $data['phone'],
            $data['email'],
            $data['status'],
            $staff_id
        ]);
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Update clinic staff status
 * @param string $staff_id
 * @param string $status
 * @return bool
 */
function updateClinicStaffStatus($staff_id, $status) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("UPDATE clinic_staff SET status = ? WHERE staff_id = ?");
        return $stmt->execute([$status, $staff_id]);
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Delete clinic staff
 * @param string $staff_id
 * @return bool
 */
function deleteClinicStaff($staff_id) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("DELETE FROM clinic_staff WHERE staff_id = ?");
        return $stmt->execute([$staff_id]);
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Search clinic staff
 * @param string $search
 * @return array
 */
function searchClinicStaff($search) {
    $pdo = getDBConnection();
    if (!$pdo) return [];
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM clinic_staff WHERE 
            staff_id LIKE ? OR 
            first_name LIKE ? OR 
            last_name LIKE ? OR 
            role LIKE ? 
            ORDER BY last_name, first_name");
        $searchTerm = "%$search%";
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return [];
    }
}

// ==================== HEALTH INCIDENT FUNCTIONS ====================

/**
 * Get all health incidents
 * @return array
 */
function getAllHealthIncidents() {
    $pdo = getDBConnection();
    if (!$pdo) return [];
    
    try {
        $stmt = $pdo->query("SELECT * FROM health_incidents ORDER BY created_at DESC");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get health incident by ID
 * @param int $id
 * @return array|false
 */
function getHealthIncidentById($id) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM health_incidents WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Add new health incident
 * @param array $data
 * @return bool
 */
function addHealthIncident($data) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("INSERT INTO health_incidents 
            (incident_no, student_id, student_name, incident_type, temperature, description, action_taken, hospital_transfer, reported_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['incident_no'],
            $data['student_id'],
            $data['student_name'],
            $data['incident_type'],
            $data['temperature'] ?? null,
            $data['description'] ?? null,
            $data['action_taken'] ?? null,
            $data['hospital_transfer'] ?? 0,
            $data['reported_by']
        ]);
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get next incident number
 * @return string
 */
function getNextIncidentNo() {
    $pdo = getDBConnection();
    if (!$pdo) return 'INC-' . date('Y') . '-01';
    
    try {
        $stmt = $pdo->query("SELECT incident_no FROM health_incidents ORDER BY id DESC LIMIT 1");
        $last = $stmt->fetch();
        
        if ($last) {
            $parts = explode('-', $last['incident_no']);
            $num = intval(end($parts)) + 1;
            return 'INC-' . date('Y') . '-' . str_pad($num, 2, '0', STR_PAD_LEFT);
        }
        
        return 'INC-' . date('Y') . '-01';
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return 'INC-' . date('Y') . '-01';
    }
}

/**
 * Search health incidents
 * @param string $search
 * @return array
 */
function searchHealthIncidents($search) {
    $pdo = getDBConnection();
    if (!$pdo) return [];
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM health_incidents WHERE 
            incident_no LIKE ? OR 
            student_id LIKE ? OR 
            student_name LIKE ? OR 
            incident_type LIKE ? 
            ORDER BY created_at DESC");
        $searchTerm = "%$search%";
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get today's health incidents
 * @return array
 */
function getTodayHealthIncidents() {
    $pdo = getDBConnection();
    if (!$pdo) return [];
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM health_incidents WHERE DATE(created_at) = CURDATE() ORDER BY created_at DESC");
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        return [];
    }
}

