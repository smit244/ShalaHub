<?php
session_start();
require_once __DIR__ . '/../../Super admin/config/database.php';

class AuthController {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function handleRequest() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['action'])) {
                if ($_POST['action'] === 'login') {
                    $this->login();
                }
            }
        } elseif (isset($_GET['action']) && $_GET['action'] === 'logout') {
            $this->logout();
        }
    }

    private function login() {
        $admission_no = $_POST['admission_no'] ?? '';
        $dob = $_POST['dob'] ?? '';

        if (empty($admission_no) || empty($dob)) {
            $_SESSION['error'] = "Admission Number and Date of Birth are required.";
            header("Location: ../login.php");
            exit;
        }

        try {
            $query = "SELECT st.id, st.first_name, st.last_name, st.school_id, st.class_id, st.section_id, st.status 
                      FROM students st 
                      WHERE st.admission_no = :admin_no AND st.dob = :dob LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':admin_no', $admission_no);
            $stmt->bindParam(':dob', $dob);
            $stmt->execute();

            $student = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($student) {
                if ($student['status'] !== 'active') {
                    $_SESSION['error'] = "Your account is inactive. Please contact your school administrator.";
                    header("Location: ../login.php");
                    exit;
                }

                // Check if school is active
                $schoolQuery = "SELECT school_name, status FROM schools WHERE id = :sid LIMIT 1";
                $schoolStmt = $this->conn->prepare($schoolQuery);
                $schoolStmt->bindParam(':sid', $student['school_id']);
                $schoolStmt->execute();
                $school = $schoolStmt->fetch(PDO::FETCH_ASSOC);

                if (!$school || $school['status'] !== 'active') {
                    $_SESSION['error'] = "Your school is currently inactive on the platform.";
                    header("Location: ../login.php");
                    exit;
                }

                // Login successful
                $_SESSION['student_id'] = $student['id'];
                $_SESSION['student_name'] = $student['first_name'] . ' ' . $student['last_name'];
                $_SESSION['school_id'] = $student['school_id'];
                $_SESSION['school_name'] = $school['school_name'];
                $_SESSION['class_id'] = $student['class_id'];
                $_SESSION['section_id'] = $student['section_id'];
                
                header("Location: ../dashboard.php");
                exit;
            }

            $_SESSION['error'] = "Invalid Admission Number or Date of Birth.";
            header("Location: ../login.php");
        } catch (PDOException $e) {
            $_SESSION['error'] = "System error during login.";
            header("Location: ../login.php");
        }
        exit;
    }

    private function logout() {
        session_destroy();
        header("Location: ../login.php");
        exit;
    }
}

if (basename($_SERVER['PHP_SELF']) == 'AuthController.php') {
    $auth = new AuthController();
    $auth->handleRequest();
}
?>
