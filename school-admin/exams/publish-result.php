<?php
session_start();
require_once '../../config/database.php';

$school_id = isset($_SESSION['school_id']) ? $_SESSION['school_id'] : 1;
$message = '';
$error = '';

// Dynamically add 'is_published' column if it doesn't exist in 'exams' table
$col_check = $conn->query("SHOW COLUMNS FROM exams LIKE 'is_published'");
if ($col_check->num_rows === 0) {
    $conn->query("ALTER TABLE exams ADD is_published TINYINT(1) DEFAULT 0");
}

// Handle Publish/Unpublish Action
if (isset($_GET['action']) && isset($_GET['exam_id'])) {
    $action = $_GET['action'];
    $exam_id = intval($_GET['exam_id']);
    
    if ($action === 'publish' || $action === 'unpublish') {
        $status = ($action === 'publish') ? 1 : 0;
        $update_sql = "UPDATE exams SET is_published = ? WHERE id = ? AND school_id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("iii", $status, $exam_id, $school_id);
        
        if ($stmt->execute()) {
            $message = ($status == 1) ? "Exam results published successfully! Students can now view their results." : "Exam results unpublished. Hidden from students.";
        } else {
            $error = "Failed to update status.";
        }
    }
}

// Fetch all exams
$exams_query = "SELECT * FROM exams WHERE school_id = $school_id ORDER BY id DESC";
$exams_result = $conn->query($exams_query);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Publish Results - ShalaHub</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Publish Exam Results</h2>
        <a href="exam-list.php" class="btn btn-secondary">Back to Exams</a>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success"><?= $message ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <p class="text-muted">Publishing an exam will make the results visible to students and parents in their respective portals.</p>
            
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Exam Name</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($exams_result->num_rows > 0): ?>
                            <?php while ($exam = $exams_result->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $exam['id'] ?></td>
                                    <td><?= htmlspecialchars($exam['exam_name']) ?></td>
                                    <td><?= date('d M, Y', strtotime($exam['start_date'])) ?></td>
                                    <td><?= date('d M, Y', strtotime($exam['end_date'])) ?></td>
                                    <td>
                                        <?php if (isset($exam['is_published']) && $exam['is_published'] == 1): ?>
                                            <span class="badge bg-success">Published</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">Draft / Hidden</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (isset($exam['is_published']) && $exam['is_published'] == 1): ?>
                                            <a href="?action=unpublish&exam_id=<?= $exam['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to unpublish? Students will not be able to see the results.')">Unpublish</a>
                                        <?php else: ?>
                                            <a href="?action=publish&exam_id=<?= $exam['id'] ?>" class="btn btn-sm btn-success" onclick="return confirm('Are you sure you want to publish this result?')">Publish Result</a>
                                        <?php endif; ?>
                                        <a href="report-card.php?exam_id=<?= $exam['id'] ?>" class="btn btn-sm btn-info text-white">View Report Cards</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center">No exams found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
