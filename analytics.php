<?php
/**
 * صفحة التحليلات المتقدمة
 * Advanced Analytics Page
 */
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// التحقق من تسجيل الدخول
requireLogin();

// معاملات التصفية
$date_range = sanitizeInput($_GET['date_range'] ?? '180');
$region_filter = sanitizeInput($_GET['region'] ?? '');
$activity_filter = sanitizeInput($_GET['activity'] ?? '');

// حساب التواريخ
// $end_date = date('Y-m-d');
// $start_date = date('Y-m-d', strtotime("-{$date_range} days"));
$end_date = date('Y-m-d 23:59:59');
$start_date = date('Y-m-d 00:00:00', strtotime("-{$date_range} days"));
// بناء شروط التصفية
$where_conditions = ["complaint_date BETWEEN :start_date AND :end_date"];
$params = [
    'start_date' => $start_date,
    'end_date' => $end_date,
];

if (!empty($region_filter)) {
    $where_conditions[] = "region_id = :region";
    $params['region'] = $region_filter;
}

if (!empty($activity_filter)) {
    $where_conditions[] = "activity_type_id = :activity";
    $params['activity'] = $activity_filter;
}

$where_clause = implode(' AND ', $where_conditions);

// 1. اتجاهات البلاغات اليومية
$daily_trends = $database->fetchAll("
    SELECT DATE(complaint_date) as date, COUNT(*) as count,
           COUNT(CASE WHEN status = 'جديد' THEN 1 END) as new_count,
           COUNT(CASE WHEN status = 'تم الحل' THEN 1 END) as resolved_count
    FROM complaints 
    WHERE $where_clause
    GROUP BY DATE(complaint_date) 
    ORDER BY date ASC
", $params);

// 2. توزيع البلاغات حسب الساعة
$hourly_distribution = $database->fetchAll("
    SELECT HOUR(complaint_date) as hour, COUNT(*) as count
    FROM complaints 
    WHERE $where_clause
    GROUP BY HOUR(complaint_date) 
    ORDER BY hour ASC
", $params);

// 3. أداء المناطق
$regions_performance = $database->fetchAll("
    SELECT r.name, 
           COUNT(c.id) as total_complaints,
           COUNT(CASE WHEN c.status = 'تم الحل' THEN 1 END) as resolved_complaints,
           AVG(CASE WHEN c.status = 'تم الحل' AND c.resolved_at IS NOT NULL 
               THEN DATEDIFF(c.resolved_at, c.complaint_date) END) as avg_resolution_days,
           COUNT(CASE WHEN c.priority = 'عاجل' THEN 1 END) as urgent_complaints
    FROM regions r 
    LEFT JOIN complaints c ON r.id = c.region_id
    WHERE " . implode(' AND ', array_merge(["1=1"], $where_conditions)) . "
    GROUP BY r.id, r.name 
    HAVING total_complaints > 0
    ORDER BY total_complaints DESC
", $params);

// 4. أداء الأنشطة
$activities_performance = $database->fetchAll("
    SELECT a.name, 
           COUNT(c.id) as total_complaints,
           COUNT(CASE WHEN c.status = 'تم الحل' THEN 1 END) as resolved_complaints,
           AVG(CASE WHEN c.status = 'تم الحل' AND c.resolved_at IS NOT NULL 
               THEN DATEDIFF(c.resolved_at, c.complaint_date) END) as avg_resolution_days
    FROM activity_types a 
    LEFT JOIN complaints c ON a.id = c.activity_type_id
    WHERE " . implode(' AND ', array_merge(["1=1"], $where_conditions)) . "
    GROUP BY a.id, a.name 
    HAVING total_complaints > 0
    ORDER BY total_complaints DESC
", $params);

// 5. تحليل الأولويات
$priority_analysis = $database->fetchAll("
    SELECT priority, 
           COUNT(*) as count,
           AVG(CASE WHEN status = 'تم الحل' AND resolved_at IS NOT NULL 
               THEN DATEDIFF(resolved_at, complaint_date) END) as avg_resolution_days
    FROM complaints 
    WHERE $where_clause
    GROUP BY priority 
    ORDER BY 
        CASE priority 
            WHEN 'عاجل' THEN 1 
            WHEN 'عالي' THEN 2 
            WHEN 'متوسط' THEN 3 
            WHEN 'منخفض' THEN 4 
        END
", $params);

// 6. معدل الحل الشهري
$monthly_resolution = $database->fetchAll("
    SELECT DATE_FORMAT(complaint_date, '%Y-%m') as month,
           COUNT(*) as total_complaints,
           COUNT(CASE WHEN status = 'تم الحل' THEN 1 END) as resolved_complaints,
           (COUNT(CASE WHEN status = 'تم الحل' THEN 1 END) * 100.0 / COUNT(*)) as resolution_rate
    FROM complaints 
    WHERE $where_clause
    GROUP BY DATE_FORMAT(complaint_date, '%Y-%m') 
    ORDER BY month ASC
", $params);

// قوائم التصفية
$regions = $database->fetchAll("SELECT id, name FROM regions ORDER BY name");
$activities = $database->fetchAll("SELECT id, name FROM activity_types ORDER BY name");

$page_title = 'التحليلات المتقدمة';
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - <?php echo $page_title; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Chart.js Date Adapter -->
    <script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns/dist/chartjs-adapter-date-fns.bundle.min.js"></script>
    <!-- Google Fonts - Arabic -->
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Arabic:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="css/dashboard.css">
    
    <style>
        .analytics-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            border: none;
            overflow: hidden;
            height: 100%;
        }
        
        .analytics-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 1.5rem;
            display: flex;
            justify-content: between;
            align-items: center;
        }
        
        .analytics-body {
            padding: 1.5rem;
            height: 400px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .filter-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            border: none;
            margin-bottom: 2rem;
        }
        
        .kpi-card {
            background: linear-gradient(135deg, var(--bg-color-1), var(--bg-color-2));
            color: white;
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }
        
        .kpi-card:hover {
            transform: translateY(-5px);
        }
        
        .kpi-card.primary {
            --bg-color-1: #667eea;
            --bg-color-2: #764ba2;
        }
        
        .kpi-card.success {
            --bg-color-1: #56ab2f;
            --bg-color-2: #a8e6cf;
        }
        
        .kpi-card.warning {
            --bg-color-1: #f093fb;
            --bg-color-2: #f5576c;
        }
        
        .kpi-card.info {
            --bg-color-1: #4facfe;
            --bg-color-2: #00f2fe;
        }
        
        .kpi-value {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .kpi-label {
            font-size: 1rem;
            opacity: 0.9;
        }
        
        .performance-table {
            font-size: 0.9rem;
        }
        
        .performance-table th {
            background: #f8f9fa;
            font-weight: 600;
            border: none;
            padding: 1rem 0.75rem;
        }
        
        .performance-table td {
            padding: 0.75rem;
            border: none;
            border-bottom: 1px solid #e9ecef;
        }
        
        .progress-bar-custom {
            height: 8px;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <!-- شريط التنقل العلوي -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="bi bi-graph-up-arrow me-2"></i>
                <?php echo APP_NAME; ?>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="bi bi-speedometer2 me-1"></i>لوحة التحكم
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="complaints.php">
                            <i class="bi bi-file-text me-1"></i>البلاغات
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="analytics.php">
                            <i class="bi bi-bar-chart me-1"></i>التحليلات
                        </a>
                    </li>
                    <?php if (hasPermission('admin')): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="users.php">
                            <i class="bi bi-people me-1"></i>المستخدمون
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-1"></i>
                            <?php echo $_SESSION['full_name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php">
                                <i class="bi bi-person me-2"></i>الملف الشخصي
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i>تسجيل الخروج
                            </a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <!-- رأس الصفحة -->
        <div class="row mb-4">
            <div class="col-12">
                <h2><i class="bi bi-bar-chart me-2"></i><?php echo $page_title; ?></h2>
                <p class="text-muted">تحليل شامل لبيانات البلاغات مع رؤى متقدمة</p>
            </div>
        </div>

        <!-- مرشحات التحليل -->
        <div class="filter-card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-funnel me-2"></i>مرشحات التحليل
                </h5>
            </div>
            <div class="card-body">
                <form method="GET" action="" id="analyticsForm">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label for="date_range" class="form-label">الفترة الزمنية</label>
                            <select class="form-select" id="date_range" name="date_range">
                                <option value="7" <?php echo $date_range == '7' ? 'selected' : ''; ?>>آخر 7 أيام</option>
                                <option value="30" <?php echo $date_range == '30' ? 'selected' : ''; ?>>آخر 30 يوم</option>
                                <option value="90" <?php echo $date_range == '90' ? 'selected' : ''; ?>>آخر 3 أشهر</option>
                                <option value="180" <?php echo $date_range == '180' ? 'selected' : ''; ?>>آخر 6 أشهر</option>
                                <option value="365" <?php echo $date_range == '365' ? 'selected' : ''; ?>>آخر سنة</option>
                            </select>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <label for="region" class="form-label">المنطقة</label>
                            <select class="form-select" id="region" name="region">
                                <option value="">جميع المناطق</option>
                                <?php foreach ($regions as $region): ?>
                                <option value="<?php echo $region['id']; ?>" 
                                        <?php echo $region_filter == $region['id'] ? 'selected' : ''; ?>>
                                    <?php echo $region['name']; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <label for="activity" class="form-label">نوع النشاط</label>
                            <select class="form-select" id="activity" name="activity">
                                <option value="">جميع الأنشطة</option>
                                <?php foreach ($activities as $activity): ?>
                                <option value="<?php echo $activity['id']; ?>" 
                                        <?php echo $activity_filter == $activity['id'] ? 'selected' : ''; ?>>
                                    <?php echo $activity['name']; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-3 mb-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-search me-2"></i>تطبيق المرشحات
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- مؤشرات الأداء الرئيسية -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="kpi-card primary">
                    <div class="kpi-value" id="total-complaints">
                        <?php echo count($daily_trends) > 0 ? array_sum(array_column($daily_trends, 'count')) : 0; ?>
                    </div>
                    <div class="kpi-label">إجمالي البلاغات</div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="kpi-card success">
                    <div class="kpi-value" id="resolution-rate">
                        <?php 
                        $total = array_sum(array_column($daily_trends, 'count'));
                        $resolved = array_sum(array_column($daily_trends, 'resolved_count'));
                        echo $total > 0 ? round(($resolved / $total) * 100, 1) : 0;
                        ?>%
                    </div>
                    <div class="kpi-label">معدل الحل</div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="kpi-card warning">
                    <div class="kpi-value" id="avg-resolution-time">
                        <?php 
                        $avg_days = 0;
                        if (!empty($regions_performance)) {
                            $total_avg = array_filter(array_column($regions_performance, 'avg_resolution_days'));
                            $avg_days = !empty($total_avg) ? round(array_sum($total_avg) / count($total_avg), 1) : 0;
                        }
                        echo $avg_days;
                        ?>
                    </div>
                    <div class="kpi-label">متوسط وقت الحل (يوم)</div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="kpi-card info">
                    <div class="kpi-value" id="daily-average">
                        <?php 
                        $total = array_sum(array_column($daily_trends, 'count'));
                        echo count($daily_trends) > 0 ? round($total / count($daily_trends), 1) : 0;
                        ?>
                    </div>
                    <div class="kpi-label">متوسط البلاغات اليومية</div>
                </div>
            </div>
        </div>

        <!-- الرسوم البيانية -->
        <div class="row mb-4">
            <!-- اتجاهات البلاغات اليومية -->
            <div class="col-lg-8 mb-4">
                <div class="analytics-card">
                    <div class="analytics-header">
                        <h5 class="mb-0">
                            <i class="bi bi-graph-up me-2"></i>اتجاهات البلاغات اليومية
                        </h5>
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-light" onclick="toggleChartType('dailyChart', 'line')">خطي</button>
                            <button type="button" class="btn btn-outline-light" onclick="toggleChartType('dailyChart', 'bar')">عمودي</button>
                        </div>
                    </div>
                    <div class="analytics-body">
                        <canvas id="dailyChart"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- توزيع البلاغات حسب الساعة -->
            <div class="col-lg-4 mb-4">
                <div class="analytics-card">
                    <div class="analytics-header">
                        <h5 class="mb-0">
                            <i class="bi bi-clock me-2"></i>التوزيع حسب الساعة
                        </h5>
                    </div>
                    <div class="analytics-body">
                        <canvas id="hourlyChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <!-- تحليل الأولويات -->
            <div class="col-lg-6 mb-4">
                <div class="analytics-card">
                    <div class="analytics-header">
                        <h5 class="mb-0">
                            <i class="bi bi-exclamation-triangle me-2"></i>تحليل الأولويات
                        </h5>
                    </div>
                    <div class="analytics-body">
                        <canvas id="priorityChart"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- معدل الحل الشهري -->
            <div class="col-lg-6 mb-4">
                <div class="analytics-card">
                    <div class="analytics-header">
                        <h5 class="mb-0">
                            <i class="bi bi-calendar-check me-2"></i>معدل الحل الشهري
                        </h5>
                    </div>
                    <div class="analytics-body">
                        <canvas id="monthlyChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- جداول الأداء -->
        <div class="row">
            <!-- أداء المناطق -->
            <div class="col-lg-6 mb-4">
                <div class="analytics-card">
                    <div class="analytics-header">
                        <h5 class="mb-0">
                            <i class="bi bi-geo-alt me-2"></i>أداء المناطق
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table performance-table mb-0">
                                <thead>
                                    <tr>
                                        <th>المنطقة</th>
                                        <th>البلاغات</th>
                                        <th>معدل الحل</th>
                                        <th>متوسط الحل</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($regions_performance as $region): ?>
                                    <tr>
                                        <td><?php echo $region['name']; ?></td>
                                        <td>
                                            <span class="badge bg-primary"><?php echo $region['total_complaints']; ?></span>
                                        </td>
                                        <td>
                                            <?php 
                                            $rate = $region['total_complaints'] > 0 ? 
                                                   round(($region['resolved_complaints'] / $region['total_complaints']) * 100, 1) : 0;
                                            ?>
                                            <div class="d-flex align-items-center">
                                                <div class="progress progress-bar-custom flex-grow-1 me-2">
                                                    <div class="progress-bar bg-success" style="width: <?php echo $rate; ?>%"></div>
                                                </div>
                                                <small><?php echo $rate; ?>%</small>
                                            </div>
                                        </td>
                                        <td>
                                            <?php echo $region['avg_resolution_days'] ? round($region['avg_resolution_days'], 1) . ' يوم' : '-'; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- أداء الأنشطة -->
            <div class="col-lg-6 mb-4">
                <div class="analytics-card">
                    <div class="analytics-header">
                        <h5 class="mb-0">
                            <i class="bi bi-briefcase me-2"></i>أداء الأنشطة
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table performance-table mb-0">
                                <thead>
                                    <tr>
                                        <th>نوع النشاط</th>
                                        <th>البلاغات</th>
                                        <th>معدل الحل</th>
                                        <th>متوسط الحل</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($activities_performance as $activity): ?>
                                    <tr>
                                        <td><?php echo truncateText($activity['name'], 30); ?></td>
                                        <td>
                                            <span class="badge bg-info"><?php echo $activity['total_complaints']; ?></span>
                                        </td>
                                        <td>
                                            <?php 
                                            $rate = $activity['total_complaints'] > 0 ? 
                                                   round(($activity['resolved_complaints'] / $activity['total_complaints']) * 100, 1) : 0;
                                            ?>
                                            <div class="d-flex align-items-center">
                                                <div class="progress progress-bar-custom flex-grow-1 me-2">
                                                    <div class="progress-bar bg-info" style="width: <?php echo $rate; ?>%"></div>
                                                </div>
                                                <small><?php echo $rate; ?>%</small>
                                            </div>
                                        </td>
                                        <td>
                                            <?php echo $activity['avg_resolution_days'] ? round($activity['avg_resolution_days'], 1) . ' يوم' : '-'; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // إعداد Chart.js للعربية
        Chart.defaults.font.family = 'Noto Sans Arabic';
        
        // بيانات الرسوم البيانية
        const dailyTrends = <?php echo safeJsonEncode($daily_trends); ?>;
        const hourlyDistribution = <?php echo safeJsonEncode($hourly_distribution); ?>;
        const priorityAnalysis = <?php echo safeJsonEncode($priority_analysis); ?>;
        const monthlyResolution = <?php echo safeJsonEncode($monthly_resolution); ?>;
        
        // متغيرات الرسوم البيانية
        let charts = {};
        
        // تهيئة الرسوم البيانية
        document.addEventListener('DOMContentLoaded', function() {
            initDailyChart();
            initHourlyChart();
            initPriorityChart();
            initMonthlyChart();
            
            // تطبيق المرشحات تلقائياً
            document.querySelectorAll('#analyticsForm select').forEach(select => {
                select.addEventListener('change', function() {
                    document.getElementById('analyticsForm').submit();
                });
            });
        });
        
        // رسم الاتجاهات اليومية
        function initDailyChart() {
            const ctx = document.getElementById('dailyChart').getContext('2d');
            
            charts.daily = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: dailyTrends.map(item => item.date),
                    datasets: [{
                        label: 'إجمالي البلاغات',
                        data: dailyTrends.map(item => item.count),
                        borderColor: '#667eea',
                        backgroundColor: 'rgba(102, 126, 234, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4
                    }, {
                        label: 'البلاغات الجديدة',
                        data: dailyTrends.map(item => item.new_count),
                        borderColor: '#fd7e14',
                        backgroundColor: 'rgba(253, 126, 20, 0.1)',
                        borderWidth: 2,
                        fill: false
                    }, {
                        label: 'البلاغات المحلولة',
                        data: dailyTrends.map(item => item.resolved_count),
                        borderColor: '#198754',
                        backgroundColor: 'rgba(25, 135, 84, 0.1)',
                        borderWidth: 2,
                        fill: false
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }
        
        // رسم التوزيع الساعي
        function initHourlyChart() {
            const ctx = document.getElementById('hourlyChart').getContext('2d');
            
            // إنشاء بيانات لجميع الساعات (0-23)
            const hourlyData = Array.from({length: 24}, (_, i) => {
                const found = hourlyDistribution.find(item => parseInt(item.hour) === i);
                return found ? found.count : 0;
            });
            
            charts.hourly = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: Array.from({length: 24}, (_, i) => i + ':00'),
                    datasets: [{
                        label: 'عدد البلاغات',
                        data: hourlyData,
                        backgroundColor: 'rgba(118, 75, 162, 0.8)',
                        borderColor: '#764ba2',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }
        
        // رسم تحليل الأولويات
        function initPriorityChart() {
            const ctx = document.getElementById('priorityChart').getContext('2d');
            
            charts.priority = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: priorityAnalysis.map(item => item.priority),
                    datasets: [{
                        data: priorityAnalysis.map(item => item.count),
                        backgroundColor: [
                            '#dc3545', // عاجل
                            '#fd7e14', // عالي
                            '#0dcaf0', // متوسط
                            '#198754'  // منخفض
                        ],
                        borderWidth: 3,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        }
        
        // رسم معدل الحل الشهري
        function initMonthlyChart() {
            const ctx = document.getElementById('monthlyChart').getContext('2d');
            
            charts.monthly = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: monthlyResolution.map(item => item.month),
                    datasets: [{
                        label: 'معدل الحل (%)',
                        data: monthlyResolution.map(item => parseFloat(item.resolution_rate)),
                        borderColor: '#198754',
                        backgroundColor: 'rgba(25, 135, 84, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        yAxisID: 'y1'
                    }, {
                        label: 'إجمالي البلاغات',
                        data: monthlyResolution.map(item => item.total_complaints),
                        type: 'bar',
                        backgroundColor: 'rgba(102, 126, 234, 0.3)',
                        borderColor: '#667eea',
                        borderWidth: 1,
                        yAxisID: 'y'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top'
                        }
                    },
                    scales: {
                        y: {
                            type: 'linear',
                            display: true,
                            position: 'right',
                            beginAtZero: true
                        },
                        y1: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                            beginAtZero: true,
                            max: 100,
                            grid: {
                                drawOnChartArea: false
                            }
                        }
                    }
                }
            });
        }
        
        // تغيير نوع الرسم البياني
        function toggleChartType(chartId, type) {
            const chartKey = chartId.replace('Chart', '');
            if (charts[chartKey]) {
                charts[chartKey].config.type = type;
                charts[chartKey].update();
            }
        }
        
        // تصدير البيانات
        function exportAnalytics(format) {
            const params = new URLSearchParams(window.location.search);
            params.set('export', format);
            
            const url = `export_analytics.php?${params.toString()}`;
            window.open(url, '_blank');
        }
    </script>
</body>
</html>

