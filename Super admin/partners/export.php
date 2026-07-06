<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

if (isset($_GET['format']) && $_GET['format'] === 'csv') {
    $database = new Database();
    $conn = $database->getConnection();

    $filename = "partners_export_" . date('Ymd_His') . ".csv";

    // Set headers for CSV download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);

    $output = fopen('php://output', 'w');

    // Headers
    fputcsv($output, [
        'Partner ID', 'Full Name', 'Company Name', 'Email', 'Mobile', 
        'Level', 'Commission %', 'Status', 'Wallet Balance', 'Created Date'
    ]);

    // Data
    $query = "SELECT p.partner_id, u.name as full_name, p.company_name, u.email, p.mobile, 
                     pl.name as level_name, pl.commission_percent, p.status, p.created_at, p.id
              FROM partners p
              JOIN users u ON p.user_id = u.id
              LEFT JOIN partner_levels pl ON p.level_id = pl.id
              WHERE p.deleted_at IS NULL
              ORDER BY p.created_at DESC";
              
    $stmt = $conn->query($query);

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        // Get Wallet Balance
        $wallet_stmt = $conn->query("SELECT COALESCE(SUM(amount), 0) FROM partner_wallet WHERE partner_id = " . $row['id']);
        $wallet_balance = $wallet_stmt->fetchColumn();

        fputcsv($output, [
            $row['partner_id'],
            $row['full_name'],
            $row['company_name'],
            $row['email'],
            $row['mobile'],
            $row['level_name'],
            $row['commission_percent'] . '%',
            ucfirst($row['status']),
            'Rs. ' . $wallet_balance,
            date('d M Y', strtotime($row['created_at']))
        ]);
    }

    fclose($output);
    exit;
}
?>
