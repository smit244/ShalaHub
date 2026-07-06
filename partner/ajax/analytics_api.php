<?php
require_once '../../config/db.php';
require_once '../services/AnalyticsService.php';

session_start();

// Ensure partner is logged in
if (!isset($_SESSION['partner_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$partner_id = $_SESSION['partner_id'];
$analyticsService = new AnalyticsService($pdo);

// Determine action
$action = $_GET['action'] ?? '';
$date_start = $_GET['start_date'] ?? null;
$date_end = $_GET['end_date'] ?? null;

header('Content-Type: application/json');

try {
    switch ($action) {
        case 'widgets':
            $data = $analyticsService->getPartnerWidgets($partner_id, $date_start, $date_end);
            echo json_encode(['success' => true, 'data' => $data]);
            break;
            
        case 'funnel':
            $data = $analyticsService->getPartnerLeadFunnel($partner_id, $date_start, $date_end);
            echo json_encode(['success' => true, 'data' => $data]);
            break;
            
        case 'sales_trend':
            $months = isset($_GET['months']) ? (int)$_GET['months'] : 6;
            $data = $analyticsService->getPartnerSalesTrend($partner_id, $months);
            echo json_encode(['success' => true, 'data' => $data]);
            break;
            
        case 'commission_trend':
            $months = isset($_GET['months']) ? (int)$_GET['months'] : 6;
            $data = $analyticsService->getPartnerCommissionTrend($partner_id, $months);
            echo json_encode(['success' => true, 'data' => $data]);
            break;
            
        default:
            echo json_encode(['error' => 'Invalid action specified.']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'An error occurred while fetching analytics data.', 'message' => $e->getMessage()]);
}
