<?php
require_once 'includes/db.php';
require_once 'includes/Authentication.php';

$auth = new Authentication($pdo);

// Seed admin user if no users exist
$stmt = $pdo->query("SELECT count(*) FROM users");
if ($stmt->fetchColumn() == 0) {
    $auth->registerSeedUser('admin', 'admin123', 'ผู้ดูแลระบบ (Admin)', 'admin');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($auth->login($username, $password)) {
        header('Location: index.php');
        exit;
    } else {
        $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง (Invalid username or password)';
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ - E-Saraban</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>body { font-family: 'Sarabun', sans-serif; }</style>
</head>
<body class="bg-gradient-to-br from-blue-900 to-blue-700 h-screen flex items-center justify-center">
    <div class="bg-white p-8 rounded-xl shadow-2xl w-full max-w-md transform transition-all hover:scale-105 duration-300">
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold text-blue-900 mb-2">ระบบสารบรรณอิเล็กทรอนิกส์</h1>
            <p class="text-gray-500 font-light">คณะวิทยาศาสตร์ (E-Saraban System)</p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm" role="alert">
                <p class="font-bold">เข้าสู่ระบบล้มเหลว</p>
                <p><?= htmlspecialchars($error) ?></p>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-6">
                <label class="block text-gray-700 text-sm font-bold mb-2 uppercase tracking-wide" for="username">
                    ชื่อผู้ใช้ (Username)
                </label>
                <input class="shadow-inner appearance-none border rounded w-full py-3 px-4 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500 transition duration-200"
                    id="username" type="text" name="username" placeholder="ระบุชื่อผู้ใช้..." required>
            </div>
            <div class="mb-8">
                <label class="block text-gray-700 text-sm font-bold mb-2 uppercase tracking-wide" for="password">
                    รหัสผ่าน (Password)
                </label>
                <input class="shadow-inner appearance-none border rounded w-full py-3 px-4 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500 transition duration-200"
                    id="password" type="password" name="password" placeholder="ระบุรหัสผ่าน..." required>
            </div>
            <div class="flex items-center justify-between">
                <button class="bg-blue-600 hover:bg-blue-800 text-white font-bold py-3 px-4 rounded-lg w-full focus:outline-none focus:shadow-outline shadow-lg transition duration-200 transform hover:-translate-y-1"
                    type="submit">
                    เข้าสู่ระบบ (Sign In)
                </button>
            </div>
        </form>
        <div class="mt-8 text-center">
            <p class="text-xs text-gray-400">
                <i class="fas fa-lock"></i> Secured by AES-256 Encryption & Blockchain
            </p>
        </div>
    </div>
</body>
</html>