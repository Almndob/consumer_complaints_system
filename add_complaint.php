<?php
/**
 * صفحة إضافة بلاغ جديد
 * Add New Complaint Page
 */

session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// التحقق من تسجيل الدخول والصلاحية
requirePermission('manager');

$error_message = '';
$success_message = '';

// معالجة إرسال النموذج
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_complaint'])) {
    // جمع البيانات وتنظيفها
    $title = sanitizeInput($_POST['title']);
    $description = sanitizeInput($_POST['description']);
    $region_id = intval($_POST['region_id']);
    $activity_type_id = intval($_POST['activity_type_id']);
    $priority = sanitizeInput($_POST['priority']);
    $source = sanitizeInput($_POST['source']);
    $complainant_name = sanitizeInput($_POST['complainant_name']);
    $complainant_phone = sanitizeInput($_POST['complainant_phone']);
    $complainant_email = sanitizeInput($_POST['complainant_email']);
    $business_name = sanitizeInput($_POST['business_name']);
    $business_address = sanitizeInput($_POST['business_address']);
    $complaint_date = sanitizeInput($_POST['complaint_date']);
    
    // التحقق من صحة البيانات
    $errors = [];
    
    if (empty($title)) {
        $errors[] = 'عنوان البلاغ مطلوب';
    }
    
    if (empty($description)) {
        $errors[] = 'وصف البلاغ مطلوب';
    }
    
    if (empty($region_id)) {
        $errors[] = 'المنطقة مطلوبة';
    }
    
    if (empty($activity_type_id)) {
        $errors[] = 'نوع النشاط مطلوب';
    }
    
    if (empty($complaint_date)) {
        $errors[] = 'تاريخ البلاغ مطلوب';
    }
    
    if (!empty($complainant_email) && !isValidEmail($complainant_email)) {
        $errors[] = 'البريد الإلكتروني غير صحيح';
    }
    
    // if (!empty($complainant_phone) && !isValidSaudiPhone($complainant_phone)) {
    //     $errors[] = 'رقم الهاتف غير صحيح';
    // }
    
    if (empty($errors)) {
        // إعداد البيانات للإدراج
        $complaint_data = [
            'title' => $title,
            'description' => $description,
            'region_id' => $region_id,
            'activity_type_id' => $activity_type_id,
            'complaint_date' => convertISOToMySQLDateTime($_POST['complaint_date']),
            'status' => 'جديد',
            'priority' => $priority,
            'source' => $source,
            'complainant_name' => $complainant_name,
            'complainant_phone' => $complainant_phone,
            'complainant_email' => $complainant_email,
            'business_name' => $business_name,
            'business_address' => $business_address,
          
        ];
        
        // إدراج البلاغ
        $complaint_id = $database->insert('complaints', $complaint_data);
        
        if ($complaint_id) {
            // تسجيل الإجراء
            $action_data = [
                'complaint_id' => $complaint_id,
                'user_id' => $_SESSION['user_id'],
                'action_type' => 'تم الإنشاء',
                'description' => 'تم إنشاء البلاغ بواسطة ' . $_SESSION['full_name']
            ];
            
            $database->insert('complaint_actions', $action_data);
            
            // تسجيل النشاط
            logUserActivity('إضافة بلاغ', "تم إضافة بلاغ جديد برقم #$complaint_id");
            
            $success_message = "تم إضافة البلاغ بنجاح برقم #$complaint_id";
        } else {
            $error_message = 'فشل في إضافة البلاغ. يرجى المحاولة مرة أخرى.';
        }
    } else {
        $error_message = implode('<br>', $errors);
    }
}

// الحصول على قوائم البيانات
$regions = $database->fetchAll("SELECT id, name FROM regions ORDER BY name");
$activities = $database->fetchAll("SELECT id, name FROM activity_types ORDER BY name");

