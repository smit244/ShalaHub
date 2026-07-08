<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/Super admin/config/database.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$fcm_token = $data['fcm_token'] ?? '';

if (empty($fcm_token)) {
    echo json_encode(['status' => 'error', 'message' => 'FCM token is required']);
    exit;
}

$db = new Database();
$conn = $db->getConnection();

if (!$conn) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

try {
    $updated = false;

    if (isset($_SESSION['student_id']) || isset($_SESSION['student_profile_id'])) {
        $id = $_SESSION['student_profile_id'] ?? $_SESSION['student_id'];
        $stmt = $conn->prepare("UPDATE students SET fcm_token = :token WHERE id = :id");
        $stmt->execute(['token' => $fcm_token, 'id' => $id]);
        $updated = true;
    } elseif (isset($_SESSION['teacher_id'])) {
        $id = $_SESSION['teacher_id'];
        $stmt = $conn->prepare("UPDATE teachers SET fcm_token = :token WHERE id = :id");
        $stmt->execute(['token' => $fcm_token, 'id' => $id]);
        $updated = true;
    } elseif (isset($_SESSION['school_admin_id']) || isset($_SESSION['executive_id']) || isset($_SESSION['admin_id'])) {
        $id = $_SESSION['school_admin_id'] ?? $_SESSION['executive_id'] ?? $_SESSION['admin_id'];
        $stmt = $conn->prepare("UPDATE users SET fcm_token = :token WHERE id = :id");
        $stmt->execute(['token' => $fcm_token, 'id' => $id]);
        $updated = true;
    }

    if ($updated) {
        echo json_encode(['status' => 'success', 'message' => 'FCM Token saved successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'User not logged in or invalid session']);
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
