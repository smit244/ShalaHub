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

require_once '../config/database.php';
require_once '../config/auth_middleware.php';
require_once '../helpers/ApiResponse.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    ApiResponse::error("Method not allowed", [], 405);
}

// Authenticate user and check role
$user = authenticate();
if ($user['role'] !== 'super_admin') {
    ApiResponse::error("Unauthorized access", [], 403);
}

$database = new Database();
$db = $database->getConnection();

// Define known modules (tables)
$modules = [
    'schools' => 'Schools Management',
    'plans' => 'Subscription Plans',
    'subscriptions' => 'School Subscriptions',
    'users' => 'Users Management',
    'students' => 'Students',
    'teachers' => 'Teachers',
    'attendance' => 'Attendance',
    'exams' => 'Examinations',
    'fees' => 'Fee Management',
    'homework' => 'Homework Assignments',
    'notices' => 'Notices & Announcements',
    'timetable' => 'Timetables'
];

$summary = [];

try {
    foreach ($modules as $table => $label) {
        $count = 0;
        try {
            $stmt = $db->query("SELECT COUNT(*) as total FROM $table");
            if ($stmt) {
                $count = (int) $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            }
            $status = "Active";
        } catch (PDOException $e) {
            // Table might not exist or error occurred
            $status = "Inactive or Missing";
            $count = 0;
        }

        $summary[] = [
            'module_name' => $label,
            'table_name' => $table,
            'total_records' => $count,
            'status' => $status
        ];
    }

    ApiResponse::success("Modules summary retrieved successfully", $summary);

} catch (Exception $e) {
    ApiResponse::error("Failed to fetch modules summary", [$e->getMessage()], 500);
}
?>
