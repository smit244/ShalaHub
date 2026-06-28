<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$school_id = $_POST['school_id'] ?? null;
$feature = $_POST['feature'] ?? null;
$state = $_POST['state'] ?? null; // 'true' or 'false'

if (!$school_id || !$feature || !isset($state)) {
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    exit;
}

$database = new Database();
$conn = $database->getConnection();

try {
    // 1. Get current features
    $stmt = $conn->prepare("SELECT features FROM schools WHERE id = ?");
    $stmt->execute([$school_id]);
    $school = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$school) {
        echo json_encode(['success' => false, 'message' => 'School not found']);
        exit;
    }

    $all_features_list = ['student_management', 'hr_payroll', 'exams', 'fees', 'digital_locker', 'homework', 'study_materials', 'attendance', 'timetable', 'communication', 'reports', 'teachers', 'office_executives', 'academics'];
    
    if (empty($school['features'])) {
        $current_features = $all_features_list;
    } else {
        $current_features = json_decode($school['features'], true);
        if (!is_array($current_features)) {
            $current_features = $all_features_list;
        }
    }

    // 2. Update array
    if ($state === 'true') {
        if (!in_array($feature, $current_features)) {
            $current_features[] = $feature;
        }
    } else {
        $current_features = array_values(array_filter($current_features, function($f) use ($feature) {
            return $f !== $feature;
        }));
    }

    // 3. Save to database
    $updated_json = json_encode($current_features);
    $updateStmt = $conn->prepare("UPDATE schools SET features = ? WHERE id = ?");
    if ($updateStmt->execute([$updated_json, $school_id])) {
        echo json_encode(['success' => true, 'message' => 'Feature updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database update failed']);
    }

} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
