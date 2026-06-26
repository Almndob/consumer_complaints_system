<?php
/**
 * API للحصول على اتجاهات البلاغات عبر الوقت
 * Complaints Trends Over Time API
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
    $period = $_GET['period'] ?? 'daily'; // daily, weekly, monthly
    $days = isset($_GET['days']) ? (int)$_GET['days'] : 30;
    $region_id = $_GET['region_id'] ?? null;
    $activity_id = $_GET['activity_id'] ?? null;
    
    // بناء شروط الاستعلام
    $where_conditions = ["complaint_date >= DATE_SUB(NOW(), INTERVAL :days DAY)"];
    $params = ['days' => $days];
    
    if ($region_id) {
        $where_conditions[] = "region_id = :region_id";
        $params['region_id'] = $region_id;
    }
    
    if ($activity_id) {
        $where_conditions[] = "activity_type_id = :activity_id";
        $params['activity_id'] = $activity_id;
    }
    
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
    
    // تحديد تنسيق التاريخ حسب الفترة
    $date_format = [
        'daily' => '%Y-%m-%d',
        'weekly' => '%Y-%u',
        'monthly' => '%Y-%m'
    ];
    
    $format = $date_format[$period] ?? '%Y-%m-%d';
    
    // استعلام الاتجاهات الأساسية
    $trends_query = "
        SELECT 
            DATE_FORMAT(complaint_date, '$format') as period,
            DATE(complaint_date) as date,
            COUNT(*) as total_complaints,
            COUNT(CASE WHEN status = 'جديد' THEN 1 END) as new_complaints,
            COUNT(CASE WHEN status = 'قيد المعالجة' THEN 1 END) as in_progress_complaints,
            COUNT(CASE WHEN status = 'تم الحل' THEN 1 END) as resolved_complaints,
            COUNT(CASE WHEN priority = 'عاجل' THEN 1 END) as urgent_complaints,
            COUNT(CASE WHEN priority = 'عالي' THEN 1 END) as high_priority_complaints
        FROM complaints 
        $where_clause
        GROUP BY period, DATE(complaint_date)
        ORDER BY DATE(complaint_date) ASC
    ";
    
    $trends_data = $database->fetchAll($trends_query, $params);
    
    // تحضير البيانات للرسم البياني الخطي
    $line_chart_data = [
        'labels' => [],
        'datasets' => [
            [
                'label' => 'إجمالي البلاغات',
                'data' => [],
                'borderColor' => 'rgb(75, 192, 192)',
                'backgroundColor' => 'rgba(75, 192, 192, 0.2)',
                'tension' => 0.1
            ],
            [
                'label' => 'البلاغات المحلولة',
                'data' => [],
                'borderColor' => 'rgb(54, 162, 235)',
                'backgroundColor' => 'rgba(54, 162, 235, 0.2)',
                'tension' => 0.1
            ],
            [
                'label' => 'البلاغات العاجلة',
                'data' => [],
                'borderColor' => 'rgb(255, 99, 132)',
                'backgroundColor' => 'rgba(255, 99, 132, 0.2)',
                'tension' => 0.1
            ]
        ]
    ];
    
    foreach ($trends_data as $trend) {
        $line_chart_data['labels'][] = $trend['date'];
        $line_chart_data['datasets'][0]['data'][] = (int)$trend['total_complaints'];
        $line_chart_data['datasets'][1]['data'][] = (int)$trend['resolved_complaints'];
        $line_chart_data['datasets'][2]['data'][] = (int)$trend['urgent_complaints'];
    }
    
    // تحليل أوقات الذروة (ساعات اليوم)
    $peak_hours_query = "
        SELECT 
            HOUR(complaint_date) as hour,
            COUNT(*) as complaints_count
        FROM complaints 
        $where_clause
        GROUP BY HOUR(complaint_date)
        ORDER BY hour ASC
    ";
    
    $peak_hours_data = $database->fetchAll($peak_hours_query, $params);
    
    // تحضير بيانات أوقات الذروة
    $peak_hours_chart = [
        'labels' => [],
        'datasets' => [
            [
                'label' => 'عدد البلاغات حسب الساعة',
                'data' => [],
                'backgroundColor' => 'rgba(153, 102, 255, 0.8)',
                'borderColor' => 'rgba(153, 102, 255, 1)',
                'borderWidth' => 1
            ]
        ]
    ];
    
    // إنشاء مصفوفة لجميع الساعات (0-23)
    $hours_array = array_fill(0, 24, 0);
    
    foreach ($peak_hours_data as $hour_data) {
        $hours_array[(int)$hour_data['hour']] = (int)$hour_data['complaints_count'];
    }
    
    for ($i = 0; $i < 24; $i++) {
        $peak_hours_chart['labels'][] = sprintf('%02d:00', $i);
        $peak_hours_chart['datasets'][0]['data'][] = $hours_array[$i];
    }
    
    // تحليل أيام الأسبوع
    $weekdays_query = "
        SELECT 
            DAYNAME(complaint_date) as day_name,
            DAYOFWEEK(complaint_date) as day_number,
            COUNT(*) as complaints_count
        FROM complaints 
        $where_clause
        GROUP BY DAYOFWEEK(complaint_date), DAYNAME(complaint_date)
        ORDER BY day_number ASC
    ";
    
    $weekdays_data = $database->fetchAll($weekdays_query, $params);
    
    // أسماء الأيام بالعربية
    $arabic_days = [
        'Sunday' => 'الأحد',
        'Monday' => 'الاثنين',
        'Tuesday' => 'الثلاثاء',
        'Wednesday' => 'الأربعاء',
        'Thursday' => 'الخميس',
        'Friday' => 'الجمعة',
        'Saturday' => 'السبت'
    ];
    
    $weekdays_chart = [
        'labels' => [],
        'datasets' => [
            [
                'label' => 'عدد البلاغات حسب اليوم',
                'data' => [],
                'backgroundColor' => [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', 
                    '#9966FF', '#FF9F40', '#FF6384'
                ],
                'borderWidth' => 1
            ]
        ]
    ];
    
    foreach ($weekdays_data as $day_data) {
        $arabic_day = $arabic_days[$day_data['day_name']] ?? $day_data['day_name'];
        $weekdays_chart['labels'][] = $arabic_day;
        $weekdays_chart['datasets'][0]['data'][] = (int)$day_data['complaints_count'];
    }
    
    // إحصائيات الاتجاهات
    $trend_stats = [
        'total_period_complaints' => array_sum(array_column($trends_data, 'total_complaints')),
        'avg_daily_complaints' => round(array_sum(array_column($trends_data, 'total_complaints')) / max(count($trends_data), 1), 1),
        'peak_day' => null,
        'peak_hour' => null,
        'busiest_weekday' => null
    ];
    
    // العثور على اليوم الأكثر ازدحاماً
    if (!empty($trends_data)) {
        $max_complaints = max(array_column($trends_data, 'total_complaints'));
        $peak_day_data = array_filter($trends_data, function($day) use ($max_complaints) {
            return $day['total_complaints'] == $max_complaints;
        });
        $trend_stats['peak_day'] = reset($peak_day_data);
    }
    
    // العثور على الساعة الأكثر ازدحاماً
    if (!empty($peak_hours_data)) {
        $max_hour_complaints = max(array_column($peak_hours_data, 'complaints_count'));
        $peak_hour_data = array_filter($peak_hours_data, function($hour) use ($max_hour_complaints) {
            return $hour['complaints_count'] == $max_hour_complaints;
        });
        $peak_hour = reset($peak_hour_data);
        $trend_stats['peak_hour'] = $peak_hour ? sprintf('%02d:00', $peak_hour['hour']) : null;
    }
    
    // العثور على أكثر أيام الأسبوع ازدحاماً
    if (!empty($weekdays_data)) {
        $max_weekday_complaints = max(array_column($weekdays_data, 'complaints_count'));
        $busiest_weekday_data = array_filter($weekdays_data, function($day) use ($max_weekday_complaints) {
            return $day['complaints_count'] == $max_weekday_complaints;
        });
        $busiest_weekday = reset($busiest_weekday_data);
        $trend_stats['busiest_weekday'] = $busiest_weekday ? 
            ($arabic_days[$busiest_weekday['day_name']] ?? $busiest_weekday['day_name']) : null;
    }
    
    echo json_encode([
        'success' => true,
        'data' => [
            'trends' => $trends_data,
            'line_chart_data' => $line_chart_data,
            'peak_hours_chart' => $peak_hours_chart,
            'weekdays_chart' => $weekdays_chart,
            'trend_stats' => $trend_stats,
            'filters' => [
                'period' => $period,
                'days' => $days,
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
    
    error_log("Trends API Error: " . $e->getMessage());
}
?>

