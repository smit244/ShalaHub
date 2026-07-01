<?php
$url = 'http://localhost/schoolos/office-executive/document-templates/edit-default.php?id=fee_receipt';
$data = ['action' => 'save_template', 'html' => '<p>Test html</p>', 'css' => 'p { color: red; }'];
$options = [
    'http' => [
        'header'  => "Content-type: application/json\r\n",
        'method'  => 'POST',
        'content' => json_encode($data)
    ]
];
$context  = stream_context_create($options);
$result = file_get_contents($url, false, $context);
if ($result === FALSE) {
    echo "Request failed!";
}
echo "Response:\n";
var_dump($result);
