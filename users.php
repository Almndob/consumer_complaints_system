<?php
/**
 * صفحة إدارة المستخدمين
 * Users Management Page
 */

//session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// التحقق من تسجيل الدخول والصلاحية
requireLogin();
requirePermission('admin');

$error_message = '';
$success_message = '';

// معالجة الإجراءات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf_token)) {
        $error_message = 'رمز الأمان غير صحيح';
    } else {
        switch ($action) {
            case 'add_user':
                $username = sanitizeInput($_POST['username'] ?? '');
                $password = $_POST['password'] ?? '';
                $full_name = sanitizeInput($_POST['full_name'] ?? '');
                $email = sanitizeInput($_POST['email'] ?? '');
                $role = sanitizeInput($_POST['role'] ?? '');
                
                // التحقق من صحة البيانات
                if (empty($username)) {
                    $error_message = 'اسم المستخدم مطلوب';
                } elseif (empty($password)) {
                    $error_message = 'كلمة المرور مطلوبة';
                } elseif (strlen($password) < 6) {
                    $error_message = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل';
                } elseif (empty($full_name)) {
                    $error_message = 'الاسم الكامل مطلوب';
                } elseif (!in_array($role, ['admin', 'manager', 'viewer'])) {
                    $error_message = 'دور المستخدم غير صحيح';
                } else {
                    // التحقق من عدم وجود اسم المستخدم
                    $existing_user = $database->fetchRow("SELECT id FROM users WHERE username = :username", ['username' => $username]);
                    
                    if ($existing_user) {
                        $error_message = 'اسم المستخدم موجود بالفعل';
                    } else {
                        $user_data = [
                            'username' => $username,
                            'password_hash' => hashPassword($password),
                            'full_name' => $full_name,
                            'email' => $email,
                            'role' => $role,
                            'created_at' => date('Y-m-d H:i:s')
                        ];
                        
                        $result = $database->insert('users', $user_data);
                        
                        if ($result) {
                            logUserActivity('إضافة مستخدم', "تم إضافة المستخدم: $username");
                            $success_message = 'تم إضافة المستخدم بنجاح';
                        } else {
                            $error_message = 'حدث خطأ أثناء إضافة المستخدم';
                        }
                    }
                }
                break;
                
            case 'toggle_status':
                $user_id = (int)($_POST['user_id'] ?? 0);
                $new_status = (int)($_POST['new_status'] ?? 0);
                
                if ($user_id > 0 && $user_id != $_SESSION['user_id']) {
                    $result = $database->update('users', 
                        ['is_active' => $new_status], 
                        'id = :id', 
                        ['id' => $user_id]
                    );
                    
                    if ($result) {
                        $status_text = $new_status ? 'تفعيل' : 'إلغاء تفعيل';
                        logUserActivity('تغيير حالة مستخدم', "تم $status_text المستخدم رقم $user_id");
                        $success_message = "تم $status_text المستخدم بنجاح";
                    } else {
                        $error_message = 'حدث خطأ أثناء تغيير حالة المستخدم';
                    }
                } else {
                    $error_message = 'لا يمكن تغيير حالة هذا المستخدم';
                }
                break;
                
            case 'delete_user':
                $user_id = (int)($_POST['user_id'] ?? 0);
                
                if ($user_id > 0 && $user_id != $_SESSION['user_id']) {
                    // التحقق من عدم وجود بلاغات مرتبطة بالمستخدم
                    $assigned_complaints = $database->count('complaints', 'assigned_to = :user_id', ['user_id' => $user_id]);
                    
                    if ($assigned_complaints > 0) {
                        $error_message = 'لا يمكن حذف المستخدم لوجود بلاغات مُعيَّنة إليه';
                    } else {
                        $result = $database->delete('users', 'id = :id', ['id' => $user_id]);
                        
                        if ($result) {
                            logUserActivity('حذف مستخدم', "تم حذف المستخدم رقم $user_id");
                            $success_message = 'تم حذف المستخدم بنجاح';
                        } else {
                            $error_message = 'حدث خطأ أثناء حذف المستخدم';
                        }
                    }
                } else {
                    $error_message = 'لا يمكن حذف هذا المستخدم';
                }
                break;
        }
    }
}

// الحصول على قائمة المستخدمين
$search = $_GET['search'] ?? '';
$role_filter = $_GET['role'] ?? '';

$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(username LIKE :search OR full_name LIKE :search OR email LIKE :search)";
    $params['search'] = "%$search%";
}

