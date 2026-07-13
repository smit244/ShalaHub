<?php
require_once __DIR__ . '/Super admin/config/database.php';
$database = new Database();
$conn = $database->getConnection();

$stmt = $conn->query("SELECT id, section_id FROM class_teachers WHERE section_id IS NOT NULL AND section_id != ''");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    if(!is_numeric($row['section_id'])) {
        // Find the section ID for this section name
        $s_stmt = $conn->prepare("SELECT id FROM sections WHERE section_name = ? LIMIT 1");
        $s_stmt->execute([$row['section_id']]);
        if($sid = $s_stmt->fetchColumn()) {
            $u_stmt = $conn->prepare("UPDATE class_teachers SET section_id = ? WHERE id = ?");
            $u_stmt->execute([$sid, $row['id']]);
            echo "Updated record {$row['id']} to section_id $sid\n";
        }
    }
}
echo "Migration done\n";
