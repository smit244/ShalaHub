<?php
session_start();
require_once '../../config/database.php';

$school_id = isset($_SESSION['school_id']) ? $_SESSION['school_id'] : 1;
$message = '';
$error = '';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_exam_subjects'])) {
    $exam_id = intval($_POST['exam_id']);
    $class_id = intval($_POST['class_id']);
    $subjects_data = $_POST['subjects'] ?? [];

    if ($exam_id && $class_id) {
        // First, let's remove existing subjects for this exam and class that are NOT in the submitted list
        // Alternatively, a simpler approach: delete all for this exam and class, then insert selected ones
        // But deleting might break foreign keys if marks are already entered.
        // So we update existing, insert new, and delete unchecked ones (careful with deletes if marks exist).
        // Let's go with Update/Insert and deleting unchecked.
        
        $selected_subject_ids = array_keys($subjects_data);
        if (!empty($selected_subject_ids)) {
            $ids_placeholder = implode(',', array_fill(0, count($selected_subject_ids), '?'));
        }

        // Get existing records
        $existing_query = "SELECT id, subject_id FROM exam_subjects WHERE exam_id = ? AND class_id = ?";
        $stmt_ex = $conn->prepare($existing_query);
        $stmt_ex->bind_param("ii", $exam_id, $class_id);
        $stmt_ex->execute();
        $res_ex = $stmt_ex->get_result();
        
        $existing_subjects = [];
        while($row = $res_ex->fetch_assoc()) {
            $existing_subjects[$row['subject_id']] = $row['id'];
        }

        foreach ($subjects_data as $sub_id => $data) {
            if (isset($data['selected']) && $data['selected'] == '1') {
                $max_m = intval($data['max_marks']);
                $pass_m = intval($data['passing_marks']);
                $s_id = intval($sub_id);

                if (array_key_exists($s_id, $existing_subjects)) {
                    // Update
                    $rec_id = $existing_subjects[$s_id];
                    $up_sql = "UPDATE exam_subjects SET max_marks = ?, passing_marks = ? WHERE id = ?";
                    $stmt_up = $conn->prepare($up_sql);
                    $stmt_up->bind_param("iii", $max_m, $pass_m, $rec_id);
                    $stmt_up->execute();
                    
                    // Remove from existing array so we know what to delete
                    unset($existing_subjects[$s_id]);
                } else {
                    // Insert
                    $in_sql = "INSERT INTO exam_subjects (exam_id, class_id, subject_id, max_marks, passing_marks) VALUES (?, ?, ?, ?, ?)";
                    $stmt_in = $conn->prepare($in_sql);
                    $stmt_in->bind_param("iiiii", $exam_id, $class_id, $s_id, $max_m, $pass_m);
                    $stmt_in->execute();
                }
            }
        }

        // Delete any subjects that were unchecked but previously existed
        foreach ($existing_subjects as $s_id => $rec_id) {
            $del_sql = "DELETE FROM exam_subjects WHERE id = ?";
            $stmt_del = $conn->prepare($del_sql);
            $stmt_del->bind_param("i", $rec_id);
            $stmt_del->execute();
        }

        $message = "Exam subjects configured successfully!";
    } else {
        $error = "Please select Exam and Class.";
    }
}

// Fetch lists for dropdowns
$exams = $conn->query("SELECT id, exam_name FROM exams WHERE school_id = $school_id ORDER BY id DESC");
$classes = $conn->query("SELECT id, class_name FROM classes WHERE school_id = $school_id ORDER BY class_name ASC");
$all_subjects = $conn->query("SELECT id, subject_name, subject_code FROM subjects WHERE school_id = $school_id ORDER BY subject_name ASC");
$subjects_list = [];
while ($s = $all_subjects->fetch_assoc()) {
    $subjects_list[] = $s;
}

$selected_exam = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;
$selected_class = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;

$configured_subjects = [];
if ($selected_exam && $selected_class) {
    $conf_sql = "SELECT subject_id, max_marks, passing_marks FROM exam_subjects WHERE exam_id = ? AND class_id = ?";
    $stmt_conf = $conn->prepare($conf_sql);
    $stmt_conf->bind_param("ii", $selected_exam, $selected_class);
    $stmt_conf->execute();
    $res_conf = $stmt_conf->get_result();
    while ($row = $res_conf->fetch_assoc()) {
        $configured_subjects[$row['subject_id']] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Subjects - ShalaHub</title>
    <!-- Bootstrap CSS for styling -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Configure Exam Subjects</h2>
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
                    <div class="col-md-4">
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
                    <div class="col-md-4">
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
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary w-100">Load Subjects</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Subjects Config Form -->
    <?php if ($selected_exam && $selected_class): ?>
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Assign Subjects & Marks</h5>
            </div>
            <div class="card-body">
                <?php if (count($subjects_list) > 0): ?>
                    <form method="POST" action="">
                        <input type="hidden" name="exam_id" value="<?= $selected_exam ?>">
                        <input type="hidden" name="class_id" value="<?= $selected_class ?>">
                        
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 5%; text-align: center;">Select</th>
                                        <th style="width: 35%;">Subject Name (Code)</th>
                                        <th style="width: 30%;">Max Marks</th>
                                        <th style="width: 30%;">Passing Marks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($subjects_list as $subject): ?>
                                        <?php 
                                            $sid = $subject['id'];
                                            $is_selected = isset($configured_subjects[$sid]);
                                            $max_m = $is_selected ? $configured_subjects[$sid]['max_marks'] : '';
                                            $pass_m = $is_selected ? $configured_subjects[$sid]['passing_marks'] : '';
                                        ?>
                                        <tr>
                                            <td class="text-center">
                                                <input class="form-check-input subject-checkbox" type="checkbox" name="subjects[<?= $sid ?>][selected]" value="1" <?= $is_selected ? 'checked' : '' ?> onchange="toggleInputs(this, <?= $sid ?>)">
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($subject['subject_name']) ?> 
                                                <small class="text-muted">(<?= htmlspecialchars($subject['subject_code']) ?>)</small>
                                            </td>
                                            <td>
                                                <input type="number" class="form-control" id="max_marks_<?= $sid ?>" name="subjects[<?= $sid ?>][max_marks]" value="<?= $max_m ?>" placeholder="Max Marks" <?= $is_selected ? 'required' : 'disabled' ?>>
                                            </td>
                                            <td>
                                                <input type="number" class="form-control" id="pass_marks_<?= $sid ?>" name="subjects[<?= $sid ?>][passing_marks]" value="<?= $pass_m ?>" placeholder="Passing Marks" <?= $is_selected ? 'required' : 'disabled' ?>>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-end mt-3">
                            <button type="submit" name="save_exam_subjects" class="btn btn-success px-5">Save Configuration</button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="alert alert-warning mb-0">No subjects found in the database. Please add subjects first.</div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
    function toggleInputs(checkbox, subjectId) {
        const maxMarksInput = document.getElementById('max_marks_' + subjectId);
        const passMarksInput = document.getElementById('pass_marks_' + subjectId);
        
        if (checkbox.checked) {
            maxMarksInput.disabled = false;
            maxMarksInput.required = true;
            passMarksInput.disabled = false;
            passMarksInput.required = true;
        } else {
            maxMarksInput.disabled = true;
            maxMarksInput.required = false;
            maxMarksInput.value = '';
            passMarksInput.disabled = true;
            passMarksInput.required = false;
            passMarksInput.value = '';
        }
    }
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
