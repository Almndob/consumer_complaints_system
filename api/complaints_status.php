<?php
/**
 * API للحصول على إحصائيات حالات البلاغات
 * Complaints Status Statistics API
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
    $start_date = $_GET['start_date'] ?? null;
    $end_date = $_GET['end_date'] ?? null;
    $region_id = $_GET['region_id'] ?? null;
    $activity_id = $_GET['activity_id'] ?? null;
    
    // بناء شروط الاستعلام
    $where_conditions = [];
    $params = [];
    
    if ($start_date) {
        $where_conditions[] = "complaint_date >= :start_date";
        $params['start_date'] = $start_date;
    }
    
    if ($end_date) {
        $where_conditions[] = "complaint_date <= :end_date";
        $params['end_date'] = $end_date . ' 23:59:59';
    }
    
    if ($region_id) {
        $where_conditions[] = "region_id = :region_id";
        $params['region_id'] = $region_id;
    }
    
    if ($activity_id) {
        $where_conditions[] = "activity_type_id = :activity_id";
        $params['activity_id'] = $activity_id;
    }
    
    $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    // إحصائيات الحالات
    $status_query = "
        SELECT 
            status,
            COUNT(*) as count,
            ROUND((COUNT(*) * 100.0 / (SELECT COUNT(*) FROM complaints $where_clause)), 1) as percentage
        FROM complaints 
        $where_clause
        GROUP BY status 
        ORDER BY count DESC
    ";
    
    $status_data = $database->fetchAll($status_query, $params);
    
    // تحضير البيانات للرسم البياني الدائري
    $pie_chart_data = [
        'labels' => [],
        'datasets' => [
            [
                'data' => [],
                'backgroundColor' => [
                    '#007bff', // أزرق للجديد
                    '#ffc107', // أصفر لقيد المعالجة
                    '#28a745', // أخضر للمحلول
                    '#6c757d'  // رمادي للمغلق
                ],
                'borderWidth' => 2,
                'borderColor' => '#fff'
            ]
        ]
    ];
    
    // تحضير البيانات للرسم البياني العمودي
    $bar_chart_data = [
        'labels' => [],
        'datasets' => [
            [
                'label' => 'عدد البلاغات',
                'data' => [],
                'backgroundColor' => [
                    '#007bff', '#ffc107', '#28a745', '#6c757d'
                ],
                'borderWidth' => 1
            ]
        ]
    ];
    
    foreach ($status_data as $status) {
        $pie_chart_data['labels'][] = $status['status'];
        $pie_chart_data['datasets'][0]['data'][] = (int)$status['count'];
        
        $bar_chart_data['labels'][] = $status['status'];
        $bar_chart_data['datasets'][0]['data'][] = (int)$status['count'];
    }
    
    // إحصائيات الأولوية
    $priority_query = "
        SELECT 
            priority,
            COUNT(*) as count,
            ROUND((COUNT(*) * 100.0 / (SELECT COUNT(*) FROM complaints $where_clause)), 1) as percentage
        FROM complaints 
        $where_clause
        GROUP BY priority 
        ORDER BY 
            CASE priority 
                WHEN 'عاجل' THEN 1 
                WHEN 'عالي' THEN 2 
                WHEN 'متوسط' THEN 3 
                WHEN 'منخفض' THEN 4 
            END
    ";
    
    $priority_data = $database->fetchAll($priority_query, $params);
    
    // تحضير بيانات الأولوية للرسم البياني
    $priority_chart_data = [
        'labels' => [],
        'datasets' => [
            [
                'label' => 'توزيع الأولوية',
                'data' => [],
                'backgroundColor' => [
                    '#dc3545', // أحمر للعاجل
                    '#fd7e14', // برتقالي للعالي
                    '#ffc107', // أصفر للمتوسط
                    '#28a745'  // أخضر للمنخفض
                ],
                'borderWidth' => 1
            ]
        ]
    ];
    
    foreach ($priority_data as $priority) {
        $priority_chart_data['labels'][] = $priority['priority'];
        $priority_chart_data['datasets'][0]['data'][] = (int)$priority['count'];
    }
    
    // إحصائيات المصادر
    $sources_query = "
        SELECT 
            source,
            COUNT(*) as count,
            ROUND((COUNT(*) * 100.0 / (SELECT COUNT(*) FROM complaints $where_clause)), 1) as percentage
        FROM complaints 
        $where_clause
        GROUP BY source 
        ORDER BY count DESC
    ";
    
    $sources_data = $database->fetchAll($sources_query, $params);
    
    // تحضير بيانات المصادر
    $sources_chart_data = [
        'labels' => [],
        'datasets' => [
            [
                'label' => 'مصادر البلاغات',
                'data' => [],
                'backgroundColor' => [
                    '#17a2b8', '#6f42c1', '#e83e8c', '#20c997'
                ],
                'borderWidth' => 1
            ]
        ]
    ];
    
    foreach ($sources_data as $source) {
        $sources_chart_data['labels'][] = $source['source'];
        $sources_chart_data['datasets'][0]['data'][] = (int)$source['count'];
    }
    
    // إحصائيات الأداء
    $performance_query = "
        SELECT 
            COUNT(*) as total_complaints,
            COUNT(CASE WHEN status = 'تم الحل' THEN 1 END) as resolved_complaints,
            COUNT(CASE WHEN status = 'جديد' THEN 1 END) as new_complaints,
            COUNT(CASE WHEN status = 'قيد المعالجة' THEN 1 END) as in_progress_complaints,
            COUNT(CASE WHEN status = 'مغلق' THEN 1 END) as closed_complaints,
            ROUND(
                (COUNT(CASE WHEN status = 'تم الحل' THEN 1 END) * 100.0 / NULLIF(COUNT(*), 0)), 
                1
            ) as resolution_rate,
            ROUND(
                AVG(CASE 
                    WHEN status = 'تم الحل' AND resolved_at IS NOT NULL 
                    THEN DATEDIFF(resolved_at, complaint_date) 
                    END), 
                1
            ) as avg_resolution_days,
            COUNT(CASE WHEN priority IN ('عاجل', 'عالي') THEN 1 END) as high_priority_complaints,
            ROUND(
                (COUNT(CASE WHEN priority IN ('عاجل', 'عالي') THEN 1 END) * 100.0 / NULLIF(COUNT(*), 0)), 
                1
            ) as high_priority_rate
        FROM complaints 
        $where_clause
    ";
    
    $performance_stats = $database->fetchRow($performance_query, $params);
    
    // تحليل الاتجاهات الأسبوعية للحالات
    $weekly_trends_query = "
        SELECT 
            DATE(complaint_date) as date,
            COUNT(CASE WHEN status = 'جديد' THEN 1 END) as new_count,
            COUNT(CASE WHEN status = 'قيد المعالجة' THEN 1 END) as in_progress_count,
            COUNT(CASE WHEN status = 'تم الحل' THEN 1 END) as resolved_count,
            COUNT(CASE WHEN status = 'مغلق' THEN 1 END) as closed_count
        FROM complaints 
        WHERE complaint_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        " . (!empty($where_conditions) ? ' AND ' . implode(' AND ', array_slice($where_conditions, 1)) : '') . "
        GROUP BY DATE(complaint_date)
        ORDER BY date ASC
    ";
    
    $weekly_trends = $database->fetchAll($weekly_trends_query, $params);
    
    // تحضير بيانات الاتجاهات الأسبوعية
    $weekly_trends_chart = [
        'labels' => [],
        'datasets' => [
            [
                'label' => 'جديد',
                'data' => [],
                'borderColor' => '#007bff',
                'backgroundColor' => 'rgba(0, 123, 255, 0.1)',
                'tension' => 0.1
            ],
            [
                'label' => 'قيد المعالجة',
                'data' => [],
                'borderColor' => '#ffc107',
                'backgroundColor' => 'rgba(255, 193, 7, 0.1)',
                'tension' => 0.1
            ],
            [
                'label' => 'تم الحل',
                'data' => [],
                'borderColor' => '#28a745',
                'backgroundColor' => 'rgba(40, 167, 69, 0.1)',
                'tension' => 0.1
            ]
        ]
    ];
    
    foreach ($weekly_trends as $trend) {
        $weekly_trends_chart['labels'][] = $trend['date'];
        $weekly_trends_chart['datasets'][0]['data'][] = (int)$trend['new_count'];
        $weekly_trends_chart['datasets'][1]['data'][] = (int)$trend['in_progress_count'];
        $weekly_trends_chart['datasets'][2]['data'][] = (int)$trend['resolved_count'];
    }
    
    echo json_encode([
        'success' => true,
        'data' => [
            'status_data' => $status_data,
            'priority_data' => $priority_data,
            'sources_data' => $sources_data,
            'performance_stats' => $performance_stats,
            'pie_chart_data' => $pie_chart_data,
            'bar_chart_data' => $bar_chart_data,
            'priority_chart_data' => $priority_chart_data,
            'sources_chart_data' => $sources_chart_data,
            'weekly_trends_chart' => $weekly_trends_chart,
            'filters' => [
                'start_date' => $start_date,
                'end_date' => $end_date,
                'region_id' => $region_id,
                'activity_id' => $activity_id
            ]
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'خطأ في الخادم: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    
    error_log("Status API Error: " . $e->getMessage());
}
?>

