<?php
require_once 'includes/db.php';
require_once 'includes/Authentication.php';
require_once 'includes/Leave.php';

$auth = new Authentication($pdo);
if (!$auth->isAuthenticated()) {
    header('Location: login.php');
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['leave_type'];
    $start = $_POST['start_date'];
    $end = $_POST['end_date'];
    $reason = $_POST['reason'];

    $leave = new Leave($pdo);
    if ($leave->request($_SESSION['user_id'], $type, $start, $end, $reason)) {
        $message = "ส่งคำขอลาเรียบร้อยแล้ว (Request Submitted)";
    } else {
        $error = "เกิดข้อผิดพลาดในการส่งคำขอ (Failed)";
    }
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>ยื่นใบลา - E-Saraban</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
            font-family: 'Sarabun', sans-serif;
        }
    </style>
</head>

<body class="bg-gray-50 text-gray-800">

    <?php $page = 'leave_request'; ?>

    <div class="flex h-screen overflow-hidden">
        <?php include 'includes/sidebar.php'; ?>

        <div class="relative flex flex-col flex-1 overflow-y-auto overflow-x-hidden">
            <?php include 'includes/navbar.php'; ?>

            <main class="w-full flex-grow p-6 mt-12 md:mt-0">
                <h1 class="text-3xl font-bold pb-6">ยื่นใบลา (Request Leave)</h1>

                <?php if ($message): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                        <?= $message ?>
                    </div>
                <?php endif; ?>

                <div class="bg-white p-8 rounded-lg shadow-lg max-w-2xl glass-effect">
                    <form method="POST">
                        <div class="mb-4">
                            <label class="block text-gray-700 text-sm font-bold mb-2">ประเภทการลา (Leave Type)</label>
                            <select name="leave_type"
                                class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                                <option value="sick">ลากิจ (Sick Leave)</option>
                                <option value="personal">ลาพักผ่อน (Personal Leave)</option>
                                <option value="vacation">ลาพักร้อน (Vacation)</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="block text-gray-700 text-sm font-bold mb-2">ตั้งแต่วันที่ (Start
                                    Date)</label>
                                <input type="date" name="start_date" required
                                    class="shadow border rounded w-full py-2 px-3 text-gray-700">
                            </div>
                            <div>
                                <label class="block text-gray-700 text-sm font-bold mb-2">ถึงวันที่ (End Date)</label>
                                <input type="date" name="end_date" required
                                    class="shadow border rounded w-full py-2 px-3 text-gray-700">
                            </div>
                        </div>

                        <div class="mb-6">
                            <label class="block text-gray-700 text-sm font-bold mb-2">
                                เหตุผล (จะถูกเข้ารหัส System Encrypted)
                                <span class="text-xs text-blue-500 ml-2"><i class="fas fa-lock"></i> Encrypted
                                    Content</span>
                            </label>
                            <textarea
                                class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                                name="reason" rows="4" required placeholder="ระบุเหตุผลการลา..."></textarea>
                        </div>

                        <div class="flex items-center justify-end">
                            <button
                                class="bg-teal-600 hover:bg-teal-800 text-white font-bold py-2 px-6 rounded focus:outline-none focus:shadow-outline transition duration-150 ease-in-out"
                                type="submit">
                                ยื่นใบลา (Submit)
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