<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['school_admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_GET['id'] ?? 0;

if ($teacher_id) {
    $database = new Database();
    $conn = $database->getConnection();

    if ($conn) {
        try {
            $conn->beginTransaction();

            // 1. Fetch teacher details
            $stmtGet = $conn->prepare("SELECT * FROM teachers WHERE id = :id AND school_id = :sid LIMIT 1");
            $stmtGet->execute([':id' => $teacher_id, ':sid' => $school_id]);
            $teacher = $stmtGet->fetch(PDO::FETCH_ASSOC);

            if ($teacher) {
                $email = $teacher['email'];
                $name = trim($teacher['first_name'] . ' ' . $teacher['last_name']);
                $phone = $teacher['mobile'];

                // 2. Fetch active user record
                $stmtUser = $conn->prepare("SELECT * FROM users WHERE email = :email AND role = 'teacher' AND school_id = :sid LIMIT 1");
                $stmtUser->execute([':email' => $email, ':sid' => $school_id]);
                $userData = $stmtUser->fetch(PDO::FETCH_ASSOC);

                $archiveDetails = [
                    'teacher' => $teacher,
                    'user' => $userData
                ];

                // 3. Archive to removed_accounts
                $stmtArchive = $conn->prepare("INSERT INTO removed_accounts (school_id, original_id, name, email, phone, role, details) VALUES (:sid, :orig_id, :name, :email, :phone, 'teacher', :details)");
                $stmtArchive->execute([
                    ':sid' => $school_id,
                    ':orig_id' => $teacher_id,
                    ':name' => $name,
                    ':email' => $email,
                    ':phone' => $phone,
                    ':details' => json_encode($archiveDetails, JSON_UNESCAPED_UNICODE)
                ]);

                // 4. Delete teacher record
                $stmtDelTch = $conn->prepare("DELETE FROM teachers WHERE id = :id AND school_id = :sid");
                $stmtDelTch->execute([':id' => $teacher_id, ':sid' => $school_id]);

                // 5. Delete user record
                if ($email) {
                    $stmtDelUser = $conn->prepare("DELETE FROM users WHERE email = :email AND role = 'teacher' AND school_id = :sid");
                    $stmtDelUser->execute([':email' => $email, ':sid' => $school_id]);
                }

                $conn->commit();
                $_SESSION['success'] = "Teacher deleted and archived successfully. Email address is now freed.";
            } else {
                $conn->rollBack();
                $_SESSION['error'] = "Teacher not found or you don't have permission.";
            }
        } catch (Exception $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            $_SESSION['error'] = "Error deleting teacher: " . $e->getMessage();
        }
    }
}

header("Location: index.php");
exit;
?>
