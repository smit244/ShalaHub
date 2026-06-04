<?php
class Database {
    private $host = "localhost";
    private $db_name = "shalahub"; // ડેટાબેઝ નું નામ
    private $username = "root";    // ડેટાબેઝ યુઝર
    private $password = "";        // ડેટાબેઝ પાસવર્ડ
    public $conn;

    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->exec("set names utf8");
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }

        return $this->conn;
    }
}
?>
