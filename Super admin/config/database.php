<?php
class Database {
    // Write (Master) Database Credentials
    private $host = "localhost";
    private $db_name = "shalahub"; // ડેટાબેઝ નું નામ
    private $username = "root";    // ડેટાબેઝ યુઝર
    private $password = "";        // ડેટાબેઝ પાસવર્ડ
    
    // Static properties for Connection Pooling (Singleton per request)
    private static $write_conn = null;
    private static $read_conn = null;
    
    public $conn; // Kept for backward compatibility

    public function __construct() {
        if (!defined('APP_SECRET')) {
            define('APP_SECRET', 'SCHOOLOS_SECURE_QR_VERIFY_2026_KEY_998234');
        }
    }

    /**
     * Get Write Connection (Master)
     * Used for INSERT, UPDATE, DELETE queries
     */
    public function getWriteConnection() {
        if (self::$write_conn === null) {
            try {
                // PDO::ATTR_PERSISTENT uses connection pooling at PHP level
                $options = array(
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_PERSISTENT => true 
                );
                
                self::$write_conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8", $this->username, $this->password, $options);
            } catch(PDOException $exception) {
                // Log the error instead of echoing exact details to users for security
                error_log("Database Write Connection error: " . $exception->getMessage());
                echo "Database connection error.";
            }
        }
        $this->conn = self::$write_conn;
        return self::$write_conn;
    }

    /**
     * Get Read Connection (Replica)
     * Used for SELECT queries
     */
    public function getReadConnection() {
        if (self::$read_conn === null) {
            // In a high-scale environment, configure a read replica host here.
            // For now, it defaults to the write connection (Master).
            self::$read_conn = $this->getWriteConnection();
        }
        $this->conn = self::$read_conn;
        return self::$read_conn;
    }

    /**
     * Backward compatibility method
     * Routes all existing $db->getConnection() calls to the Write Connection
     */
    public function getConnection() {
        return $this->getWriteConnection();
    }
}
?>
