<?php
require_once '../../config/db.php';
require_once '../../partner/services/AnalyticsService.php';

session_start();

// Ensure super admin is logged in (assume check session)
// if (!isset($_SESSION['super_admin_id'])) {
//     http_response_code(401);
//     echo json_encode(['error' => 'Unauthorized']);
//     exit;
// }

$analyticsService = new AnalyticsService($pdo);

$action = $_GET['action'] ?? '';
$date_start = $_GET['start_date'] ?? null;
$date_end = $_GET['end_date'] ?? null;

header('Content-Type: application/json');

try {
    switch ($action) {
        case 'widgets':
            $data = $analyticsService->getSuperAdminWidgets($date_start, $date_end);
            echo json_encode(['success' => true, 'data' => $data]);
            break;
            
        case 'partner_growth':
            $months = isset($_GET['months']) ? (int)$_GET['months'] : 12;
            $data = $analyticsService->getSuperAdminPartnerGrowth($months);
            echo json_encode(['success' => true, 'data' => $data]);
            break;
            
        case 'top_partners':
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5;
            $data = $analyticsService->getSuperAdminTopPartners($limit);
            echo json_encode(['success' => true, 'data' => $data]);
            break;
            
        case 'revenue_trend':
            $months = isset($_GET['months']) ? (int)$_GET['months'] : 6;
            $data = $analyticsService->getSuperAdminRevenueCommissionTrend($months);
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
