<?php
require_once __DIR__ . '/../config/database.php';

class Subscription {
    private $conn;
    private $table_name = "subscriptions";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function getAllSubscriptions() {
        $query = "SELECT sub.*, sch.school_name 
                  FROM " . $this->table_name . " sub
                  LEFT JOIN schools sch ON sub.school_id = sch.id
                  ORDER BY sub.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getActiveSubscriptions() {
        $query = "SELECT sub.*, sch.school_name 
                  FROM " . $this->table_name . " sub
                  LEFT JOIN schools sch ON sub.school_id = sch.id
                  WHERE sub.status = 'active'
                  ORDER BY sub.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSubscriptionById($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getSubscriptionsBySchool($school_id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE school_id = :school_id ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':school_id', $school_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
