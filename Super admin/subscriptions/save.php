<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $school_id = $_POST['school_id'] ?? '';
    $plan_name = $_POST['plan_name'] ?? '';
    $amount = $_POST['amount'] ?? 0;
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $status = 'active';

    if (empty($school_id) || empty($plan_name) || empty($amount) || empty($start_date) || empty($end_date)) {
        $_SESSION['error'] = "All fields are required.";
        header("Location: create.php");
        exit;
    }

    $database = new Database();
    $conn = $database->getConnection();

    try {
        $query = "INSERT INTO subscriptions (school_id, plan_name, start_date, end_date, amount, status) 
                  VALUES (:sid, :plan, :sdate, :edate, :amt, :status)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':sid', $school_id);
        $stmt->bindParam(':plan', $plan_name);
        $stmt->bindParam(':sdate', $start_date);
        $stmt->bindParam(':edate', $end_date);
        $stmt->bindParam(':amt', $amount);
        $stmt->bindParam(':status', $status);
        $stmt->execute();

        $_SESSION['success'] = "Subscription created successfully!";
        header("Location: index.php");
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error saving subscription: " . $e->getMessage();
        header("Location: create.php");
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
?>
