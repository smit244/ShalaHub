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

$user = authenticate();
$db = (new Database())->getConnection();

$role = $user['role'] ?? '';
$today = date('l'); // Monday, Tuesday...

try {
    $timetable = [];
    if ($role === 'student') {
        $stmt = $db->prepare("SELECT class_id, section_id FROM students WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $user['email']]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($student) {
            // using generic column names that match standard timetable schemas
            $stmt = $db->prepare("
                SELECT t.start_time, t.end_time, t.subject_id, t.teacher_id 
                FROM timetable t 
                WHERE t.class_id = :cid AND t.day = :day
                ORDER BY t.start_time ASC
            ");
            $stmt->execute(['cid' => $student['class_id'], 'day' => $today]);
            $timetable = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } elseif ($role === 'teacher') {
        $stmt = $db->prepare("SELECT id FROM teachers WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $user['email']]);
        $teacher_id = $stmt->fetchColumn();
        
        $stmt = $db->prepare("
            SELECT t.start_time, t.end_time, t.subject_id, t.class_id 
            FROM timetable t 
            WHERE t.teacher_id = :tid AND t.day = :day
            ORDER BY t.start_time ASC
        ");
        $stmt->execute(['tid' => $teacher_id, 'day' => $today]);
        $timetable = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    Response::json([
        "success" => true,
        "day" => $today,
        "data" => $timetable
    ], 200);
} catch (Exception $e) {
    Response::json(["success" => false, "message" => "Database error: " . $e->getMessage()], 500);
}
?>