$page_title = 'إضافة بلاغ جديد';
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
    
    <style>
        .form-section {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 2rem;
            overflow: hidden;
        }
        
        .form-section-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 1.5rem;
            margin: 0;
            font-weight: 600;
        }
        
        .form-section-body {
            padding: 1.5rem;
        }
        
        .form-floating > .form-control,
        .form-floating > .form-select {
            border: 2px solid #e9ecef;
            border-radius: 10px;
        }
        
        .form-floating > .form-control:focus,
        .form-floating > .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 0.8rem 2rem;
            font-weight: 600;
            color: white;
            transition: all 0.3s ease;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
        
        .required-field::after {
            content: ' *';
            color: #dc3545;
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
                        <h2><i class="bi bi-plus-circle me-2"></i><?php echo $page_title; ?></h2>
                    </div>
                    <div>
                        <a href="complaints.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-right me-2"></i>العودة للقائمة
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- رسائل الخطأ والنجاح -->
        <?php if ($error_message): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <?php echo $error_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if ($success_message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?php echo $success_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- نموذج إضافة البلاغ -->
        <form method="POST" action="" id="complaintForm" novalidate>
            <input type="hidden" name="csrf_token" >
            
            <div class="row">
                <div class="col-lg-8">
                    <!-- معلومات البلاغ الأساسية -->
                    <div class="form-section">
                        <h5 class="form-section-header">
                            <i class="bi bi-file-text me-2"></i>معلومات البلاغ الأساسية
                        </h5>
                        <div class="form-section-body">
                            <div class="row">
                                <div class="col-12 mb-3">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="title" name="title" 
                                               placeholder="عنوان البلاغ" required maxlength="200">
                                        <label for="title" class="required-field">عنوان البلاغ</label>
                                    </div>
                                </div>
                                
                                <div class="col-12 mb-3">
                                    <div class="form-floating">
                                        <textarea class="form-control" id="description" name="description" 
                                                  placeholder="وصف تفصيلي للبلاغ" required style="height: 120px;"></textarea>
                                        <label for="description" class="required-field">وصف البلاغ</label>
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <div class="form-floating">
                                        <select class="form-select" id="region_id" name="region_id" required>
                                            <option value="">اختر المنطقة</option>
                                            <?php foreach ($regions as $region): ?>
                                            <option value="<?php echo $region['id']; ?>">
                                                <?php echo $region['name']; ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <label for="region_id" class="required-field">المنطقة</label>
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <div class="form-floating">
                                        <select class="form-select" id="activity_type_id" name="activity_type_id" required>
                                            <option value="">اختر نوع النشاط</option>
                                            <?php foreach ($activities as $activity): ?>
                                            <option value="<?php echo $activity['id']; ?>">
                                                <?php echo $activity['name']; ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <label for="activity_type_id" class="required-field">نوع النشاط</label>
                                    </div>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <div class="form-floating">
                                        <select class="form-select" id="priority" name="priority" required>
                                            <option value="متوسط" selected>متوسط</option>
                                            <option value="منخفض">منخفض</option>
                                            <option value="عالي">عالي</option>
                                            <option value="عاجل">عاجل</option>
                                        </select>
                                        <label for="priority">الأولوية</label>
                                    </div>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <div class="form-floating">
                                        <select class="form-select" id="source" name="source" required>
                                            <option value="موقع ويب" selected>موقع ويب</option>
                                            <option value="هاتف">هاتف</option>
                                            <option value="بريد إلكتروني">بريد إلكتروني</option>
                                            <option value="زيارة شخصية">زيارة شخصية</option>
                                        </select>
                                        <label for="source">مصدر البلاغ</label>
                                    </div>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <div class="form-floating">
                                        <input type="datetime-local" class="form-control" id="complaint_date" 
                                               name="complaint_date" required value="<?php echo date('Y-m-d\TH:i'); ?>">
                                        <label for="complaint_date" class="required-field">تاريخ ووقت البلاغ</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- معلومات المشتكي -->
                    <div class="form-section">
                        <h5 class="form-section-header">
                            <i class="bi bi-person me-2"></i>معلومات المشتكي
                        </h5>
                        <div class="form-section-body">
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="complainant_name" 
                                               name="complainant_name" placeholder="اسم المشتكي" maxlength="100">
                                        <label for="complainant_name">اسم المشتكي</label>
                                    </div>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <div class="form-floating">
                                        <input type="tel" class="form-control" id="complainant_phone" 
                                               name="complainant_phone" placeholder="رقم الهاتف" maxlength="20">
                                        <label for="complainant_phone">رقم الهاتف</label>
                                    </div>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <div class="form-floating">
                                        <input type="email" class="form-control" id="complainant_email" 
                                               name="complainant_email" placeholder="البريد الإلكتروني" maxlength="100">
                                        <label for="complainant_email">البريد الإلكتروني</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- معلومات المنشأة -->
                    <div class="form-section">
                        <h5 class="form-section-header">
                            <i class="bi bi-building me-2"></i>معلومات المنشأة
                        </h5>
                        <div class="form-section-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="business_name" 
                                               name="business_name" placeholder="اسم المنشأة" maxlength="150">
                                        <label for="business_name">اسم المنشأة</label>
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <div class="form-floating">
                                        <textarea class="form-control" id="business_address" name="business_address" 
                                                  placeholder="عنوان المنشأة" style="height: 80px;"></textarea>
                                        <label for="business_address">عنوان المنشأة</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- الشريط الجانبي -->
                <div class="col-lg-4">
                    <div class="form-section">
                        <h5 class="form-section-header">
                            <i class="bi bi-info-circle me-2"></i>إرشادات
                        </h5>
                        <div class="form-section-body">
                            <div class="alert alert-info">
                                <h6><i class="bi bi-lightbulb me-2"></i>نصائح لإضافة بلاغ فعال:</h6>
                                <ul class="mb-0">
                                    <li>اكتب عنواناً واضحاً ومختصراً</li>
                                    <li>قدم وصفاً تفصيلياً للمشكلة</li>
                                    <li>حدد المنطقة ونوع النشاط بدقة</li>
                                    <li>اختر الأولوية المناسبة</li>
                                    <li>تأكد من صحة معلومات الاتصال</li>
                                </ul>
                            </div>
                            
                            <div class="alert alert-warning">
                                <h6><i class="bi bi-exclamation-triangle me-2"></i>تنبيه:</h6>
                                <p class="mb-0">الحقول المميزة بعلامة (*) مطلوبة ويجب ملؤها</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- أزرار الإجراءات -->
                    <div class="form-section">
                        <h5 class="form-section-header">
                            <i class="bi bi-gear me-2"></i>الإجراءات
                        </h5>
                        <div class="form-section-body">
                            <button type="submit" name="submit_complaint" class="btn btn-submit w-100 mb-3">
                                <i class="bi bi-check-circle me-2"></i>حفظ البلاغ
                            </button>
                            
                            <button type="button" class="btn btn-outline-secondary w-100 mb-3" onclick="resetForm()">
                                <i class="bi bi-arrow-clockwise me-2"></i>إعادة تعيين
                            </button>
                            
                            <a href="complaints.php" class="btn btn-outline-danger w-100">
                                <i class="bi bi-x-circle me-2"></i>إلغاء
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // تحسين تجربة المستخدم
        // document.addEventListener('DOMContentLoaded', function() {
        //     const form = document.getElementById('complaintForm');
        //     const submitBtn = form.querySelector('button[type="submit"]');
            
        //     // التحقق من صحة النموذج
        //     form.addEventListener('submit', function(e) {
        //         if (!form.checkValidity()) {
        //             e.preventDefault();
        //             e.stopPropagation();
        //         }
                
        //         form.classList.add('was-validated');
                
        //         if (form.checkValidity()) {
        //             submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>جاري الحفظ...';
        //             submitBtn.disabled = true;
        //         }
        //     });
            
        //     // تنسيق رقم الهاتف
        //     const phoneInput = document.getElementById('complainant_phone');
        //     phoneInput.addEventListener('input', function() {
        //         let value = this.value.replace(/\D/g, '');
        //         if (value.startsWith('966')) {
        //             value = '0' + value.substring(3);
        //         }
        //         if (value.length > 10) {
        //             value = value.substring(0, 10);
        //         }
        //         this.value = value;
        //     });
            
        //     // حفظ البيانات محلياً
        //     const inputs = form.querySelectorAll('input, select, textarea');
        //     inputs.forEach(input => {
        //         // استرجاع البيانات المحفوظة
        //         const savedValue = localStorage.getItem('complaint_' + input.name);
        //         if (savedValue && input.type !== 'hidden') {
        //             input.value = savedValue;
        //         }
                
        //         // حفظ البيانات عند التغيير
        //         input.addEventListener('change', function() {
        //             localStorage.setItem('complaint_' + this.name, this.value);
        //         });
        //     });
            
        //     // مسح البيانات المحفوظة عند الإرسال الناجح
        //     form.addEventListener('submit', function() {
        //         if (form.checkValidity()) {
        //             inputs.forEach(input => {
        //                 localStorage.removeItem('complaint_' + input.name);
        //             });
        //         }
        //     });
        // });
        
        // // إعادة تعيين النموذج
        // function resetForm() {
        //     if (confirm('هل أنت متأكد من إعادة تعيين جميع البيانات؟')) {
        //         document.getElementById('complaintForm').reset();
        //         document.getElementById('complaintForm').classList.remove('was-validated');
                
        //         // مسح البيانات المحفوظة
        //         const inputs = document.querySelectorAll('#complaintForm input, #complaintForm select, #complaintForm textarea');
        //         inputs.forEach(input => {
        //             localStorage.removeItem('complaint_' + input.name);
        //         });
                
        //         // إعادة تعيين التاريخ للوقت الحالي
        //         document.getElementById('complaint_date').value = new Date().toISOString().slice(0, 16);
        //     }
        // }
        
        // تحسينات إضافية
        // document.querySelectorAll('.form-control, .form-select').forEach(function(element) {
        //     element.addEventListener('focus', function() {
        //         this.parentElement.style.transform = 'translateY(-2px)';
        //     });
            
        //     element.addEventListener('blur', function() {
        //         this.parentElement.style.transform = 'translateY(0)';
        //     });
        // });
    </script>
</body>
</html>

