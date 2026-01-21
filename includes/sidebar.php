<aside class="w-64 bg-blue-900 text-white hidden md:block flex-shrink-0">
    <div class="p-6">
        <a href="index.php" class="text-2xl font-bold tracking-wider">E-SARABAN</a>
    </div>
    <nav class="mt-6">
        <p class="px-4 text-xs text-blue-400 uppercase">เมนูหลัก (Main Menu)</p>
        <a href="index.php"
            class="block py-2.5 px-4 rounded transition duration-200 hover:bg-blue-700 <?= ($page == 'dashboard') ? 'bg-blue-800' : '' ?>">
            📊 แดชบอร์ด (Dashboard)
        </a>
        <a href="register_doc.php"
            class="block py-2.5 px-4 rounded transition duration-200 hover:bg-blue-700 <?= ($page == 'register_doc') ? 'bg-blue-800' : '' ?>">
            📝 ลงทะเบียนหนังสือ (Register)
        </a>
        <a href="documents.php"
            class="block py-2.5 px-4 rounded transition duration-200 hover:bg-blue-700 <?= ($page == 'documents') ? 'bg-blue-800' : '' ?>">
            🗂️ หนังสือทั้งหมด (Documents)
        </a>

        <div class="border-t border-blue-800 my-2"></div>
        <p class="px-4 text-xs text-blue-400 uppercase mt-2">ระบบการลา (Leave System)</p>
        <a href="leave_request.php"
            class="block py-2.5 px-4 rounded transition duration-200 hover:bg-blue-700 <?= ($page == 'leave_request') ? 'bg-blue-800' : '' ?>">
            📅 ยื่นใบลา (Request Leave)
        </a>
        <a href="leave_history.php"
            class="block py-2.5 px-4 rounded transition duration-200 hover:bg-blue-700 <?= ($page == 'leave_history') ? 'bg-blue-800' : '' ?>">
            🕒 ประวัติการลา (History)
        </a>
        <a href="profile.php"
            class="block py-2.5 px-4 rounded transition duration-200 hover:bg-blue-700 <?= ($page == 'profile') ? 'bg-blue-800' : '' ?>">
            👤 ตั้งค่าโปรไฟล์ (Profile)
        </a>

        <?php if (isset($_SESSION['role']) && ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'boss')): ?>
            <div class="border-t border-blue-800 my-2"></div>
            <p class="px-4 text-xs text-blue-400 uppercase mt-2">ผู้บริหาร (Management)</p>
            <a href="action.php"
                class="block py-2.5 px-4 rounded transition duration-200 hover:bg-blue-700 <?= ($page == 'action') ? 'bg-blue-800' : '' ?>">
                ⚡ ดำเนินการเอกสาร (Actions)
            </a>
            <a href="verify.php"
                class="block py-2.5 px-4 rounded transition duration-200 hover:bg-blue-700 <?= ($page == 'verify') ? 'bg-blue-800' : '' ?>">
                🔍 ตรวจสอบเอกสาร (Verify)
            </a>
            <a href="manage_leave.php"
                class="block py-2.5 px-4 rounded transition duration-200 hover:bg-blue-700 <?= ($page == 'manage_leave') ? 'bg-blue-800' : '' ?>">
                ✍️ อนุมัติการลา (Approve Leave)
            </a>
            <a href="system_status.php"
                class="block py-2.5 px-4 rounded transition duration-200 hover:bg-blue-700 text-yellow-300">
                🛡️ ตรวจสอบระบบ (System Check)
            </a>
        <?php endif; ?>
    </nav>
</aside>