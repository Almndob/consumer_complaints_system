<?php
/**
 * صفحة عرض تفاصيل البلاغ
 * View Complaint Details Page
 */

require_once 'config/database.php';
require_once 'includes/functions.php';

// التحقق من تسجيل الدخول
requireLogin();

// الحصول على معرف البلاغ
$complaint_id = intval($_GET['id'] ?? 0);

if (!$complaint_id) {
    redirect('complaints.php?error=invalid_id');
}

// الحصول على تفاصيل البلاغ
$complaint_query = "
    SELECT c.*, r.name as region_name, a.name as activity_name, u.full_name as assigned_user_name
    FROM complaints c 
    JOIN regions r ON c.region_id = r.id 
    JOIN activity_types a ON c.activity_type_id = a.id 
    LEFT JOIN users u ON c.assigned_to = u.id
    WHERE c.id = :id
";

$complaint = $database->fetchRow($complaint_query, ['id' => $complaint_id]);

if (!$complaint) {
    redirect('complaints.php?error=not_found');
}

// الحصول على سجل الإجراءات
$actions_query = "
    SELECT ca.*, u.full_name as user_name 
    FROM complaint_actions ca 
    JOIN users u ON ca.user_id = u.id 
    WHERE ca.complaint_id = :complaint_id 
    ORDER BY ca.created_at DESC
";

$actions = $database->fetchAll($actions_query, ['complaint_id' => $complaint_id]);

// معالجة إضافة تعليق جديد
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_comment'])) {
    $comment = sanitizeInput($_POST['comment']);
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (verifyCSRFToken($csrf_token) && !empty($comment)) {
        $action_data = [
            'complaint_id' => $complaint_id,
            'user_id' => $_SESSION['user_id'],
            'action_type' => 'تعليق',
            'description' => $comment
        ];
        
        if ($database->insert('complaint_actions', $action_data)) {
            redirect("view_complaint.php?id=$complaint_id&success=comment_added");
        }
    }
}

// معالجة تحديث الحالة
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status']) && hasPermission('manager')) {
    $new_status = sanitizeInput($_POST['status']);
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (verifyCSRFToken($csrf_token) && !empty($new_status)) {
        $update_data = ['status' => $new_status];
        
        if ($new_status == 'تم الحل') {
            $update_data['resolved_at'] = date('Y-m-d H:i:s');
        }
        
        if ($database->update('complaints', $update_data, 'id = :id', ['id' => $complaint_id])) {
            // تسجيل الإجراء
            $action_data = [
                'complaint_id' => $complaint_id,
                'user_id' => $_SESSION['user_id'],
                'action_type' => 'تم التحديث',
                'description' => "تم تغيير الحالة إلى: $new_status"
            ];
            
            $database->insert('complaint_actions', $action_data);
            
            redirect("view_complaint.php?id=$complaint_id&success=status_updated");
        }
    }
}

