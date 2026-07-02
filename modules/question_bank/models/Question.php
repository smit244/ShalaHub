<?php
class Question {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function create($data) {
        $id = $this->generateUUID();
        
        $sql = "INSERT INTO qb_questions (
            id, school_id, board, medium, class_id, subject_id, chapter_id, topic_id,
            question_type, difficulty_level, bloom_level, marks, expected_time_mins,
            content, explanation, hints, status, visibility, created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $this->conn->error);
        }
        
        $stmt->bind_param(
            "sisssiiiissdisssssi",
            $id, $data['school_id'], $data['board'], $data['medium'], $data['class_id'],
            $data['subject_id'], $data['chapter_id'], $data['topic_id'], $data['question_type'],
            $data['difficulty_level'], $data['bloom_level'], $data['marks'], $data['expected_time_mins'],
            $data['content'], $data['explanation'], $data['hints'], $data['status'],
            $data['visibility'], $data['created_by']
        );
        
        if ($stmt->execute()) {
            return $id;
        }
        return false;
    }
    
    public function addMCQOptions($question_id, $options) {
        $sql = "INSERT INTO qb_mcq_options (question_id, option_text, is_correct) VALUES (?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        
        foreach ($options as $opt) {
            $stmt->bind_param("ssi", $question_id, $opt['option_text'], $opt['is_correct']);
            $stmt->execute();
        }
        return true;
    }
    
    public function getList($school_id, $filters = [], $offset = 0, $limit = 50) {
        $sql = "SELECT q.*, c.class_name, s.subject_name 
                FROM qb_questions q 
                LEFT JOIN classes c ON q.class_id = c.id 
                LEFT JOIN subjects s ON q.subject_id = s.id 
                WHERE q.school_id = ? AND q.deleted_at IS NULL";
                
        $types = "i";
        $params = [$school_id];
        
        if (!empty($filters['class_id'])) {
            $sql .= " AND q.class_id = ?";
            $types .= "i";
            $params[] = $filters['class_id'];
        }
        if (!empty($filters['subject_id'])) {
            $sql .= " AND q.subject_id = ?";
            $types .= "i";
            $params[] = $filters['subject_id'];
        }
        if (!empty($filters['question_type'])) {
            $sql .= " AND q.question_type = ?";
            $types .= "s";
            $params[] = $filters['question_type'];
        }
        
        $sql .= " ORDER BY q.created_at DESC LIMIT ?, ?";
        $types .= "ii";
        $params[] = $offset;
        $params[] = $limit;
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    public function getCount($school_id, $filters = []) {
        $sql = "SELECT COUNT(*) as total FROM qb_questions WHERE school_id = ? AND deleted_at IS NULL";
        $types = "i";
        $params = [$school_id];
        
        if (!empty($filters['class_id'])) {
            $sql .= " AND class_id = ?";
            $types .= "i";
            $params[] = $filters['class_id'];
        }
        if (!empty($filters['subject_id'])) {
            $sql .= " AND subject_id = ?";
            $types .= "i";
            $params[] = $filters['subject_id'];
        }
        if (!empty($filters['question_type'])) {
            $sql .= " AND question_type = ?";
            $types .= "s";
            $params[] = $filters['question_type'];
        }
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result['total'];
    }

    private function generateUUID() {
        return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
}
?>
