<?php
/**
 * verify.php - ตรวจสอบความถูกต้องของเอกสารกับ Blockchain
 * หัวใจสำคัญของระบบ E-Saraban
 */

require_once 'includes/db.php';
require_once 'includes/Authentication.php';
require_once 'includes/BlockchainLogger.php';
require_once 'includes/Security.php';

$auth = new Authentication($pdo);
if (!$auth->isAuthenticated()) {
    header('Location: login.php');
    exit;
}

$result = null;
$doc = null;
$history = [];
$documentId = $_GET['id'] ?? $_POST['document_id'] ?? null;

if ($documentId) {
    $stmt = $pdo->prepare("SELECT * FROM documents WHERE id = ?");
    $stmt->execute([$documentId]);
    $doc = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($doc) {
        $bcLogger = new BlockchainLogger($pdo);
        $result = $bcLogger->verifyDocument($documentId);
        $history = $bcLogger->getDocumentHistory($documentId);
    }
}

// ดึงรายการเอกสารทั้งหมดเพื่อเลือก
$allDocs = $pdo->query("SELECT id, document_number, title, blockchain_status FROM documents ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$security = new Security();
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>ตรวจสอบเอกสาร - E-Saraban</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
            font-family: 'Sarabun', sans-serif;
        }
    </style>
</head>

