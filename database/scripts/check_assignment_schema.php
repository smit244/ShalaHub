<?php
require 'D:\xaampp\htdocs\Schoolos\Super admin\config\database.php';
$db = new Database();
$conn = $db->getConnection();
try {
    $stmt = $conn->query("DESCRIBE teacher_subjects");
    $schema = $stmt->fetchAll(PDO::FETCH_ASSOC);
    file_put_contents('check_schema_subjects.json', json_encode($schema, JSON_PRETTY_PRINT));
} catch (Exception $e) {
    file_put_contents('check_schema_subjects.json', json_encode(['error' => $e->getMessage()]));
}

try {
    $stmt = $conn->query("DESCRIBE class_teachers");
    $schema = $stmt->fetchAll(PDO::FETCH_ASSOC);
    file_put_contents('check_schema_classes.json', json_encode($schema, JSON_PRETTY_PRINT));
} catch (Exception $e) {
    file_put_contents('check_schema_classes.json', json_encode(['error' => $e->getMessage()]));
}
echo "Done";
