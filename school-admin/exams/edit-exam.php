<?php
session_start();
require_once '../../config/database.php';

$school_id = isset($_SESSION['school_id']) ? $_SESSION['school_id'] : 1;
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$id) {
    header('Location: exam-list.php');
    exit;
}

// Fetch existing exam details
$query = "SELECT * FROM exams WHERE id = ? AND school_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $id, $school_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['message'] = "Exam not found!";
    header('Location: exam-list.php');
    exit;
}

$exam = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $exam_name = $_POST['exam_name'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];

    $updateQuery = "UPDATE exams SET exam_name = ?, start_date = ?, end_date = ? WHERE id = ? AND school_id = ?";
    $updateStmt = $conn->prepare($updateQuery);
    $updateStmt->bind_param("sssii", $exam_name, $start_date, $end_date, $id, $school_id);
    
    if ($updateStmt->execute()) {
        $_SESSION['message'] = "Exam updated successfully!";
        header('Location: exam-list.php');
        exit;
    } else {
        $error = "Failed to update exam: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Exam - ShalaHub</title>
    <!-- Bootstrap CSS for styling -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Edit Exam</h5>
                    <a href="exam-list.php" class="btn btn-sm btn-light">Back to List</a>
                </div>
                <div class="card-body">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="exam_name" class="form-label">Exam Name</label>
                            <input type="text" class="form-control" id="exam_name" name="exam_name" value="<?= htmlspecialchars($exam['exam_name']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="start_date" class="form-label">Start Date</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" value="<?= $exam['start_date'] ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="end_date" class="form-label">End Date</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" value="<?= $exam['end_date'] ?>" required>
                        </div>
                        <button type="submit" class="btn btn-warning w-100">Update Exam</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
