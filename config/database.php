<?php
/**
 * إعدادات قاعدة البيانات
 * Database Configuration
 */

// إعدادات قاعدة البيانات
define('DB_HOST', 'localhost');
define('DB_NAME', 'consumer_complaints');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// إعدادات الجلسة
define('SESSION_TIMEOUT', 3600); // ساعة واحدة

// إعدادات الأمان
define('HASH_ALGO', 'sha256');
define('ENCRYPTION_KEY', 'your-secret-key-here-change-in-production');

// إعدادات التطبيق
define('APP_NAME', 'نظام تحليل بلاغات المستهلكين');
define('APP_VERSION', '1.0.0');
define('TIMEZONE', 'Asia/Riyadh');

// تعيين المنطقة الزمنية
date_default_timezone_set(TIMEZONE);

// فئة الاتصال بقاعدة البيانات
class Database {
    private $host = DB_HOST;
    private $db_name = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    private $charset = DB_CHARSET;
    public $conn;

    /**
     * الحصول على اتصال قاعدة البيانات
     */
    public function getConnection() {
        $this->conn = null;
        
        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=" . $this->charset;
            $this->conn = new PDO($dsn, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            
            // تعيين الترميز
            $this->conn->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
            
        } catch(PDOException $exception) {
            echo "خطأ في الاتصال: " . $exception->getMessage();
            die();
        }
        
        return $this->conn;
    }

    /**
     * إغلاق الاتصال
     */
    public function closeConnection() {
        $this->conn = null;
    }

    /**
     * تنفيذ استعلام مع معاملات آمنة
     */
    public function executeQuery($query, $params = []) {
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            return $stmt;
        } catch(PDOException $e) {
            error_log("Database Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * الحصول على صف واحد
     */
    public function fetchRow($query, $params = []) {
        $stmt = $this->executeQuery($query, $params);
        return $stmt ? $stmt->fetch() : false;
    }

    /**
     * الحصول على جميع الصفوف
     */
    public function fetchAll($query, $params = []) {
        $stmt = $this->executeQuery($query, $params);
        return $stmt ? $stmt->fetchAll() : false;
    }

    /**
     * إدراج بيانات جديدة
     */
    public function insert($table, $data) {
        $columns = implode(',', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        
        $query = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
        $stmt = $this->executeQuery($query, $data);
        
        return $stmt ? $this->conn->lastInsertId() : false;
    }

    /**
     * تحديث البيانات
     */
    public function update($table, $data, $where, $whereParams = []) {
        $setClause = [];
        foreach($data as $key => $value) {
            $setClause[] = "{$key} = :{$key}";
        }
        $setClause = implode(', ', $setClause);
        
        $query = "UPDATE {$table} SET {$setClause} WHERE {$where}";
        $params = array_merge($data, $whereParams);
        
        return $this->executeQuery($query, $params);
    }

    /**
     * حذف البيانات
     */
    public function delete($table, $where, $params = []) {
        $query = "DELETE FROM {$table} WHERE {$where}";
        return $this->executeQuery($query, $params);
    }

    /**
     * عد الصفوف
     */
    public function count($table, $where = '1=1', $params = []) {
        $query = "SELECT COUNT(*) as count FROM {$table} WHERE {$where}";
        $result = $this->fetchRow($query, $params);
        return $result ? $result['count'] : 0;
    }
}

// إنشاء مثيل عام لقاعدة البيانات
$database = new Database();
$db = $database->getConnection();

if (!$db) {
    die('فشل في الاتصال بقاعدة البيانات');
}
?>

