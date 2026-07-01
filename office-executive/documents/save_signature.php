<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signature_data']) && isset($_POST['document_id'])) {
    $doc_id = $_POST['document_id'];
    $data_url = $_POST['signature_data'];
    $redirect_url = $_POST['redirect_url'] ?? 'students.php';
    
    // Extract base64
    list($type, $data) = explode(';', $data_url);
    list(, $data)      = explode(',', $data);
    $data = base64_decode($data);
    
    $uploadDir = __DIR__ . '/../../uploads/school_' . $school_id . '/signatures/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $fileName = 'sig_' . time() . '_' . $doc_id . '.png';
    $targetFile = $uploadDir . $fileName;
    
    if (file_put_contents($targetFile, $data)) {
        $database = new Database();
        $conn = $database->getConnection();
        
        $stmt = $conn->prepare("UPDATE documents SET digital_signature_path = :path WHERE id = :id AND school_id = :sid");
        $stmt->execute([':path' => $fileName, ':id' => $doc_id, ':sid' => $_SESSION['school_id'] ?? 0]);
        
        $_SESSION['success'] = "Digital Signature attached successfully!";
    } else {
        $_SESSION['error'] = "Failed to save digital signature.";
    }
    
    header("Location: " . $redirect_url);
    exit;
}
header("Location: students.php");
exit;
?>