<body class="bg-gray-100 text-gray-800">
    <?php $page = 'verify'; ?>

    <div class="flex h-screen overflow-hidden">
        <?php include 'includes/sidebar.php'; ?>

        <div class="flex flex-col flex-1 overflow-y-auto overflow-x-hidden">
            <?php include 'includes/navbar.php'; ?>

            <main class="w-full flex-grow p-6">
                <h1 class="text-3xl font-bold mb-6">🔍 ตรวจสอบเอกสาร (Verify Document)</h1>

                <!-- เลือกเอกสาร -->
                <div class="bg-white p-6 rounded-lg shadow-md mb-6">
                    <h2 class="font-bold text-lg mb-4">เลือกเอกสารที่ต้องการตรวจสอบ</h2>
                    <form method="GET" class="flex gap-4">
                        <select name="id" class="flex-1 border rounded px-4 py-2">
                            <option value="">-- เลือกเอกสาร --</option>
                            <?php foreach ($allDocs as $d): ?>
                                <option value="<?= $d['id'] ?>" <?= $documentId == $d['id'] ? 'selected' : '' ?>>
                                    <?= $d['document_number'] ?> -
                                    <?= htmlspecialchars(substr($security->decrypt($d['title']), 0, 50)) ?>
                                    <?= $d['blockchain_status'] === 'RECORDED' ? '✅' : '⏳' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700">
                            ตรวจสอบ
                        </button>
                    </form>
                </div>

                <?php if ($doc && $result): ?>
                    <!-- ผลการตรวจสอบ -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <!-- สถานะ -->
                        <div class="bg-white p-6 rounded-lg shadow-md">
                            <h2 class="font-bold text-lg mb-4 flex items-center">
                                <?php if ($result['valid']): ?>
                                    <span class="text-green-500 text-2xl mr-2">✅</span>
                                <?php else: ?>
                                    <span class="text-red-500 text-2xl mr-2">❌</span>
                                <?php endif; ?>
                                ผลการตรวจสอบ
                            </h2>

                            <div
                                class="<?= $result['valid'] ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200' ?> border p-4 rounded-lg">
                                <p class="text-lg font-bold <?= $result['valid'] ? 'text-green-700' : 'text-red-700' ?>">
                                    <?= $result['message'] ?>
                                </p>

                                <?php if (isset($result['file_status'])): ?>
                                    <p class="text-sm mt-2 <?= $result['valid'] ? 'text-green-600' : 'text-red-600' ?>">
                                        📎 ไฟล์แนบ:
                                        <?= $result['file_status'] ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- รายละเอียด Blockchain -->
                        <div class="bg-white p-6 rounded-lg shadow-md">
                            <h2 class="font-bold text-lg mb-4">⛓️ ข้อมูล Blockchain</h2>

                            <?php if ($doc['blockchain_status'] === 'RECORDED'): ?>
                                <table class="w-full text-sm">
                                    <tr class="border-b">
                                        <td class="py-2 font-bold text-gray-600">TXID:</td>
                                        <td class="py-2 font-mono text-xs break-all">
                                            <?= $doc['blockchain_txid'] ?>
                                        </td>
                                    </tr>
                                    <tr class="border-b">
                                        <td class="py-2 font-bold text-gray-600">Hash:</td>
                                        <td class="py-2 font-mono text-xs break-all">
                                            <?= $doc['blockchain_hash'] ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 font-bold text-gray-600">บันทึกเมื่อ:</td>
                                        <td class="py-2">
                                            <?= $doc['blockchain_time'] ?>
                                        </td>
                                    </tr>
                                </table>
                            <?php else: ?>
                                <div class="bg-yellow-50 border border-yellow-200 p-4 rounded-lg">
                                    <p class="text-yellow-700">⏳ เอกสารนี้ยังไม่ถูกบันทึกบน Blockchain</p>
                                    <p class="text-sm text-yellow-600 mt-1">กรุณาไปที่หน้า "ดำเนินการเอกสาร"
                                        เพื่ออนุมัติหรือลงนาม</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- ประวัติ Blockchain -->
                    <?php if (!empty($history)): ?>
                        <div class="bg-white p-6 rounded-lg shadow-md">
                            <h2 class="font-bold text-lg mb-4">📜 ประวัติ Blockchain</h2>

                            <div class="relative">
                                <!-- Timeline -->
                                <div class="absolute left-4 top-0 bottom-0 w-0.5 bg-blue-200"></div>

                                <ul class="space-y-4">
                                    <?php foreach ($history as $log): ?>
                                        <li class="relative pl-10">
                                            <div class="absolute left-2 w-4 h-4 bg-blue-500 rounded-full border-2 border-white">
                                            </div>

                                            <div class="bg-gray-50 p-4 rounded-lg border">
                                                <div class="flex justify-between items-start">
                                                    <div>
                                                        <span class="font-bold text-blue-600">
                                                            <?= $log['action'] ?>
                                                        </span>
                                                        <span class="text-gray-500">โดย</span>
                                                        <span class="font-medium">
                                                            <?= htmlspecialchars($log['signed_by']) ?>
                                                        </span>
                                                    </div>
                                                    <span class="text-xs text-gray-400">
                                                        <?= $log['created_at'] ?>
                                                    </span>
                                                </div>
                                                <div class="mt-2 text-xs font-mono text-gray-500">
                                                    TXID:
                                                    <?= substr($log['blockchain_txid'], 0, 32) ?>...
                                                </div>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    <?php endif; ?>

                <?php elseif ($documentId): ?>
                    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded">
                        ไม่พบเอกสารที่ระบุ
                    </div>
                <?php endif; ?>

                <!-- คำอธิบาย -->
                <div class="mt-6 p-4 bg-blue-50 rounded-lg border border-blue-200">
                    <h3 class="font-bold text-blue-800 mb-2">💡 วิธีการทำงาน</h3>
                    <ul class="text-sm text-blue-700 list-disc ml-5">
                        <li>ระบบจะคำนวณ <strong>Hash</strong> ของเอกสารและไฟล์แนบ</li>
                        <li>เปรียบเทียบกับ Hash ที่บันทึกไว้บน <strong>Blockchain</strong></li>
                        <li>ถ้า Hash ตรงกัน = เอกสารไม่ถูกแก้ไข ✅</li>
                        <li>ถ้า Hash ไม่ตรง = มีการแก้ไขหลังจากบันทึก ❌</li>
                    </ul>
                </div>
            </main>
        </div>
    </div>
    <script src="js/main.js"></script>
</body>

</html>