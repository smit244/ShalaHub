<?php
require_once __DIR__ . '/Super admin/config/database.php';
$db = new Database();
$conn = $db->getConnection();

$name = "Demo Partner";
$email = "partner@demo.com";
$password = password_hash("12345678", PASSWORD_DEFAULT);
$role = "partner";

try {
    // Check if user already exists
    $stmtCheck = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmtCheck->execute([$email]);
    if ($stmtCheck->rowCount() > 0) {
        // Update password if exists
        $user_id = $stmtCheck->fetchColumn();
        $stmtUpdate = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmtUpdate->execute([$password, $user_id]);
        echo "Demo partner updated.\n";
    } else {
        // Insert user
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $email, $password, $role]);
        $user_id = $conn->lastInsertId();

        // Ensure Partner Level exists
        $level_id = 1;
        $stmtLevel = $conn->query("SELECT id FROM partner_levels ORDER BY id ASC LIMIT 1");
        if ($stmtLevel->rowCount() > 0) {
            $level_id = $stmtLevel->fetchColumn();
        } else {
            // Insert Silver level
            $conn->exec("INSERT INTO partner_levels (name, commission_percent, target_schools) VALUES ('Silver', 10.00, 5)");
            $level_id = $conn->lastInsertId();
        }

        // Generate Partner ID
        $partner_code = "PRT" . date('Ym') . rand(1000, 9999);

        // Insert partner
        $stmtPartner = $conn->prepare("INSERT INTO partners (user_id, partner_id, company_name, mobile, level_id, status) VALUES (?, ?, ?, ?, ?, 'Active')");
        $stmtPartner->execute([$user_id, $partner_code, 'Demo Agency', '9876543210', $level_id]);
        echo "Demo partner created.\n";
    }
    
    echo "Email: $email\n";
    echo "Password: 12345678\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
