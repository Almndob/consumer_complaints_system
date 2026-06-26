<?php
/**
 * ملف الوظائف المساعدة
 * Helper Functions
 */

// بدء الجلسة إذا لم تكن مبدوءة
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

/**
 * تنظيف البيانات المدخلة
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * التحقق من تسجيل الدخول
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * التحقق من صلاحية المستخدم
 */
function hasPermission($required_role) {
    if (!isLoggedIn()) {
        return false;
    }
    
    $user_role = $_SESSION['user_role'] ?? '';
    
    $roles_hierarchy = [
        'viewer' => 1,
        'manager' => 2,
        'admin' => 3
    ];
    
    $user_level = $roles_hierarchy[$user_role] ?? 0;
    $required_level = $roles_hierarchy[$required_role] ?? 999;
    
    return $user_level >= $required_level;
}

/**
 * إعادة توجيه المستخدم
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * التحقق من تسجيل الدخول وإعادة التوجيه
 */
function requireLogin() {
    if (!isLoggedIn()) {
        redirect('index.php');
    }
}

/**
 * التحقق من الصلاحية وإعادة التوجيه
 */
function requirePermission($role) {
    requireLogin();
    if (!hasPermission($role)) {
        redirect('dashboard.php?error=no_permission');
    }
}

/**
 * تشفير كلمة المرور
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * التحقق من كلمة المرور
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * إنشاء رمز CSRF
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * التحقق من رمز CSRF
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * تنسيق التاريخ بالعربية
 */
function formatArabicDate($date, $format = 'Y-m-d H:i') {
    if (empty($date)) return '';
    
    $timestamp = is_string($date) ? strtotime($date) : $date;
    
    $arabic_months = [
        1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
        5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
        9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر'
    ];
    
    $arabic_days = [
        'Sunday' => 'الأحد', 'Monday' => 'الاثنين', 'Tuesday' => 'الثلاثاء',
        'Wednesday' => 'الأربعاء', 'Thursday' => 'الخميس', 'Friday' => 'الجمعة',
        'Saturday' => 'السبت'
    ];
    
    $day = date('j', $timestamp);
    $month = $arabic_months[date('n', $timestamp)];
    $year = date('Y', $timestamp);
    $time = date('H:i', $timestamp);
    $day_name = $arabic_days[date('l', $timestamp)];
    
    return "، $day $month $year - $time";
}

/**
 * تحويل تاريخ ISO 8601 (مثل 2025-07-10T22:13) إلى تنسيق MySQL DATETIME
 */
function convertISOToMySQLDateTime($isoDateTime) {
    if (empty($isoDateTime)) return null;
    // استبدال 'T' بمسافة وإضافة :00 للثواني
    return str_replace('T', ' ', $isoDateTime) . ':00';
}

/**
 * تنسيق الأرقام بالعربية
 */
function formatArabicNumber($number) {
    $arabic_numbers = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
    $english_numbers = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    
    return str_replace($english_numbers, $arabic_numbers, $number);
}

/**
 * الحصول على لون الحالة
 */
function getStatusColor($status) {
    $colors = [
        'جديد' => 'primary',
        'قيد المعالجة' => 'warning',
        'تم الحل' => 'success',
        'مغلق' => 'secondary'
    ];
    
    return $colors[$status] ?? 'secondary';
}

/**
 * الحصول على لون الأولوية
 */
function getPriorityColor($priority) {
    $colors = [
        'منخفض' => 'success',
        'متوسط' => 'info',
        'عالي' => 'warning',
        'عاجل' => 'danger'
    ];
    
    return $colors[$priority] ?? 'secondary';
}

/**
 * تقصير النص
 */
function truncateText($text, $length = 100) {
    if (mb_strlen($text, 'UTF-8') <= $length) {
        return $text;
    }
    
    return mb_substr($text, 0, $length, 'UTF-8') . '...';
}

/**
 * تسجيل الأخطاء
 */
function logError($message, $file = '', $line = '') {
    $log_message = date('Y-m-d H:i:s') . " - Error: $message";
    if ($file) $log_message .= " in $file";
    if ($line) $log_message .= " on line $line";
    
    error_log($log_message . PHP_EOL, 3, 'logs/error.log');
}

/**
 * تسجيل نشاط المستخدم
 */
function logUserActivity($action, $details = '') {
    global $database;
    
    if (!isLoggedIn()) return;
    
    $user_id = $_SESSION['user_id'];
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $log_data = [
        'user_id' => $user_id,
        'action' => $action,
        'details' => $details,
        'ip_address' => $ip_address,
        'user_agent' => $user_agent,
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    // يمكن إضافة جدول لتسجيل الأنشطة لاحقاً
    // $database->insert('user_activities', $log_data);
}

/**
 * إنشاء رسالة تنبيه
 */
function createAlert($type, $message) {
    $alert_class = [
        'success' => 'alert-success',
        'error' => 'alert-danger',
        'warning' => 'alert-warning',
        'info' => 'alert-info'
    ];
    
    $class = $alert_class[$type] ?? 'alert-info';
    
    return "<div class='alert $class alert-dismissible fade show' role='alert'>
                $message
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
            </div>";
}

/**
 * التحقق من صحة البريد الإلكتروني
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * التحقق من صحة رقم الهاتف السعودي
 */
function isValidSaudiPhone($phone) {
    // إزالة المسافات والرموز
   // $phone = preg_replace('/[^0-9]/', '', $phone);
    
    // التحقق من الطول والبداية
   // return preg_match('/^(05|5)[0-9]{8}$/', $phone);
}

/**
 * تنسيق رقم الهاتف
 */
function formatPhoneNumber($phone) {
    // $phone = preg_replace('/[^0-9]/', '', $phone);
    
    // if (strlen($phone) == 10 && substr($phone, 0, 2) == '05') {
    //     return substr($phone, 0, 3) . ' ' . substr($phone, 3, 3) . ' ' . substr($phone, 6);
    // }
    
    // return $phone;
}

/**
 * حساب الوقت المنقضي
 */
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'الآن';
    if ($time < 3600) return floor($time/60) . ' دقيقة';
    if ($time < 86400) return floor($time/3600) . ' ساعة';
    if ($time < 2592000) return floor($time/86400) . ' يوم';
    if ($time < 31536000) return floor($time/2592000) . ' شهر';
    
    return floor($time/31536000) . ' سنة';
}

/**
 * إنشاء معرف فريد
 */
function generateUniqueId($prefix = '') {
    return $prefix . uniqid() . mt_rand(1000, 9999);
}

/**
 * تحويل البيانات إلى JSON آمن
 */
function safeJsonEncode($data) {
    return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}

/**
 * الحصول على إحصائيات سريعة
 */
function getQuickStats() {
    global $database;
    
    $stats = $database->fetchRow("SELECT * FROM dashboard_stats");
    
    return $stats ?: [
        'total_complaints' => 0,
        'new_complaints' => 0,
        'in_progress_complaints' => 0,
        'resolved_complaints' => 0,
        'today_complaints' => 0,
        'week_complaints' => 0,
        'month_complaints' => 0
    ];
}
?>

