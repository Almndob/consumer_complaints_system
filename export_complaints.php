<?php
/**
 * ملف تصدير البلاغات إلى PDF و Excel
 * Export Complaints to PDF and Excel
 */

session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// التحقق من تسجيل الدخول
requireLogin();

// التحقق من نوع التصدير
$export_type = $_GET['export'] ?? '';

if (!in_array($export_type, ['pdf', 'excel'])) {
    die('نوع التصدير غير صحيح');
}

// معاملات البحث والتصفية (نفس المعاملات من صفحة البلاغات)
$search = sanitizeInput($_GET['search'] ?? '');
$status_filter = sanitizeInput($_GET['status'] ?? '');
$region_filter = sanitizeInput($_GET['region'] ?? '');
$activity_filter = sanitizeInput($_GET['activity'] ?? '');
$priority_filter = sanitizeInput($_GET['priority'] ?? '');
$date_from = sanitizeInput($_GET['date_from'] ?? '');
$date_to = sanitizeInput($_GET['date_to'] ?? '');

// بناء استعلام البحث
$where_conditions = ['1=1'];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(c.title LIKE :search OR c.description LIKE :search OR c.complainant_name LIKE :search OR c.business_name LIKE :search)";
    $params['search'] = "%$search%";
}

if (!empty($status_filter)) {
    $where_conditions[] = "c.status = :status";
    $params['status'] = $status_filter;
}

if (!empty($region_filter)) {
    $where_conditions[] = "c.region_id = :region";
    $params['region'] = $region_filter;
}

if (!empty($activity_filter)) {
    $where_conditions[] = "c.activity_type_id = :activity";
    $params['activity'] = $activity_filter;
}

if (!empty($priority_filter)) {
    $where_conditions[] = "c.priority = :priority";
    $params['priority'] = $priority_filter;
}

if (!empty($date_from)) {
    $where_conditions[] = "DATE(c.created_at) >= :date_from";
    $params['date_from'] = $date_from;
}

if (!empty($date_to)) {
    $where_conditions[] = "DATE(c.created_at) <= :date_to";
    $params['date_to'] = $date_to;
}

$where_clause = implode(' AND ', $where_conditions);

// استعلام البيانات
$query = "
    SELECT 
        c.id,
        c.title,
        c.description,
        c.status,
        c.priority,
        c.complainant_name,
        c.complainant_phone,
        c.complainant_email,
        c.business_name,
        c.business_address,
        r.name as region_name,
        a.name as activity_name,
        c.created_at,
        c.complaint_date
    FROM complaints c
    LEFT JOIN regions r ON c.region_id = r.id
    LEFT JOIN activity_types a ON c.activity_type_id = a.id
    WHERE $where_clause
    ORDER BY c.created_at DESC
";

$complaints = $database->fetchAll($query, $params);

if ($export_type === 'excel') {
    exportToExcel($complaints);
} else {
    exportToPDF($complaints);
}

/**
 * تصدير البيانات إلى Excel
 */
function exportToExcel($complaints) {
    // إعداد headers للتحميل
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="complaints_' . date('Y-m-d_H-i-s') . '.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // بدء إخراج HTML للجدول
    echo "\xEF\xBB\xBF"; // UTF-8 BOM
    echo '<html dir="rtl">';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<style>';
    echo 'table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; }';
    echo 'th, td { border: 1px solid #ddd; padding: 8px; text-align: right; }';
    echo 'th { background-color: #f2f2f2; font-weight: bold; }';
    echo '</style>';
    echo '</head>';
    echo '<body>';
    
    echo '<table>';
    echo '<tr>';
    echo '<th>رقم البلاغ</th>';
    echo '<th>العنوان</th>';
    echo '<th>الوصف</th>';
    echo '<th>الحالة</th>';
    echo '<th>الأولوية</th>';
    echo '<th>اسم المشتكي</th>';
    echo '<th>رقم الهاتف</th>';
    echo '<th>البريد الإلكتروني</th>';
    echo '<th>اسم المنشأة</th>';
    echo '<th>عنوان المنشأة</th>';
    echo '<th>المنطقة</th>';
    echo '<th>نوع النشاط</th>';
    echo '<th>تاريخ الإنشاء</th>';
    echo '<th>تاريخ البلاغ</th>';
    echo '</tr>';
    
    foreach ($complaints as $complaint) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($complaint['id']) . '</td>';
        echo '<td>' . htmlspecialchars($complaint['title']) . '</td>';
        echo '<td>' . htmlspecialchars(substr($complaint['description'], 0, 100)) . '...</td>';
        echo '<td>' . htmlspecialchars($complaint['status']) . '</td>';
        echo '<td>' . htmlspecialchars($complaint['priority']) . '</td>';
        echo '<td>' . htmlspecialchars($complaint['complainant_name']) . '</td>';
        echo '<td>' . htmlspecialchars($complaint['complainant_phone']) . '</td>';
        echo '<td>' . htmlspecialchars($complaint['complainant_email']) . '</td>';
        echo '<td>' . htmlspecialchars($complaint['business_name']) . '</td>';
        echo '<td>' . htmlspecialchars($complaint['business_address']) . '</td>';
        echo '<td>' . htmlspecialchars($complaint['region_name']) . '</td>';
        echo '<td>' . htmlspecialchars($complaint['activity_name']) . '</td>';
        echo '<td>' . htmlspecialchars($complaint['created_at']) . '</td>';
        echo '<td>' . htmlspecialchars($complaint['complaint_date']) . '</td>';
        echo '</tr>';
    }
    
    echo '</table>';
    echo '</body>';
    echo '</html>';
    
    exit;
}

