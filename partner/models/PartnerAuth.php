<?php
require_once __DIR__ . '/../../Super admin/config/database.php';

class PartnerAuth {
    private $conn;

    public $id;
    public $partner_table_id;
    public $name;
    public $partner_id_string;
    public $level_name;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function authenticate($email, $password) {
        if ($this->conn === null) {
            die("Database connection failed.");
        }
        
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

        // Rate Limiting Check (Max 5 failed attempts in 15 mins)
        $limitQuery = "SELECT count(*) FROM partner_login_logs 
                       WHERE email = :email AND status = 'failed' 
                       AND created_at >= NOW() - INTERVAL 15 MINUTE";
        $stmtLimit = $this->conn->prepare($limitQuery);
        $stmtLimit->execute([':email' => $email]);
        $failed_attempts = $stmtLimit->fetchColumn();

        if ($failed_attempts >= 5) {
            $this->logLogin($email, null, 'locked');
            return 'locked';
        }
        
        $query = "SELECT u.id, u.name, u.password, p.id as partner_table_id, p.partner_id, pl.name as level_name, p.status 
                  FROM users u 
                  JOIN partners p ON u.id = p.user_id 
                  LEFT JOIN partner_levels pl ON p.level_id = pl.id 
                  WHERE u.email = :email AND u.role = 'partner' LIMIT 1";
                  
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':email' => $email]);

        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (strtolower($row['status']) !== 'active') {
                return 'inactive';
            }
            
            if(password_verify($password, $row['password'])) {
                $this->id = $row['id']; // users.id
                $this->partner_table_id = $row['partner_table_id']; // partners.id
                $this->name = $row['name'];
                $this->partner_id_string = $row['partner_id'];
                $this->level_name = $row['level_name'];
                
                $this->logLogin($email, $this->id, 'success');
                $this->createSession($this->id, $ip_address, $user_agent);

                return true;
            }
        }
        
        $this->logLogin($email, null, 'failed');
        return false;
    }

    private function logLogin($email, $user_id, $status) {
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        // Basic Browser & OS parsing (simplified)
        $browser = 'Unknown';
        $os = 'Unknown';
        if (strpos($user_agent, 'Firefox') !== false) $browser = 'Firefox';
        elseif (strpos($user_agent, 'Chrome') !== false) $browser = 'Chrome';
        elseif (strpos($user_agent, 'Safari') !== false) $browser = 'Safari';
        
        if (strpos($user_agent, 'Windows') !== false) $os = 'Windows';
        elseif (strpos($user_agent, 'Mac') !== false) $os = 'Mac OS';
        elseif (strpos($user_agent, 'Linux') !== false) $os = 'Linux';
        elseif (strpos($user_agent, 'Android') !== false) $os = 'Android';
        elseif (strpos($user_agent, 'iPhone') !== false) $os = 'iOS';

        $stmt = $this->conn->prepare("INSERT INTO partner_login_logs (email, user_id, ip_address, browser, os, status) VALUES (:email, :user_id, :ip, :browser, :os, :status)");
        $stmt->execute([
            ':email' => $email,
            ':user_id' => $user_id,
            ':ip' => $ip_address,
            ':browser' => $browser,
            ':os' => $os,
            ':status' => $status
        ]);
    }

    private function createSession($user_id, $ip_address, $user_agent) {
        $session_id = session_id();
        $time = time();
        
        // Remove old session if it exists for this session_id to avoid unique constraint error
        $this->conn->prepare("DELETE FROM partner_sessions WHERE session_id = ?")->execute([$session_id]);
        
        $stmt = $this->conn->prepare("INSERT INTO partner_sessions (session_id, user_id, ip_address, user_agent, last_activity) VALUES (:sid, :uid, :ip, :ua, :la)");
        $stmt->execute([
            ':sid' => $session_id,
            ':uid' => $user_id,
            ':ip' => $ip_address,
            ':ua' => $user_agent,
            ':la' => $time
        ]);
    }
}
?>
