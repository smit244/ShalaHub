<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/auth_helper.php';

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
        $login_id = trim($_POST['admission_no_email'] ?? ($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if (empty($login_id) || empty($password)) {
            $_SESSION['error'] = "Login ID and Password are required.";
            header("Location: ../login.php");
            exit;
        }

        try {
            // Check if login ID is an admission number in students table
            $studentQuery = "SELECT email FROM students WHERE admission_no = :login_id1 OR email = :login_id2 LIMIT 1";
            $studentStmt = $this->conn->prepare($studentQuery);
            $studentStmt->bindParam(':login_id1', $login_id);
            $studentStmt->bindParam(':login_id2', $login_id);
            $studentStmt->execute();
            $studentMatch = $studentStmt->fetch(PDO::FETCH_ASSOC);
            
            $email_to_check = ($studentMatch && !empty($studentMatch['email'])) ? $studentMatch['email'] : $login_id;

            // Authenticate from users table
            $query = "SELECT id, name, password, school_id, status FROM users WHERE (email = :email1 OR mobile = :email2) AND role = 'student' LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':email1', $email_to_check);
            $stmt->bindParam(':email2', $email_to_check);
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

                // Fetch student profile details joining classes and sections
                $studentQuery = "SELECT s.id, s.class_id, s.section_id, s.photo, s.doc_passport, c.class_name, sec.section_name 
                                 FROM students s 
                                 LEFT JOIN classes c ON s.class_id = c.id
                                 LEFT JOIN sections sec ON s.section_id = sec.id
                                 WHERE s.email = :email LIMIT 1";
                $studentStmt = $this->conn->prepare($studentQuery);
                $studentStmt->bindParam(':email', $email_to_check);
                $studentStmt->execute();
                $studentProfile = $studentStmt->fetch(PDO::FETCH_ASSOC);
 
                // Login successful - prevent session fixation
                session_regenerate_id(false);
                
                $_SESSION['student_id'] = $user['id']; // Or $studentProfile['id'] depending on app design. Let's use profile id for student_id and user_id for auth.
                $_SESSION['student_profile_id'] = $studentProfile ? $studentProfile['id'] : null;
                $_SESSION['student_name'] = $user['name'];
                $_SESSION['school_id'] = $user['school_id'];
                $_SESSION['school_name'] = $school['school_name'];
                $_SESSION['class_id'] = $studentProfile ? $studentProfile['class_id'] : null;
                $_SESSION['section_id'] = $studentProfile ? $studentProfile['section_id'] : null;
                $_SESSION['class_name'] = $studentProfile ? $studentProfile['class_name'] : null;
                $_SESSION['section_name'] = $studentProfile ? $studentProfile['section_name'] : null;
                $_SESSION['student_photo'] = ($studentProfile && !empty($studentProfile['photo'])) ? $studentProfile['photo'] : (($studentProfile && !empty($studentProfile['doc_passport'])) ? $studentProfile['doc_passport'] : '');
                
                unset($_SESSION['saas_check_time']);
                unset($_SESSION['school_status']);
                
                if (isset($_POST['remember'])) {
                    set_remember_token($user['id']);
                }
                
                header("Location: ../dashboard.php?clear_cache=1");
                exit;
            }

            $_SESSION['error'] = "Invalid Login ID or Password.";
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
        // Completely destroy session to prevent multi-tenant bleed
        session_unset();
        session_destroy();
        
        header("Location: ../login.php?clear_cache=1");
        exit;
    }
}

if (basename($_SERVER['PHP_SELF']) == 'AuthController.php') {
    $auth = new AuthController();
    $auth->handleRequest();
}
?>
