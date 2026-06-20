<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
if (!isset($_SESSION['school_admin_id'])) {
    header("Location: ../login.php");
    exit;
}

require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$id = $_GET['id'] ?? null;

if ($id && $conn) {
    try {
        $conn->beginTransaction();

        // 1. Fetch user details
        $stmtGet = $conn->prepare("SELECT * FROM users WHERE id = :id AND school_id = :sid AND role = 'office_executive' LIMIT 1");
        $stmtGet->execute([':id' => $id, ':sid' => $school_id]);
        $user = $stmtGet->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $email = $user['email'];
            $name = $user['name'];
            $phone = $user['mobile'];

            // 2. Archive to removed_accounts
            $stmtArchive = $conn->prepare("INSERT INTO removed_accounts (school_id, original_id, name, email, phone, role, details) VALUES (:sid, :orig_id, :name, :email, :phone, 'office_executive', :details)");
            $stmtArchive->execute([
                ':sid' => $school_id,
                ':orig_id' => $id,
                ':name' => $name,
                ':email' => $email,
                ':phone' => $phone,
                ':details' => json_encode($user, JSON_UNESCAPED_UNICODE)
            ]);

            // 3. Delete user record
            $stmtDel = $conn->prepare("DELETE FROM users WHERE id = :id AND school_id = :sid AND role = 'office_executive'");
            $stmtDel->execute([':id' => $id, ':sid' => $school_id]);

            $conn->commit();
            $_SESSION['success'] = "Office Executive deleted and archived successfully. Email address is now freed.";
        } else {
            $conn->rollBack();
            $_SESSION['error'] = "Office Executive not found or you don't have permission.";
        }
    } catch (Exception $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        $_SESSION['error'] = "Failed to delete office executive: " . $e->getMessage();
    }
}

header("Location: index.php");
exit;
?>
