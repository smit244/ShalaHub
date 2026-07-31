<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';

header('Content-Type: application/json');

if (!isset($_SESSION['school_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$message = strtolower(trim($input['message'] ?? ''));

if (empty($message)) {
    echo json_encode(['status' => 'success', 'response' => "I didn't quite catch that. How can I help you build your website?"]);
    exit;
}

// Simulated AI Knowledge Base
$responses = [
    ['keywords' => ['color', 'colour', 'background'], 'response' => 'To change colors, select an element on the canvas and click the **Brush Icon** (Style Manager) on the right panel. Look under the **Decorations** section for background colors, or the **Typography** section for text colors.'],
    ['keywords' => ['image', 'photo', 'picture'], 'response' => 'To add an image, open the **Blocks** panel (four squares icon) on the right. Drag the **Image** block onto your canvas. Double-click the image to open the Asset Manager and upload your own photos!'],
    ['keywords' => ['custom code', 'html', 'css', 'js', 'script'], 'response' => 'You have two ways to add custom code: <br>1. Click the **Edit Full Code** button at the top right to edit the entire page\'s HTML/CSS.<br>2. Drag the **Custom Code** block from the basic blocks panel to insert specific snippets anywhere.'],
    ['keywords' => ['save', 'publish'], 'response' => 'To save your progress, click the green **Save Page** button at the top right. To publish your changes to the live site, go back to the Dashboard and use the Publish module.'],
    ['keywords' => ['teacher', 'notice', 'erp', 'dynamic'], 'response' => 'SchoolOS uses Dynamic ERP Blocks! Look for the **Our Teachers** or **Notice Board** blocks in the Blocks panel. When you drag them in, they will automatically pull real-time data from your School Administration system.'],
    ['keywords' => ['link', 'url', 'button'], 'response' => 'To make a button or text clickable, select it and click the **Gear Icon** (Settings) on the right panel. There you can set the `href` attribute to link to other pages.'],
    ['keywords' => ['hello', 'hi', 'hey'], 'response' => 'Hello! I am your AI Building Assistant. I can help you with styling, adding blocks, using custom code, or connecting dynamic data. What are we building today?']
];

$matchedResponse = null;

foreach ($responses as $item) {
    foreach ($item['keywords'] as $keyword) {
        if (strpos($message, $keyword) !== false) {
            $matchedResponse = $item['response'];
            break 2;
        }
    }
}

// Default response if no keywords match
if (!$matchedResponse) {
    $matchedResponse = "That's a great question! While I'm just a simulated assistant, I'd recommend checking the Blocks panel (four squares icon) or the Style Manager (brush icon) on the right to achieve that. Can I help you with anything else like adding images, changing colors, or writing custom code?";
}

// Add a slight delay to simulate "thinking"
usleep(800000); // 0.8 seconds

echo json_encode([
    'status' => 'success',
    'response' => $matchedResponse
]);