if (!empty($role_filter)) {
    $where_conditions[] = "role = :role";
    $params['role'] = $role_filter;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$users = $database->fetchAll("
    SELECT 
        id, username, full_name, email, role, 
        created_at, updated_at,
        COALESCE(is_active, 1) as is_active,
        (SELECT COUNT(*) FROM complaints WHERE assigned_to = users.id) as assigned_complaints
    FROM users 
    $where_clause
    ORDER BY created_at DESC
", $params);

// إحصائيات المستخدمين
$user_stats = [
    'total' => $database->count('users'),
    'active' => $database->count('users', 'COALESCE(is_active, 1) = 1'),
    'admins' => $database->count('users', 'role = :role', ['role' => 'admin']),
    'managers' => $database->count('users', 'role = :role', ['role' => 'manager']),
    'viewers' => $database->count('users', 'role = :role', ['role' => 'viewer'])
];

$page_title = 'إدارة المستخدمين';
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
                    <li class="nav-item">
                        <a class="nav-link active" href="users.php">
                            <i class="bi bi-people me-1"></i>المستخدمون
                        </a>
                    </li>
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
        <!-- عنوان الصفحة -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-people me-2"></i><?php echo $page_title; ?></h2>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="bi bi-person-plus me-1"></i>إضافة مستخدم جديد
            </button>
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

        <!-- إحصائيات المستخدمين -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card stats-primary">
                    <div class="stats-icon">
                        <i class="bi bi-people"></i>
                    </div>
                    <div class="stats-content">
                        <h3><?php echo number_format($user_stats['total']); ?></h3>
                        <p>إجمالي المستخدمين</p>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card stats-success">
                    <div class="stats-icon">
                        <i class="bi bi-person-check"></i>
                    </div>
                    <div class="stats-content">
                        <h3><?php echo number_format($user_stats['active']); ?></h3>
                        <p>مستخدمون نشطون</p>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card stats-warning">
                    <div class="stats-icon">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <div class="stats-content">
                        <h3><?php echo number_format($user_stats['admins']); ?></h3>
                        <p>مديرون</p>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card stats-info">
                    <div class="stats-icon">
                        <i class="bi bi-person-gear"></i>
                    </div>
                    <div class="stats-content">
                        <h3><?php echo number_format($user_stats['managers']); ?></h3>
                        <p>مشرفون</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- أدوات البحث والتصفية -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="search" class="form-label">البحث</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   value="<?php echo htmlspecialchars($search); ?>" 
                                   placeholder="البحث في اسم المستخدم، الاسم الكامل، أو البريد الإلكتروني">
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="role" class="form-label">الدور</label>
                            <select class="form-select" id="role" name="role">
                                <option value="">جميع الأدوار</option>
                                <option value="admin" <?php echo $role_filter == 'admin' ? 'selected' : ''; ?>>مدير</option>
                                <option value="manager" <?php echo $role_filter == 'manager' ? 'selected' : ''; ?>>مشرف</option>
                                <option value="viewer" <?php echo $role_filter == 'viewer' ? 'selected' : ''; ?>>مشاهد</option>
                            </select>
                        </div>
                        
                        <div class="col-md-2 mb-3">
                            <label class="form-label">&nbsp;</label>
                            <div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-search me-1"></i>بحث
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- جدول المستخدمين -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-table me-2"></i>قائمة المستخدمين
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>اسم المستخدم</th>
                                <th>الاسم الكامل</th>
                                <th>البريد الإلكتروني</th>
                                <th>الدور</th>
                                <th>البلاغات المُعيَّنة</th>
                                <th>تاريخ الإنشاء</th>
                                <th>الحالة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                    <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                        <span class="badge bg-info ms-1">أنت</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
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
                                    <span class="badge bg-<?php echo $role_colors[$user['role']]; ?>">
                                        <?php echo $role_names[$user['role']]; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($user['assigned_complaints'] > 0): ?>
                                        <span class="badge bg-secondary"><?php echo $user['assigned_complaints']; ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">لا يوجد</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo formatArabicDate($user['created_at']); ?></td>
                                <td>
                                    <?php if ($user['is_active']): ?>
                                        <span class="badge bg-success">نشط</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">غير نشط</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                        <!-- تغيير الحالة -->
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <input type="hidden" name="new_status" value="<?php echo $user['is_active'] ? 0 : 1; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-<?php echo $user['is_active'] ? 'warning' : 'success'; ?>" 
                                                    onclick="return confirm('هل أنت متأكد من تغيير حالة هذا المستخدم؟')">
                                                <i class="bi bi-<?php echo $user['is_active'] ? 'pause' : 'play'; ?>"></i>
                                            </button>
                                        </form>
                                        
                                        <!-- حذف المستخدم -->
                                        <?php if ($user['assigned_complaints'] == 0): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" 
                                                    onclick="return confirm('هل أنت متأكد من حذف هذا المستخدم؟ هذا الإجراء لا يمكن التراجع عنه.')">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">لا يمكن تعديل حسابك</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- نافذة إضافة مستخدم جديد -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-person-plus me-2"></i>إضافة مستخدم جديد
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="action" value="add_user">
                        
                        <div class="mb-3">
                            <label for="username" class="form-label">اسم المستخدم <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="username" name="username" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">كلمة المرور <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="password" name="password" required minlength="6">
                            <div class="form-text">يجب أن تكون كلمة المرور 6 أحرف على الأقل</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="full_name" class="form-label">الاسم الكامل <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="full_name" name="full_name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">البريد الإلكتروني</label>
                            <input type="email" class="form-control" id="email" name="email">
                        </div>
                        
                        <div class="mb-3">
                            <label for="role" class="form-label">الدور <span class="text-danger">*</span></label>
                            <select class="form-select" id="role" name="role" required>
                                <option value="">اختر الدور</option>
                                <option value="viewer">مشاهد</option>
                                <option value="manager">مشرف</option>
                                <option value="admin">مدير</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg me-1"></i>إضافة المستخدم
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

