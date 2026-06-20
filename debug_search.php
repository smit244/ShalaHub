<?php
require_once __DIR__ . '/Super admin/config/database.php';
$database = new Database();
$conn = $database->getConnection();

$school_id = 1; // Assuming 1 for testing
$q = 'smit';
$searchParam = "%$q%";

$stmt = $conn->prepare("SELECT id, first_name, last_name, admission_no FROM students WHERE school_id = :sid AND status = 'active' AND (first_name LIKE :q OR last_name LIKE :q)");
$stmt->execute([':sid' => $school_id, ':q' => $searchParam]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($students);
