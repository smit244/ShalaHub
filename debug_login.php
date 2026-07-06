<?php
require_once __DIR__ . '/partner/models/PartnerAuth.php';

$auth = new PartnerAuth();

echo "Testing login...\n";
$result = $auth->authenticate('partner@demo.com', '12345678');

if ($result === true) {
    echo "SUCCESS: Logged in.\n";
} elseif ($result === 'inactive') {
    echo "FAILED: Account is inactive.\n";
} elseif ($result === 'locked') {
    echo "FAILED: Account is locked (rate limited).\n";
} else {
    echo "FAILED: Invalid email or password.\n";
}

// Let's also debug the DB query directly
$db = new Database();
$conn = $db->getConnection();
$email = 'partner@demo.com';
$query = "SELECT u.id, u.name, u.password, u.role, p.id as partner_table_id, p.partner_id, pl.name as level_name, p.status 
          FROM users u 
          JOIN partners p ON u.id = p.user_id 
          LEFT JOIN partner_levels pl ON p.level_id = pl.id 
          WHERE u.email = :email LIMIT 1";
$stmt = $conn->prepare($query);
$stmt->execute([':email' => $email]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

echo "\n--- DB ROW ---\n";
print_r($row);

// Rate Limit check
$limitQuery = "SELECT count(*) FROM partner_login_logs 
               WHERE email = :email AND status = 'failed' 
               AND created_at >= NOW() - INTERVAL 15 MINUTE";
$stmtLimit = $conn->prepare($limitQuery);
$stmtLimit->execute([':email' => $email]);
$failed = $stmtLimit->fetchColumn();
echo "\nFailed attempts in last 15 mins: $failed\n";