$csrf_token = generateCSRFToken();
$page_title = "بلاغ رقم #$complaint_id";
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
        <!-- رأس الصفحة -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><a href="dashboard.php">لوحة التحكم</a></li>
                                <li class="breadcrumb-item"><a href="complaints.php">البلاغات</a></li>
                                <li class="breadcrumb-item active"><?php echo $page_title; ?></li>
                            </ol>
                        </nav>
                        <h2><i class="bi bi-file-text me-2"></i><?php echo $page_title; ?></h2>
                    </div>
                    <div>
                        <a href="complaints.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-right me-2"></i>العودة للقائمة
                        </a>
                        <?php if (hasPermission('manager')): ?>
                        <a href="edit_complaint.php?id=<?php echo $complaint_id; ?>" class="btn btn-warning">
                            <i class="bi bi-pencil me-2"></i>تعديل
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- رسائل النجاح والخطأ -->
        <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?php
            switch ($_GET['success']) {
                case 'comment_added':
                    echo 'تم إضافة التعليق بنجاح';
                    break;
                case 'status_updated':
                    echo 'تم تحديث حالة البلاغ بنجاح';
                    break;
            }
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <div class="row">
            <!-- تفاصيل البلاغ -->
            <div class="col-lg-8 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-info-circle me-2"></i>تفاصيل البلاغ
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <strong>رقم البلاغ:</strong>
                                <span class="badge bg-secondary fs-6">#<?php echo $complaint['id']; ?></span>
                            </div>
                            <div class="col-md-6">
                                <strong>تاريخ البلاغ:</strong>
                                <?php echo formatArabicDate($complaint['complaint_date']); ?>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <strong>الحالة:</strong>
                                <span class="badge bg-<?php echo getStatusColor($complaint['status']); ?> fs-6">
                                    <?php echo $complaint['status']; ?>
                                </span>
                            </div>
                            <div class="col-md-6">
                                <strong>الأولوية:</strong>
                                <span class="badge bg-<?php echo getPriorityColor($complaint['priority']); ?> fs-6">
                                    <?php echo $complaint['priority']; ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <strong>المنطقة:</strong>
                                <?php echo $complaint['region_name']; ?>
                            </div>
                            <div class="col-md-6">
                                <strong>نوع النشاط:</strong>
                                <?php echo $complaint['activity_name']; ?>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <strong>مصدر البلاغ:</strong>
                                <?php echo $complaint['source']; ?>
                            </div>
                            <div class="col-md-6">
                                <strong>المسؤول المعين:</strong>
                                <?php echo $complaint['assigned_user_name'] ?: 'غير محدد'; ?>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <div class="mb-3">
                            <strong>عنوان البلاغ:</strong>
                            <p class="mt-2"><?php echo htmlspecialchars($complaint['title']); ?></p>
                        </div>
                        
                        <div class="mb-3">
                            <strong>وصف البلاغ:</strong>
                            <div class="mt-2 p-3 bg-light rounded">
                                <?php echo nl2br(htmlspecialchars($complaint['description'])); ?>
                            </div>
                        </div>
                        
                        <?php if ($complaint['business_name']): ?>
                        <div class="mb-3">
                            <strong>اسم المنشأة:</strong>
                            <p class="mt-2"><?php echo htmlspecialchars($complaint['business_name']); ?></p>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($complaint['business_address']): ?>
                        <div class="mb-3">
                            <strong>عنوان المنشأة:</strong>
                            <p class="mt-2"><?php echo htmlspecialchars($complaint['business_address']); ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- معلومات المشتكي -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-person me-2"></i>معلومات المشتكي
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <strong>الاسم:</strong>
                                <p><?php echo htmlspecialchars($complaint['complainant_name'] ?: 'غير محدد'); ?></p>
                            </div>
                            <div class="col-md-4">
                                <strong>رقم الهاتف:</strong>
                                <p><?php echo formatPhoneNumber($complaint['complainant_phone'] ?: 'غير محدد'); ?></p>
                            </div>
                            <div class="col-md-4">
                                <strong>البريد الإلكتروني:</strong>
                                <p><?php echo htmlspecialchars($complaint['complainant_email'] ?: 'غير محدد'); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- الشريط الجانبي -->
            <div class="col-lg-4">
                <!-- تحديث الحالة -->
                <?php if (hasPermission('manager')): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-gear me-2"></i>إدارة البلاغ
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            
                            <div class="mb-3">
                                <label for="status" class="form-label">تحديث الحالة</label>
                                <select class="form-select" id="status" name="status" required>
                                    <option value="جديد" <?php echo $complaint['status'] == 'جديد' ? 'selected' : ''; ?>>جديد</option>
                                    <option value="قيد المعالجة" <?php echo $complaint['status'] == 'قيد المعالجة' ? 'selected' : ''; ?>>قيد المعالجة</option>
                                    <option value="تم الحل" <?php echo $complaint['status'] == 'تم الحل' ? 'selected' : ''; ?>>تم الحل</option>
                                    <option value="مغلق" <?php echo $complaint['status'] == 'مغلق' ? 'selected' : ''; ?>>مغلق</option>
                                </select>
                            </div>
                            
                            <button type="submit" name="update_status" class="btn btn-primary w-100">
                                <i class="bi bi-check-circle me-2"></i>تحديث الحالة
                            </button>
                        </form>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- إضافة تعليق -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-chat-dots me-2"></i>إضافة تعليق
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            
                            <div class="mb-3">
                                <textarea class="form-control" name="comment" rows="4" 
                                          placeholder="اكتب تعليقك هنا..." required></textarea>
                            </div>
                            
                            <button type="submit" name="add_comment" class="btn btn-success w-100">
                                <i class="bi bi-plus-circle me-2"></i>إضافة تعليق
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- إحصائيات سريعة -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-bar-chart me-2"></i>إحصائيات سريعة
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>مدة البلاغ:</span>
                            <strong>
                                <?php 
                                $days = floor((time() - strtotime($complaint['complaint_date'])) / 86400);
                                echo $days . ' يوم';
                                ?>
                            </strong>
                        </div>
                        
                        <div class="d-flex justify-content-between mb-2">
                            <span>عدد الإجراءات:</span>
                            <strong><?php echo count($actions); ?></strong>
                        </div>
                        
                        <?php if ($complaint['resolved_at']): ?>
                        <div class="d-flex justify-content-between">
                            <span>تاريخ الحل:</span>
                            <strong><?php echo formatArabicDate($complaint['resolved_at']); ?></strong>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- سجل الإجراءات -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-clock-history me-2"></i>سجل الإجراءات والتعليقات
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($actions)): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-chat-square-text display-4 text-muted"></i>
                            <p class="text-muted mt-3">لا توجد إجراءات أو تعليقات بعد</p>
                        </div>
                        <?php else: ?>
                        <div class="timeline">
                            <?php foreach ($actions as $action): ?>
                            <div class="timeline-item">
                                <div class="timeline-marker">
                                    <i class="bi bi-<?php echo $action['action_type'] == 'تعليق' ? 'chat-dots' : 'gear'; ?>"></i>
                                </div>
                                <div class="timeline-content">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1"><?php echo $action['action_type']; ?></h6>
                                            <p class="mb-1"><?php echo nl2br(htmlspecialchars($action['description'])); ?></p>
                                            <small class="text-muted">
                                                بواسطة <?php echo $action['user_name']; ?> - 
                                                <?php echo formatArabicDate($action['created_at']); ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <style>
        .timeline {
            position: relative;
            padding-right: 2rem;
        }
        
        .timeline::before {
            content: '';
            position: absolute;
            right: 1rem;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #dee2e6;
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 2rem;
        }
        
        .timeline-marker {
            position: absolute;
            right: 0.5rem;
            top: 0;
            width: 2rem;
            height: 2rem;
            background: #fff;
            border: 2px solid #0d6efd;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #0d6efd;
            font-size: 0.8rem;
        }
        
        .timeline-content {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            margin-left: 3rem;
            border-right: 3px solid #0d6efd;
        }
    </style>
</body>
</html>

