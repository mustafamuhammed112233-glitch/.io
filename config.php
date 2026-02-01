<?php
// إعدادات الجلسات لدعم عدة مستخدمين
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // ضع 1 إذا كنت تستخدم HTTPS
ini_set('session.gc_maxlifetime', 3600); // 1 ساعة

$host = 'localhost';
$dbname = 'e_archiving_db';
$username = 'root';
$password = '';
$conn = new mysqli($host, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);
$conn->set_charset("utf8mb4");

$category_labels = [
    'كتب رسمية' => '📘 كتب رسمية',
    'معاملات' => '📋 معاملات',
    'قرارات' => '📜 قرارات',
    'تقارير' => '📊 تقارير',
    'أخرى' => '📁 أخرى'
];

// التحقق من التصنيف
$conn->query("CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) UNIQUE NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$seed_stmt = $conn->prepare("INSERT IGNORE INTO categories (name) VALUES (?)");
foreach (array_keys($category_labels) as $cn) {
    $seed_stmt->bind_param("s", $cn);
    $seed_stmt->execute();
}
$seed_stmt->close();

// بدء الجلسة
if (session_status() === PHP_SESSION_NONE) {
session_start();
}

require_once 'functions.php';

// تحديث نشاط المستخدم
if (isset($_SESSION['user_id'])) {
    updateUserActivity();
}
?>
