<?php
/**
 * API للحصول على إحصائيات البلاغات حسب المنطقة
 * Complaints by Region API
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
    // الحصول على المعاملات
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $start_date = $_GET['start_date'] ?? null;
    $end_date = $_GET['end_date'] ?? null;
    
    // بناء الاستعلام
    $where_conditions = [];
    $params = [];
    
    if ($start_date) {
        $where_conditions[] = "c.complaint_date >= :start_date";
        $params['start_date'] = $start_date;
    }
    
    if ($end_date) {
        $where_conditions[] = "c.complaint_date <= :end_date";
        $params['end_date'] = $end_date . ' 23:59:59';
    }
    
    $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    $query = "
        SELECT 
            r.name as region_name,
            r.code as region_code,
            COUNT(c.id) as total_complaints,
            COUNT(CASE WHEN c.status = 'جديد' THEN 1 END) as new_complaints,
            COUNT(CASE WHEN c.status = 'قيد المعالجة' THEN 1 END) as in_progress_complaints,
            COUNT(CASE WHEN c.status = 'تم الحل' THEN 1 END) as resolved_complaints,
            COUNT(CASE WHEN c.priority = 'عاجل' THEN 1 END) as urgent_complaints,
            COUNT(CASE WHEN c.priority = 'عالي' THEN 1 END) as high_priority_complaints,
            ROUND(AVG(CASE 
                WHEN c.status = 'تم الحل' AND c.resolved_at IS NOT NULL 
                THEN DATEDIFF(c.resolved_at, c.complaint_date) 
                END), 1) as avg_resolution_days
        FROM regions r 
        LEFT JOIN complaints c ON r.id = c.region_id 
        $where_clause
        GROUP BY r.id, r.name, r.code 
        ORDER BY total_complaints DESC 
        LIMIT :limit
    ";
    
    $params['limit'] = $limit;
    $stmt = $database->executeQuery($query, $params);
    $regions_data = $stmt->fetchAll();
    
    // تحضير البيانات للرسم البياني
    $chart_data = [
        'labels' => [],
        'datasets' => [
            [
                'label' => 'إجمالي البلاغات',
                'data' => [],
                'backgroundColor' => 'rgba(54, 162, 235, 0.8)',
                'borderColor' => 'rgba(54, 162, 235, 1)',
                'borderWidth' => 1
            ],
            [
                'label' => 'البلاغات المحلولة',
                'data' => [],
                'backgroundColor' => 'rgba(75, 192, 192, 0.8)',
                'borderColor' => 'rgba(75, 192, 192, 1)',
                'borderWidth' => 1
            ]
        ]
    ];
    
    foreach ($regions_data as $region) {
        $chart_data['labels'][] = $region['region_name'];
        $chart_data['datasets'][0]['data'][] = (int)$region['total_complaints'];
        $chart_data['datasets'][1]['data'][] = (int)$region['resolved_complaints'];
    }
    
    // إحصائيات إضافية
    $total_stats = $database->fetchRow("
        SELECT 
            COUNT(*) as total_complaints,
            COUNT(DISTINCT region_id) as active_regions
        FROM complaints c
        $where_clause
    ", $params);
    
    echo json_encode([
        'success' => true,
        'data' => [
            'regions' => $regions_data,
            'chart_data' => $chart_data,
            'total_stats' => $total_stats,
            'filters' => [
                'start_date' => $start_date,
                'end_date' => $end_date,
                'limit' => $limit
            ]
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'خطأ في الخادم: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    
    error_log("Regions API Error: " . $e->getMessage());
}
?>

