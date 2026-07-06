<?php
require_once __DIR__ . '/Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();

// First check the current enum
$stmt = $conn->query("SHOW COLUMNS FROM users WHERE Field = 'role'");
$col = $stmt->fetch();
echo "Current role type: " . $col['Type'] . "\n";

// If it's an ENUM and doesn't contain 'partner', modify it
if (strpos($col['Type'], 'enum') !== false && strpos($col['Type'], "'partner'") === false) {
    // Extract existing values
    preg_match("/^enum\((.*)\)$/", $col['Type'], $matches);
    $existing = $matches[1];
    
    // Add partner
    $new_type = "ENUM(" . $existing . ", 'partner')";
    
    // Alter table
    $conn->exec("ALTER TABLE users MODIFY COLUMN role $new_type NOT NULL");
    echo "Altered users table to allow 'partner' role.\n";
}

// Update the user
$conn->exec("UPDATE users SET role = 'partner' WHERE email = 'partner@demo.com'");
echo "Updated partner@demo.com role to partner.\n";

// Clear failed attempts so they don't get locked out immediately
$conn->exec("DELETE FROM partner_login_logs WHERE email = 'partner@demo.com'");
echo "Cleared login logs.\n";

$stmt2 = $conn->prepare("SELECT role FROM users WHERE email = 'partner@demo.com'");
$stmt2->execute();
$role = $stmt2->fetchColumn();
echo "New role in DB: " . $role . "\n";
