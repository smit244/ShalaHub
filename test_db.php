<?php
require 'd:/xammp/htdocs/SchoolOS/Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
try {
    $q = 'SELECT email FROM students WHERE admission_no = :l OR email = :l LIMIT 1';
    $stmt = $conn->prepare($q);
    $l = 'test';
    $stmt->bindParam(':l', $l);
    $stmt->execute();
    print_r($stmt->fetchAll());
} catch(Exception $e) {
    echo $e->getMessage();
}
?>
