<?php
session_start();
require_once '../../config/database.php';

$school_id = isset($_SESSION['school_id']) ? $_SESSION['school_id'] : 1;

// Fetch School Details for Header
$school_query = $conn->query("SELECT * FROM schools WHERE id = $school_id");
$school = $school_query->fetch_assoc();
$school_name = $school ? $school['school_name'] : "ShalaHub School";

$exams = $conn->query("SELECT id, exam_name FROM exams WHERE school_id = $school_id ORDER BY id DESC");
$classes = $conn->query("SELECT id, class_name FROM classes WHERE school_id = $school_id ORDER BY class_name ASC");

$selected_exam = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;
$selected_class = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$student_id = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;

$students = [];
if ($selected_exam && $selected_class && !$student_id) {
    // Fetch students to list
    $student_query = "SELECT id, roll_no, first_name, last_name FROM students WHERE school_id = ? AND class_id = ? AND status = 'active' ORDER BY roll_no ASC";
    $stmt = $conn->prepare($student_query);
    $stmt->bind_param("ii", $school_id, $selected_class);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }
}

$report_data = null;
if ($selected_exam && $selected_class && $student_id) {
    // Fetch individual student report card data
    
    // 1. Student Info
    $st_q = $conn->prepare("SELECT s.*, c.class_name FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.id = ?");
    $st_q->bind_param("i", $student_id);
    $st_q->execute();
    $student_info = $st_q->get_result()->fetch_assoc();

    // 2. Exam Info
    $ex_q = $conn->prepare("SELECT exam_name FROM exams WHERE id = ?");
    $ex_q->bind_param("i", $selected_exam);
    $ex_q->execute();
    $exam_info = $ex_q->get_result()->fetch_assoc();

    // 3. Marks and Subjects
    $marks_q = $conn->prepare("
        SELECT sub.subject_name, es.max_marks, es.passing_marks, m.marks_obtained 
        FROM exam_subjects es 
        JOIN subjects sub ON es.subject_id = sub.id 
        LEFT JOIN marks m ON m.subject_id = es.subject_id AND m.exam_id = es.exam_id AND m.student_id = ? 
        WHERE es.exam_id = ? AND es.class_id = ?
    ");
    $marks_q->bind_param("iii", $student_id, $selected_exam, $selected_class);
    $marks_q->execute();
    $marks_result = $marks_q->get_result();
    
    $marks_list = [];
    $total_max = 0;
    $total_obtained = 0;
    $is_pass = true;

    while ($row = $marks_result->fetch_assoc()) {
        $marks_list[] = $row;
        $total_max += $row['max_marks'];
        $obtained = $row['marks_obtained'] !== null ? floatval($row['marks_obtained']) : 0;
        $total_obtained += $obtained;
        
        if ($obtained < $row['passing_marks']) {
            $is_pass = false;
        }
    }
    
    $percentage = $total_max > 0 ? ($total_obtained / $total_max) * 100 : 0;
    
    $report_data = [
        'student' => $student_info,
        'exam' => $exam_info,
        'marks' => $marks_list,
        'total_max' => $total_max,
        'total_obtained' => $total_obtained,
        'percentage' => round($percentage, 2),
        'result' => $is_pass ? 'PASS' : 'FAIL'
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Card - ShalaHub</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            .card { border: none !important; box-shadow: none !important; }
            body { background: #fff !important; }
        }
        .report-header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 15px; margin-bottom: 20px; }
        .student-details { margin-bottom: 20px; }
        .grade-pass { color: green; font-weight: bold; }
        .grade-fail { color: red; font-weight: bold; }
    </style>
</head>
<body class="bg-light">

<div class="container mt-5">
    
    <!-- Top Action Bar (Hidden on Print) -->
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <h2>Report Cards</h2>
        <div>
            <?php if ($student_id): ?>
                <button class="btn btn-primary me-2" onclick="window.print()">Print Report Card</button>
                <a href="?exam_id=<?= $selected_exam ?>&class_id=<?= $selected_class ?>" class="btn btn-secondary">Back to Student List</a>
            <?php else: ?>
                <a href="publish-result.php" class="btn btn-secondary">Back to Publish Results</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!$student_id): ?>
        <!-- Filter Form -->
        <div class="card shadow-sm mb-4 no-print">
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
                            <button type="submit" class="btn btn-primary w-100">Get Students</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Student List -->
        <?php if ($selected_exam && $selected_class): ?>
            <div class="card shadow-sm no-print">
                <div class="card-body">
                    <?php if (count($students) > 0): ?>
                        <table class="table table-bordered table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Roll No</th>
                                    <th>Student Name</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students as $st): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($st['roll_no']) ?></td>
                                        <td><?= htmlspecialchars($st['first_name'] . ' ' . $st['last_name']) ?></td>
                                        <td>
                                            <a href="?exam_id=<?= $selected_exam ?>&class_id=<?= $selected_class ?>&student_id=<?= $st['id'] ?>" class="btn btn-sm btn-info text-white">View / Print Report Card</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="alert alert-warning mb-0">No active students found in this class.</div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Printable Report Card View -->
    <?php if ($student_id && $report_data): ?>
        <div class="card shadow-sm border border-dark rounded-0 p-4 mb-5">
            <div class="report-header">
                <h1 class="mb-1"><?= htmlspecialchars($school_name) ?></h1>
                <h4>Student Report Card</h4>
                <h5 class="text-muted"><?= htmlspecialchars($report_data['exam']['exam_name']) ?></h5>
            </div>
            
            <div class="row student-details">
                <div class="col-md-6">
                    <table class="table table-sm table-borderless">
                        <tr><th width="30%">Name:</th><td><?= htmlspecialchars($report_data['student']['first_name'] . ' ' . $report_data['student']['last_name']) ?></td></tr>
                        <tr><th>Class:</th><td><?= htmlspecialchars($report_data['student']['class_name']) ?></td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-sm table-borderless">
                        <tr><th width="30%">Roll No:</th><td><?= htmlspecialchars($report_data['student']['roll_no']) ?></td></tr>
                        <tr><th>Date:</th><td><?= date('d M, Y') ?></td></tr>
                    </table>
                </div>
            </div>

            <table class="table table-bordered border-dark text-center align-middle">
                <thead class="table-light">
                    <tr>
                        <th class="text-start">Subject</th>
                        <th>Max Marks</th>
                        <th>Passing Marks</th>
                        <th>Marks Obtained</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($report_data['marks']) > 0): ?>
                        <?php foreach ($report_data['marks'] as $m): ?>
                            <tr>
                                <td class="text-start fw-bold"><?= htmlspecialchars($m['subject_name']) ?></td>
                                <td><?= htmlspecialchars($m['max_marks']) ?></td>
                                <td><?= htmlspecialchars($m['passing_marks']) ?></td>
                                <td>
                                    <?php 
                                        $obt = $m['marks_obtained'] !== null ? floatval($m['marks_obtained']) : 'N/A';
                                        echo htmlspecialchars($obt);
                                    ?>
                                </td>
                                <td>
                                    <?php if ($obt !== 'N/A'): ?>
                                        <?= ($obt >= $m['passing_marks']) ? '<span class="grade-pass">Pass</span>' : '<span class="grade-fail">Fail</span>' ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        
                        <!-- Totals Row -->
                        <tr class="fw-bold table-light">
                            <td class="text-end">Total:</td>
                            <td><?= $report_data['total_max'] ?></td>
                            <td>-</td>
                            <td><?= $report_data['total_obtained'] ?></td>
                            <td>-</td>
                        </tr>
                    <?php else: ?>
                        <tr><td colspan="5">No subjects configured for this exam.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <div class="row mt-4">
                <div class="col-md-4">
                    <p class="fw-bold">Percentage: <span><?= $report_data['percentage'] ?>%</span></p>
                </div>
                <div class="col-md-4 text-center">
                    <p class="fw-bold">Result: 
                        <?php if ($report_data['result'] === 'PASS'): ?>
                            <span class="grade-pass">PASS</span>
                        <?php else: ?>
                            <span class="grade-fail">FAIL</span>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="col-md-4 text-end">
                    <p class="fw-bold">Principal / Class Teacher Sign</p>
                    <br><br>
                    <p>_______________________</p>
                </div>
            </div>
            
        </div>
    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
