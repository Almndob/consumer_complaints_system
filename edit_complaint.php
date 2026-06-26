<?php
/**
 * صفحة تعديل البلاغ
 * Edit Complaint Page
 */

require_once 'config/database.php';
require_once 'includes/functions.php';

// التحقق من تسجيل الدخول والصلاحية
requireLogin();
requirePermission('manager');

$complaint_id = $_GET['id'] ?? null;
$error_message = '';
$success_message = '';

if (!$complaint_id) {
    redirect('complaints.php?error=invalid_id');
}

// الحصول على بيانات البلاغ
$complaint = $database->fetchRow("
    SELECT c.*, r.name as region_name, a.name as activity_name 
    FROM complaints c 
    JOIN regions r ON c.region_id = r.id 
    JOIN activity_types a ON c.activity_type_id = a.id 
    WHERE c.id = :id
", ['id' => $complaint_id]);

if (!$complaint) {
    redirect('complaints.php?error=not_found');
}

// الحصول على قوائم المناطق والأنشطة
$regions = $database->fetchAll("SELECT * FROM regions ORDER BY name");
$activities = $database->fetchAll("SELECT * FROM activity_types ORDER BY name");

// معالجة النموذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf_token)) {
        $error_message = 'رمز الأمان غير صحيح';
    } else {
        $title = sanitizeInput($_POST['title'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $region_id = (int)($_POST['region_id'] ?? 0);
        $activity_type_id = (int)($_POST['activity_type_id'] ?? 0);
        $status = sanitizeInput($_POST['status'] ?? '');
        $priority = sanitizeInput($_POST['priority'] ?? '');
        $complainant_name = sanitizeInput($_POST['complainant_name'] ?? '');
        $complainant_phone = sanitizeInput($_POST['complainant_phone'] ?? '');
        $complainant_email = sanitizeInput($_POST['complainant_email'] ?? '');
        $business_name = sanitizeInput($_POST['business_name'] ?? '');
        $business_address = sanitizeInput($_POST['business_address'] ?? '');
        $assigned_to = $_POST['assigned_to'] ? (int)$_POST['assigned_to'] : null;
        
        // التحقق من صحة البيانات
        if (empty($title)) {
            $error_message = 'عنوان البلاغ مطلوب';
        } elseif (empty($description)) {
            $error_message = 'وصف البلاغ مطلوب';
        } elseif ($region_id <= 0) {
            $error_message = 'يجب اختيار المنطقة';
        } elseif ($activity_type_id <= 0) {
            $error_message = 'يجب اختيار نوع النشاط';
        } elseif (!in_array($status, ['جديد', 'قيد المعالجة', 'تم الحل', 'مغلق'])) {
            $error_message = 'حالة البلاغ غير صحيحة';
        } elseif (!in_array($priority, ['منخفض', 'متوسط', 'عالي', 'عاجل'])) {
            $error_message = 'أولوية البلاغ غير صحيحة';
        } else {
            // تحديث البيانات
            $update_data = [
                'title' => $title,
                'description' => $description,
                'region_id' => $region_id,
                'activity_type_id' => $activity_type_id,
                'status' => $status,
                'priority' => $priority,
                'complainant_name' => $complainant_name,
                'complainant_phone' => $complainant_phone,
                'complainant_email' => $complainant_email,
                'business_name' => $business_name,
                'business_address' => $business_address,
                'assigned_to' => $assigned_to,
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            // إذا تم تغيير الحالة إلى "تم الحل"
            if ($status === 'تم الحل' && $complaint['status'] !== 'تم الحل') {
                $update_data['resolved_at'] = date('Y-m-d H:i:s');
            }
            
            $result = $database->update('complaints', $update_data, 'id = :id', ['id' => $complaint_id]);
            
            if ($result) {
                // تسجيل الإجراء
                $database->insert('complaint_actions', [
                    'complaint_id' => $complaint_id,
                    'user_id' => $_SESSION['user_id'],
                    'action_type' => 'تم التحديث',
                    'description' => 'تم تحديث بيانات البلاغ',
                    'created_at' => date('Y-m-d H:i:s')
                ]);
                
                logUserActivity('تحديث بلاغ', "تم تحديث البلاغ رقم $complaint_id");
                $success_message = 'تم تحديث البلاغ بنجاح';
                
                // إعادة تحميل بيانات البلاغ
                $complaint = $database->fetchRow("
                    SELECT c.*, r.name as region_name, a.name as activity_name 
                    FROM complaints c 
                    JOIN regions r ON c.region_id = r.id 
                    JOIN activity_types a ON c.activity_type_id = a.id 
                    WHERE c.id = :id
                ", ['id' => $complaint_id]);
            } else {
                $error_message = 'حدث خطأ أثناء تحديث البلاغ';
            }
        }
    }
}

// الحصول على المستخدمين للتعيين
$users = $database->fetchAll("
    SELECT id, full_name, role 
    FROM users 
    WHERE role IN ('manager', 'admin') 
    ORDER BY full_name
");

$page_title = 'تعديل البلاغ #' . $complaint['id'];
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
        <!-- مسار التنقل -->
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">لوحة التحكم</a></li>
                <li class="breadcrumb-item"><a href="complaints.php">البلاغات</a></li>
                <li class="breadcrumb-item"><a href="view_complaint.php?id=<?php echo $complaint['id']; ?>">البلاغ #<?php echo $complaint['id']; ?></a></li>
                <li class="breadcrumb-item active">تعديل</li>
            </ol>
        </nav>

        <!-- عنوان الصفحة -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-pencil-square me-2"></i><?php echo $page_title; ?></h2>
            <div>
                <a href="view_complaint.php?id=<?php echo $complaint['id']; ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-eye me-1"></i>عرض البلاغ
                </a>
                <a href="complaints.php" class="btn btn-outline-primary">
                    <i class="bi bi-arrow-right me-1"></i>العودة للقائمة
                </a>
            </div>
        </div>

        <!-- الرسائل -->
        <?php if ($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i><?php echo $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-2"></i><?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- نموذج التعديل -->
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="bi bi-pencil me-2"></i>تعديل بيانات البلاغ
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label for="title" class="form-label">عنوان البلاغ <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="title" name="title" 
                                           value="<?php echo htmlspecialchars($complaint['title']); ?>" required>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="region_id" class="form-label">المنطقة <span class="text-danger">*</span></label>
                                    <select class="form-select" id="region_id" name="region_id" required>
                                        <option value="">اختر المنطقة</option>
                                        <?php foreach ($regions as $region): ?>
                                            <option value="<?php echo $region['id']; ?>" 
                                                    <?php echo $region['id'] == $complaint['region_id'] ? 'selected' : ''; ?>>
                                                <?php echo $region['name']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="activity_type_id" class="form-label">نوع النشاط <span class="text-danger">*</span></label>
                                    <select class="form-select" id="activity_type_id" name="activity_type_id" required>
                                        <option value="">اختر نوع النشاط</option>
                                        <?php foreach ($activities as $activity): ?>
                                            <option value="<?php echo $activity['id']; ?>" 
                                                    <?php echo $activity['id'] == $complaint['activity_type_id'] ? 'selected' : ''; ?>>
                                                <?php echo $activity['name']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="status" class="form-label">الحالة <span class="text-danger">*</span></label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="جديد" <?php echo $complaint['status'] == 'جديد' ? 'selected' : ''; ?>>جديد</option>
                                        <option value="قيد المعالجة" <?php echo $complaint['status'] == 'قيد المعالجة' ? 'selected' : ''; ?>>قيد المعالجة</option>
                                        <option value="تم الحل" <?php echo $complaint['status'] == 'تم الحل' ? 'selected' : ''; ?>>تم الحل</option>
                                        <option value="مغلق" <?php echo $complaint['status'] == 'مغلق' ? 'selected' : ''; ?>>مغلق</option>
                                    </select>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="priority" class="form-label">الأولوية <span class="text-danger">*</span></label>
                                    <select class="form-select" id="priority" name="priority" required>
                                        <option value="منخفض" <?php echo $complaint['priority'] == 'منخفض' ? 'selected' : ''; ?>>منخفض</option>
                                        <option value="متوسط" <?php echo $complaint['priority'] == 'متوسط' ? 'selected' : ''; ?>>متوسط</option>
                                        <option value="عالي" <?php echo $complaint['priority'] == 'عالي' ? 'selected' : ''; ?>>عالي</option>
                                        <option value="عاجل" <?php echo $complaint['priority'] == 'عاجل' ? 'selected' : ''; ?>>عاجل</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="description" class="form-label">وصف البلاغ <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="description" name="description" rows="4" required><?php echo htmlspecialchars($complaint['description']); ?></textarea>
                            </div>
                            
                            <hr>
                            <h6>بيانات المشتكي</h6>
                            
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="complainant_name" class="form-label">اسم المشتكي</label>
                                    <input type="text" class="form-control" id="complainant_name" name="complainant_name" 
                                           value="<?php echo htmlspecialchars($complaint['complainant_name']); ?>">
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label for="complainant_phone" class="form-label">رقم الهاتف</label>
                                    <input type="tel" class="form-control" id="complainant_phone" name="complainant_phone" 
                                           value="<?php echo htmlspecialchars($complaint['complainant_phone']); ?>">
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label for="complainant_email" class="form-label">البريد الإلكتروني</label>
                                    <input type="email" class="form-control" id="complainant_email" name="complainant_email" 
                                           value="<?php echo htmlspecialchars($complaint['complainant_email']); ?>">
                                </div>
                            </div>
                            
                            <hr>
                            <h6>بيانات المنشأة</h6>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="business_name" class="form-label">اسم المنشأة</label>
                                    <input type="text" class="form-control" id="business_name" name="business_name" 
                                           value="<?php echo htmlspecialchars($complaint['business_name']); ?>">
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="assigned_to" class="form-label">مُعيَّن إلى</label>
                                    <select class="form-select" id="assigned_to" name="assigned_to">
                                        <option value="">غير مُعيَّن</option>
                                        <?php foreach ($users as $user): ?>
                                            <option value="<?php echo $user['id']; ?>" 
                                                    <?php echo $user['id'] == $complaint['assigned_to'] ? 'selected' : ''; ?>>
                                                <?php echo $user['full_name']; ?> (<?php echo $user['role']; ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="business_address" class="form-label">عنوان المنشأة</label>
                                <textarea class="form-control" id="business_address" name="business_address" rows="2"><?php echo htmlspecialchars($complaint['business_address']); ?></textarea>
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-check-lg me-1"></i>حفظ التغييرات
                                </button>
                                <a href="view_complaint.php?id=<?php echo $complaint['id']; ?>" class="btn btn-secondary">
                                    <i class="bi bi-x-lg me-1"></i>إلغاء
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- معلومات إضافية -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h6 class="card-title mb-0">
                            <i class="bi bi-info-circle me-2"></i>معلومات البلاغ
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <small class="text-muted">رقم البلاغ</small>
                            <div><span class="badge bg-secondary">#<?php echo $complaint['id']; ?></span></div>
                        </div>
                        
                        <div class="mb-3">
                            <small class="text-muted">تاريخ الإنشاء</small>
                            <div><?php echo formatArabicDate($complaint['created_at']); ?></div>
                        </div>
                        
                        <div class="mb-3">
                            <small class="text-muted">آخر تحديث</small>
                            <div><?php echo formatArabicDate($complaint['updated_at']); ?></div>
                        </div>
                        
                        <?php if ($complaint['resolved_at']): ?>
                        <div class="mb-3">
                            <small class="text-muted">تاريخ الحل</small>
                            <div><?php echo formatArabicDate($complaint['resolved_at']); ?></div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="mb-3">
                            <small class="text-muted">الحالة الحالية</small>
                            <div>
                                <span class="badge bg-<?php echo getStatusColor($complaint['status']); ?>">
                                    <?php echo $complaint['status']; ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <small class="text-muted">الأولوية</small>
                            <div>
                                <span class="badge bg-<?php echo getPriorityColor($complaint['priority']); ?>">
                                    <?php echo $complaint['priority']; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

