<?php
/**
 * صفحة إدارة البلاغات
 * Complaints Management Page
 */

session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// التحقق من تسجيل الدخول
requireLogin();

// معاملات البحث والتصفية
$search = sanitizeInput($_GET['search'] ?? '');
$status_filter = sanitizeInput($_GET['status'] ?? '');
$region_filter = sanitizeInput($_GET['region'] ?? '');
$activity_filter = sanitizeInput($_GET['activity'] ?? '');
$priority_filter = sanitizeInput($_GET['priority'] ?? '');
$date_from = sanitizeInput($_GET['date_from'] ?? '');
$date_to = sanitizeInput($_GET['date_to'] ?? '');

// الصفحة الحالية
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;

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
    $where_conditions[] = "DATE(c.complaint_date) >= :date_from";
    $params['date_from'] = $date_from;
}

if (!empty($date_to)) {
    $where_conditions[] = "DATE(c.complaint_date) <= :date_to";
    $params['date_to'] = $date_to;
}

$where_clause = implode(' AND ', $where_conditions);

// الحصول على إجمالي عدد البلاغات
$total_query = "SELECT COUNT(*) as total FROM complaints c WHERE $where_clause";
$total_result = $database->fetchRow($total_query, $params);
$total_complaints = $total_result['total'];
$total_pages = ceil($total_complaints / $per_page);

// الحصول على البلاغات
$complaints_query = "
    SELECT c.*, r.name as region_name, a.name as activity_name 
    FROM complaints c 
    JOIN regions r ON c.region_id = r.id 
    JOIN activity_types a ON c.activity_type_id = a.id 
    WHERE $where_clause 
    ORDER BY c.complaint_date DESC 
    LIMIT $per_page OFFSET $offset
";

$complaints = $database->fetchAll($complaints_query, $params);

// الحصول على قوائم التصفية
$regions = $database->fetchAll("SELECT id, name FROM regions ORDER BY name");
$activities = $database->fetchAll("SELECT id, name FROM activity_types ORDER BY name");

