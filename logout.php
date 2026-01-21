<?php
require_once 'includes/Authentication.php';
// Initializing without PDO is fine just for logout usually, but Authentication constructor expects it. 
// However, we can just destroy session manually or fix Authen class. 
// Let's doing it manually for simplicity if we don't want to include db check.
session_start();
session_destroy();
header('Location: login.php');
exit;
?>