/**
 * تصدير البيانات إلى PDF
 */
function exportToPDF($complaints) {
    // إعداد headers للتحميل
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="complaints_' . date('Y-m-d_H-i-s') . '.pdf"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // إنشاء محتوى HTML للتحويل إلى PDF
    $html = '<!DOCTYPE html>
    <html dir="rtl" lang="ar">
    <head>
        <meta charset="UTF-8">
        <style>
            body { 
                font-family: Arial, sans-serif; 
                direction: rtl; 
                text-align: right;
                margin: 20px;
            }
            .header {
                text-align: center;
                margin-bottom: 30px;
                border-bottom: 2px solid #333;
                padding-bottom: 10px;
            }
            table { 
                border-collapse: collapse; 
                width: 100%; 
                font-size: 10px;
                margin-top: 20px;
            }
            th, td { 
                border: 1px solid #ddd; 
                padding: 5px; 
                text-align: right; 
                word-wrap: break-word;
            }
            th { 
                background-color: #f2f2f2; 
                font-weight: bold; 
            }
            .footer {
                margin-top: 30px;
                text-align: center;
                font-size: 10px;
                color: #666;
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>تقرير البلاغات</h1>
            <h2>وزارة التجارة - نظام تحليل بلاغات المستهلكين</h2>
            <p>تاريخ التقرير: ' . date('Y-m-d H:i:s') . '</p>
            <p>إجمالي البلاغات: ' . count($complaints) . '</p>
        </div>
        
        <table>
            <tr>
                <th>رقم البلاغ</th>
                <th>العنوان</th>
                <th>الحالة</th>
                <th>الأولوية</th>
                <th>اسم المشتكي</th>
                <th>المنطقة</th>
                <th>نوع النشاط</th>
                <th>تاريخ الإنشاء</th>
            </tr>';
    
    foreach ($complaints as $complaint) {
        $html .= '<tr>';
        $html .= '<td>' . htmlspecialchars($complaint['id']) . '</td>';
        $html .= '<td>' . htmlspecialchars(substr($complaint['title'], 0, 50)) . '</td>';
        $html .= '<td>' . htmlspecialchars($complaint['status']) . '</td>';
        $html .= '<td>' . htmlspecialchars($complaint['priority']) . '</td>';
        $html .= '<td>' . htmlspecialchars($complaint['complainant_name']) . '</td>';
        $html .= '<td>' . htmlspecialchars($complaint['region_name']) . '</td>';
        $html .= '<td>' . htmlspecialchars($complaint['activity_name']) . '</td>';
        $html .= '<td>' . htmlspecialchars(date('Y-m-d', strtotime($complaint['created_at']))) . '</td>';
        $html .= '</tr>';
    }
    
    $html .= '</table>
        
        <div class="footer">
            <p>تم إنشاء هذا التقرير بواسطة نظام تحليل بلاغات المستهلكين - وزارة التجارة</p>
        </div>
    </body>
    </html>';
    
    // حفظ HTML في ملف مؤقت
    $temp_html = tempnam(sys_get_temp_dir(), 'complaints_') . '.html';
    file_put_contents($temp_html, $html);
    
    // تحويل HTML إلى PDF باستخدام wkhtmltopdf إذا كان متوفراً
    $pdf_file = tempnam(sys_get_temp_dir(), 'complaints_') . '.pdf';
    
    // محاولة استخدام wkhtmltopdf
    $command = "wkhtmltopdf --page-size A4 --orientation Landscape --encoding utf-8 '$temp_html' '$pdf_file' 2>/dev/null";
    exec($command, $output, $return_code);
    
    if ($return_code === 0 && file_exists($pdf_file) && filesize($pdf_file) > 0) {
        // نجح التحويل
        readfile($pdf_file);
        unlink($temp_html);
        unlink($pdf_file);
    } else {
        // فشل التحويل، إرسال HTML كـ PDF بديل
        header('Content-Type: text/html; charset=utf-8');
        header('Content-Disposition: attachment; filename="complaints_' . date('Y-m-d_H-i-s') . '.html"');
        echo $html;
        unlink($temp_html);
    }
    
    exit;
}
?>

