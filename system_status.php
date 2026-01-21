<?php
require_once 'includes/db.php';
require_once 'includes/Authentication.php';
require_once 'includes/Security.php';
require_once 'includes/Blockchain.php';

$auth = new Authentication($pdo);
if (!$auth->isAuthenticated()) {
    header('Location: login.php');
    exit;
}

$security = new Security();
$blockchain = new Blockchain();

// Test Encryption
$testString = "ความลับสุดยอด (Top Secret)";
$encrypted = $security->encrypt($testString);
$decrypted = $security->decrypt($encrypted);

// Test Blockchain
$blockchainInfo = [];
$bcError = "";
try {
    $blockchainInfo = $blockchain->getInfo();
} catch (Exception $e) {
    $bcError = "ไม่สามารถเชื่อมต่อ Blockchain ได้: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>สถานะระบบ (System Status) - E-Saraban</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="bg-gray-50 text-gray-800">
    <div class="flex h-screen overflow-hidden">
        <?php include 'includes/sidebar.php'; ?>
        <div class="relative flex flex-col flex-1 overflow-y-auto overflow-x-hidden">
            <?php include 'includes/navbar.php'; ?>

            <main class="w-full flex-grow p-6">
                <h1 class="text-3xl font-bold pb-6">ตรวจสอบระบบความปลอดภัย (Security Check)</h1>

                <!-- Encryption Test -->
                <div class="bg-white p-6 rounded-lg shadow-lg mb-6">
                    <h2 class="text-xl font-bold mb-4 flex items-center">
                        <svg class="w-6 h-6 mr-2 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z">
                            </path>
                        </svg>
                        1. ระบบเข้ารหัส (Symmetric Key Encryption - AES-256)
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="p-4 bg-gray-100 rounded">
                            <p class="text-sm font-bold text-gray-500">ข้อความต้นฉบับ (Plaintext)</p>
                            <p class="text-lg">
                                <?= $testString ?>
                            </p>
                        </div>
                        <div class="p-4 bg-blue-50 rounded border border-blue-200">
                            <p class="text-sm font-bold text-blue-500">สิ่งที่เก็บในฐานข้อมูล (Encrypted)</p>
                            <p class="text-xs break-all font-mono text-blue-800">
                                <?= $encrypted ?>
                            </p>
                        </div>
                        <div class="p-4 bg-green-50 rounded border border-green-200">
                            <p class="text-sm font-bold text-green-500">ถอดรหัสออกมา (Decrypted)</p>
                            <p class="text-lg">
                                <?= $decrypted ?>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Blockchain Test -->
                <div class="bg-white p-6 rounded-lg shadow-lg">
                    <h2 class="text-xl font-bold mb-4 flex items-center">
                        <svg class="w-6 h-6 mr-2 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19.428 15.428a2 2 0 00-1.022-.547l-2.384-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z">
                            </path>
                        </svg>
                        2. เชื่อมต่อ Blockchain (MultiChain)
                    </h2>
                    <?php if ($bcError): ?>
                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                            <p class="font-bold">Connection Failed</p>
                            <p>
                                <?= $bcError ?>
                            </p>
                            <p class="text-sm mt-2">โปรดตรวจสอบ: Docker Container 'e-saraban-multichain' หรือ Config</p>
                        </div>
                    <?php else: ?>
                        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                            <p class="font-bold">✅ Connected Successfully</p>
                        </div>
                        <pre
                            class="bg-gray-800 text-green-400 p-4 rounded overflow-auto text-sm"><?= print_r($blockchainInfo, true) ?></pre>
                    <?php endif; ?>
                </div>

            </main>
        </div>
    </div>
</body>

</html>