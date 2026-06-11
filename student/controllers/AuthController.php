<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/auth_helper.php';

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
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $_SESSION['error'] = "Email and Password are required.";
            header("Location: ../login.php");
            exit;
        }

        try {
            // First authenticate from users table
            $query = "SELECT id, name, password, school_id, status FROM users WHERE email = :email AND role = 'student' LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                if ($user['status'] !== 'active') {
                    $_SESSION['error'] = "Your account is inactive. Please contact your school administrator.";
                    header("Location: ../login.php");
                    exit;
                }

                // Check if school is active
                $schoolQuery = "SELECT school_name, status FROM schools WHERE id = :sid LIMIT 1";
                $schoolStmt = $this->conn->prepare($schoolQuery);
                $schoolStmt->bindParam(':sid', $user['school_id']);
                $schoolStmt->execute();
                $school = $schoolStmt->fetch(PDO::FETCH_ASSOC);

                if (!$school || $school['status'] !== 'active') {
                    $_SESSION['error'] = "Your school is currently inactive on the platform.";
                    header("Location: ../login.php");
                    exit;
                }

                // Fetch student profile details using user email or we need to link user_id in students table.
                // Since students table might not have user_id yet, we use email to link it.
                $studentQuery = "SELECT id, class_id, section_id FROM students WHERE email = :email LIMIT 1";
                $studentStmt = $this->conn->prepare($studentQuery);
                $studentStmt->bindParam(':email', $email);
                $studentStmt->execute();
                $studentProfile = $studentStmt->fetch(PDO::FETCH_ASSOC);

                // Login successful
                $_SESSION['student_id'] = $user['id']; // Or $studentProfile['id'] depending on app design. Let's use profile id for student_id and user_id for auth.
                $_SESSION['student_profile_id'] = $studentProfile ? $studentProfile['id'] : null;
                $_SESSION['student_name'] = $user['name'];
                $_SESSION['school_id'] = $user['school_id'];
                $_SESSION['school_name'] = $school['school_name'];
                $_SESSION['class_id'] = $studentProfile ? $studentProfile['class_id'] : null;
                $_SESSION['section_id'] = $studentProfile ? $studentProfile['section_id'] : null;
                
                if (isset($_POST['remember'])) {
                    set_remember_token($user['id']);
                }
                
                header("Location: ../dashboard.php");
                exit;
            }

            $_SESSION['error'] = "Invalid Email or Password.";
            header("Location: ../login.php");
        } catch (PDOException $e) {
            $_SESSION['error'] = "System error during login.";
            header("Location: ../login.php");
        }
        exit;
    }

    private function logout() {
        if (isset($_SESSION['student_id'])) {
            clear_remember_token($_SESSION['student_id']);
        }
        unset($_SESSION['student_id']);
        unset($_SESSION['student_profile_id']);
        unset($_SESSION['student_name']);
        unset($_SESSION['class_id']);
        unset($_SESSION['section_id']);
        header("Location: ../login.php");
        exit;
    }
}

if (basename($_SERVER['PHP_SELF']) == 'AuthController.php') {
    $auth = new AuthController();
    $auth->handleRequest();
}
?>
