<?php
require_once __DIR__ . '/../config/database.php';

class User {
    private $conn;
    private $table_name = "users"; // એડમિન માટેનું ટેબલ (now uses global users table)

    public $id;
    public $name;
    public $email;
    public $password;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // નવો યુઝર બનાવો (Registration)
    public function create($name, $email, $password) {
        if ($this->conn === null) {
            die("Database connection failed. Please check your database configuration.");
        }
        $query = "INSERT INTO " . $this->table_name . " (role, name, email, password) VALUES ('super_admin', :name, :email, :password)";
        
        $stmt = $this->conn->prepare($query);

        // Sanitize
        $name = htmlspecialchars(strip_tags($name));
        $email = htmlspecialchars(strip_tags($email));
        // Password Hashing
        $password_hash = password_hash($password, PASSWORD_BCRYPT);

        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password', $password_hash);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // ઈમેલ પહેલેથી છે કે નહિ તે ચેક કરો
    public function emailExists($email) {
        if ($this->conn === null) {
            die("Database connection failed. Please check your database configuration.");
        }
        $query = "SELECT id FROM " . $this->table_name . " WHERE email = ? AND role = 'super_admin' LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $email);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    // લોગિન ચેક કરો
    public function authenticate($email, $password) {
        if ($this->conn === null) {
            die("Database connection failed. Please check your database configuration.");
        }
        $query = "SELECT id, name, password FROM " . $this->table_name . " WHERE email = ? AND role = 'super_admin' LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $email);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if(password_verify($password, $row['password'])) {
                $this->id = $row['id'];
                $this->name = $row['name'];
                return true;
            }
        }
        return false;
    }
}
?>
