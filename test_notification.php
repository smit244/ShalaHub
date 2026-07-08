<?php
require_once __DIR__ . '/Super admin/config/database.php';

function getGoogleAccessToken($credentialsFilePath) {
    if (!file_exists($credentialsFilePath)) {
        throw new Exception("Firebase credentials file not found: " . $credentialsFilePath);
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
    throw new Exception("Could not generate Access Token: " . $response);
}

function sendFCMNotification($accessToken, $projectId, $token, $title, $body) {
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
                    // આ નાનો આઈકોન છે જે ટાઈટલ ની બાજુમાં દેખાય છે
                    'icon' => 'https://schoolos.mandaliyatech.com/schoolos/assets/images/default-logo.png',
                    // આ મોટો ફોટો છે જે નોટિફિકેશનમાં નીચે દેખાય છે
                    'image' => 'https://schoolos.mandaliyatech.com/schoolos/assets/images/default-logo.png'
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

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Get tokens from tables
    $tokens = [];
    
    // 1. Users table (Super Admin, Executive, School Admin)
    $stmt = $conn->query("SELECT fcm_token FROM users WHERE fcm_token IS NOT NULL AND fcm_token != ''");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $tokens[] = $row['fcm_token'];
    }
    
    // 2. Teachers table
    $stmt = $conn->query("SELECT fcm_token FROM teachers WHERE fcm_token IS NOT NULL AND fcm_token != ''");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $tokens[] = $row['fcm_token'];
    }
    
    // 3. Students table
    $stmt = $conn->query("SELECT fcm_token FROM students WHERE fcm_token IS NOT NULL AND fcm_token != ''");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $tokens[] = $row['fcm_token'];
    }
    
    $tokens = array_unique($tokens);
    
    if (empty($tokens)) {
        die("<h1>કોઈ FCM Token ડેટાબેઝમાં નથી મળ્યા. પેલા બ્રાઉઝરમાં કોઈ એક પેનલ ખોલો અને નોટિફિકેશન Allow કરો.</h1>");
    }

    $credentialsPath = __DIR__ . '/firebase-credentials.json';
    $json = json_decode(file_get_contents($credentialsPath), true);
    $projectId = $json['project_id'];
    
    $accessToken = getGoogleAccessToken($credentialsPath);
    
    echo "<h1>બધા યુઝર્સને ટેસ્ટ નોટિફિકેશન મોકલવામાં આવી રહ્યું છે...</h1>";
    echo "<ul>";
    foreach ($tokens as $token) {
        $res = sendFCMNotification($accessToken, $projectId, $token, "SchoolOS Test", "આ નોટિફિકેશન SchoolOS તરફથી આવેલ છે!");
        echo "<li>ટોકન: ".substr($token,0,15)."... -> <b>પરિણામ:</b> " . htmlspecialchars($res) . "</li>";
    }
    echo "</ul>";
    
    echo "<h2>કામ પૂરું!</h2>";

} catch (Exception $e) {
    echo "<h2>ભૂલ આવી: " . $e->getMessage() . "</h2>";
}
?>
