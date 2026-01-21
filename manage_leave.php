<?php
require_once 'includes/db.php';
require_once 'includes/Authentication.php';
require_once 'includes/Leave.php';

$auth = new Authentication($pdo);
if (!$auth->isAuthenticated()) {
    header('Location: login.php');
    exit;
}

$user = $auth->getCurrentUser();
if ($user['role'] !== 'admin' && $user['role'] !== 'boss') {
    die("Access Denied");
}

$leaveModel = new Leave($pdo);
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $action = $_POST['action']; // approve, reject

    if ($leaveModel->updateStatus($id, $action)) {
        $message = "Request " . ucfirst($action) . " successfully.";
    }
}

$pendingLeaves = $leaveModel->getAllPending();
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>Manage Leave Requests - E-Saraban</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Sarabun', sans-serif;
        }
    </style>
</head>

<body class="bg-gray-50 text-gray-800">

    <?php $page = 'manage_leave'; ?>

    <div class="flex h-screen overflow-hidden">
        <?php include 'includes/sidebar.php'; ?>

        <div class="relative flex flex-col flex-1 overflow-y-auto overflow-x-hidden">
            <?php include 'includes/navbar.php'; ?>

            <main class="w-full flex-grow p-6 mt-12 md:mt-0">
                <h1 class="text-3xl font-bold pb-6">Manage Leave Requests</h1>

                <?php if ($message): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                        <?= $message ?>
                    </div>
                <?php endif; ?>

                <div class="bg-white shadow-md rounded my-6 overflow-x-auto">
                    <table class="min-w-full table-auto">
                        <thead>
                            <tr class="bg-gray-200 text-gray-600 uppercase text-sm leading-normal">
                                <th class="py-3 px-6 text-left">Staff Name</th>
                                <th class="py-3 px-6 text-left">Type</th>
                                <th class="py-3 px-6 text-center">Duration</th>
                                <th class="py-3 px-6 text-left">Reason</th>
                                <th class="py-3 px-6 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-600 text-sm font-light">
                            <?php foreach ($pendingLeaves as $l): ?>
                                <tr class="border-b border-gray-200 hover:bg-gray-100">
                                    <td class="py-3 px-6 text-left font-medium">
                                        <?= htmlspecialchars($l['full_name']) ?>
                                    </td>
                                    <td class="py-3 px-6 text-left capitalize">
                                        <?= $l['leave_type'] ?>
                                    </td>
                                    <td class="py-3 px-6 text-center">
                                        <?= date('d/m', strtotime($l['start_date'])) ?> -
                                        <?= date('d/m', strtotime($l['end_date'])) ?>
                                    </td>
                                    <td class="py-3 px-6 text-left">
                                        <?= htmlspecialchars($l['reason']) ?>
                                    </td>
                                    <td class="py-3 px-6 text-center">
                                        <form method="POST" class="flex justify-center space-x-2">
                                            <input type="hidden" name="id" value="<?= $l['id'] ?>">
                                            <button type="submit" name="action" value="approved"
                                                class="bg-green-500 text-white px-3 py-1 rounded hover:bg-green-600">Approve</button>
                                            <button type="submit" name="action" value="rejected"
                                                class="bg-red-500 text-white px-3 py-1 rounded hover:bg-red-600">Reject</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($pendingLeaves)): ?>
                                <tr>
                                    <td colspan="5" class="py-4 text-center text-gray-400">No pending requests</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </main>
        </div>
    </div>
</body>

</html>