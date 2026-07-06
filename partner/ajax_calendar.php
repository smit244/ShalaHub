<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../Super admin/config/database.php';

if (!isset($_SESSION['partner_id'])) {
    echo json_encode([]);
    exit;
}

$partner_id = $_SESSION['partner_id'];

$database = new Database();
$conn = $database->getConnection();

$start = $_GET['start'] ?? date('Y-m-01');
$end = $_GET['end'] ?? date('Y-m-t');

$events = [];

// 1. Fetch Follow-ups
$stmtF = $conn->prepare("
    SELECT f.*, l.school_name 
    FROM partner_follow_ups f
    JOIN partner_leads l ON f.lead_id = l.id
    WHERE f.partner_id = :pid 
    AND f.scheduled_date BETWEEN :start AND :end
");
$stmtF->execute([':pid' => $partner_id, ':start' => $start, ':end' => $end]);
while($row = $stmtF->fetch(PDO::FETCH_ASSOC)) {
    $color = '#3b82f6'; // Blue default
    if($row['status'] === 'Completed') $color = '#10b981'; // Green
    if($row['status'] === 'Cancelled' || $row['status'] === 'Missed') $color = '#ef4444'; // Red
    
    $events[] = [
        'id' => $row['id'],
        'title' => $row['school_name'] . ' - ' . $row['follow_up_type'],
        'start' => $row['scheduled_date'] . 'T' . $row['scheduled_time'],
        'end' => date('Y-m-d\TH:i:s', strtotime($row['scheduled_date'] . ' ' . $row['scheduled_time'] . ' + ' . $row['duration_minutes'] . ' minutes')),
        'backgroundColor' => $color,
        'borderColor' => $color,
        'textColor' => '#ffffff',
        'extendedProps' => [
            'type' => 'follow_up',
            'lead_id' => $row['lead_id'],
            'school_name' => $row['school_name'],
            'status' => $row['status'],
            'notes' => $row['notes'],
            'follow_up_type' => $row['follow_up_type']
        ]
    ];
}

// 2. Fetch Demos
$stmtD = $conn->prepare("
    SELECT d.*, l.school_name 
    FROM partner_demos d
    JOIN partner_leads l ON d.lead_id = l.id
    WHERE d.partner_id = :pid 
    AND d.scheduled_date BETWEEN :start AND :end
");
$stmtD->execute([':pid' => $partner_id, ':start' => $start, ':end' => $end]);
while($row = $stmtD->fetch(PDO::FETCH_ASSOC)) {
    $color = '#8b5cf6'; // Purple for Demos
    if($row['status'] === 'Completed') $color = '#10b981'; // Green
    if($row['status'] === 'Cancelled') $color = '#ef4444'; // Red
    
    $events[] = [
        'id' => $row['id'],
        'title' => 'DEMO: ' . $row['school_name'],
        'start' => $row['scheduled_date'] . 'T' . $row['scheduled_time'],
        // Demos default to 1 hour if not specified
        'end' => date('Y-m-d\TH:i:s', strtotime($row['scheduled_date'] . ' ' . $row['scheduled_time'] . ' + 60 minutes')),
        'backgroundColor' => $color,
        'borderColor' => $color,
        'textColor' => '#ffffff',
        'extendedProps' => [
            'type' => 'demo',
            'lead_id' => $row['lead_id'],
            'school_name' => $row['school_name'],
            'status' => $row['status'],
            'agenda' => $row['agenda'],
            'presenter_name' => $row['presenter_name'],
            'is_offline' => $row['is_offline'],
            'meeting_link' => $row['meeting_link']
        ]
    ];
}

header('Content-Type: application/json');
echo json_encode($events);
?>
