<?php
session_start();
require_once __DIR__ . '/../Super admin/config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['office_executive_id']) || !isset($_SESSION['school_id'])) {
    echo json_encode([]);
    exit;
}

$school_id = $_SESSION['school_id'];
$query = isset($_GET['q']) ? trim($_GET['q']) : '';

if (strlen($query) < 2) {
    echo json_encode([]);
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$results = [];

if ($conn) {
    try {
        $searchParam = '%' . $query . '%';

        // Search Students
        $stmt = $conn->prepare("SELECT id, first_name, last_name, admission_no FROM students WHERE school_id = :sid AND status = 'active' AND (first_name LIKE :q OR last_name LIKE :q OR admission_no LIKE :q) LIMIT 5");
        $stmt->bindParam(':sid', $school_id);
        $stmt->bindParam(':q', $searchParam);
        $stmt->execute();
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($students as $student) {
            $results[] = [
                'name' => $student['first_name'] . ' ' . $student['last_name'],
                'subtext' => 'Student · Admission No: ' . $student['admission_no'],
                'type' => 'Student',
                'icon' => '<i class="fa-solid fa-user-graduate text-primary-500"></i>',
                'url' => '/schoolos/office-executive/students/view.php?id=' . $student['id']
            ];
        }

        // Search Teachers
        $stmt = $conn->prepare("SELECT id, first_name, last_name FROM teachers WHERE school_id = :sid AND status = 'active' AND (first_name LIKE :q OR last_name LIKE :q) LIMIT 5");
        $stmt->bindParam(':sid', $school_id);
        $stmt->bindParam(':q', $searchParam);
        $stmt->execute();
        $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($teachers as $teacher) {
            $results[] = [
                'name' => $teacher['first_name'] . ' ' . $teacher['last_name'],
                'subtext' => 'Teacher',
                'type' => 'Teacher',
                'icon' => '<i class="fa-solid fa-chalkboard-user text-amber-500"></i>',
                'url' => '/schoolos/office-executive/teachers/view.php?id=' . $teacher['id']
            ];
        }

    } catch (PDOException $e) {
        // error handled silently for AJAX
    }
}

echo json_encode($results);
