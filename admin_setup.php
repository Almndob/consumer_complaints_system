<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitizeInput($_POST['username']);
    $password = $_POST['password'];
    $full_name = sanitizeInput($_POST['full_name']);
    $email = sanitizeInput($_POST['email']);
    $role = 'admin'; // Always create an admin user from this setup page

    if (empty($username) || empty($password) || empty($full_name) || empty($email)) {
        $message = createAlert('error', 'جميع الحقول مطلوبة.');
    } else if (!isValidEmail($email)) {
        $message = createAlert('error', 'صيغة البريد الإلكتروني غير صحيحة.');
    } else {
        // التحقق مما إذا كان اسم المستخدم موجودًا بالفعل
        $existing_user = $database->fetchRow("SELECT id FROM users WHERE username = :username", ['username' => $username]);
        if ($existing_user) {
            $message = createAlert('error', 'اسم المستخدم موجود بالفعل. يرجى اختيار اسم مستخدم آخر.');
        } else {
            $hashed_password = hashPassword($password);
            $data = [
                'username' => $username,
                'password_hash' => $hashed_password,
                'full_name' => $full_name,
                'email' => $email,
                'role' => $role,
                'created_at' => date('Y-m-d H:i:s')
            ];

            if ($database->insert('users', $data)) {
                $message = createAlert('success', 'تم إنشاء حساب المشرف بنجاح. يمكنك الآن تسجيل الدخول.');
            } else {
                $message = createAlert('error', 'حدث خطأ أثناء إنشاء حساب المشرف.');
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - إعداد المشرف</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Arabic:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Noto Sans Arabic', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .setup-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            overflow: hidden;
            max-width: 600px;
            width: 100%;
            padding: 2rem;
        }
        .alert {
            border-radius: 10px;
            border: none;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <h2 class="text-center mb-4"><i class="bi bi-person-gear me-2"></i>إعداد حساب المشرف</h2>
        <?php echo $message; ?>
        <form method="POST" action="">
            <div class="mb-3">
                <label for="full_name" class="form-label">الاسم الكامل</label>
                <input type="text" class="form-control" id="full_name" name="full_name" required>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">البريد الإلكتروني</label>
                <input type="email" class="form-control" id="email" name="email" required>
            </div>
            <div class="mb-3">
                <label for="username" class="form-label">اسم المستخدم</label>
                <input type="text" class="form-control" id="username" name="username" required>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">كلمة المرور</label>
                <input type="password" class="form-control" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">إنشاء حساب المشرف</button>
        </form>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

