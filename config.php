<?php
// Database Configuration
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'esaraban_db');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

// Security Configuration (Symmetric Encryption)
// IMPORTANT: Change this key in production! 32 bytes for AES-256
define('ENCRYPTION_KEY', '12345678901234567890123456789012');
define('ENCRYPTION_METHOD', 'AES-256-CBC');

// Blockchain Configuration (MultiChain)
// Blockchain Configuration (MultiChain)
define('BC_RPC_HOST', getenv('BC_RPC_HOST') ?: '127.0.0.1');
define('BC_RPC_PORT', getenv('BC_RPC_PORT') ?: '4334'); // Default MultiChain RPC port
define('BC_RPC_USER', getenv('BC_RPC_USER') ?: 'multichainrpc');
define('BC_RPC_PASS', getenv('BC_RPC_PASS') ?: 'your_rpc_password');
define('BC_STREAM_NAME', getenv('BC_STREAM_NAME') ?: 'esaraban_docs');

// System Settings
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('BASE_URL', 'http://localhost/e-saraban');

// LINE Notify Configuration
// Get your token from: https://notify-bot.line.me/
define('LINE_NOTIFY_TOKEN', getenv('LINE_NOTIFY_TOKEN') ?: '');

date_default_timezone_set('Asia/Bangkok');
?>