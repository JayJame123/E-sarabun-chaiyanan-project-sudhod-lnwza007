<?php
require_once 'includes/db.php';
require_once 'includes/Authentication.php';
require_once 'includes/Leave.php';

$auth = new Authentication($pdo);
if (!$auth->isAuthenticated()) {
    header('Location: login.php');
    exit;
}

$leaveModel = new Leave($pdo);
$leaves = $leaveModel->getHistory($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>ประวัติการลา - E-Saraban</title>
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

    <?php $page = 'leave_history'; ?>

    <div class="flex h-screen overflow-hidden">
        <?php include 'includes/sidebar.php'; ?>

        <div class="relative flex flex-col flex-1 overflow-y-auto overflow-x-hidden">
            <?php include 'includes/navbar.php'; ?>

            <main class="w-full flex-grow p-6 mt-12 md:mt-0">
                <h1 class="text-3xl font-bold pb-6">ประวัติการลา (Leave History)</h1>

                <div class="bg-white shadow-md rounded my-6 overflow-x-auto glass-effect">
                    <table class="min-w-full table-auto">
                        <thead>
                            <tr class="bg-gray-200 text-gray-600 uppercase text-sm leading-normal">
                                <th class="py-3 px-6 text-left">ประเภท (Type)</th>
                                <th class="py-3 px-6 text-center">เริ่ม (Start)</th>
                                <th class="py-3 px-6 text-center">สิ้นสุด (End)</th>
                                <th class="py-3 px-6 text-left">เหตุผล (Reason)</th>
                                <th class="py-3 px-6 text-center">สถานะ (Status)</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-600 text-sm font-light">
                            <?php foreach ($leaves as $l): ?>
                                <tr class="border-b border-gray-200 hover:bg-gray-100 transition duration-150">
                                    <td class="py-3 px-6 text-left whitespace-nowrap capitalize">
                                        <?= $l['leave_type'] ?>
                                    </td>
                                    <td class="py-3 px-6 text-center">
                                        <?= date('d/m/Y', strtotime($l['start_date'])) ?>
                                    </td>
                                    <td class="py-3 px-6 text-center">
                                        <?= date('d/m/Y', strtotime($l['end_date'])) ?>
                                    </td>
                                    <td class="py-3 px-6 text-left">
                                        <?= htmlspecialchars($l['reason']) ?>
                                    </td>
                                    <td class="py-3 px-6 text-center">
                                        <span class="bg-gray-200 text-gray-600 py-1 px-3 rounded-full text-xs capitalize">
                                            <?= $l['status'] ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </main>
        </div>
    </div>
    <script src="js/main.js"></script>
</body>

</html>