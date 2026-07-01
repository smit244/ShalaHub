<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['office_executive_id'])) {
    header("Location: ../login.php");
    exit;
}

$school_id = $_SESSION['school_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

if ($conn) {
    try {
        $query = "SELECT admission_no, roll_no, first_name, last_name, gender, dob, mobile, email, class_id, section_id, parent_name, parent_mobile, status 
                  FROM students WHERE school_id = :sid ORDER BY first_name ASC";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($students) > 0) {
            $filename = "students_export_" . date('Y-m-d') . ".csv";
            
            // Set headers to force download
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=' . $filename);
            
            $output = fopen('php://output', 'w');
            
            // Output CSV Headers
            fputcsv($output, ['Admission No', 'Roll No', 'First Name', 'Last Name', 'Gender', 'Date of Birth', 'Student Mobile', 'Email', 'Class', 'Section', 'Parent Name', 'Parent Mobile', 'Status']);
            
            // Output data rows
            foreach ($students as $student) {
                fputcsv($output, [
                    $student['admission_no'],
                    $student['roll_no'],
                    $student['first_name'],
                    $student['last_name'],
                    $student['gender'],
                    $student['dob'],
                    $student['mobile'],
                    $student['email'],
                    'Class ' . $student['class_id'],
                    $student['section_id'] ? 'Section ' . $student['section_id'] : '',
                    $student['parent_name'],
                    $student['parent_mobile'],
                    $student['status']
                ]);
            }
            
            fclose($output);
            exit;
        } else {
            $_SESSION['error'] = "No students found to export.";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error generating export.";
    }
}

header("Location: index.php");
exit;
?>
