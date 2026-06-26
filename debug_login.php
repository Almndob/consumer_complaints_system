<?php
error_reporting(E_ALL);
ini_set("display_errors", 1);

require_once 'config/database.php';
require_once 'includes/functions.php';

$username = 'admin';
$password = '123456';

echo "Debugging login for user: $username\n";

// البحث عن المستخدم في قاعدة البيانات
$query = "SELECT id, username, password_hash, full_name, role, email FROM users WHERE username = :username AND id > 0";
$user = $database->fetchRow($query, ['username' => $username]);

if ($user) {
    echo "User found in database.\n";
    echo "Stored hash: " . $user['password_hash'] . "\n";
    echo "Provided password: $password\n";
    if (verifyPassword($password, $user['password_hash'])) {
        echo "Password verification successful!\n";
    } else {
        echo "Password verification failed.\n";
    }
} else {
    echo "User not found in database or ID is not greater than 0.\n";
}
?>

