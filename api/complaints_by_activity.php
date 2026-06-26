<?php
/**
 * API للحصول على إحصائيات البلاغات حسب نوع النشاط
 * Complaints by Activity Type API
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
    $region_id = $_GET['region_id'] ?? null;
    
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
    
    if ($region_id) {
        $where_conditions[] = "c.region_id = :region_id";
        $params['region_id'] = $region_id;
    }
    
    $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    $query = "
        SELECT 
            a.name as activity_name,
            a.description as activity_description,
            COUNT(c.id) as total_complaints,
            COUNT(CASE WHEN c.status = 'جديد' THEN 1 END) as new_complaints,
            COUNT(CASE WHEN c.status = 'قيد المعالجة' THEN 1 END) as in_progress_complaints,
            COUNT(CASE WHEN c.status = 'تم الحل' THEN 1 END) as resolved_complaints,
            COUNT(CASE WHEN c.priority = 'عاجل' THEN 1 END) as urgent_complaints,
            COUNT(CASE WHEN c.priority = 'عالي' THEN 1 END) as high_priority_complaints,
            ROUND(
                (COUNT(CASE WHEN c.status = 'تم الحل' THEN 1 END) * 100.0 / NULLIF(COUNT(c.id), 0)), 
                1
            ) as resolution_rate,
            ROUND(AVG(CASE 
                WHEN c.status = 'تم الحل' AND c.resolved_at IS NOT NULL 
                THEN DATEDIFF(c.resolved_at, c.complaint_date) 
                END), 1) as avg_resolution_days
        FROM activity_types a 
        LEFT JOIN complaints c ON a.id = c.activity_type_id 
        $where_clause
        GROUP BY a.id, a.name, a.description 
        ORDER BY total_complaints DESC 
        LIMIT :limit
    ";
    
    $params['limit'] = $limit;
    $stmt = $database->executeQuery($query, $params);
    $activities_data = $stmt->fetchAll();
    
    // تحضير البيانات للرسم البياني العمودي
    $bar_chart_data = [
        'labels' => [],
        'datasets' => [
            [
                'label' => 'إجمالي البلاغات',
                'data' => [],
                'backgroundColor' => 'rgba(255, 99, 132, 0.8)',
                'borderColor' => 'rgba(255, 99, 132, 1)',
                'borderWidth' => 1
            ]
        ]
    ];
    
    // تحضير البيانات للرسم البياني الدائري
    $pie_chart_data = [
        'labels' => [],
        'datasets' => [
            [
                'data' => [],
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF',
                    '#FF9F40', '#FF6384', '#C9CBCF', '#4BC0C0', '#FF6384'
                ],
                'borderWidth' => 1
            ]
        ]
    ];
    
    foreach ($activities_data as $activity) {
        $bar_chart_data['labels'][] = $activity['activity_name'];
        $bar_chart_data['datasets'][0]['data'][] = (int)$activity['total_complaints'];
        
        if ((int)$activity['total_complaints'] > 0) {
            $pie_chart_data['labels'][] = $activity['activity_name'];
            $pie_chart_data['datasets'][0]['data'][] = (int)$activity['total_complaints'];
        }
    }
    
    // إحصائيات إضافية
    $total_stats = $database->fetchRow("
        SELECT 
            COUNT(*) as total_complaints,
            COUNT(DISTINCT activity_type_id) as active_activities,
            AVG(CASE 
                WHEN status = 'تم الحل' AND resolved_at IS NOT NULL 
                THEN DATEDIFF(resolved_at, complaint_date) 
                END) as overall_avg_resolution_days
        FROM complaints c
        $where_clause
    ", $params);
    
    // أكثر الأنشطة إشكالية (نسبة عالية من البلاغات العاجلة)
    $problematic_activities = $database->fetchAll("
        SELECT 
            a.name as activity_name,
            COUNT(c.id) as total_complaints,
            COUNT(CASE WHEN c.priority IN ('عاجل', 'عالي') THEN 1 END) as high_priority_complaints,
            ROUND(
                (COUNT(CASE WHEN c.priority IN ('عاجل', 'عالي') THEN 1 END) * 100.0 / NULLIF(COUNT(c.id), 0)), 
                1
            ) as high_priority_rate
        FROM activity_types a 
        LEFT JOIN complaints c ON a.id = c.activity_type_id 
        $where_clause
        GROUP BY a.id, a.name 
        HAVING COUNT(c.id) > 0
        ORDER BY high_priority_rate DESC, total_complaints DESC
        LIMIT 5
    ", $params);
    
    echo json_encode([
        'success' => true,
        'data' => [
            'activities' => $activities_data,
            'bar_chart_data' => $bar_chart_data,
            'pie_chart_data' => $pie_chart_data,
            'total_stats' => $total_stats,
            'problematic_activities' => $problematic_activities,
            'filters' => [
                'start_date' => $start_date,
                'end_date' => $end_date,
                'region_id' => $region_id,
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
    
    error_log("Activities API Error: " . $e->getMessage());
}
?>

