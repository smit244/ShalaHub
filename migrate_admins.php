<?php
require_once __DIR__ . '/Super admin/config/database.php';
$database = new Database();
$conn = $database->getConnection();

try {
    $conn->beginTransaction();

    $stmt = $conn->query("SELECT * FROM admins");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $insertStmt = $conn->prepare("INSERT INTO users (role, name, email, password, status, created_at) VALUES ('super_admin', :name, :email, :password, 'active', :created_at) ON DUPLICATE KEY UPDATE name=VALUES(name), password=VALUES(password)");

    foreach ($admins as $admin) {
        $insertStmt->execute([
            ':name' => $admin['name'],
            ':email' => $admin['email'],
            ':password' => $admin['password'],
            ':created_at' => $admin['created_at']
        ]);
    }

    $conn->commit();
    echo "Super admins migrated successfully to 'users' table.\n";
} catch (Exception $e) {
    $conn->rollBack();
    echo "Migration failed: " . $e->getMessage() . "\n";
}
?>
