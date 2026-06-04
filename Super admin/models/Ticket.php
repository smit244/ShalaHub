<?php
require_once __DIR__ . '/../config/database.php';

class Ticket {
    private $conn;
    private $table_name = "support_tickets";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function getAllTickets() {
        // Only if support_tickets table exists, else this might error. Assuming it exists since there is a support/ folder
        $query = "SELECT t.*, s.school_name 
                  FROM " . $this->table_name . " t
                  LEFT JOIN schools s ON t.school_id = s.id
                  ORDER BY t.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTicketById($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>
