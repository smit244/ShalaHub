<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['school_admin_id'])) {
    header("Location: /schoolos/school-admin/login.php");
    exit;
}

$school_id = $_SESSION['school_id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['student_ids']) && is_array($_POST['student_ids'])) {
    $student_ids = $_POST['student_ids'];
    
    $database = new Database();
    $conn = $database->getConnection();

    if ($conn) {
        $successCount = 0;
        $errorCount = 0;

        foreach ($student_ids as $student_id) {
            $student_id = intval($student_id);
            if ($student_id <= 0) continue;

            try {
                $conn->beginTransaction();

                // 1. Fetch student details
                $stmtGet = $conn->prepare("SELECT * FROM students WHERE id = :id AND school_id = :sid LIMIT 1");
                $stmtGet->execute([':id' => $student_id, ':sid' => $school_id]);
                $student = $stmtGet->fetch(PDO::FETCH_ASSOC);

                if ($student) {
                    $email = $student['email'];
                    $name = trim($student['first_name'] . ' ' . $student['last_name']);
                    $phone = $student['mobile'];

                    // 2. Fetch active user record
                    $stmtUser = $conn->prepare("SELECT * FROM users WHERE email = :email AND role = 'student' AND school_id = :sid LIMIT 1");
                    $stmtUser->execute([':email' => $email, ':sid' => $school_id]);
                    $userData = $stmtUser->fetch(PDO::FETCH_ASSOC);

                    $archiveDetails = [
                        'student' => $student,
                        'user' => $userData
                    ];

                    // 3. Archive to removed_accounts
                    $stmtArchive = $conn->prepare("INSERT INTO removed_accounts (school_id, original_id, name, email, phone, role, details) VALUES (:sid, :orig_id, :name, :email, :phone, 'student', :details)");
                    $stmtArchive->execute([
                        ':sid' => $school_id,
                        ':orig_id' => $student_id,
                        ':name' => $name,
                        ':email' => $email,
                        ':phone' => $phone,
                        ':details' => json_encode($archiveDetails, JSON_UNESCAPED_UNICODE)
                    ]);

                    // 4. Delete dependent records
                    $conn->prepare("DELETE FROM assignment_submissions WHERE student_id = ?")->execute([$student_id]);
                    $conn->prepare("DELETE FROM homework_submissions WHERE student_id = ?")->execute([$student_id]);
                    $conn->prepare("DELETE FROM marks WHERE student_id = ?")->execute([$student_id]);
                    $conn->prepare("DELETE FROM attendance_students WHERE student_id = ?")->execute([$student_id]);
                    $conn->prepare("DELETE FROM certificates WHERE student_id = ?")->execute([$student_id]);
                    $conn->prepare("DELETE FROM fee_payments WHERE student_id = ?")->execute([$student_id]);
                    $conn->prepare("DELETE FROM student_complaints WHERE student_id = ?")->execute([$student_id]);
                    $conn->prepare("DELETE FROM student_documents WHERE student_id = ?")->execute([$student_id]);
                    $conn->prepare("DELETE FROM study_planner WHERE student_id = ?")->execute([$student_id]);

                    // 5. Delete student record
                    $stmtDelStu = $conn->prepare("DELETE FROM students WHERE id = :id AND school_id = :sid");
                    $stmtDelStu->execute([':id' => $student_id, ':sid' => $school_id]);

                    // 6. Delete user record
                    if ($email) {
                        $stmtDelUser = $conn->prepare("DELETE FROM users WHERE email = :email AND role = 'student' AND school_id = :sid");
                        $stmtDelUser->execute([':email' => $email, ':sid' => $school_id]);
                    }

                    $conn->commit();
                    $successCount++;
                } else {
                    $conn->rollBack();
                    $errorCount++;
                }
            } catch (Exception $e) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                $lastExceptionMsg = $e->getMessage();
                $errorCount++;
            }
        }
        
        if ($successCount > 0) {
            $_SESSION['success'] = "$successCount student(s) deleted and archived successfully.";
        }
        if ($errorCount > 0) {
            $lastError = isset($lastExceptionMsg) ? " (Last error: $lastExceptionMsg)" : "";
            $_SESSION['error'] = "$errorCount student(s) could not be removed. They might not exist or there was a system error." . $lastError;
        }
    }
} else {
    $_SESSION['error'] = "No students selected or invalid request.";
}

header("Location: index.php");
exit;
?>
