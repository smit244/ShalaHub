<?php
/**
 * Firebase Cloud Messaging Configuration
 * 
 * Instructions:
 * 1. Go to Firebase Console -> Project Settings -> Service accounts
 * 2. Click "Generate new private key"
 * 3. Save the downloaded JSON file as 'service-account.json' in this folder ('Super admin/config/')
 */

define('FIREBASE_SERVICE_ACCOUNT_FILE', __DIR__ . '/service-account.json');

function getFirebaseAccessToken() {
    if (!file_exists(FIREBASE_SERVICE_ACCOUNT_FILE)) {
        return false;
    }
    
    $json = file_get_contents(FIREBASE_SERVICE_ACCOUNT_FILE);
    $authConfig = json_decode($json, true);

    $header = json_encode(['alg' => 'RS256', 'typ' => 'JWT']);
    $now = time();
    $payload = json_encode([
        'iss' => $authConfig['client_email'],
        'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
        'aud' => $authConfig['token_uri'],
        'exp' => $now + 3600,
        'iat' => $now
    ]);

    $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
    $base64UrlPayload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));
    $signatureInput = $base64UrlHeader . '.' . $base64UrlPayload;

    $privateKey = $authConfig['private_key'];
    openssl_sign($signatureInput, $signature, $privateKey, 'sha256WithRSAEncryption');
    $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));

    $jwt = $signatureInput . '.' . $base64UrlSignature;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $authConfig['token_uri']);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
        'assertion' => $jwt
    ]));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);

    $responseData = json_decode($response, true);
    return $responseData['access_token'] ?? false;
}

function sendFirebasePush($tokens, $title, $body, $link = null) {
    if (empty($tokens)) return false;
    
    if (!file_exists(FIREBASE_SERVICE_ACCOUNT_FILE)) {
        error_log("Firebase Service Account JSON missing.");
        return false;
    }
    
    $authConfig = json_decode(file_get_contents(FIREBASE_SERVICE_ACCOUNT_FILE), true);
    $projectId = $authConfig['project_id'];

    $accessToken = getFirebaseAccessToken();
    if (!$accessToken) {
        error_log("Failed to get Firebase Access Token.");
        return false;
    }

    $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
    
    // HTTP v1 API requires sending one message per token (no bulk sending in a single request)
    // We loop over the tokens
    foreach ($tokens as $token) {
        $message = [
            'message' => [
                'token' => $token,
                'notification' => [
                    'title' => $title,
                    'body' => $body
                ],
                'webpush' => [
                    'fcm_options' => [
                        'link' => $link ?? "https://" . $_SERVER['HTTP_HOST'] . "/schoolos/"
                    ]
                ]
            ]
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($message));
        
        $response = curl_exec($ch);
        if(curl_errno($ch)) {
            error_log("Firebase Push Error: " . curl_error($ch));
        }
        curl_close($ch);
    }
    
    return true;
}
?>
