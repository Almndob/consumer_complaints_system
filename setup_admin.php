<?php
/**
 * ملف إعداد المستخدم الإداري
 * Admin Setup Script
 */

require_once 'config/database.php';
require_once 'includes/functions.php';

// تحديث كلمة مرور المستخدم الإداري
$admin_password = 'password';
$hashed_password = hashPassword($admin_password);

$update_query = "UPDATE users SET password_hash = :password WHERE username = 'admin'";
$result = $database->executeQuery($update_query, ['password' => $hashed_password]);

if ($result) {
    echo "تم تحديث كلمة مرور المستخدم الإداري بنجاح<br>";
    echo "اسم المستخدم: admin<br>";
    echo "كلمة المرور: password<br>";
} else {
    echo "فشل في تحديث كلمة المرور";
}

// إضافة بعض البيانات التجريبية الإضافية
$additional_complaints = [
    [
        'title' => 'مشكلة في خدمة العملاء',
        'description' => 'تعامل سيء من موظفي خدمة العملاء وعدم الرد على الاستفسارات',
        'region_id' => 1,
        'activity_type_id' => 4,
        'complaint_date' => '2024-12-11 10:30:00',
        'status' => 'جديد',
        'priority' => 'متوسط',
        'source' => 'هاتف',
        'complainant_name' => 'عبدالرحمن الشمري',
        'complainant_phone' => '0501111111',
        'business_name' => 'بنك الإنماء',
        'business_address' => 'شارع العليا، الرياض'
    ],
    [
        'title' => 'تأخير في الخدمة الطبية',
        'description' => 'تأخير في تقديم الخدمة الطبية وطول فترة الانتظار',
        'region_id' => 2,
        'activity_type_id' => 7,
        'complaint_date' => '2024-12-12 14:15:00',
        'status' => 'قيد المعالجة',
        'priority' => 'عالي',
        'source' => 'زيارة شخصية',
        'complainant_name' => 'فاطمة الزهراني',
        'complainant_phone' => '0502222222',
        'business_name' => 'مستشفى الملك عبدالعزيز',
        'business_address' => 'جدة'
    ]
];

foreach ($additional_complaints as $complaint) {
    $database->insert('complaints', $complaint);
}

echo "<br>تم إضافة البيانات التجريبية الإضافية بنجاح";
?>

