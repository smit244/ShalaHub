<?php
require_once __DIR__ . '/Super admin/config/database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
} catch (Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

$base_old = __DIR__ . '/uploads/';
$base_new = __DIR__ . '/uploads/school_';

$migrations = [
    // 1. Schools -> logos
    [
        'query' => "SELECT id AS school_id, logo AS file_name FROM schools WHERE logo IS NOT NULL AND logo != ''",
        'old_dir' => 'logos/',
        'new_dir' => '/logos/'
    ],
    // 2. School Banners -> banners
    [
        'query' => "SELECT school_id, image_path AS file_name FROM school_banners WHERE image_path IS NOT NULL AND image_path != ''",
        'old_dir' => 'banners/',
        'new_dir' => '/banners/'
    ],
    // 3. School Gallery -> gallery
    [
        'query' => "SELECT school_id, image_path AS file_name FROM school_gallery WHERE image_path IS NOT NULL AND image_path != ''",
        'old_dir' => 'gallery/',
        'new_dir' => '/gallery/'
    ],
    // 4. Users -> profiles
    [
        'query' => "SELECT school_id, photo AS file_name FROM users WHERE photo IS NOT NULL AND photo != ''",
        'old_dir' => 'profiles/',
        'new_dir' => '/profiles/'
    ],
    [
        'query' => "SELECT school_id, aadhaar_card AS file_name FROM users WHERE aadhaar_card IS NOT NULL AND aadhaar_card != ''",
        'old_dir' => 'profiles/',
        'new_dir' => '/profiles/'
    ],
    // 5. Teachers -> profiles
    [
        'query' => "SELECT school_id, passport_photo AS file_name FROM teachers WHERE passport_photo IS NOT NULL AND passport_photo != ''",
        'old_dir' => 'profiles/',
        'new_dir' => '/profiles/'
    ],
    [
        'query' => "SELECT school_id, aadhaar_card AS file_name FROM teachers WHERE aadhaar_card IS NOT NULL AND aadhaar_card != ''",
        'old_dir' => 'profiles/',
        'new_dir' => '/profiles/'
    ],
    // 6. Students -> students (photo)
    [
        'query' => "SELECT school_id, photo AS file_name FROM students WHERE photo IS NOT NULL AND photo != ''",
        'old_dir' => 'students/',
        'new_dir' => '/students/'
    ],
    // 7. Students -> student documents (all docs go to /students/ based on previous code or /student_documents/)
    // Let's assume my previous code put them in /students/ or /student_documents/.
    // Actually, in students/create.php, they were in $upload_dir = $base_upload_dir . '/students/'. So we use /students/
    [
        'query' => "SELECT school_id, doc_passport AS file_name FROM students WHERE doc_passport IS NOT NULL AND doc_passport != ''",
        'old_dir' => 'student_documents/',
        'new_dir' => '/students/'
    ],
    [
        'query' => "SELECT school_id, doc_aadhar AS file_name FROM students WHERE doc_aadhar IS NOT NULL AND doc_aadhar != ''",
        'old_dir' => 'student_documents/',
        'new_dir' => '/students/'
    ],
    [
        'query' => "SELECT school_id, doc_lc AS file_name FROM students WHERE doc_lc IS NOT NULL AND doc_lc != ''",
        'old_dir' => 'student_documents/',
        'new_dir' => '/students/'
    ],
    [
        'query' => "SELECT school_id, doc_birth AS file_name FROM students WHERE doc_birth IS NOT NULL AND doc_birth != ''",
        'old_dir' => 'student_documents/',
        'new_dir' => '/students/'
    ],
    [
        'query' => "SELECT school_id, doc_prev_lc AS file_name FROM students WHERE doc_prev_lc IS NOT NULL AND doc_prev_lc != ''",
        'old_dir' => 'student_documents/',
        'new_dir' => '/students/'
    ],
    [
        'query' => "SELECT school_id, doc_marksheet AS file_name FROM students WHERE doc_marksheet IS NOT NULL AND doc_marksheet != ''",
        'old_dir' => 'student_documents/',
        'new_dir' => '/students/'
    ],
    [
        'query' => "SELECT school_id, doc_father_aadhar AS file_name FROM students WHERE doc_father_aadhar IS NOT NULL AND doc_father_aadhar != ''",
        'old_dir' => 'student_documents/',
        'new_dir' => '/students/'
    ],
    [
        'query' => "SELECT school_id, doc_mother_aadhar AS file_name FROM students WHERE doc_mother_aadhar IS NOT NULL AND doc_mother_aadhar != ''",
        'old_dir' => 'student_documents/',
        'new_dir' => '/students/'
    ],
    [
        'query' => "SELECT school_id, doc_parent_photo AS file_name FROM students WHERE doc_parent_photo IS NOT NULL AND doc_parent_photo != ''",
        'old_dir' => 'student_documents/',
        'new_dir' => '/students/'
    ],
    // 8. Study Materials
    [
        'query' => "SELECT school_id, file_path AS file_name FROM study_materials WHERE file_path IS NOT NULL AND file_path != ''",
        'old_dir' => 'study_materials/',
        'new_dir' => '/study_materials/'
    ],
    // 9. Homework Submissions
    [
        'query' => "SELECT h.school_id, hs.file_path AS file_name FROM homework_submissions hs JOIN homework h ON h.id = hs.homework_id WHERE hs.file_path IS NOT NULL AND hs.file_path != ''",
        'old_dir' => 'homework_submissions/',
        'new_dir' => '/homework_submissions/'
    ],
    // 10. Assignments
    [
        'query' => "SELECT school_id, file_path AS file_name FROM assignments WHERE file_path IS NOT NULL AND file_path != ''",
        'old_dir' => 'assignments/',
        'new_dir' => '/assignments/'
    ],
    // 11. Assignment Submissions
    [
        'query' => "SELECT a.school_id, asub.file_path AS file_name FROM assignment_submissions asub JOIN assignments a ON a.id = asub.assignment_id WHERE asub.file_path IS NOT NULL AND asub.file_path != ''",
        'old_dir' => 'submissions/',
        'new_dir' => '/submissions/'
    ],
    // 12. Document Templates
    [
        'query' => "SELECT school_id, background_image AS file_name FROM document_templates WHERE background_image IS NOT NULL AND background_image != ''",
        'old_dir' => 'templates/',
        'new_dir' => '/templates/'
    ],
    // 13. Syllabus
    [
        'query' => "SELECT school_id, file_path AS file_name FROM syllabus WHERE file_path IS NOT NULL AND file_path != ''",
        'old_dir' => 'syllabus/',
        'new_dir' => '/syllabus/'
    ]
];

$total_moved = 0;
$total_missing = 0;

foreach ($migrations as $mig) {
    try {
        $stmt = $conn->prepare($mig['query']);
        $stmt->execute();
        $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($records as $row) {
            $school_id = $row['school_id'];
            if (!$school_id) continue;

            $file_name = basename($row['file_name']); // some paths might have /uploads/ stored
            
            $old_path = $base_old . $mig['old_dir'] . $file_name;
            $new_dir = $base_new . $school_id . $mig['new_dir'];
            $new_path = $new_dir . $file_name;

            if (file_exists($old_path)) {
                if (!is_dir($new_dir)) {
                    mkdir($new_dir, 0777, true);
                }
                if (rename($old_path, $new_path)) {
                    $total_moved++;
                    // echo "Moved: $file_name to school $school_id\n";
                }
            } else {
                if (!file_exists($new_path)) {
                    $total_missing++;
                    // echo "Missing: $old_path\n";
                }
            }
        }
    } catch (PDOException $e) {
        echo "Error in query: " . $mig['query'] . " -> " . $e->getMessage() . "\n";
    }
}

echo "Migration Complete. Total Moved: $total_moved. Total Missing: $total_missing.\n";
