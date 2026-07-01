<?php
require_once __DIR__ . '/../Super admin/config/database.php';

/**
 * Generates and sets a remember token for the given user ID.
 */
function set_remember_token($user_id) {
    $db = new Database();
    $conn = $db->getConnection();
    
    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);
    
    $stmt = $conn->prepare("UPDATE users SET remember_token = :hash WHERE id = :id");
    $stmt->bindParam(':hash', $hash);
    $stmt->bindParam(':id', $user_id);
    
    if ($stmt->execute()) {
        // Set cookie for 10 years (Always keep login)
        setcookie('schoolos_remember', $token, time() + 315360000, "/");
    }
}

/**
 * Clears the remember token from database and unsets the cookie.
 */
function clear_remember_token($user_id) {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("UPDATE users SET remember_token = NULL WHERE id = :id");
    $stmt->bindParam(':id', $user_id);
    $stmt->execute();
    
    setcookie('schoolos_remember', '', time() - 3600, "/");
}

/**
 * Checks for auto-login cookie and logs the user in if valid.
 */
function check_auto_login($role) {
    if (!isset($_COOKIE['schoolos_remember'])) {
        return false;
    }
    
    $token = $_COOKIE['schoolos_remember'];
    $hash = hash('sha256', $token);
    
    $db = new Database();
    $conn = $db->getConnection();
    
    $query = "SELECT id, name, school_id, status FROM users WHERE remember_token = :hash AND role = :role LIMIT 1";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':hash', $hash);
    $stmt->bindParam(':role', $role);
    $stmt->execute();
    
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && $user['status'] === 'active') {
        // Additional checks depending on role (like school active status)
        if ($user['school_id']) {
            $schoolQuery = "SELECT school_name, status FROM schools WHERE id = :sid LIMIT 1";
            $schoolStmt = $conn->prepare($schoolQuery);
            $schoolStmt->bindParam(':sid', $user['school_id']);
            $schoolStmt->execute();
            $school = $schoolStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$school || $school['status'] !== 'active') {
                return false;
            }
            $_SESSION['school_name'] = $school['school_name'];
        }
        
        // Log them in by setting session variables
        $_SESSION['school_id'] = $user['school_id'];
        unset($_SESSION['saas_check_time']);
        unset($_SESSION['school_status']);
        
        switch ($role) {
            case 'student':
                $_SESSION['student_id'] = $user['id'];
                $_SESSION['student_name'] = $user['name'];
                
                $studentQuery = "SELECT id, class_id, section_id FROM students WHERE email = (SELECT email FROM users WHERE id = :uid) LIMIT 1";
                $studentStmt = $conn->prepare($studentQuery);
                $studentStmt->bindParam(':uid', $user['id']);
                $studentStmt->execute();
                $studentProfile = $studentStmt->fetch(PDO::FETCH_ASSOC);
                
                $_SESSION['student_profile_id'] = $studentProfile ? $studentProfile['id'] : null;
                $_SESSION['class_id'] = $studentProfile ? $studentProfile['class_id'] : null;
                $_SESSION['section_id'] = $studentProfile ? $studentProfile['section_id'] : null;
                break;
                
            case 'teacher':
                $teacherQuery = "SELECT id FROM teachers WHERE email = (SELECT email FROM users WHERE id = :uid) LIMIT 1";
                $teacherStmt = $conn->prepare($teacherQuery);
                $teacherStmt->bindParam(':uid', $user['id']);
                $teacherStmt->execute();
                $teacherProfile = $teacherStmt->fetch(PDO::FETCH_ASSOC);
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['teacher_id'] = $teacherProfile ? $teacherProfile['id'] : $user['id'];
                $_SESSION['teacher_name'] = $user['name'];
                break;
                
            case 'school_admin':
                $_SESSION['school_admin_id'] = $user['id'];
                $_SESSION['school_admin_name'] = $user['name'];
                break;
                
            case 'office_executive':
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['office_executive_id'] = $user['id'];
                $_SESSION['office_executive_name'] = $user['name'];
                break;
                
            case 'super_admin':
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['super_admin_id'] = $user['id'];
                $_SESSION['admin_name'] = $user['name'];
                $_SESSION['super_admin_name'] = $user['name'];
                break;
        }
        
        return true;
    }
    
    return false;
}
?>
