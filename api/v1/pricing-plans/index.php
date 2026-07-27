<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../../config/database.php';

$database = new Database();
$db = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(["message" => "Method not allowed"]);
    exit();
}

try {
    // Fetch package plans from the real plans table created by Super Admin
    $query = "SELECT id, plan_name, monthly_price, yearly_price, max_students, features 
              FROM plans 
              WHERE status = 'active' AND billing_type = 'package' 
              ORDER BY monthly_price ASC";
    $stmt = $db->prepare($query);
    $stmt->execute();

    $plans = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        
        // Handle features whether they are stored as JSON or Comma-separated strings
        $featuresArr = json_decode($row['features'], true);
        if (!is_array($featuresArr)) {
            if (empty($row['features'])) {
                $featuresArr = [];
            } else {
                $featuresArr = array_map('trim', explode(',', $row['features']));
            }
        }
        
        // Generate a tagline since 'plans' table doesn't have one
        $tagline = "";
        if ($row['max_students'] > 0) {
             $tagline = "Up to {$row['max_students']} Students";
        } else {
             $tagline = "Unlimited Students";
        }

        $plans[] = [
            "id" => (string)$row['id'],
            "name" => $row['plan_name'],
            "tagline" => $tagline,
            "priceMonthly" => (int)$row['monthly_price'],
            "priceYearly" => (int)$row['yearly_price'],
            "popular" => false, 
            "features" => array_values(array_filter($featuresArr)),
            "ctaText" => "Get Started Now"
        ];
    }

    http_response_code(200);
    echo json_encode($plans);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["message" => "Database error: " . $e->getMessage()]);
}
?>
