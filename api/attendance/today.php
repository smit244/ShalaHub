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
$date = $_GET['date'] ?? date('Y-m-d');

try {
    if ($role === 'student') {
        $stmt = $db->prepare("
            SELECT a.status, a.attendance_date 
            FROM attendance_students a 
            JOIN students s ON a.student_id = s.id 
            WHERE s.email = :email AND a.attendance_date = :adate LIMIT 1
        ");
        $stmt->execute(['email' => $user['email'], 'adate' => $date]);
        $attendance = $stmt->fetch(PDO::FETCH_ASSOC);
        
        Response::json([
            "success" => true, 
            "data" => $attendance ? $attendance : ["status" => "Not Marked", "attendance_date" => $date]
        ], 200);
    } 
    elseif ($role === 'teacher' || $role === 'school_admin' || $role === 'super_admin' || $role === 'office_executive') {
        $class_id = $_GET['class_id'] ?? null;
        if (!$class_id) {
            Response::json(["success" => false, "message" => "class_id parameter is required"], 400);
        }
        
        $stmt = $db->prepare("
            SELECT s.id, s.roll_no, CONCAT(s.first_name, ' ', s.last_name) as name, 
                   COALESCE(a.status, 'Not Marked') as status
            FROM students s
            LEFT JOIN attendance_students a ON s.id = a.student_id AND a.attendance_date = :adate
            WHERE s.class_id = :cid AND s.status = 'active'
            ORDER BY CAST(s.roll_no AS UNSIGNED) ASC
        ");
        $stmt->execute(['cid' => $class_id, 'adate' => $date]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        Response::json([
            "success" => true,
            "data" => $students
        ], 200);
    } else {
        Response::json(["success" => false, "message" => "Role not recognized"], 403);
    }
} catch (Exception $e) {
    Response::json(["success" => false, "message" => "Database error: " . $e->getMessage()], 500);
}
?>
