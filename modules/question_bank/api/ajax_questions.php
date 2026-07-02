<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../services/QuestionService.php';

$school_id = $_SESSION['school_id'] ?? 0;
$user_id = $_SESSION['user_id'] ?? $_SESSION['teacher_id'] ?? 0;

if (!$school_id || !$user_id) {
    echo json_encode(['status' => false, 'message' => 'Unauthorized access.']);
    exit;
}

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// Handle GET requests
if ($method === 'GET') {
    if ($action === 'get_subjects') {
        $class_id = intval($_GET['class_id'] ?? 0);
        $subjects = [];
        $res = $conn->query("SELECT id, subject_name FROM subjects WHERE school_id = $school_id AND class_id = $class_id");
        if ($res) {
            while($row = $res->fetch_assoc()) $subjects[] = $row;
        }
        echo json_encode($subjects);
        exit;
    }
    
    if ($action === 'list') {
        $service = new QuestionService($conn);
        $page = intval($_GET['page'] ?? 1);
        $filters = [
            'class_id' => $_GET['class_id'] ?? '',
            'subject_id' => $_GET['subject_id'] ?? '',
            'question_type' => $_GET['question_type'] ?? ''
        ];
        $result = $service->getQuestionsList($school_id, $filters, $page);
        echo json_encode(['status' => true, 'data' => $result]);
        exit;
    }
}

// Handle POST requests
if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? $_POST['action'] ?? '';
    
    if ($action === 'create_question') {
        $service = new QuestionService($conn);
        
        $data = [
            'school_id' => $school_id,
            'board' => $input['board'] ?? null,
            'medium' => $input['medium'] ?? null,
            'class_id' => $input['class_id'] ?? null,
            'subject_id' => $input['subject_id'] ?? null,
            'chapter_id' => $input['chapter_id'] ?? null,
            'topic_id' => $input['topic_id'] ?? null,
            'question_type' => $input['question_type'] ?? 'MCQ',
            'difficulty_level' => $input['difficulty_level'] ?? 'Medium',
            'bloom_level' => $input['bloom_level'] ?? 'Remember',
            'marks' => $input['marks'] ?? 1.0,
            'expected_time_mins' => $input['expected_time_mins'] ?? 1,
            'content' => $input['content'] ?? '',
            'explanation' => $input['explanation'] ?? '',
            'hints' => $input['hints'] ?? '',
            'status' => 'Draft',
            'visibility' => $input['visibility'] ?? 'Private',
            'created_by' => $user_id
        ];
        
        $options = $input['options'] ?? [];
        
        $result = $service->createQuestion($data, $options);
        echo json_encode($result);
        exit;
    }
}

echo json_encode(['status' => false, 'message' => 'Invalid Request']);
?>
