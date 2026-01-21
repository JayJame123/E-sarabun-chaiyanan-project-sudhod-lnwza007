<?php
require_once 'includes/db.php';
require_once 'includes/Authentication.php';
require_once 'includes/Document.php';

$auth = new Authentication($pdo);
if (!$auth->isAuthenticated()) {
    header('Location: login.php');
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $sender = $_POST['sender'];
    $receiver = $_POST['receiver'];
    $content = $_POST['content'];
    $docType = $_POST['doc_type'];
    $secretLevel = $_POST['secret_level'];
    $filePath = '';

    if (isset($_FILES['doc_file']) && $_FILES['doc_file']['name']) {
        require_once 'includes/EDoc.php';
        $edoc = new EDoc();
        $filePath = $edoc->upload($_FILES['doc_file']);
        if (!$filePath) {
            $error = "อัปโหลดไฟล์ล้มเหลว (File upload failed)";
        }
    }

    if (!$error) {
        $doc = new Document($pdo);
        try {
            $docId = $doc->create($title, $sender, $receiver, $content, $filePath, $_SESSION['user_id'], $docType, $secretLevel);
            $message = "ลงทะเบียนเรียบร้อยแล้ว! เลขที่: " . $docId;
        } catch (Exception $e) {
            $error = "เกิดข้อผิดพลาด: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>ลงทะเบียนหนังสือ - E-Saraban</title>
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

    <?php $page = 'register_doc'; ?>

    <div class="flex h-screen overflow-hidden">
        <?php include 'includes/sidebar.php'; ?>

        <div class="flex flex-col flex-1 overflow-y-auto overflow-x-hidden">
            <?php include 'includes/navbar.php'; ?>

            <main class="w-full flex-grow p-6">
                <h1 class="text-3xl font-bold mb-6">ลงทะเบียนหนังสือ (Register Document)</h1>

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

                <div class="bg-white p-6 rounded-lg shadow-md">
                    <form method="POST" enctype="multipart/form-data">
                        <!-- Row 1: Subject & Sender -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label class="block text-gray-700 text-sm font-bold mb-2">ชื่อเรื่อง (Subject)</label>
                                <input
                                    class="w-full border border-gray-300 rounded px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    type="text" name="title" required>
                            </div>
                            <div>
                                <label class="block text-gray-700 text-sm font-bold mb-2">ผู้ส่ง (Sender)</label>
                                <input
                                    class="w-full border border-gray-300 rounded px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    type="text" name="sender" required>
                            </div>
                        </div>

                        <!-- Row 2: Receiver & Type -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label class="block text-gray-700 text-sm font-bold mb-2">ผู้รับ (Receiver)</label>
                                <input
                                    class="w-full border border-gray-300 rounded px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    type="text" name="receiver" required>
                            </div>
                            <div>
                                <label class="block text-gray-700 text-sm font-bold mb-2">ประเภท (Type)</label>
                                <select name="doc_type"
                                    class="w-full border border-gray-300 rounded px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="internal">หนังสือภายใน (Internal)</option>
                                    <option value="external">หนังสือภายนอก (External)</option>
                                    <option value="command">คำสั่ง/ประกาศ (Command)</option>
                                </select>
                            </div>
                        </div>

                        <!-- Row 3: Secret Level & Attachment -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label class="block text-gray-700 text-sm font-bold mb-2">ชั้นความลับ (Secret
                                    Level)</label>
                                <select name="secret_level"
                                    class="w-full border border-gray-300 rounded px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="normal">ปกติ (Normal)</option>
                                    <option value="confidential">ลับ (Confidential)</option>
                                    <option value="top_secret">ลับมาก (Top Secret)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-gray-700 text-sm font-bold mb-2">ไฟล์แนบ (Attachment)</label>
                                <input type="file" name="doc_file"
                                    class="w-full border border-gray-300 rounded px-4 py-2 text-gray-700 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                            </div>
                        </div>

                        <!-- Row 4: Content -->
                        <div class="mb-6">
                            <label class="block text-gray-700 text-sm font-bold mb-2">
                                รายละเอียด (Content)
                                <span class="text-xs text-blue-600 ml-2">🔒 ข้อมูลจะถูกเข้ารหัส AES-256</span>
                            </label>
                            <textarea
                                class="w-full border border-gray-300 rounded px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                name="content" rows="5" required placeholder="กรอกรายละเอียดหนังสือ..."></textarea>
                        </div>

                        <!-- Submit Button -->
                        <div class="flex justify-end">
                            <button
                                class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded shadow-md transition duration-150 flex items-center"
                                type="submit">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z">
                                    </path>
                                </svg>
                                ลงทะเบียนและเข้ารหัส
                            </button>
                        </div>
                    </form>
                </div>
            </main>
        </div>
    </div>
    <script src="js/main.js"></script>
</body>

</html>