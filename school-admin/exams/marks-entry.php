<?php
session_start();
require_once '../../config/database.php';

$school_id = isset($_SESSION['school_id']) ? $_SESSION['school_id'] : 1;

$message = '';
$error = '';

// Handle Form Submission for Saving Marks
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_marks'])) {
    $exam_id = intval($_POST['exam_id']);
    $class_id = intval($_POST['class_id']);
    $subject_id = intval($_POST['subject_id']);
    $marks_data = $_POST['marks'] ?? [];

    if ($exam_id && $class_id && $subject_id && !empty($marks_data)) {
        foreach ($marks_data as $student_id => $mark_obtained) {
            $student_id = intval($student_id);
            // Check if mark already exists
            $check_query = "SELECT id FROM marks WHERE exam_id = ? AND student_id = ? AND subject_id = ?";
            $check_stmt = $conn->prepare($check_query);
            $check_stmt->bind_param("iii", $exam_id, $student_id, $subject_id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();

            if ($mark_obtained !== '') {
                $mark_val = floatval($mark_obtained);
                if ($check_result->num_rows > 0) {
                    // Update
                    $row = $check_result->fetch_assoc();
                    $update_query = "UPDATE marks SET marks_obtained = ? WHERE id = ?";
                    $update_stmt = $conn->prepare($update_query);
                    $update_stmt->bind_param("di", $mark_val, $row['id']);
                    $update_stmt->execute();
                } else {
                    // Insert
                    $insert_query = "INSERT INTO marks (exam_id, student_id, subject_id, marks_obtained) VALUES (?, ?, ?, ?)";
                    $insert_stmt = $conn->prepare($insert_query);
                    $insert_stmt->bind_param("iiid", $exam_id, $student_id, $subject_id, $mark_val);
                    $insert_stmt->execute();
                }
            } else {
                // Optional: if mark is cleared, we could delete it, or leave as is. 
                // We'll leave it simple for now (or could delete it).
                if ($check_result->num_rows > 0) {
                    $row = $check_result->fetch_assoc();
                    $del_query = "DELETE FROM marks WHERE id = ?";
                    $del_stmt = $conn->prepare($del_query);
                    $del_stmt->bind_param("i", $row['id']);
                    $del_stmt->execute();
                }
            }
        }
        $message = "Marks saved successfully!";
    } else {
        $error = "Please select exam, class, subject and enter marks.";
    }
}

// Fetch basic data for dropdowns
$exams = $conn->query("SELECT id, exam_name FROM exams WHERE school_id = $school_id ORDER BY id DESC");
$classes = $conn->query("SELECT id, class_name FROM classes WHERE school_id = $school_id ORDER BY class_name ASC");
$subjects = $conn->query("SELECT id, subject_name FROM subjects WHERE school_id = $school_id ORDER BY subject_name ASC");

// Get selected filters
$selected_exam = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;
$selected_class = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$selected_subject = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;

$students = [];
$existing_marks = [];

if ($selected_exam && $selected_class && $selected_subject) {
    // Fetch students of the selected class
    $student_query = "SELECT id, roll_no, first_name, last_name FROM students WHERE school_id = ? AND class_id = ? AND status = 'active' ORDER BY roll_no ASC, first_name ASC";
    $stmt = $conn->prepare($student_query);
    $stmt->bind_param("ii", $school_id, $selected_class);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }

    // Fetch existing marks
    if (!empty($students)) {
        $marks_query = "SELECT student_id, marks_obtained FROM marks WHERE exam_id = ? AND subject_id = ?";
        $stmt = $conn->prepare($marks_query);
        $stmt->bind_param("ii", $selected_exam, $selected_subject);
        $stmt->execute();
        $marks_res = $stmt->get_result();
        while ($row = $marks_res->fetch_assoc()) {
            $existing_marks[$row['student_id']] = $row['marks_obtained'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marks Entry - ShalaHub</title>
    <!-- Bootstrap CSS for styling -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Marks Entry</h2>
        <a href="exam-list.php" class="btn btn-secondary">Back to Exams</a>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success"><?= $message ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <!-- Filter Form -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label for="exam_id" class="form-label">Select Exam</label>
                        <select name="exam_id" id="exam_id" class="form-select" required>
                            <option value="">-- Select Exam --</option>
                            <?php while ($exam = $exams->fetch_assoc()): ?>
                                <option value="<?= $exam['id'] ?>" <?= $selected_exam == $exam['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($exam['exam_name']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="class_id" class="form-label">Select Class</label>
                        <select name="class_id" id="class_id" class="form-select" required>
                            <option value="">-- Select Class --</option>
                            <?php while ($cls = $classes->fetch_assoc()): ?>
                                <option value="<?= $cls['id'] ?>" <?= $selected_class == $cls['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cls['class_name']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="subject_id" class="form-label">Select Subject</label>
                        <select name="subject_id" id="subject_id" class="form-select" required>
                            <option value="">-- Select Subject --</option>
                            <?php while ($sub = $subjects->fetch_assoc()): ?>
                                <option value="<?= $sub['id'] ?>" <?= $selected_subject == $sub['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($sub['subject_name']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary w-100">Search Students</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Marks Entry Form -->
    <?php if ($selected_exam && $selected_class && $selected_subject): ?>
        <div class="card shadow-sm">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0">Enter Marks</h5>
            </div>
            <div class="card-body">
                <?php if (count($students) > 0): ?>
                    <form method="POST" action="">
                        <input type="hidden" name="exam_id" value="<?= $selected_exam ?>">
                        <input type="hidden" name="class_id" value="<?= $selected_class ?>">
                        <input type="hidden" name="subject_id" value="<?= $selected_subject ?>">
                        
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 10%;">Roll No</th>
                                        <th style="width: 40%;">Student Name</th>
                                        <th style="width: 50%;">Marks Obtained</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($students as $student): ?>
                                        <?php 
                                            $sid = $student['id'];
                                            $mark = isset($existing_marks[$sid]) ? $existing_marks[$sid] : '';
                                        ?>
                                        <tr>
                                            <td><?= htmlspecialchars($student['roll_no']) ?></td>
                                            <td><?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></td>
                                            <td>
                                                <input type="number" step="0.01" class="form-control" name="marks[<?= $sid ?>]" value="<?= htmlspecialchars($mark) ?>" placeholder="Enter marks">
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-end mt-3">
                            <button type="submit" name="save_marks" class="btn btn-success px-5">Save Marks</button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="alert alert-warning mb-0">No active students found in this class.</div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