$page_title = 'إدارة البلاغات';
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
                        <a class="nav-link" href="dashboard.php">
                            <i class="bi bi-speedometer2 me-1"></i>لوحة التحكم
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="complaints.php">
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
        <!-- رأس الصفحة -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h2><i class="bi bi-file-text me-2"></i><?php echo $page_title; ?></h2>
                        <p class="text-muted mb-0">إجمالي <?php echo number_format($total_complaints); ?> بلاغ</p>
                    </div>
                    <?php if (hasPermission('manager')): ?>
                    <div>
                        <a href="add_complaint.php" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-2"></i>إضافة بلاغ جديد
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- مرشحات البحث -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-funnel me-2"></i>البحث والتصفية
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="" id="filterForm">
                            <div class="row">
                                <div class="col-md-3 mb-3">
                                    <label for="search" class="form-label">البحث</label>
                                    <input type="text" class="form-control" id="search" name="search" 
                                           value="<?php echo htmlspecialchars($search); ?>" 
                                           placeholder="البحث في العنوان أو الوصف...">
                                </div>
                                
                                <div class="col-md-2 mb-3">
                                    <label for="status" class="form-label">الحالة</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="">جميع الحالات</option>
                                        <option value="جديد" <?php echo $status_filter == 'جديد' ? 'selected' : ''; ?>>جديد</option>
                                        <option value="قيد المعالجة" <?php echo $status_filter == 'قيد المعالجة' ? 'selected' : ''; ?>>قيد المعالجة</option>
                                        <option value="تم الحل" <?php echo $status_filter == 'تم الحل' ? 'selected' : ''; ?>>تم الحل</option>
                                        <option value="مغلق" <?php echo $status_filter == 'مغلق' ? 'selected' : ''; ?>>مغلق</option>
                                    </select>
                                </div>
                                
                                <div class="col-md-2 mb-3">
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
                                
                                <div class="col-md-2 mb-3">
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
                                
                                <div class="col-md-2 mb-3">
                                    <label for="priority" class="form-label">الأولوية</label>
                                    <select class="form-select" id="priority" name="priority">
                                        <option value="">جميع الأولويات</option>
                                        <option value="منخفض" <?php echo $priority_filter == 'منخفض' ? 'selected' : ''; ?>>منخفض</option>
                                        <option value="متوسط" <?php echo $priority_filter == 'متوسط' ? 'selected' : ''; ?>>متوسط</option>
                                        <option value="عالي" <?php echo $priority_filter == 'عالي' ? 'selected' : ''; ?>>عالي</option>
                                        <option value="عاجل" <?php echo $priority_filter == 'عاجل' ? 'selected' : ''; ?>>عاجل</option>
                                    </select>
                                </div>
                                
                                <div class="col-md-2 mb-3">
                                    <label for="date_from" class="form-label">من تاريخ</label>
                                    <input type="date" class="form-control" id="date_from" name="date_from" 
                                           value="<?php echo $date_from; ?>">
                                </div>
                                
                                <div class="col-md-2 mb-3">
                                    <label for="date_to" class="form-label">إلى تاريخ</label>
                                    <input type="date" class="form-control" id="date_to" name="date_to" 
                                           value="<?php echo $date_to; ?>">
                                </div>
                                
                                <div class="col-md-4 mb-3 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary me-2">
                                        <i class="bi bi-search me-1"></i>بحث
                                    </button>
                                    <a href="complaints.php" class="btn btn-outline-secondary">
                                        <i class="bi bi-arrow-clockwise me-1"></i>إعادة تعيين
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- جدول البلاغات -->
        <div class="row">
            <div class="col-12">
                <div class="table-card">
                    <div class="table-header">
                        <h5><i class="bi bi-list-ul me-2"></i>قائمة البلاغات</h5>
                        <div class="d-flex gap-2">
                            <button class="btn btn-outline-success btn-sm" onclick="exportData('excel')">
                                <i class="bi bi-file-earmark-excel me-1"></i>تصدير Excel
                            </button>
                            <button class="btn btn-outline-danger btn-sm" onclick="exportData('pdf')">
                                <i class="bi bi-file-earmark-pdf me-1"></i>تصدير PDF
                            </button>
                        </div>
                    </div>
                    
                    <?php if (empty($complaints)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-inbox display-1 text-muted"></i>
                        <h4 class="mt-3 text-muted">لا توجد بلاغات</h4>
                        <p class="text-muted">لم يتم العثور على أي بلاغات تطابق معايير البحث</p>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>رقم البلاغ</th>
                                    <th>العنوان</th>
                                    <th>المنطقة</th>
                                    <th>نوع النشاط</th>
                                    <th>الحالة</th>
                                    <th>الأولوية</th>
                                    <th>تاريخ البلاغ</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($complaints as $complaint): ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-secondary">#<?php echo $complaint['id']; ?></span>
                                    </td>
                                    <td>
                                        <div class="text-truncate" style="max-width: 200px;" title="<?php echo htmlspecialchars($complaint['title']); ?>">
                                            <?php echo htmlspecialchars($complaint['title']); ?>
                                        </div>
                                        <?php if ($complaint['business_name']): ?>
                                        <small class="text-muted"><?php echo htmlspecialchars($complaint['business_name']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $complaint['region_name']; ?></td>
                                    <td><?php echo $complaint['activity_name']; ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo getStatusColor($complaint['status']); ?>">
                                            <?php echo $complaint['status']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo getPriorityColor($complaint['priority']); ?>">
                                            <?php echo $complaint['priority']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small><?php echo formatArabicDate($complaint['complaint_date']); ?></small>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="view_complaint.php?id=<?php echo $complaint['id']; ?>" 
                                               class="btn btn-outline-primary" title="عرض التفاصيل">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <?php if (hasPermission('manager')): ?>
                                            <a href="edit_complaint.php?id=<?php echo $complaint['id']; ?>" 
                                               class="btn btn-outline-warning" title="تعديل">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- ترقيم الصفحات -->
                    <?php if ($total_pages > 1): ?>
                    <div class="d-flex justify-content-between align-items-center p-3">
                        <div>
                            <small class="text-muted">
                                عرض <?php echo (($page - 1) * $per_page) + 1; ?> إلى 
                                <?php echo min($page * $per_page, $total_complaints); ?> من 
                                <?php echo number_format($total_complaints); ?> بلاغ
                            </small>
                        </div>
                        
                        <nav>
                            <ul class="pagination pagination-sm mb-0">
                                <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                        <i class="bi bi-chevron-right"></i>
                                    </a>
                                </li>
                                <?php endif; ?>
                                
                                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                                <?php endfor; ?>
                                
                                <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                        <i class="bi bi-chevron-left"></i>
                                    </a>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    </div>
                    <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // تحسين تجربة المستخدم
        document.addEventListener('DOMContentLoaded', function() {
            // تطبيق المرشحات تلقائياً عند التغيير
            const filterInputs = document.querySelectorAll('#filterForm select, #filterForm input[type="date"]');
            filterInputs.forEach(input => {
                input.addEventListener('change', function() {
                    document.getElementById('filterForm').submit();
                });
            });
            
            // البحث المباشر مع تأخير
            const searchInput = document.getElementById('search');
            let searchTimeout;
            
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    document.getElementById('filterForm').submit();
                }, 1000);
            });
        });
        
        // وظائف التصدير
        function exportData(format) {
            const params = new URLSearchParams(window.location.search);
            params.set('export', format);
            
            const url = 'export_complaints.php?' + params.toString();
            window.open(url, '_blank');
        }
        
        // تحديث الحالة بسرعة
        function updateStatus(complaintId, newStatus) {
            if (confirm('هل أنت متأكد من تغيير حالة البلاغ؟')) {
                fetch('update_complaint_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        complaint_id: complaintId,
                        status: newStatus
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('حدث خطأ في تحديث الحالة');
                    }
                });
            }
        }
    </script>
</body>
</html>

