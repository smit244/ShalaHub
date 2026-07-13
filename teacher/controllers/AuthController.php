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
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $_SESSION['error'] = "Email and Password are required.";
            header("Location: ../login.php");
            exit;
        }

        try {
            $query = "SELECT u.id, u.name, u.password, u.school_id, s.school_name, s.status as school_status 
                      FROM users u 
                      JOIN schools s ON u.school_id = s.id 
                      WHERE u.email = :email AND u.role = 'teacher' AND u.status = 'active' LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                if ($user['school_status'] !== 'active') {
                    $_SESSION['error'] = "Your school account is inactive. Please contact the Super Admin.";
                    header("Location: ../login.php");
                    exit;
                }

                if (password_verify($password, $user['password'])) {
                    
                    // Fetch teacher profile to link with the teacher ID if available
                    $teacherQuery = "SELECT id FROM teachers WHERE email = :email LIMIT 1";
                    $teacherStmt = $this->conn->prepare($teacherQuery);
                    $teacherStmt->bindParam(':email', $email);
                    $teacherStmt->execute();
                    $teacherProfile = $teacherStmt->fetch(PDO::FETCH_ASSOC);
                    
                    // Login successful - prevent session fixation
                    session_regenerate_id(false);
                    
                    $_SESSION['user_id'] = $user['id']; // users table ID
                    $_SESSION['teacher_id'] = $teacherProfile ? $teacherProfile['id'] : $user['id']; // profile ID if needed
                    $_SESSION['teacher_name'] = $user['name'];
                    $_SESSION['school_id'] = $user['school_id'];
                    $_SESSION['school_name'] = $user['school_name'];
                    
                    unset($_SESSION['saas_check_time']);
                    unset($_SESSION['school_status']);
                    
                    if (isset($_POST['remember'])) {
                        set_remember_token($user['id']);
                    }
                    
                    header("Location: ../dashboard.php?clear_cache=1");
                    exit;
                }
            }

            $_SESSION['error'] = "Invalid email or password.";
            header("Location: ../login.php");
        } catch (PDOException $e) {
            $_SESSION['error'] = "System error during login.";
            header("Location: ../login.php");
        }
        exit;
    }

    private function logout() {
        if (isset($_SESSION['user_id'])) {
            clear_remember_token($_SESSION['user_id']);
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
