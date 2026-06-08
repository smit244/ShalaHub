<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    exit('Unauthorized access');
}

$database = new Database();
$conn = $database->getConnection();

$type = $_GET['type'] ?? '';

if ($type === 'schools') {
    $filename = "schools_report_" . date('Ymd') . ".csv";
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['School Name', 'Email', 'Phone', 'Address', 'Status', 'Joined Date']);
    
    $query = "SELECT school_name, email, phone, address, status, created_at FROM schools ORDER BY created_at DESC";
    $stmt = $conn->query($query);
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, [
            $row['school_name'],
            $row['email'],
            $row['phone'],
            $row['address'],
            $row['status'],
            date('Y-m-d H:i:s', strtotime($row['created_at']))
        ]);
    }
    
    fclose($output);
    exit;

} elseif ($type === 'revenue') {
    $startDate = $_GET['start_date'] ?? date('Y-m-01');
    $endDate = $_GET['end_date'] ?? date('Y-m-t');
    $filename = "revenue_report_" . $startDate . "_to_" . $endDate . ".csv";
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Transaction ID', 'School Name', 'Plan', 'Amount (INR)', 'Date']);
    
    $query = "SELECT sub.id, sch.school_name, sub.plan_name, sub.amount, sub.created_at 
              FROM subscriptions sub 
              LEFT JOIN schools sch ON sub.school_id = sch.id 
              WHERE sub.amount > 0 AND DATE(sub.created_at) >= :start_date AND DATE(sub.created_at) <= :end_date
              ORDER BY sub.created_at DESC";
              
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':start_date', $startDate);
    $stmt->bindParam(':end_date', $endDate);
    $stmt->execute();
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, [
            'TRX-' . str_pad($row['id'], 6, '0', STR_PAD_LEFT),
            $row['school_name'] ?? 'Unknown',
            $row['plan_name'] ?? 'Custom',
            $row['amount'],
            date('Y-m-d H:i:s', strtotime($row['created_at']))
        ]);
    }
    
    fclose($output);
    exit;
} else {
    echo "Invalid export type.";
}
?>
