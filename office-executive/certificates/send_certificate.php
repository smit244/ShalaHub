<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
}

require_once __DIR__ . '/../../Super admin/config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = $_POST['request_id'] ?? 0;
    $student_id = $_POST['student_id'] ?? 0;
    $certificate_type = $_POST['certificate_type'] ?? '';
    
    $database = new Database();
    $conn = $database->getConnection();
    
    if ($conn) {
        try {
            if ($request_id) {
                // Update existing request
                $file_path = "/schoolos/student/certificates/view.php?id=" . $request_id;
                $stmt = $conn->prepare("UPDATE certificates SET file_path = :file_path, issue_date = CURDATE() WHERE id = :id");
                $stmt->execute([':file_path' => $file_path, ':id' => $request_id]);
            } else {
                // If generated directly from templates without a request, we create a new entry
                $stmt = $conn->prepare("INSERT INTO certificates (student_id, certificate_type, issue_date) VALUES (:student_id, :type, CURDATE())");
                $stmt->execute([':student_id' => $student_id, ':type' => $certificate_type]);
                $new_id = $conn->lastInsertId();
                
                $file_path = "/schoolos/student/certificates/view.php?id=" . $new_id;
                $updateStmt = $conn->prepare("UPDATE certificates SET file_path = :file_path WHERE id = :id");
                $updateStmt->execute([':file_path' => $file_path, ':id' => $new_id]);
            }
            
            $_SESSION['success'] = "Certificate successfully sent to the student portal.";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    }
    
    header("Location: index.php");
    exit;
}
