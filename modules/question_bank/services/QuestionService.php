<?php
require_once __DIR__ . '/../models/Question.php';

class QuestionService {
    private $db;
    private $questionModel;

    public function __construct($dbConnection) {
        $this->db = $dbConnection;
        $this->questionModel = new Question($dbConnection);
    }

    public function createQuestion($data, $options = [], $attachments = [], $tags = []) {
        try {
            $this->db->begin_transaction();

            // Validate mandatory fields
            if (empty($data['content']) || empty($data['school_id'])) {
                throw new Exception("Content and School ID are required.");
            }

            // Create base question
            $question_id = $this->questionModel->create($data);
            if (!$question_id) {
                throw new Exception("Failed to create question.");
            }

            // Handle MCQ Options
            if ($data['question_type'] === 'MCQ' && !empty($options)) {
                $hasCorrect = false;
                foreach ($options as $opt) {
                    if ($opt['is_correct']) $hasCorrect = true;
                }
                if (!$hasCorrect) {
                    throw new Exception("MCQ questions must have at least one correct option.");
                }
                
                if (!$this->questionModel->addMCQOptions($question_id, $options)) {
                    throw new Exception("Failed to add MCQ options.");
                }
            }

            // TODO: Process Attachments and Tags here using separate models/queries

            $this->logAction($question_id, 'CREATE', $data['created_by'], null, json_encode($data));

            $this->db->commit();
            return ['status' => true, 'id' => $question_id];

        } catch (Exception $e) {
            $this->db->rollback();
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    public function getQuestionsList($school_id, $filters = [], $page = 1, $per_page = 50) {
        $offset = ($page - 1) * $per_page;
        $total = $this->questionModel->getCount($school_id, $filters);
        $items = $this->questionModel->getList($school_id, $filters, $offset, $per_page);
        
        return [
            'data' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $per_page,
            'total_pages' => ceil($total / $per_page)
        ];
    }

    private function logAction($question_id, $action, $user_id, $old_data, $new_data) {
        $sql = "INSERT INTO qb_audit_logs (question_id, action, performed_by, old_data, new_data) VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("ssiss", $question_id, $action, $user_id, $old_data, $new_data);
            $stmt->execute();
        }
    }
}
?>
