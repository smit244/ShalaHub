<?php
class Database {
    private $host = "localhost";
    private $db_name = "shalahub"; // ડેટાબેઝ નું નામ
    private $username = "root";    // ડેટાબેઝ યુઝર
    private $password = "";        // ડેટાબેઝ પાસવર્ડ
    public $conn;

    public function __construct() {
        if (!defined('APP_SECRET')) {
            define('APP_SECRET', 'SCHOOLOS_SECURE_QR_VERIFY_2026_KEY_998234');
        }
    }

    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
            $this->conn->exec("set names utf8");
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }

        return $this->conn;
    }
}
?>
