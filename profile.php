<?php
/**
 * صفحة الملف الشخصي
 * User Profile Page
 */

require_once 'config/database.php';
require_once 'includes/functions.php';

// التحقق من تسجيل الدخول
requireLogin();

$error_message = '';
$success_message = '';

// الحصول على بيانات المستخدم الحالي
$user = $database->fetchRow("SELECT * FROM users WHERE id = :id", ['id' => $_SESSION['user_id']]);

if (!$user) {
    redirect('logout.php');
}

// معالجة النموذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf_token)) {
        $error_message = 'رمز الأمان غير صحيح';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'update_profile') {
            $full_name = sanitizeInput($_POST['full_name'] ?? '');
            $email = sanitizeInput($_POST['email'] ?? '');
            
            // التحقق من صحة البيانات
            if (empty($full_name)) {
                $error_message = 'الاسم الكامل مطلوب';
            } elseif (!empty($email) && !isValidEmail($email)) {
                $error_message = 'البريد الإلكتروني غير صحيح';
            } else {
                $update_data = [
                    'full_name' => $full_name,
                    'email' => $email,
                    'updated_at' => date('Y-m-d H:i:s')
                ];
                
                $result = $database->update('users', $update_data, 'id = :id', ['id' => $_SESSION['user_id']]);
                
                if ($result) {
                    $_SESSION['full_name'] = $full_name;
                    logUserActivity('تحديث الملف الشخصي', 'تم تحديث بيانات الملف الشخصي');
                    $success_message = 'تم تحديث الملف الشخصي بنجاح';
                    
                    // إعادة تحميل بيانات المستخدم
                    $user = $database->fetchRow("SELECT * FROM users WHERE id = :id", ['id' => $_SESSION['user_id']]);
                } else {
                    $error_message = 'حدث خطأ أثناء تحديث الملف الشخصي';
                }
            }
        } elseif ($action === 'change_password') {
            $current_password = $_POST['current_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            
            // التحقق من صحة البيانات
            if (empty($current_password)) {
                $error_message = 'كلمة المرور الحالية مطلوبة';
            } elseif (!verifyPassword($current_password, $user['password_hash'])) {
                $error_message = 'كلمة المرور الحالية غير صحيحة';
            } elseif (empty($new_password)) {
                $error_message = 'كلمة المرور الجديدة مطلوبة';
            } elseif (strlen($new_password) < 6) {
                $error_message = 'كلمة المرور الجديدة يجب أن تكون 6 أحرف على الأقل';
            } elseif ($new_password !== $confirm_password) {
                $error_message = 'كلمة المرور الجديدة وتأكيدها غير متطابقتين';
            } else {
                $update_data = [
                    'password_hash' => hashPassword($new_password),
                    'updated_at' => date('Y-m-d H:i:s')
                ];
                
                $result = $database->update('users', $update_data, 'id = :id', ['id' => $_SESSION['user_id']]);
                
                if ($result) {
                    logUserActivity('تغيير كلمة المرور', 'تم تغيير كلمة المرور');
                    $success_message = 'تم تغيير كلمة المرور بنجاح';
                } else {
                    $error_message = 'حدث خطأ أثناء تغيير كلمة المرور';
                }
            }
        }
    }
}

// إحصائيات المستخدم
$user_stats = [
    'assigned_complaints' => $database->count('complaints', 'assigned_to = :user_id', ['user_id' => $_SESSION['user_id']]),
    'resolved_complaints' => $database->count('complaints', 'assigned_to = :user_id AND status = :status', [
        'user_id' => $_SESSION['user_id'],
        'status' => 'تم الحل'
    ]),
    'pending_complaints' => $database->count('complaints', 'assigned_to = :user_id AND status IN (:status1, :status2)', [
        'user_id' => $_SESSION['user_id'],
        'status1' => 'جديد',
        'status2' => 'قيد المعالجة'
    ])
];

$page_title = 'الملف الشخصي';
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
                        <a class="nav-link dropdown-toggle active" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-1"></i>
                            <?php echo $_SESSION['full_name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item active" href="profile.php">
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
        <!-- عنوان الصفحة -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-person me-2"></i><?php echo $page_title; ?></h2>
            <a href="dashboard.php" class="btn btn-outline-primary">
                <i class="bi bi-arrow-right me-1"></i>العودة للوحة التحكم
            </a>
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

        <div class="row">
            <!-- معلومات المستخدم -->
            <div class="col-lg-4 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="bi bi-person-badge me-2"></i>معلومات المستخدم
                        </h5>
                    </div>
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="bi bi-person-circle display-1 text-primary"></i>
                        </div>
                        
                        <h5><?php echo htmlspecialchars($user['full_name']); ?></h5>
                        <p class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></p>
                        
                        <?php
                        $role_colors = [
                            'admin' => 'danger',
                            'manager' => 'warning',
                            'viewer' => 'info'
                        ];
                        $role_names = [
                            'admin' => 'مدير',
                            'manager' => 'مشرف',
                            'viewer' => 'مشاهد'
                        ];
                        ?>
                        <span class="badge bg-<?php echo $role_colors[$user['role']]; ?> mb-3">
                            <?php echo $role_names[$user['role']]; ?>
                        </span>
                        
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="border-end">
                                    <h6 class="mb-0"><?php echo $user_stats['assigned_complaints']; ?></h6>
                                    <small class="text-muted">البلاغات المُعيَّنة</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="border-end">
                                    <h6 class="mb-0"><?php echo $user_stats['resolved_complaints']; ?></h6>
                                    <small class="text-muted">تم الحل</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <h6 class="mb-0"><?php echo $user_stats['pending_complaints']; ?></h6>
                                <small class="text-muted">قيد المعالجة</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer text-muted">
                        <small>
                            <i class="bi bi-calendar me-1"></i>
                            انضم في <?php echo formatArabicDate($user['created_at']); ?>
                        </small>
                    </div>
                </div>
            </div>
            
            <!-- تحديث الملف الشخصي -->
            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="bi bi-pencil me-2"></i>تحديث الملف الشخصي
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="action" value="update_profile">
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="username" class="form-label">اسم المستخدم</label>
                                    <input type="text" class="form-control" id="username" 
                                           value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                                    <div class="form-text">لا يمكن تغيير اسم المستخدم</div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="role" class="form-label">الدور</label>
                                    <input type="text" class="form-control" id="role" 
                                           value="<?php echo $role_names[$user['role']]; ?>" disabled>
                                    <div class="form-text">يتم تحديد الدور من قبل المدير</div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="full_name" class="form-label">الاسم الكامل <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="full_name" name="full_name" 
                                           value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">البريد الإلكتروني</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo htmlspecialchars($user['email']); ?>">
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1"></i>حفظ التغييرات
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- تغيير كلمة المرور -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="bi bi-shield-lock me-2"></i>تغيير كلمة المرور
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="action" value="change_password">
                            
                            <div class="mb-3">
                                <label for="current_password" class="form-label">كلمة المرور الحالية <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="current_password" name="current_password" required>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="new_password" class="form-label">كلمة المرور الجديدة <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" id="new_password" name="new_password" required minlength="6">
                                    <div class="form-text">يجب أن تكون 6 أحرف على الأقل</div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="confirm_password" class="form-label">تأكيد كلمة المرور <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="6">
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-warning">
                                <i class="bi bi-shield-check me-1"></i>تغيير كلمة المرور
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // التحقق من تطابق كلمة المرور
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            
            if (newPassword !== confirmPassword) {
                this.setCustomValidity('كلمة المرور غير متطابقة');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html>

