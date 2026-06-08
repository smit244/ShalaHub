<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

// Database connection parameters (matching database.php)
$host = "localhost";
$username = "root";
$password = "";
$dbname = "shalahub";

// Generate unique filename
$fileName = 'backup_' . date('Y-m-d_H-i-s') . '_' . substr(md5(uniqid()), 0, 8) . '.sql';
$backupDir = __DIR__ . '/files';
$filePath = $backupDir . '/' . $fileName;

// Ensure backup directory exists
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0755, true);
}

// Path to mysqldump (adjust if necessary, but this works on XAMPP windows default usually)
$mysqldumpPath = 'C:\\xampp\\mysql\\bin\\mysqldump.exe'; // the user's path seems to be C:\xampp
if (!file_exists($mysqldumpPath)) {
    // fallback for the current IDE which uses D:\xaampp
    $mysqldumpPath = 'd:\\xaampp\\mysql\\bin\\mysqldump.exe';
}
if(!file_exists($mysqldumpPath)) {
    $mysqldumpPath = 'mysqldump'; // Hope it's in PATH
}

// Construct command
$command = "\"$mysqldumpPath\" --user=$username --host=$host " . ($password ? "--password=$password " : "") . "$dbname > \"$filePath\" 2>&1";

// Execute backup
exec($command, $output, $returnVar);

if ($returnVar === 0 && file_exists($filePath)) {
    // Get file size
    $bytes = filesize($filePath);
    $sz = 'BKMGTP';
    $factor = floor((strlen($bytes) - 1) / 3);
    $fileSize = sprintf("%.2f", $bytes / pow(1024, $factor)) . @$sz[$factor] . 'B';

    // Insert into DB
    try {
        $stmt = $conn->prepare("INSERT INTO system_backups (file_name, file_size) VALUES (:fname, :fsize)");
        $stmt->bindParam(':fname', $fileName);
        $stmt->bindParam(':fsize', $fileSize);
        $stmt->execute();

        $_SESSION['success'] = "Backup generated successfully: $fileName";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Backup file created but failed to save record in DB: " . $e->getMessage();
    }
} else {
    $_SESSION['error'] = "Backup failed. Command output: " . implode(" ", $output);
    if(file_exists($filePath)) unlink($filePath);
}

header("Location: index.php");
exit;
?>
