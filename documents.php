<?php
require_once 'includes/db.php';
require_once 'includes/Authentication.php';
require_once 'includes/Document.php';

$auth = new Authentication($pdo);
if (!$auth->isAuthenticated()) {
    header('Location: login.php');
    exit;
}

$docModel = new Document($pdo);
$search = $_GET['search'] ?? '';

if ($search) {
    $documents = $docModel->search($search);
} else {
    $documents = $docModel->getAll();
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>หนังสือทั้งหมด - E-Saraban</title>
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

    <?php $page = 'documents'; ?>

    <div class="flex h-screen overflow-hidden">
        <?php include 'includes/sidebar.php'; ?>

        <div class="flex flex-col flex-1 overflow-y-auto overflow-x-hidden">
            <?php include 'includes/navbar.php'; ?>

            <main class="w-full flex-grow p-6">
                <!-- Page Header with Title and Search -->
                <div class="flex flex-col md:flex-row md:justify-between md:items-center mb-6 gap-4">
                    <h1 class="text-3xl font-bold">หนังสือทั้งหมด (All Documents)</h1>
                    <form method="GET" class="flex">
                        <input type="text" name="search" placeholder="ค้นหาเลขที่หนังสือ..."
                            value="<?= htmlspecialchars($search) ?>"
                            class="border border-gray-300 rounded-l px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 w-64">
                        <button type="submit"
                            class="bg-blue-600 text-white px-4 py-2 rounded-r hover:bg-blue-700 transition">ค้นหา</button>
                    </form>
                </div>

                <!-- Data Table -->
                <div class="bg-white shadow-md rounded-lg overflow-x-auto">
                    <table class="min-w-full table-auto">
                        <thead>
                            <tr class="bg-gray-200 text-gray-600 uppercase text-sm leading-normal">
                                <th class="py-3 px-6 text-left">เลขที่ (Doc No.)</th>
                                <th class="py-3 px-6 text-left">เรื่อง (Subject)</th>
                                <th class="py-3 px-6 text-left">ผู้ส่ง (Sender)</th>
                                <th class="py-3 px-6 text-left">ผู้รับ (Receiver)</th>
                                <th class="py-3 px-6 text-center">วันที่ (Date)</th>
                                <th class="py-3 px-6 text-center">สถานะ (Status)</th>
                                <th class="py-3 px-6 text-center">ไฟล์ (File)</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-600 text-sm font-light">
                            <?php if (empty($documents)): ?>
                                <tr>
                                    <td colspan="7" class="py-4 text-center text-gray-400">ไม่พบเอกสาร</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($documents as $doc): ?>
                                    <tr class="border-b border-gray-200 hover:bg-gray-50 transition duration-150">
                                        <td class="py-3 px-6 text-left whitespace-nowrap font-medium text-blue-600">
                                            <?= htmlspecialchars($doc['document_number']) ?>
                                        </td>
                                        <td class="py-3 px-6 text-left">
                                            <?= htmlspecialchars($doc['title']) ?>
                                            <?php if (isset($doc['secret_level']) && $doc['secret_level'] == 'top_secret'): ?>
                                                <span class="text-xs bg-red-100 text-red-600 px-1 rounded ml-1">ลับมาก</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-6 text-left"><?= htmlspecialchars($doc['sender']) ?></td>
                                        <td class="py-3 px-6 text-left"><?= htmlspecialchars($doc['receiver']) ?></td>
                                        <td class="py-3 px-6 text-center"><?= date('d/m/y', strtotime($doc['created_at'])) ?>
                                        </td>
                                        <td class="py-3 px-6 text-center">
                                            <span
                                                class="bg-purple-200 text-purple-700 py-1 px-3 rounded-full text-xs font-medium">
                                                <?= $doc['status'] ?>
                                            </span>
                                        </td>
                                        <td class="py-3 px-6 text-center">
                                            <?php if (!empty($doc['file_path'])): ?>
                                                <a href="uploads/<?= htmlspecialchars($doc['file_path']) ?>" target="_blank"
                                                    class="bg-blue-100 text-blue-600 py-1 px-2 rounded hover:bg-blue-200 text-xs font-medium">
                                                    ⬇ Download
                                                </a>
                                            <?php else: ?>
                                                <span class="text-gray-400">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Security Note -->
                <div class="text-xs text-gray-500 mt-4 p-4 border rounded-lg bg-gray-50">
                    <p class="font-bold flex items-center">
                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        หมายเหตุ (Note):
                    </p>
                    <ul class="list-disc ml-5 mt-1">
                        <li>ข้อมูลชื่อและเนื้อหาถูกเข้ารหัส (AES-256) ในฐานข้อมูล และถอดรหัสอัตโนมัติเมื่อแสดงผล</li>
                    </ul>
                </div>
            </main>
        </div>
    </div>
    <script src="js/main.js"></script>
</body>

</html>