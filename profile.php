<?php
/**
 * profile.php - หน้าโปรไฟล์ผู้ใช้ + ตั้งค่า PIN และ LINE Token
 */

require_once 'includes/db.php';
require_once 'includes/Authentication.php';
require_once 'includes/Signature.php';

$auth = new Authentication($pdo);
if (!$auth->isAuthenticated()) {
    header('Location: login.php');
    exit;
}

$message = '';
$error = '';
$signature = new Signature($pdo);
$hasPin = $signature->hasPin($_SESSION['user_id']);
$hasKeys = $signature->hasKeys($_SESSION['user_id']);

// ดึงข้อมูล User
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ตั้งค่า PIN
    if ($action === 'set_pin') {
        $newPin = $_POST['new_pin'] ?? '';
        $confirmPin = $_POST['confirm_pin'] ?? '';

        if (strlen($newPin) < 4 || strlen($newPin) > 8) {
            $error = 'PIN ต้องมี 4-8 หลัก';
        } elseif ($newPin !== $confirmPin) {
            $error = 'PIN ไม่ตรงกัน กรุณาลองใหม่';
        } else {
            $result = $signature->setPin($_SESSION['user_id'], $newPin);
            if ($result['success']) {
                $message = '✅ ตั้งค่า PIN สำเร็จ!';
                $hasPin = true;

                // สร้าง Key Pair ถ้ายังไม่มี
                if (!$hasKeys) {
                    $signature->generateKeyPair($_SESSION['user_id'], $newPin);
                    $hasKeys = true;
                    $message .= ' และสร้าง Digital Signature Key สำเร็จ';
                }
            } else {
                $error = $result['message'];
            }
        }
    }

    // ตั้งค่า LINE Token
    if ($action === 'set_line') {
        $lineToken = trim($_POST['line_token'] ?? '');

        $stmt = $pdo->prepare("UPDATE users SET line_token = ? WHERE id = ?");
        $stmt->execute([$lineToken ?: null, $_SESSION['user_id']]);
        $user['line_token'] = $lineToken;
        $message = '✅ บันทึก LINE Token สำเร็จ!';
    }
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>โปรไฟล์ - E-Saraban</title>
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
    <?php $page = 'profile'; ?>

    <div class="flex h-screen overflow-hidden">
        <?php include 'includes/sidebar.php'; ?>

        <div class="flex flex-col flex-1 overflow-y-auto overflow-x-hidden">
            <?php include 'includes/navbar.php'; ?>

            <main class="w-full flex-grow p-6">
                <h1 class="text-3xl font-bold mb-6">👤 โปรไฟล์ผู้ใช้</h1>

                <?php if ($message): ?>
                    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4 rounded">
                        <?= $message ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4 rounded">
                        <?= $error ?>
                    </div>
                <?php endif; ?>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- ข้อมูลผู้ใช้ -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h2 class="text-xl font-bold mb-4">📋 ข้อมูลส่วนตัว</h2>
                        <table class="w-full">
                            <tr class="border-b">
                                <td class="py-2 text-gray-500">ชื่อผู้ใช้:</td>
                                <td class="py-2 font-bold">
                                    <?= htmlspecialchars($user['username']) ?>
                                </td>
                            </tr>
                            <tr class="border-b">
                                <td class="py-2 text-gray-500">ชื่อ-สกุล:</td>
                                <td class="py-2 font-bold">
                                    <?= htmlspecialchars($user['full_name']) ?>
                                </td>
                            </tr>
                            <tr class="border-b">
                                <td class="py-2 text-gray-500">ตำแหน่ง:</td>
                                <td class="py-2">
                                    <span class="bg-blue-100 text-blue-700 px-2 py-1 rounded text-sm">
                                        <?= $user['role'] ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td class="py-2 text-gray-500">Digital Key:</td>
                                <td class="py-2">
                                    <?php if ($hasKeys): ?>
                                        <span class="text-green-500">✅ มี Key</span>
                                    <?php else: ?>
                                        <span class="text-gray-400">❌ ยังไม่มี</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <!-- ตั้งค่า PIN -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h2 class="text-xl font-bold mb-4">🔐 ตั้งค่า PIN ลงนาม</h2>

                        <?php if ($hasPin): ?>
                            <div class="bg-green-50 border border-green-200 rounded p-4 mb-4">
                                <p class="text-green-700">✅ คุณได้ตั้ง PIN ไว้แล้ว</p>
                                <p class="text-sm text-green-600">กรอกข้อมูลด้านล่างเพื่อเปลี่ยน PIN ใหม่</p>
                            </div>
                        <?php else: ?>
                            <div class="bg-yellow-50 border border-yellow-200 rounded p-4 mb-4">
                                <p class="text-yellow-700">⚠️ คุณยังไม่ได้ตั้ง PIN</p>
                                <p class="text-sm text-yellow-600">กรุณาตั้ง PIN เพื่อใช้ลงนามเอกสาร</p>
                            </div>
                        <?php endif; ?>

                        <form method="POST">
                            <input type="hidden" name="action" value="set_pin">
                            <div class="mb-4">
                                <label class="block text-gray-700 mb-1">PIN ใหม่ (4-8 หลัก)</label>
                                <input type="password" name="new_pin" required
                                    class="w-full border rounded px-4 py-2 text-center text-xl tracking-widest"
                                    placeholder="••••••" maxlength="8" minlength="4">
                            </div>
                            <div class="mb-4">
                                <label class="block text-gray-700 mb-1">ยืนยัน PIN</label>
                                <input type="password" name="confirm_pin" required
                                    class="w-full border rounded px-4 py-2 text-center text-xl tracking-widest"
                                    placeholder="••••••" maxlength="8" minlength="4">
                            </div>
                            <button type="submit"
                                class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2 rounded font-bold">
                                <?= $hasPin ? 'เปลี่ยน PIN' : 'ตั้งค่า PIN' ?>
                            </button>
                        </form>
                    </div>

                    <!-- ตั้งค่า LINE -->
                    <div class="bg-white rounded-lg shadow-md p-6 md:col-span-2">
                        <h2 class="text-xl font-bold mb-4">📱 ตั้งค่า LINE Notify</h2>

                        <div class="bg-gray-50 border border-gray-200 rounded p-4 mb-4">
                            <p class="text-gray-700 mb-2">📌 วิธีรับ LINE Token:</p>
                            <ol class="text-sm text-gray-600 list-decimal ml-5">
                                <li>ไปที่ <a href="https://notify-bot.line.me/" target="_blank"
                                        class="text-blue-600 underline">https://notify-bot.line.me/</a></li>
                                <li>เข้าสู่ระบบด้วย LINE Account</li>
                                <li>คลิก "Generate Token"</li>
                                <li>เลือก Group หรือ 1-on-1 Chat</li>
                                <li>คัดลอก Token มาวางด้านล่าง</li>
                            </ol>
                        </div>

                        <form method="POST" class="flex gap-4">
                            <input type="hidden" name="action" value="set_line">
                            <input type="text" name="line_token"
                                value="<?= htmlspecialchars($user['line_token'] ?? '') ?>"
                                class="flex-1 border rounded px-4 py-2" placeholder="วาง LINE Token ที่นี่...">
                            <button type="submit"
                                class="bg-green-500 hover:bg-green-600 text-white px-6 py-2 rounded font-bold">
                                💾 บันทึก
                            </button>
                        </form>

                        <?php if ($user['line_token']): ?>
                            <p class="text-sm text-green-600 mt-2">✅ มี LINE Token แล้ว (จะได้รับแจ้งเตือนส่วนตัว)</p>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
    <script src="js/main.js"></script>
</body>

</html>