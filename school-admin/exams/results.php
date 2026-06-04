<?php
session_start();
require_once '../../config/database.php';

$school_id = isset($_SESSION['school_id']) ? $_SESSION['school_id'] : 1;

$exams = $conn->query("SELECT id, exam_name FROM exams WHERE school_id = $school_id ORDER BY id DESC");
$classes = $conn->query("SELECT id, class_name FROM classes WHERE school_id = $school_id ORDER BY class_name ASC");

$selected_exam = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;
$selected_class = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;

$configured_subjects = [];
$students = [];
$student_marks = [];

if ($selected_exam && $selected_class) {
    // 1. Fetch Subjects configured for this exam and class
    $sub_q = $conn->prepare("
        SELECT sub.id, sub.subject_name, es.max_marks, es.passing_marks 
        FROM exam_subjects es 
        JOIN subjects sub ON es.subject_id = sub.id 
        WHERE es.exam_id = ? AND es.class_id = ?
        ORDER BY sub.subject_name ASC
    ");
    $sub_q->bind_param("ii", $selected_exam, $selected_class);
    $sub_q->execute();
    $sub_res = $sub_q->get_result();
    
    $total_exam_max = 0;
    while ($row = $sub_res->fetch_assoc()) {
        $configured_subjects[$row['id']] = $row;
        $total_exam_max += $row['max_marks'];
    }

    // 2. Fetch Students
    $st_q = $conn->prepare("SELECT id, roll_no, first_name, last_name FROM students WHERE school_id = ? AND class_id = ? AND status = 'active' ORDER BY roll_no ASC");
    $st_q->bind_param("ii", $school_id, $selected_class);
    $st_q->execute();
    $st_res = $st_q->get_result();
    while ($row = $st_res->fetch_assoc()) {
        $students[] = $row;
        $student_marks[$row['id']] = []; // Initialize
    }

    // 3. Fetch Marks
    if (!empty($students) && !empty($configured_subjects)) {
        $marks_q = $conn->prepare("SELECT student_id, subject_id, marks_obtained FROM marks WHERE exam_id = ?");
        $marks_q->bind_param("i", $selected_exam);
        $marks_q->execute();
        $marks_res = $marks_q->get_result();
        
        while ($row = $marks_res->fetch_assoc()) {
            if (isset($student_marks[$row['student_id']])) {
                $student_marks[$row['student_id']][$row['subject_id']] = $row['marks_obtained'];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consolidated Results - ShalaHub</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .table-responsive { max-height: 70vh; overflow-y: auto; }
        thead th { position: sticky; top: 0; z-index: 1; background-color: #343a40; color: white; }
        .fail-mark { color: red; font-weight: bold; }
    </style>
</head>
<body class="bg-light">

<div class="container-fluid mt-4 px-4">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Consolidated Class Results</h2>
        <a href="exam-list.php" class="btn btn-secondary">Back to Exams</a>
    </div>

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
                        <button type="submit" class="btn btn-primary w-100">View Consolidated Result</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Results Table -->
    <?php if ($selected_exam && $selected_class): ?>
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <?php if (count($configured_subjects) == 0): ?>
                    <div class="alert alert-warning m-3">No subjects have been configured for this exam and class yet. Please configure subjects first.</div>
                <?php elseif (count($students) == 0): ?>
                    <div class="alert alert-info m-3">No active students found in this class.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle text-center mb-0">
                            <thead>
                                <tr>
                                    <th style="min-width: 80px;">Roll No</th>
                                    <th style="min-width: 200px;" class="text-start">Student Name</th>
                                    
                                    <?php foreach ($configured_subjects as $sub): ?>
                                        <th style="min-width: 120px;">
                                            <?= htmlspecialchars($sub['subject_name']) ?><br>
                                            <small class="fw-normal">(Max: <?= $sub['max_marks'] ?>)</small>
                                        </th>
                                    <?php endforeach; ?>
                                    
                                    <th style="min-width: 100px;">Total<br><small class="fw-normal">(/<?= $total_exam_max ?>)</small></th>
                                    <th style="min-width: 100px;">%</th>
                                    <th style="min-width: 100px;">Result</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students as $st): ?>
                                    <?php 
                                        $sid = $st['id'];
                                        $student_total = 0;
                                        $is_fail = false;
                                        $marks_entered = false; // To check if student was absent for all or data missing
                                    ?>
                                    <tr>
                                        <td><?= htmlspecialchars($st['roll_no']) ?></td>
                                        <td class="text-start fw-bold"><?= htmlspecialchars($st['first_name'] . ' ' . $st['last_name']) ?></td>
                                        
                                        <?php foreach ($configured_subjects as $sub_id => $sub): ?>
                                            <?php 
                                                $mark = isset($student_marks[$sid][$sub_id]) ? $student_marks[$sid][$sub_id] : null;
                                                if ($mark !== null) {
                                                    $marks_entered = true;
                                                    $mark_val = floatval($mark);
                                                    $student_total += $mark_val;
                                                    if ($mark_val < $sub['passing_marks']) {
                                                        $is_fail = true;
                                                        echo "<td class='fail-mark'>" . $mark_val . "</td>";
                                                    } else {
                                                        echo "<td>" . $mark_val . "</td>";
                                                    }
                                                } else {
                                                    echo "<td class='text-muted'>-</td>";
                                                }
                                            ?>
                                        <?php endforeach; ?>
                                        
                                        <?php if ($marks_entered): ?>
                                            <td class="fw-bold"><?= $student_total ?></td>
                                            <td class="fw-bold">
                                                <?= ($total_exam_max > 0) ? round(($student_total / $total_exam_max) * 100, 2) : 0 ?>%
                                            </td>
                                            <td>
                                                <?php if ($is_fail): ?>
                                                    <span class="badge bg-danger">FAIL</span>
                                                <?php else: ?>
                                                    <span class="badge bg-success">PASS</span>
                                                <?php endif; ?>
                                            </td>
                                        <?php else: ?>
                                            <td class="text-muted">-</td>
                                            <td class="text-muted">-</td>
                                            <td><span class="badge bg-secondary">N/A</span></td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            <?php if (count($students) > 0 && count($configured_subjects) > 0): ?>
                <div class="card-footer text-end bg-white">
                    <button class="btn btn-success" onclick="window.print()">Print Consolidated Sheet</button>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
