<?php
$host = 'localhost';
$username = 'root';
$password = '';
$dbname = 'e_archiving_db';

// الاتصال بدون تحديد قاعدة البيانات
$conn = new mysqli($host, $username, $password);

if ($conn->connect_error) {
    die("فشل الاتصال: " . $conn->connect_error);
}

// إنشاء قاعدة البيانات
$conn->query("CREATE DATABASE IF NOT EXISTS $dbname CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$conn->select_db($dbname);
$conn->set_charset("utf8mb4");

// إنشاء جدول المستخدمين
$conn->query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// إنشاء جدول الوثائق
$conn->query("CREATE TABLE IF NOT EXISTS documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    document_number VARCHAR(50) UNIQUE,
    category VARCHAR(100) NOT NULL,
    description TEXT,
    file_path VARCHAR(500),
    uploaded_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// إضافة الأعمدة الجديدة للمستخدمين إذا لم تكن موجودة
$conn->query("ALTER TABLE users 
    ADD COLUMN IF NOT EXISTS can_view TINYINT(1) DEFAULT 1,
    ADD COLUMN IF NOT EXISTS can_add TINYINT(1) DEFAULT 0,
    ADD COLUMN IF NOT EXISTS can_edit TINYINT(1) DEFAULT 0,
    ADD COLUMN IF NOT EXISTS can_delete TINYINT(1) DEFAULT 0,
    ADD COLUMN IF NOT EXISTS can_manage_users TINYINT(1) DEFAULT 0,
    ADD COLUMN IF NOT EXISTS status ENUM('active', 'inactive') DEFAULT 'active'");

// إنشاء جدول الجلسات النشطة
$conn->query("CREATE TABLE IF NOT EXISTS active_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_id VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_session_id (session_id),
    INDEX idx_last_activity (last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// حذف المستخدم القديم إذا كان موجوداً
$conn->query("DELETE FROM users WHERE username = 'admin'");

// إضافة المستخدم الافتراضي
$admin_pass = password_hash('password', PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT INTO users (username, password, full_name, role, can_view, can_add, can_edit, can_delete, can_manage_users) VALUES (?, ?, ?, ?, 1, 1, 1, 1, 1)");
$admin_name = 'مدير النظام';
$admin_role = 'admin';
$stmt->bind_param("ssss", $admin_user, $admin_pass, $admin_name, $admin_role);
$admin_user = 'admin';
$stmt->execute();

echo "<!DOCTYPE html>
<html dir='rtl' lang='ar'>
<head>
    <meta charset='UTF-8'>
    <title>إعداد النظام</title>
    <style>
        body { font-family: Arial; text-align: center; padding: 50px; background: #f5f5f5; }
        .success { background: #4CAF50; color: white; padding: 20px; border-radius: 5px; margin: 20px auto; max-width: 500px; }
        .info { background: #2196F3; color: white; padding: 15px; border-radius: 5px; margin: 20px auto; max-width: 500px; }
        a { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; }
    </style>
</head>
<body>
    <div class='success'>
        <h2>✓ تم إعداد النظام بنجاح!</h2>
    </div>
    <div class='info'>
        <p><strong>بيانات الدخول:</strong></p>
        <p>اسم المستخدم: <strong>admin</strong></p>
        <p>كلمة المرور: <strong>password</strong></p>
    </div>
    <a href='login.php'>الذهاب إلى صفحة تسجيل الدخول</a>
    <p style='color: red; margin-top: 20px;'><strong>مهم:</strong> احذف ملف setup.php بعد الاستخدام لأسباب أمنية!</p>
</body>
</html>";

$conn->close();
?>
