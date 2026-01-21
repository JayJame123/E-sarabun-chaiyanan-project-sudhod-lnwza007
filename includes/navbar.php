<!-- Mobile Header -->
<header class="w-full bg-white shadow-md py-4 px-6 flex justify-between items-center md:hidden">
    <div class="text-xl font-bold">E-Saraban</div>
    <button class="text-gray-600 focus:outline-none">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
        </svg>
    </button>
</header>

<!-- Desktop Top Bar -->
<header class="hidden md:flex w-full bg-white shadow-sm px-6 py-3 justify-end items-center space-x-4 border-b">
    <div class="text-right">
        <div class="text-sm font-bold text-gray-800">
            <?= htmlspecialchars($_SESSION['full_name'] ?? 'Guest') ?>
        </div>
        <div class="text-xs text-gray-500">
            <?= ucfirst(htmlspecialchars($_SESSION['role'] ?? '')) ?>
        </div>
    </div>
    <div class="rounded-full bg-blue-600 w-10 h-10 flex items-center justify-center text-white font-bold shadow">
        <?= strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)) ?>
    </div>
    <a href="logout.php" class="text-sm text-red-600 hover:underline font-medium">ออกจากระบบ</a>
</header>