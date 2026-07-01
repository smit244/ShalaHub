<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plan_name = $_POST['plan_name'] ?? '';
    $billing_type = $_POST['billing_type'] ?? 'package';
    $monthly_price = $_POST['monthly_price'] ?? 0;
    $yearly_price = $_POST['yearly_price'] ?? 0;
    $per_student_price = $_POST['per_student_price'] ?? 0;
    $per_teacher_price = $_POST['per_teacher_price'] ?? 0;
    $max_students = $_POST['max_students'] ?? 0;
    $max_teachers = $_POST['max_teachers'] ?? 0;
    $extra_student_price = $_POST['extra_student_price'] ?? 0;
    $extra_teacher_price = $_POST['extra_teacher_price'] ?? 0;
    $features = $_POST['features'] ?? '';
    $school_id = !empty($_POST['school_id']) ? $_POST['school_id'] : null;

    if (empty($plan_name)) {
        $_SESSION['error'] = "Plan Name is required.";
        header("Location: create.php");
        exit;
    }

    $database = new Database();
    $conn = $database->getConnection();

    try {
        $query = "INSERT INTO plans (school_id, plan_name, billing_type, monthly_price, yearly_price, per_student_price, per_teacher_price, max_students, max_teachers, extra_student_price, extra_teacher_price, features, status) 
                  VALUES (:sid, :pname, :btype, :mprice, :yprice, :pstu, :ptea, :mstu, :mtea, :estu, :etea, :feat, 'active')";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':sid', $school_id, PDO::PARAM_INT);
        $stmt->bindParam(':pname', $plan_name);
        $stmt->bindParam(':btype', $billing_type);
        $stmt->bindParam(':mprice', $monthly_price);
        $stmt->bindParam(':yprice', $yearly_price);
        $stmt->bindParam(':pstu', $per_student_price);
        $stmt->bindParam(':ptea', $per_teacher_price);
        $stmt->bindParam(':mstu', $max_students);
        $stmt->bindParam(':mtea', $max_teachers);
        $stmt->bindParam(':estu', $extra_student_price);
        $stmt->bindParam(':etea', $extra_teacher_price);
        $stmt->bindParam(':feat', $features);
        $stmt->execute();

        $_SESSION['success'] = "Plan created successfully!";
        header("Location: index.php");
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error saving plan: " . $e->getMessage();
        header("Location: create.php");
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
?>
