<?php
require_once __DIR__ . '/Blockchain.php';
require_once __DIR__ . '/db.php';

function logToBlockchain($pdo, $documentId, $documentHash)
{
    $bc = new Blockchain();

    // 1. Publish to Blockchain
    $result = $bc->publishStream("doc_" . $documentId, $documentHash);

    // 2. Save Log to Database
    if (isset($result['result'])) {
        $txId = $result['result'];

        $stmt = $pdo->prepare("INSERT INTO blockchain_logs (document_id, tx_id, block_hash) VALUES (?, ?, 'pending')");
        $stmt->execute([$documentId, $txId]);

        return $txId;
    } else {
        // Log error or handle failure
        return false;
    }
}
?>