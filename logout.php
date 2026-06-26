<?php
/**
 * صفحة تسجيل الخروج
 * Logout Page
 */

require_once 'config/database.php';
require_once 'includes/functions.php';

// تسجيل نشاط تسجيل الخروج
if (isLoggedIn()) {
    logUserActivity('تسجيل خروج', 'تم تسجيل الخروج من النظام');
}

// إنهاء الجلسة
session_start();
session_unset();
session_destroy();

// حذف ملفات تعريف الارتباط
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// إعادة التوجيه إلى صفحة تسجيل الدخول
redirect('index.php?message=logged_out');
?>

