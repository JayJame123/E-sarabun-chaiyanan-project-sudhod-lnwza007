<?php
// tests/verify_full.php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/../includes/Blockchain.php';
require_once __DIR__ . '/../includes/Document.php';
require_once __DIR__ . '/../includes/Audit.php';

echo "\n====== E-SARABAN FUNCTIONAL TEST ======\n";

// 1. SETUP: Ensure User Exists
$stmt = $pdo->query("SELECT id FROM users LIMIT 1");
$userId = $stmt->fetchColumn();
if (!$userId) {
    // Create seed user for testing
    $pass = password_hash('password', PASSWORD_DEFAULT);
    $pdo->query("INSERT INTO users (username, password, full_name, role) VALUES ('tester', '$pass', 'System Tester', 'admin')");
    $userId = $pdo->lastInsertId();
    echo "[SETUP] Created Test User ID: $userId\n";
} else {
    echo "[SETUP] Using Existing User ID: $userId\n";
}

// 2. TEST: Symmetric Key Encryption (Unit Level)
echo "\n--- Test 1: Security Class (Unit Test) ---\n";
$security = new Security();
$plain = "This is a Top Secret Message";
$enc = $security->encrypt($plain);
$dec = $security->decrypt($enc);

if ($plain === $dec && $plain !== $enc) {
    echo "✅ [PASS] Encryption/Decryption logic works.\n";
} else {
    echo "❌ [FAIL] Encryption logic failed.\n";
    exit(1);
}

// 3. TEST: Document Creation Integration (The Real Flow)
echo "\n--- Test 2: Document Creation Flow ---\n";
$docTitle = "Test Document " . rand(1000, 9999);
$docContent = "Confidential Content for Verification";
$docModel = new Document($pdo);

try {
    // Simulate File Path
    $fakeFile = "test_upload.pdf";

    // Create Document (Trigger Encryption, DB Insert, Audit, Blockchain)
    echo "Action: Creating Document...\n";
    $docId = $docModel->create(
        $docTitle,
        "Tester",
        "System",
        $docContent,
        $fakeFile,
        $userId,
        'internal',
        'top_secret'
    );

    echo "✅ [PASS] Document Created. ID: $docId\n";

    // 4. VERIFY: Database Content (Must be Encrypted)
    echo "\n--- Test 3: Data Integrity & Encryption Verification ---\n";
    $stmt = $pdo->prepare("SELECT title, content, secret_level FROM documents WHERE id = ?");
    $stmt->execute([$docId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    echo "Checking DB Row:\n";
    echo " - Title in DB: " . substr($row['title'], 0, 20) . "...\n";
    echo " - Content in DB: " . substr($row['content'], 0, 20) . "...\n";

    if ($row['title'] !== $docTitle && $row['content'] !== $docContent) {
        echo "✅ [PASS] Data IS ENCRYPTED in Database.\n";

        // Verify Decryption via Model
        $fetchedDoc = $docModel->getById($docId);
        if ($fetchedDoc['content'] === $docContent) {
            echo "✅ [PASS] Data Decrypts correctly when retrieved.\n";
        } else {
            echo "❌ [FAIL] Decryption on retrieval failed.\n";
        }

    } else {
        echo "❌ [FAIL] CRITICAL: Data stored in PLAINTEXT! Security broken.\n";
    }

    // 5. VERIFY: Audit Log
    echo "\n--- Test 4: Audit Trail ---\n";
    $stmt = $pdo->prepare("SELECT * FROM audit_logs WHERE resource_id = ? AND resource_type = 'document'");
    $stmt->execute([$docId]);
    $log = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($log) {
        echo "✅ [PASS] Audit Log found: Action='" . $log['action'] . "' at " . $log['created_at'] . "\n";
    } else {
        echo "❌ [FAIL] No Audit Log created.\n";
    }

    // 6. VERIFY: Blockchain
    echo "\n--- Test 5: Blockchain Integration ---\n";
    $blockchain = new Blockchain();
    $infoCheck = $blockchain->getInfo();

    if (isset($infoCheck['version'])) {
        echo "✅ [PASS] Blockchain Connection: OK (Chain: " . $infoCheck['chainname'] . ")\n";

        // Check if stream item exists (simplified check)
        $items = $blockchain->getStreamItems(1);
        if (!empty($items)) {
            echo "✅ [PASS] Found items in Blockchain Stream.\n";
        } else {
            echo "⚠️ [WARN] Stream is empty (might take time to sync or mining is paused).\n";
        }

    } else {
        echo "❌ [FAIL] Blockchain Connection Failed.\n";
        echo "   Debug Info: " . print_r($infoCheck, true) . "\n";
        echo "   Note: Ensure MultiChain is running on host port 4334 and 'extra_hosts' is configured.\n";
    }

} catch (Exception $e) {
    echo "❌ [ERROR] Exception occurred: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
}

echo "\n====== TEST COMPLETE ======\n";
?>