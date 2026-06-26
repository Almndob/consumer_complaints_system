<?php
/**
 * API لبيانات لوحة التحكم
 * Dashboard Data API
 */
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';
require_once '../includes/functions.php';

// التحقق من تسجيل الدخول
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'غير مصرح بالوصول'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // الحصول على الإحصائيات العامة
    $stats = getQuickStats();
    
    // الحصول على إحصائيات المناطق
    $regions_query = "
        SELECT r.name, COUNT(c.id) as count 
        FROM regions r 
        LEFT JOIN complaints c ON r.id = c.region_id 
        GROUP BY r.id, r.name 
        ORDER BY count DESC 
        LIMIT 10
    ";
    $regions = $database->fetchAll($regions_query);
    
    // الحصول على إحصائيات الأنشطة
    $activities_query = "
        SELECT a.name, COUNT(c.id) as count 
        FROM activity_types a 
        LEFT JOIN complaints c ON a.id = c.activity_type_id 
        GROUP BY a.id, a.name 
        ORDER BY count DESC 
        LIMIT 10
    ";
    $activities = $database->fetchAll($activities_query);
    
    // الحصول على إحصائيات الحالات
    $status_query = "
        SELECT status, COUNT(*) as count 
        FROM complaints 
        GROUP BY status 
        ORDER BY count DESC
    ";
    $status = $database->fetchAll($status_query);
    
    // الحصول على الاتجاهات الأسبوعية
    $trends_query = "
        SELECT DATE(complaint_date) as date, COUNT(*) as count 
        FROM complaints 
        WHERE complaint_date >= DATE_SUB(NOW(), INTERVAL 30 DAY) 
        GROUP BY DATE(complaint_date) 
        ORDER BY date ASC
    ";
    $trends = $database->fetchAll($trends_query);
    
    // الحصول على أحدث البلاغات
    $recent_query = "
        SELECT c.id, c.title, c.status, c.priority, c.complaint_date,
               r.name as region_name, a.name as activity_name
        FROM complaints c 
        JOIN regions r ON c.region_id = r.id 
        JOIN activity_types a ON c.activity_type_id = a.id 
        ORDER BY c.created_at DESC 
        LIMIT 10
    ";
    $recent_complaints = $database->fetchAll($recent_query);
    
    // الحصول على إحصائيات الأولوية
    $priority_query = "
        SELECT priority, COUNT(*) as count 
        FROM complaints 
        GROUP BY priority 
        ORDER BY 
            CASE priority 
                WHEN 'عاجل' THEN 1 
                WHEN 'عالي' THEN 2 
                WHEN 'متوسط' THEN 3 
                WHEN 'منخفض' THEN 4 
            END
    ";
    $priorities = $database->fetchAll($priority_query);
    
    // الحصول على إحصائيات المصادر
    $sources_query = "
        SELECT source, COUNT(*) as count 
        FROM complaints 
        GROUP BY source 
        ORDER BY count DESC
    ";
    $sources = $database->fetchAll($sources_query);
    
    // إحصائيات الأداء
    $performance_stats = [
        'avg_resolution_time' => $database->fetchRow("
            SELECT AVG(DATEDIFF(resolved_at, complaint_date)) as avg_days 
            FROM complaints 
            WHERE status = 'تم الحل' AND resolved_at IS NOT NULL
        ")['avg_days'] ?? 0,
        
        'resolution_rate' => $database->fetchRow("
            SELECT 
                (COUNT(CASE WHEN status = 'تم الحل' THEN 1 END) * 100.0 / COUNT(*)) as rate
            FROM complaints
        ")['rate'] ?? 0,
        
        'monthly_growth' => $database->fetchRow("
            SELECT 
                ((COUNT(CASE WHEN complaint_date >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) - 
                  COUNT(CASE WHEN complaint_date >= DATE_SUB(NOW(), INTERVAL 60 DAY) 
                             AND complaint_date < DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END)) * 100.0 /
                 NULLIF(COUNT(CASE WHEN complaint_date >= DATE_SUB(NOW(), INTERVAL 60 DAY) 
                                   AND complaint_date < DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END), 0)) as growth
            FROM complaints
        ")['growth'] ?? 0
    ];
    
    // تجميع البيانات
    $response_data = [
        'stats' => $stats,
        'regions' => $regions,
        'activities' => $activities,
        'status' => $status,
        'trends' => $trends,
        'recent_complaints' => $recent_complaints,
        'priorities' => $priorities,
        'sources' => $sources,
        'performance' => $performance_stats,
        'last_updated' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode([
        'success' => true,
        'data' => $response_data
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'خطأ في الخادم: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    
    // تسجيل الخطأ
    error_log("Dashboard API Error: " . $e->getMessage());
}
?>

