<?php
/**
 * action.php - จัดการ Action ของเอกสาร (อนุมัติ/ลงนาม/ปฏิเสธ)
 * Production Version with PIN + LINE Notification
 */

require_once 'includes/db.php';
require_once 'includes/Authentication.php';
require_once 'includes/BlockchainLogger.php';
require_once 'includes/Security.php';
require_once 'includes/Signature.php';
require_once 'includes/LineNotify.php';

$auth = new Authentication($pdo);
if (!$auth->isAuthenticated()) {
    header('Location: login.php');
    exit;
}

// ตรวจสอบสิทธิ์ (เฉพาะ admin/boss)
if (!in_array($_SESSION['role'], ['admin', 'boss'])) {
    die('ไม่มีสิทธิ์ดำเนินการ');
}

$message = '';
$error = '';
$showPinModal = false;
$pendingAction = null;

// ตรวจสอบว่า User มี PIN หรือยัง
$signature = new Signature($pdo);
$hasPin = $signature->hasPin($_SESSION['user_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $documentId = $_POST['document_id'] ?? 0;
    $action = $_POST['action'] ?? '';
    $pin = $_POST['pin'] ?? null;
    
    if (!$documentId || !in_array($action, ['approve', 'sign', 'reject'])) {
        $error = 'ข้อมูลไม่ถูกต้อง';
    } else {
        // ถ้ามี PIN แต่ยังไม่ได้ใส่ -> แสดง Modal
        if ($hasPin && !$pin) {
            $showPinModal = true;
            $pendingAction = ['document_id' => $documentId, 'action' => $action];
        } else {
            // ดำเนินการ
            $stmt = $pdo->prepare("SELECT * FROM documents WHERE id = ?");
            $stmt->execute([$documentId]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$doc) {
                $error = 'ไม่พบเอกสาร';
            } else {
                $actionLabels = [
                    'approve' => 'อนุมัติ',
                    'sign' => 'ลงนาม',
                    'reject' => 'ปฏิเสธ'
                ];
                
                $statusMap = [
                    'approve' => 'approved',
                    'sign' => 'approved',
                    'reject' => 'rejected'
                ];
                
                // ตรวจสอบ PIN (ถ้ามี)
                if ($hasPin) {
                    if (!$signature->verifyPin($_SESSION['user_id'], $pin)) {
                        $error = '❌ PIN ไม่ถูกต้อง กรุณาลองใหม่';
                        $showPinModal = true;
                        $pendingAction = ['document_id' => $documentId, 'action' => $action];
                    }
                }
                
                if (!$error) {
                    // บันทึกลง Blockchain พร้อม Digital Signature
                    $bcLogger = new BlockchainLogger($pdo);
                    $filePath = $doc['file_path'] ? __DIR__ . '/uploads/' . $doc['file_path'] : null;
                    
                    $result = $bcLogger->publishDocumentWithPin(
                        $documentId,
                        $actionLabels[$action],
                        $_SESSION['full_name'],
                        $filePath,
                        $_SESSION['user_id'],
                        $pin
                    );
                    
                    if ($result['success']) {
                        // อัพเดทสถานะเอกสาร
                        $update = $pdo->prepare("UPDATE documents SET status = ? WHERE id = ?");
                        $update->execute([$statusMap[$action], $documentId]);
                        
                        // ส่ง LINE Notification
                        $lineNotify = new LineNotify($pdo);
                        $security = new Security();
                        $docForLine = [
                            'document_number' => $doc['document_number'],
                            'title' => $security->decrypt($doc['title'])
                        ];
                        $lineResult = $lineNotify->notifyDocumentAction($docForLine, $actionLabels[$action], $_SESSION['full_name']);
                        
                        $lineMsg = ($lineResult['success']) ? "<br>📱 LINE: แจ้งเตือนแล้ว" : "";
                        $sigMsg = isset($result['digital_signature']) && $result['digital_signature'] 
                            ? "<br>🔏 Digital Signature: ✅ ลงนามดิจิทัลแล้ว" 
                            : "";
                        
                        $message = "ดำเนินการ {$actionLabels[$action]} สำเร็จ!<br>" .
                                   "TXID: " . substr($result['txid'], 0, 20) . "...<br>" .
                                   "Hash: " . substr($result['hash'], 0, 16) . "..." . 
                                   $sigMsg . $lineMsg;
                    } else {
                        $error = "บันทึก Blockchain ไม่สำเร็จ: " . $result['error'];
                    }
                }
            }
        }
    }
}

// ดึงรายการเอกสารที่รอดำเนินการ
$pendingDocs = $pdo->query("
    SELECT d.*, u.full_name as creator_name 
    FROM documents d 
    LEFT JOIN users u ON d.created_by = u.id 
    WHERE d.status IN ('draft', 'registered')
    ORDER BY d.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

$security = new Security();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ดำเนินการเอกสาร - E-Saraban</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>body { font-family: 'Sarabun', sans-serif; }</style>
</head>
<body class="bg-gray-100 text-gray-800">
    <?php $page = 'action'; ?>
    
    <div class="flex h-screen overflow-hidden">
        <?php include 'includes/sidebar.php'; ?>
        
        <div class="flex flex-col flex-1 overflow-y-auto overflow-x-hidden">
            <?php include 'includes/navbar.php'; ?>
            
            <main class="w-full flex-grow p-6">
                <h1 class="text-3xl font-bold mb-6">⚡ ดำเนินการเอกสาร (Document Actions)</h1>
                
                <?php if (!$hasPin): ?>
                    <div class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-700 p-4 mb-4 rounded shadow-sm">
                        ⚠️ คุณยังไม่ได้ตั้ง PIN สำหรับลงนาม <a href="profile.php" class="underline font-bold">คลิกที่นี่เพื่อตั้งค่า</a>
                    </div>
                <?php endif; ?>
                
                <?php if ($message): ?>
                    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4 rounded shadow-sm">
                        <?= $message ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4 rounded shadow-sm">
                        <?= $error ?>
                    </div>
                <?php endif; ?>
                
                <div class="bg-white rounded-lg shadow-md overflow-hidden">
                    <div class="bg-blue-600 text-white px-6 py-3 font-bold">
                        📋 เอกสารรอดำเนินการ
                    </div>
                    
                    <table class="min-w-full">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="py-3 px-4 text-left">เลขที่</th>
                                <th class="py-3 px-4 text-left">เรื่อง</th>
                                <th class="py-3 px-4 text-center">ประเภท</th>
                                <th class="py-3 px-4 text-center">ชั้นความลับ</th>
                                <th class="py-3 px-4 text-center">สถานะ</th>
                                <th class="py-3 px-4 text-center">Blockchain</th>
                                <th class="py-3 px-4 text-center">ดำเนินการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($pendingDocs)): ?>
                                <tr><td colspan="7" class="py-4 text-center text-gray-400">ไม่มีเอกสารรอดำเนินการ</td></tr>
                            <?php else: ?>
                            <?php foreach ($pendingDocs as $doc): ?>
                                <tr class="border-b hover:bg-gray-50">
                                    <td class="py-3 px-4 font-medium text-blue-600">
                                        <?= htmlspecialchars($doc['document_number']) ?>
                                    </td>
                                    <td class="py-3 px-4">
                                        <?= htmlspecialchars($security->decrypt($doc['title'])) ?>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <span class="bg-gray-200 px-2 py-1 rounded text-xs">
                                            <?= $doc['doc_type'] ?>
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <?php 
                                        $levelColors = [
                                            'normal' => 'bg-green-100 text-green-600',
                                            'confidential' => 'bg-yellow-100 text-yellow-600',
                                            'top_secret' => 'bg-red-100 text-red-600'
                                        ];
                                        $levelLabels = [
                                            'normal' => 'ปกติ',
                                            'confidential' => 'ลับ',
                                            'top_secret' => 'ลับมาก'
                                        ];
                                        ?>
                                        <span class="<?= $levelColors[$doc['secret_level']] ?> px-2 py-1 rounded text-xs font-bold">
                                            <?= $levelLabels[$doc['secret_level']] ?>
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <span class="bg-purple-200 text-purple-700 px-2 py-1 rounded text-xs">
                                            <?= $doc['status'] ?>
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <?php if ($doc['blockchain_status'] === 'RECORDED'): ?>
                                            <span class="text-green-500">✅</span>
                                        <?php else: ?>
                                            <span class="text-gray-400">⏳</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <?php if ($hasPin): ?>
                                            <!-- ถ้ามี PIN ใช้ JavaScript เปิด Modal -->
                                            <button onclick="openPinModal(<?= $doc['id'] ?>, 'approve')"
                                                class="bg-green-500 hover:bg-green-600 text-white px-3 py-1 rounded text-sm transition">
                                                ✓ อนุมัติ
                                            </button>
                                            <button onclick="openPinModal(<?= $doc['id'] ?>, 'sign')"
                                                class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded text-sm transition">
                                                ✍ ลงนาม
                                            </button>
                                            <button onclick="openPinModal(<?= $doc['id'] ?>, 'reject')"
                                                class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded text-sm transition">
                                                ✗ ปฏิเสธ
                                            </button>
                                        <?php else: ?>
                                            <!-- ไม่มี PIN ส่ง Form ตรง -->
                                            <form method="POST" class="inline-flex gap-2">
                                                <input type="hidden" name="document_id" value="<?= $doc['id'] ?>">
                                                <button type="submit" name="action" value="approve"
                                                    class="bg-green-500 hover:bg-green-600 text-white px-3 py-1 rounded text-sm">
                                                    ✓ อนุมัติ
                                                </button>
                                                <button type="submit" name="action" value="sign"
                                                    class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded text-sm">
                                                    ✍ ลงนาม
                                                </button>
                                                <button type="submit" name="action" value="reject"
                                                    class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded text-sm">
                                                    ✗ ปฏิเสธ
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="mt-6 p-4 bg-blue-50 rounded-lg border border-blue-200">
                    <h3 class="font-bold text-blue-800 mb-2">📌 หมายเหตุ</h3>
                    <ul class="text-sm text-blue-700 list-disc ml-5">
                        <li>การ <strong>อนุมัติ</strong> หรือ <strong>ลงนาม</strong> จะบันทึก Hash + Digital Signature ลง Blockchain</li>
                        <li>ระบบจะส่งแจ้งเตือนผ่าน <strong>LINE Notify</strong> อัตโนมัติ</li>
                        <li>ถ้าตั้ง PIN ไว้ จะต้องใส่ PIN ทุกครั้งที่ลงนาม</li>
                    </ul>
                </div>
            </main>
        </div>
    </div>
    
    <!-- PIN Modal -->
    <div id="pinModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-lg shadow-xl p-6 w-96">
            <h2 class="text-xl font-bold mb-4">🔐 ยืนยันตัวตน</h2>
            <p class="text-gray-600 mb-4">กรุณาใส่ PIN เพื่อยืนยันการลงนาม</p>
            
            <form method="POST" id="pinForm">
                <input type="hidden" name="document_id" id="modalDocId">
                <input type="hidden" name="action" id="modalAction">
                
                <input type="password" name="pin" id="pinInput" 
                    class="w-full border-2 border-gray-300 rounded-lg px-4 py-3 text-center text-2xl tracking-widest mb-4"
                    placeholder="••••••" maxlength="8" required autofocus>
                
                <div class="flex gap-3">
                    <button type="button" onclick="closePinModal()"
                        class="flex-1 bg-gray-300 hover:bg-gray-400 text-gray-700 py-2 rounded-lg font-bold">
                        ยกเลิก
                    </button>
                    <button type="submit"
                        class="flex-1 bg-blue-600 hover:bg-blue-700 text-white py-2 rounded-lg font-bold">
                        ยืนยัน
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openPinModal(docId, action) {
            document.getElementById('modalDocId').value = docId;
            document.getElementById('modalAction').value = action;
            document.getElementById('pinInput').value = '';
            document.getElementById('pinModal').classList.remove('hidden');
            document.getElementById('pinModal').classList.add('flex');
            document.getElementById('pinInput').focus();
        }
        
        function closePinModal() {
            document.getElementById('pinModal').classList.add('hidden');
            document.getElementById('pinModal').classList.remove('flex');
        }
        
        // Close modal on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closePinModal();
        });
        
        // Close modal on outside click
        document.getElementById('pinModal').addEventListener('click', function(e) {
            if (e.target === this) closePinModal();
        });
    </script>
    <script src="js/main.js"></script>
</body>
</html>
