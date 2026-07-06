<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../models/PartnerAuth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/auth_helper.php';

class AuthController {
    private $partnerAuth;

    public function __construct() {
        $this->partnerAuth = new PartnerAuth();
    }

    public function handleRequest() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['action'])) {
                if ($_POST['action'] === 'login') {
                    $this->login();
                } elseif ($_POST['action'] === 'forgot_password') {
                    $this->forgotPassword();
                } elseif ($_POST['action'] === 'reset_password') {
                    $this->resetPassword();
                }
            }
        } elseif (isset($_GET['action']) && $_GET['action'] === 'logout') {
            $this->logout();
        }
    }

    private function login() {
        header('Content-Type: application/json');
        
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Email and Password are required.']);
            exit;
        }

        $authResult = $this->partnerAuth->authenticate($email, $password);

        if ($authResult === true) {
            // Login successful - prevent session fixation
            session_regenerate_id(true);
            
            $_SESSION['user_id'] = $this->partnerAuth->id;
            $_SESSION['partner_id'] = $this->partnerAuth->partner_table_id;
            $_SESSION['partner_name'] = $this->partnerAuth->name;
            $_SESSION['partner_code'] = $this->partnerAuth->partner_id_string;
            $_SESSION['partner_level'] = $this->partnerAuth->level_name;
            
            if (isset($_POST['remember'])) {
                set_remember_token($this->partnerAuth->id);
            }
            
            echo json_encode(['success' => true, 'message' => 'Login successful']);
        } elseif ($authResult === 'locked') {
            echo json_encode(['success' => false, 'message' => 'Too many failed attempts. Account locked for 15 minutes.']);
        } elseif ($authResult === 'inactive') {
            echo json_encode(['success' => false, 'message' => 'Your account is not active. Please contact support.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
        }
        exit;
    }

    private function logout() {
        if (isset($_SESSION['user_id'])) {
            clear_remember_token($_SESSION['user_id']);
        }
        
        // Remove from partner_sessions
        $session_id = session_id();
        $db = new Database();
        $conn = $db->getConnection();
        $conn->prepare("DELETE FROM partner_sessions WHERE session_id = ?")->execute([$session_id]);
        
        // Completely destroy session to prevent multi-tenant bleed
        session_unset();
        session_destroy();
        
        header("Location: ../login.php?clear_cache=1");
        exit;
    }

    private function forgotPassword() {
        header('Content-Type: application/json');
        $email = $_POST['email'] ?? '';
        
        if (empty($email)) {
            echo json_encode(['success' => false, 'message' => 'Email is required.']);
            exit;
        }

        $db = new Database();
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = :email AND role = 'partner' LIMIT 1");
        $stmt->execute([':email' => $email]);
        
        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            $token = bin2hex(random_bytes(32));
            
            // Delete old tokens
            $conn->prepare("DELETE FROM partner_password_resets WHERE user_id = ?")->execute([$user['id']]);
            
            // Insert new token (valid for 30 mins)
            $conn->prepare("INSERT INTO partner_password_resets (user_id, token, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))")
                 ->execute([$user['id'], $token]);
                 
            // TODO: In production, send email here with link: /partner/reset-password.php?token=$token
            
            // Simulating email success
            echo json_encode(['success' => true, 'message' => 'If an account exists with this email, a password reset link has been sent.']);
        } else {
            // Security: don't reveal if email exists or not
            echo json_encode(['success' => true, 'message' => 'If an account exists with this email, a password reset link has been sent.']);
        }
        exit;
    }

    private function resetPassword() {
        header('Content-Type: application/json');
        
        $token = $_POST['token'] ?? '';
        $password = $_POST['password'] ?? '';
        $password_confirmation = $_POST['password_confirmation'] ?? '';
        
        if (empty($token) || empty($password) || empty($password_confirmation)) {
            echo json_encode(['success' => false, 'message' => 'All fields are required.']);
            exit;
        }
        
        if ($password !== $password_confirmation) {
            echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
            exit;
        }
        
        if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*])[A-Za-z\d!@#$%^&*]{8,}$/', $password)) {
            echo json_encode(['success' => false, 'message' => 'Password does not meet security requirements.']);
            exit;
        }

        $db = new Database();
        $conn = $db->getConnection();
        
        // Verify token
        $stmt = $conn->prepare("SELECT user_id FROM partner_password_resets WHERE token = ? AND expires_at > NOW()");
        $stmt->execute([$token]);
        
        if ($stmt->rowCount() > 0) {
            $reset = $stmt->fetch(PDO::FETCH_ASSOC);
            $user_id = $reset['user_id'];
            
            // Check if it's a previously used password? (We aren't storing password history yet, but we could)
            
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $conn->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $user_id]);
            
            // Invalidate all old sessions for this user (force logout from other devices)
            $conn->prepare("DELETE FROM partner_sessions WHERE user_id = ?")->execute([$user_id]);
            
            // Delete token
            $conn->prepare("DELETE FROM partner_password_resets WHERE user_id = ?")->execute([$user_id]);
            
            // Log Activity
            $stmtEmail = $conn->prepare("SELECT email FROM users WHERE id = ?");
            $stmtEmail->execute([$user_id]);
            $email = $stmtEmail->fetchColumn();
            
            $conn->prepare("INSERT INTO partner_login_logs (email, user_id, ip_address, status) VALUES (?, ?, ?, 'success')")
                 ->execute([$email, $user_id, $_SERVER['REMOTE_ADDR']]);
                 
            echo json_encode(['success' => true, 'message' => 'Password reset successfully. You can now login.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid or expired token.']);
        }
        exit;
    }
}

$controller = new AuthController();
$controller->handleRequest();
?>
