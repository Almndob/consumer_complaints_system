<?php
/**
 * لوحة التحكم الرئيسية
 * Main Dashboard
 */
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';
$database->getConnection();
// التحقق من تسجيل الدخول
requireLogin();

// الحصول على الإحصائيات السريعة
$stats = getQuickStats();

// الحصول على إحصائيات المناطق
$regions_stats = $database->fetchAll("
    SELECT r.name, COUNT(c.id) as complaint_count 
    FROM regions r 
    LEFT JOIN complaints c ON r.id = c.region_id 
    GROUP BY r.id, r.name 
    ORDER BY complaint_count DESC 
    LIMIT 10
");

// الحصول على إحصائيات الأنشطة
$activities_stats = $database->fetchAll("
    SELECT a.name, COUNT(c.id) as complaint_count 
    FROM activity_types a 
    LEFT JOIN complaints c ON a.id = c.activity_type_id 
    GROUP BY a.id, a.name 
    ORDER BY complaint_count DESC 
    LIMIT 10
");

// الحصول على إحصائيات الحالات
$status_stats = $database->fetchAll("
    SELECT status, COUNT(*) as count 
    FROM complaints 
    GROUP BY status 
    ORDER BY count DESC
");

// الحصول على البلاغات الحديثة
$recent_complaints = $database->fetchAll("
    SELECT c.*, r.name as region_name, a.name as activity_name 
    FROM complaints c 
    JOIN regions r ON c.region_id = r.id 
    JOIN activity_types a ON c.activity_type_id = a.id 
    ORDER BY c.created_at DESC 
    LIMIT 5
");

// الحصول على إحصائيات الأسبوع الماضي
$weekly_stats = $database->fetchAll("
    SELECT DATE(complaint_date) as date, COUNT(*) as count 
    FROM complaints 
    WHERE complaint_date >= DATE_SUB(NOW(), INTERVAL 7 DAY) 
    GROUP BY DATE(complaint_date) 
    ORDER BY date ASC
");

$page_title = 'لوحة التحكم';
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
    <!-- Google Fonts - Arabic -->
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Arabic:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="css/dashboard.css">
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
                        <a class="nav-link active" href="dashboard.php">
                            <i class="bi bi-speedometer2 me-1"></i>لوحة التحكم
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="complaints.php">
                            <i class="bi bi-file-text me-1"></i>البلاغات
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
        <!-- رسالة الترحيب -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="welcome-card">
                    <h2><i class="bi bi-sun me-2"></i>مرحباً، <?php echo $_SESSION['full_name']; ?></h2>
                    <p class="mb-0">إليك نظرة عامة على أحدث إحصائيات البلاغات والتحليلات</p>
                </div>
            </div>
        </div>

        <!-- بطاقات الإحصائيات السريعة -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card stats-primary">
                    <div class="stats-icon">
                        <i class="bi bi-file-earmark-text"></i>
                    </div>
                    <div class="stats-content">
                        <h3><?php echo number_format($stats['total_complaints']); ?></h3>
                        <p>إجمالي البلاغات</p>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card stats-warning">
                    <div class="stats-icon">
                        <i class="bi bi-exclamation-circle"></i>
                    </div>
                    <div class="stats-content">
                        <h3><?php echo number_format($stats['new_complaints']); ?></h3>
                        <p>بلاغات جديدة</p>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card stats-info">
                    <div class="stats-icon">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <div class="stats-content">
                        <h3><?php echo number_format($stats['in_progress_complaints']); ?></h3>
                        <p>قيد المعالجة</p>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card stats-success">
                    <div class="stats-icon">
                        <i class="bi bi-check-circle"></i>
                    </div>
                    <div class="stats-content">
                        <h3><?php echo number_format($stats['resolved_complaints']); ?></h3>
                        <p>تم الحل</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- الرسوم البيانية -->
        <div class="row mb-4">
            <!-- رسم بياني للمناطق -->
            <div class="col-lg-6 mb-4">
                <div class="chart-card">
                    <div class="chart-header">
                        <h5><i class="bi bi-geo-alt me-2"></i>البلاغات حسب المنطقة</h5>
                    </div>
                    <div class="chart-body">
                        <canvas id="regionsChart"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- رسم بياني للأنشطة -->
            <div class="col-lg-6 mb-4">
                <div class="chart-card">
                    <div class="chart-header">
                        <h5><i class="bi bi-briefcase me-2"></i>البلاغات حسب نوع النشاط</h5>
                    </div>
                    <div class="chart-body">
                        <canvas id="activitiesChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <!-- رسم بياني للحالات -->
            <div class="col-lg-6 mb-4">
                <div class="chart-card">
                    <div class="chart-header">
                        <h5><i class="bi bi-pie-chart me-2"></i>توزيع البلاغات حسب الحالة</h5>
                    </div>
                    <div class="chart-body">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- رسم بياني للاتجاهات الأسبوعية -->
            <!-- <div class="col-lg-6 mb-4">
                <div class="chart-card">
                    <div class="chart-header">
                        <h5><i class="bi bi-graph-up me-2"></i>اتجاهات البلاغات (آخر 7 أيام)</h5>
                    </div>
                    <div class="chart-body">
                        <canvas id="weeklyChart"></canvas>
                    </div>
                </div>
            </div>
        </div> -->

        <!-- البلاغات الحديثة -->
        <div class="row">
            <div class="col-12">
                <div class="table-card">
                    <div class="table-header">
                        <h5><i class="bi bi-clock me-2"></i>أحدث البلاغات</h5>
                        <a href="complaints.php" class="btn btn-outline-primary btn-sm">
                            عرض الكل <i class="bi bi-arrow-left ms-1"></i>
                        </a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>رقم البلاغ</th>
                                    <th>العنوان</th>
                                    <th>المنطقة</th>
                                    <th>نوع النشاط</th>
                                    <th>الحالة</th>
                                    <th>التاريخ</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_complaints as $complaint): ?>
                                <tr>
                                    <td><span class="badge bg-secondary">#<?php echo $complaint['id']; ?></span></td>
                                    <td><?php echo truncateText($complaint['title'], 50); ?></td>
                                    <td><?php echo $complaint['region_name']; ?></td>
                                    <td><?php echo $complaint['activity_name']; ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo getStatusColor($complaint['status']); ?>">
                                            <?php echo $complaint['status']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo formatArabicDate($complaint['complaint_date']); ?></td>
                                    <td>
                                        <a href="view_complaint.php?id=<?php echo $complaint['id']; ?>" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye"></i>
                                        </a>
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

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- ملف JavaScript للرسوم البيانية -->
    <script src="js/dashboard_charts.js">
        
    </script>
</body>
</html>


