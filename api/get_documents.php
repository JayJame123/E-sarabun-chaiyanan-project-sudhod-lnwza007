<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/../includes/Document.php';

// Simple API Key Check (Mock)
$headers = getallheaders();
$apiKey = $headers['X-API-KEY'] ?? '';
if ($apiKey !== 'secret-mobile-app-key') {
    // Allow basic session auth too for internal AJAX
    session_start();
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
}

try {
    $docModel = new Document($pdo);

    $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 10;

    // Using a simplified getAll or implement a specific getApiList
    // Note: Re-using logic from Document class which handles decryption
    $docs = $docModel->getAll();
    $docs = array_slice($docs, 0, $limit); // Simple slice for demo

    // Filter sensitive fields for API response if needed
    $response = array_map(function ($doc) {
        return [
            'id' => $doc['id'],
            'number' => $doc['document_number'],
            'title' => $doc['title'], // Already decrypted by getAll
            'status' => $doc['status'],
            'date' => $doc['created_at']
        ];
    }, $docs);

    echo json_encode(['status' => 'success', 'data' => $response]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>