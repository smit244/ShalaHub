<?php
require 'd:\xammp\htdocs\SchoolOS\Super admin\config\database.php';
$db = new Database();
$conn = $db->getConnection();
$stmt = $conn->query("SELECT * FROM exam_subjects");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    print_r($row);
}
?>
