<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/auth_middleware.php';

// Authenticate user
$user = authenticate();

$database = new Database();
$db = $database->getConnection();

$role = $user['role'] ?? '';
$userId = $user['id'] ?? 0;

$data = [];

try {
    if ($role === 'super_admin') {
        // Super admin stats
        $stmt = $db->query("SELECT (SELECT COUNT(*) FROM schools) as total_schools, (SELECT COUNT(*) FROM users WHERE role = 'student') as total_students, (SELECT COUNT(*) FROM users WHERE role = 'teacher') as total_teachers");
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        $data['dashboard_type'] = 'super_admin';
    } 
    elseif ($role === 'school_admin' || $role === 'office_executive') {
        // School Admin stats (Assuming school_id logic would be here, but for simplicity getting overall if not bound)
        $stmt = $db->query("SELECT (SELECT COUNT(*) FROM students) as total_students, (SELECT COUNT(*) FROM teachers) as total_teachers, (SELECT COUNT(*) FROM classes) as total_classes");
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        $data['dashboard_type'] = 'school_admin';
    }
    elseif ($role === 'teacher') {
        // Teacher stats
        // We need to fetch teacher's specific ID based on user ID
        $stmt = $db->prepare("SELECT id FROM teachers WHERE email = :email LIMIT 1");
        $stmt->bindParam(':email', $user['email']);
        $stmt->execute();
        $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $teacherId = $teacher ? $teacher['id'] : 0;
        
        // Example stats: assigned subjects or classes
        $stmt = $db->prepare("SELECT COUNT(*) as total_subjects FROM subject_teachers WHERE teacher_id = :tid");
        $stmt->bindParam(':tid', $teacherId);
        $stmt->execute();
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $data['total_assigned_subjects'] = $stats['total_subjects'];
        $data['dashboard_type'] = 'teacher';
    }
    elseif ($role === 'student') {
        // Student stats
        $stmt = $db->prepare("SELECT class_id, section_id FROM students WHERE email = :email LIMIT 1");
        $stmt->bindParam(':email', $user['email']);
        $stmt->execute();
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($student) {
            $classId = $student['class_id'];
            $sectionId = $student['section_id'];
            
            // Example stats: homework count for their class
            $stmt = $db->prepare("SELECT COUNT(*) as pending_homework FROM homework WHERE class_id = :cid AND section_id = :sid");
            $stmt->bindParam(':cid', $classId);
            $stmt->bindParam(':sid', $sectionId);
            $stmt->execute();
            $homeworkStats = $stmt->fetch(PDO::FETCH_ASSOC);
            $data['pending_homework'] = $homeworkStats['pending_homework'];
        }
        $data['dashboard_type'] = 'student';
    } else {
        Response::json(["success" => false, "message" => "Role not recognized for dashboard"], 403);
    }
    
    Response::json([
        "success" => true,
        "data" => $data
    ], 200);

} catch (Exception $e) {
    Response::json(["success" => false, "message" => "Database error: " . $e->getMessage()], 500);
}
?>
