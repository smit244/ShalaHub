<?php
$page = 'communication';
$pageTitle = 'Test Push Notification - SchoolOS';
$topbarTitle = 'Test Push Notification';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$result_msg = '';

function getGoogleAccessToken($credentialsFilePath) {
    if (!file_exists($credentialsFilePath)) {
        throw new Exception("Firebase credentials file not found.");
    }
    $jsonKey = json_decode(file_get_contents($credentialsFilePath), true);
    $header = json_encode(['alg' => 'RS256', 'typ' => 'JWT']);
    $now = time();
    $payload = json_encode([
        'iss' => $jsonKey['client_email'],
        'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
        'aud' => 'https://oauth2.googleapis.com/token',
        'exp' => $now + 3600,
        'iat' => $now
    ]);
    $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
    $base64UrlPayload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));
    $signature = '';
    openssl_sign($base64UrlHeader . "." . $base64UrlPayload, $signature, $jsonKey['private_key'], "sha256WithRSAEncryption");
    $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
    $jwt = $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
    $ch = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
        'assertion' => $jwt
    ]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    $response = curl_exec($ch);
    curl_close($ch);
    $data = json_decode($response, true);
    if (isset($data['access_token'])) {
        return $data['access_token'];
    }
    throw new Exception("Could not generate Access Token");
}

function sendFCMNotification($accessToken, $projectId, $token, $title, $body, $logoUrl) {
    $url = 'https://fcm.googleapis.com/v1/projects/' . $projectId . '/messages:send';
    $message = [
        'message' => [
            'token' => $token,
            'notification' => [
                'title' => $title,
                'body' => $body
            ],
            'webpush' => [
                'notification' => [
                    'icon' => $logoUrl,
                    'image' => '' // Can add an image URL here if needed
                ]
            ]
        ]
    ];
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($message));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $accessToken,
        'Content-Type: application/json'
    ]);
    $result = curl_exec($ch);
    curl_close($ch);
    return $result;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_test') {
    $target = $_POST['target'] ?? 'myself';
    $title = trim($_POST['title'] ?? 'SchoolOS Test');
    $body = trim($_POST['body'] ?? 'This is a test notification.');
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        $tokens = [];
        
        if ($target === 'myself') {
            // Get current school admin token
            $stmt = $conn->prepare("SELECT fcm_token FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['school_admin_id']]);
            $token = $stmt->fetchColumn();
            if ($token) $tokens[] = $token;
        } else if ($target === 'all_teachers') {
            $stmt = $conn->prepare("SELECT fcm_token FROM teachers WHERE school_id = ? AND fcm_token IS NOT NULL AND fcm_token != ''");
            $stmt->execute([$school_id]);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $tokens[] = $row['fcm_token'];
            }
        } else if ($target === 'all_students') {
            $stmt = $conn->prepare("SELECT fcm_token FROM students WHERE school_id = ? AND fcm_token IS NOT NULL AND fcm_token != ''");
            $stmt->execute([$school_id]);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $tokens[] = $row['fcm_token'];
            }
        }
        
        $tokens = array_unique($tokens);
        
        if (empty($tokens)) {
            $result_msg = "<div class='bg-yellow-50 text-yellow-700 p-4 rounded-xl border border-yellow-200 mt-4'>No devices found. Please make sure notifications are allowed in the browser.</div>";
        } else {
            $credentialsPath = __DIR__ . '/../../firebase-credentials.json';
            $json = json_decode(file_get_contents($credentialsPath), true);
            $projectId = $json['project_id'];
            $accessToken = getGoogleAccessToken($credentialsPath);
            
            // Get school logo
            require_once __DIR__ . '/../../includes/branding.php';
            $logoUrl = 'https://' . $_SERVER['HTTP_HOST'] . getSchoolLogo();
            
            $success_count = 0;
            foreach ($tokens as $token) {
                $res = sendFCMNotification($accessToken, $projectId, $token, $title, $body, $logoUrl);
                $resData = json_decode($res, true);
                if (isset($resData['name'])) {
                    $success_count++;
                }
            }
            $result_msg = "<div class='bg-green-50 text-green-700 p-4 rounded-xl border border-green-200 mt-4'><i class='fa-solid fa-check-circle mr-2'></i> Successfully sent to {$success_count} device(s)!</div>";
        }
        
    } catch (Exception $e) {
        $result_msg = "<div class='bg-red-50 text-red-700 p-4 rounded-xl border border-red-200 mt-4'><i class='fa-solid fa-triangle-exclamation mr-2'></i> Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}
?>

<div class="p-6 md:p-8 max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between mb-8">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Test Push Notification</h1>
            <p class="text-gray-500 text-sm mt-1">Send a test notification to check if Firebase is working correctly.</p>
        </div>
    </div>
    
    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6">
        <form method="POST" action="" class="space-y-6">
            <input type="hidden" name="action" value="send_test">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Target Audience</label>
                    <select name="target" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 py-3 px-4 bg-gray-50">
                        <option value="myself">Send to Myself (Admin Device)</option>
                        <option value="all_teachers">All Teachers in School</option>
                        <option value="all_students">All Students in School</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Notification Title</label>
                    <input type="text" name="title" required value="<?php echo htmlspecialchars($_SESSION['school_name'] ?? 'SchoolOS'); ?> Update" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 py-3 px-4 bg-gray-50">
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Notification Message (Body)</label>
                <textarea name="body" required rows="3" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 py-3 px-4 bg-gray-50">This is a test push notification sent from the admin panel.</textarea>
            </div>
            
            <div class="pt-2">
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-3 px-6 rounded-xl shadow-md transition-colors flex items-center">
                    <i class="fa-solid fa-paper-plane mr-2"></i> Send Notification
                </button>
            </div>
        </form>
        
        <?php echo $result_msg; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
