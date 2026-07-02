<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../config/smtp.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/auth_helper.php';

class AuthController {
    private $userModel;

    public function __construct() {
        $this->userModel = new User();
    }

    public function handleRequest() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['action'])) {
                if ($_POST['action'] === 'register') {
                    $this->register();
                } elseif ($_POST['action'] === 'login') {
                    $this->login();
                }
            }
        } elseif (isset($_GET['action']) && $_GET['action'] === 'logout') {
            $this->logout();
        }
    }

    private function generateRandomPassword($length = 8) {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
        return substr(str_shuffle($chars), 0, $length);
    }

    private function register() {
        $name = $_POST['name'] ?? '';
        $email = $_POST['email'] ?? '';

        if (empty($name) || empty($email)) {
            $_SESSION['error'] = "બધી માહિતી ભરવી જરૂરી છે.";
            header("Location: ../register.php");
            exit;
        }

        if ($this->userModel->emailExists($email)) {
            $_SESSION['error'] = "આ ઈમેલ પહેલેથી રજીસ્ટર થયેલ છે.";
            header("Location: ../register.php");
            exit;
        }

        // ઓટોમેટીક પાસવર્ડ જનરેટ કરો
        $password = $this->generateRandomPassword(10);

        if ($this->userModel->create($name, $email, $password)) {
            // ઈમેલ મોકલો
            $subject = "Welcome to Schoolos Super Admin";
            $message = "
                <h2>રજીસ્ટ્રેશન સફળ રહ્યું!</h2>
                <p>નમસ્કાર $name,</p>
                <p>તમારું સુપર એડમિન એકાઉન્ટ બની ગયું છે. લોગિન કરવા માટે નીચેની માહિતીનો ઉપયોગ કરો:</p>
                <p><b>Email ID:</b> $email</p>
                <p><b>Password:</b> $password</p>
                <br>
                <p>તમે <a href='http://" . $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['PHP_SELF'])) . "/login.php'>અહી ક્લિક કરીને</a> લોગિન કરી શકો છો.</p>
            ";

            sendEmail($email, $subject, $message);

            $_SESSION['success'] = "રજીસ્ટ્રેશન સફળ રહ્યું! તમને ઈમેલ મોકલવામાં આવ્યો છે. (પાસવર્ડ: <b>$password</b>)";
            header("Location: ../login.php");
        } else {
            $_SESSION['error'] = "રજીસ્ટ્રેશન માં ભૂલ આવી. કૃપા કરીને ફરી પ્રયાસ કરો.";
            header("Location: ../register.php");
        }
        exit;
    }

    private function login() {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $_SESSION['error'] = "ઈમેલ અને પાસવર્ડ ભરવા જરૂરી છે.";
            header("Location: ../login.php");
            exit;
        }

        if ($this->userModel->authenticate($email, $password)) {
            $_SESSION['user_id'] = $this->userModel->id;
            $_SESSION['admin_id'] = $this->userModel->id;
            $_SESSION['super_admin_id'] = $this->userModel->id;
            $_SESSION['admin_name'] = $this->userModel->name;
            $_SESSION['super_admin_name'] = $this->userModel->name;
            
            if (isset($_POST['remember'])) {
                set_remember_token($this->userModel->id);
            }
            
            header("Location: ../dashboard.php?clear_cache=1");
        } else {
            $_SESSION['error'] = "ખોટો ઈમેલ અથવા પાસવર્ડ.";
            header("Location: ../login.php");
        }
        exit;
    }

    private function logout() {
        if (isset($_SESSION['user_id'])) {
            clear_remember_token($_SESSION['user_id']);
        } elseif (isset($_SESSION['admin_id'])) {
            clear_remember_token($_SESSION['admin_id']);
        }
        unset($_SESSION['admin_id']);
        unset($_SESSION['super_admin_id']);
        unset($_SESSION['admin_name']);
        unset($_SESSION['super_admin_name']);
        header("Location: ../login.php?clear_cache=1");
        exit;
    }
}

// જો સીધી ફાઈલ રન થાય તો રિકવેસ્ટ હેન્ડલ કરો
if (basename($_SERVER['PHP_SELF']) == 'AuthController.php') {
    $auth = new AuthController();
    $auth->handleRequest();
}
?>
