<?php
// CLI Verification Script
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/../includes/Blockchain.php';

echo "=== E-Saraban System Verification Test ===\n";

// 1. Database Connection Test
try {
    $stmt = $pdo->query("SELECT 1");
    echo "[PASS] Database Connection: OK\n";

    // Check Users Table
    $stmt = $pdo->query("SELECT count(*) FROM users");
    $userCount = $stmt->fetchColumn();
    echo "[PASS] Users Table Check: Found $userCount users\n";

} catch (Exception $e) {
    echo "[FAIL] Database Error: " . $e->getMessage() . "\n";
    exit(1);
}

// 2. Encryption Test
try {
    $security = new Security();
    $text = "Verification Message";
    $encrypted = $security->encrypt($text);
    $decrypted = $security->decrypt($encrypted);

    if ($text === $decrypted && $text !== $encrypted) {
        echo "[PASS] Encryption (AES-256-CBC): OK\n";
        // echo "   Original: $text\n";
        // echo "   Encrypted: " . substr($encrypted, 0, 20) . "...\n";
    } else {
        echo "[FAIL] Encryption Mismatch!\n";
    }
} catch (Exception $e) {
    echo "[FAIL] Encryption Error: " . $e->getMessage() . "\n";
}

// 3. Blockchain Connectivity Test
try {
    $blockchain = new Blockchain();
    $info = $blockchain->getInfo();

    if (isset($info['version'])) {
        echo "[PASS] Blockchain (MultiChain): Connected (Version " . $info['version'] . ")\n";
        echo "   Chain: " . $info['chainname'] . "\n";
        echo "   Port: " . $info['nodeaddress'] . "\n";
    } else {
        echo "[FAIL] Blockchain returned invalid response.\n";
    }
} catch (Exception $e) {
    echo "[WARN] Blockchain Connection Failed: " . $e->getMessage() . "\n";
    echo "   (This is expected if MultiChain container is not running or config is incorrect)\n";
}

echo "=== Test Complete ===\n";
?>