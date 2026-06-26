<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// تشفير كلمة المرور الجديدة
$new_password = '123456';
$hashed_password = hashPassword($new_password);

echo "كلمة المرور الجديدة: $new_password\n";
echo "كلمة المرور المشفرة: $hashed_password\n";

// تحديث كلمة المرور في قاعدة البيانات
$query = "UPDATE users SET password_hash = :password_hash WHERE username = 'admin'";
$result = $database->executeQuery($query, ['password_hash' => $hashed_password]);

if ($result) {
    echo "تم تحديث كلمة المرور بنجاح!\n";
} else {
    echo "فشل في تحديث كلمة المرور!\n";
}

// التحقق من التحديث
$user = $database->fetchRow("SELECT username, password_hash FROM users WHERE username = 'admin'");
if ($user) {
    echo "المستخدم: " . $user['username'] . "\n";
    echo "كلمة المرور المحفوظة: " . $user['password_hash'] . "\n";
    
    // اختبار التحقق من كلمة المرور
    if (verifyPassword($new_password, $user['password_hash'])) {
        echo "التحقق من كلمة المرور نجح!\n";
    } else {
        echo "التحقق من كلمة المرور فشل!\n";
    }
}
?>

