<?php
require_once __DIR__ . '/../config.php';

echo "=== Blockchain Debug ===\n";
echo "BC_RPC_HOST: " . BC_RPC_HOST . "\n";
echo "BC_RPC_PORT: " . BC_RPC_PORT . "\n";
echo "BC_RPC_USER: " . BC_RPC_USER . "\n";

$url = "http://" . BC_RPC_HOST . ":" . BC_RPC_PORT;
echo "URL: $url\n\n";

$data = json_encode([
    'method' => 'getinfo',
    'params' => [],
    'id' => time(),
    'jsonrpc' => '2.0'
]);

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_USERPWD, BC_RPC_USER . ":" . BC_RPC_PASS);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);

echo "Sending request...\n";
$response = curl_exec($ch);

if (curl_errno($ch)) {
    echo "CURL ERROR: " . curl_error($ch) . "\n";
} else {
    echo "HTTP Code: " . curl_getinfo($ch, CURLINFO_HTTP_CODE) . "\n";
    echo "Response:\n" . $response . "\n";
}

curl_close($ch);
?>