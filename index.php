<?php
require_once 'includes/db.php';
require_once 'includes/Authentication.php';

$auth = new Authentication($pdo);
if (!$auth->isAuthenticated()) {
    header('Location: login.php');
    exit;
}
$user = $auth->getCurrentUser();

// Get counts
$docCount = $pdo->query("SELECT COUNT(*) FROM documents")->fetchColumn();
$myDocCount = $pdo->prepare("SELECT COUNT(*) FROM documents WHERE created_by = ?");
$myDocCount->execute([$user['user_id']]);
$myDocCount = $myDocCount->fetchColumn();

// Get recent logins or activity could be added here
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Saraban Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Sarabun', sans-serif;
        }
    </style>
</head>

<body class="bg-gray-50 text-gray-800">

    <!-- Helper for active nav -->
    <?php $page = 'dashboard'; ?>
    <?php include 'includes/navbar.php'; // We will create this ?>

    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; // We will create this ?>

        <!-- Main Content -->
        <div class="relative flex flex-col flex-1 overflow-y-auto overflow-x-hidden">
            <main class="w-full flex-grow p-6">
                <h1 class="text-3xl font-bold pb-6">Dashboard HEE YAI</h1>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                    <!-- Card 1 -->
                    <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500">Total Documents</p>
                                <p class="text-3xl font-bold text-gray-700">
                                    <?= $docCount ?>
                                </p>
                            </div>
                            <div class="p-3 bg-blue-100 rounded-full text-blue-500">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                    </path>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <!-- Card 2 -->
                    <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500">My Documents</p>
                                <p class="text-3xl font-bold text-gray-700">
                                    <?= $myDocCount ?>
                                </p>
                            </div>
                            <div class="p-3 bg-green-100 rounded-full text-green-500">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                                    </path>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <!-- Card 3 -->
                    <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-purple-500">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500">System Status</p>
                                <p class="text-lg font-bold text-green-600">Active</p>
                            </div>
                            <div class="p-3 bg-purple-100 rounded-full text-purple-500">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19.428 15.428a2 2 0 00-1.022-.547l-2.384-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z">
                                    </path>
                                </svg>
                            </div>
                        </div>
                        <p class="text-xs text-gray-400 mt-2">Blockchain: Connected</p>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-xl font-bold mb-4">Quick Actions</h2>
                    <div class="flex space-x-4">
                        <a href="register_doc.php"
                            class="flex-1 bg-blue-600 text-white text-center py-3 rounded hover:bg-blue-700 transition">Register
                            Document</a>
                        <a href="leave_request.php"
                            class="flex-1 bg-teal-600 text-white text-center py-3 rounded hover:bg-teal-700 transition">Request
                            Leave</a>
                    </div>
                </div>

            </main>
        </div>
    </div>

</body>

</html>