<?php
// دوال التحقق من الصلاحيات وإدارة الجلسات

// تحديث نشاط المستخدم
function updateUserActivity() {
    global $conn;
    if (!isset($_SESSION['user_id'])) return;
    
    // التحقق من وجود جدول active_sessions
    $table_check = $conn->query("SHOW TABLES LIKE 'active_sessions'");
    if ($table_check->num_rows == 0) {
        // إنشاء الجدول إذا لم يكن موجوداً
        $conn->query("CREATE TABLE IF NOT EXISTS active_sessions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            session_id VARCHAR(255) NOT NULL,
            ip_address VARCHAR(45),
            user_agent TEXT,
            last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_id (user_id),
            INDEX idx_session_id (session_id),
            INDEX idx_last_activity (last_activity)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    
    $session_id = session_id();
    $user_id = $_SESSION['user_id'];
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    try {
        // التحقق من وجود الجلسة
        $stmt = $conn->prepare("SELECT id FROM active_sessions WHERE session_id = ? AND user_id = ?");
        if ($stmt) {
            $stmt->bind_param("si", $session_id, $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                // تحديث آخر نشاط
                $stmt = $conn->prepare("UPDATE active_sessions SET last_activity = NOW() WHERE session_id = ? AND user_id = ?");
                if ($stmt) {
                    $stmt->bind_param("si", $session_id, $user_id);
                    $stmt->execute();
                }
            } else {
                // إضافة جلسة جديدة
                $stmt = $conn->prepare("INSERT INTO active_sessions (user_id, session_id, ip_address, user_agent) VALUES (?, ?, ?, ?)");
                if ($stmt) {
                    $stmt->bind_param("isss", $user_id, $session_id, $ip_address, $user_agent);
                    $stmt->execute();
                }
            }
        }
    } catch (Exception $e) {
        // تجاهل الأخطاء في حالة عدم وجود الجدول
    }
}

// حذف الجلسات المنتهية (أكثر من ساعة بدون نشاط)
function cleanupExpiredSessions() {
    global $conn;
    $table_check = $conn->query("SHOW TABLES LIKE 'active_sessions'");
    if ($table_check->num_rows > 0) {
        $conn->query("DELETE FROM active_sessions WHERE last_activity < DATE_SUB(NOW(), INTERVAL 1 HOUR)");
    }
}

// الحصول على عدد المستخدمين النشطين
function getActiveUsersCount() {
    global $conn;
    cleanupExpiredSessions();
    $table_check = $conn->query("SHOW TABLES LIKE 'active_sessions'");
    if ($table_check->num_rows == 0) {
        return 0;
    }
    $result = $conn->query("SELECT COUNT(DISTINCT user_id) as count FROM active_sessions WHERE last_activity > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
    return $result ? ($result->fetch_assoc()['count'] ?? 0) : 0;
}

// الحصول على قائمة المستخدمين النشطين
function getActiveUsers() {
    global $conn;
    cleanupExpiredSessions();
    $table_check = $conn->query("SHOW TABLES LIKE 'active_sessions'");
    if ($table_check->num_rows == 0) {
        return $conn->query("SELECT 0 as id");
    }
    return $conn->query("
        SELECT DISTINCT u.id, u.username, u.full_name, u.role, 
               MAX(s.last_activity) as last_activity,
               COUNT(s.id) as session_count
        FROM users u
        INNER JOIN active_sessions s ON u.id = s.user_id
        WHERE s.last_activity > DATE_SUB(NOW(), INTERVAL 15 MINUTE)
        GROUP BY u.id, u.username, u.full_name, u.role
        ORDER BY last_activity DESC
    ");
}

// حذف جلسة المستخدم
function removeUserSession($session_id = null) {
    global $conn;
    $table_check = $conn->query("SHOW TABLES LIKE 'active_sessions'");
    if ($table_check->num_rows == 0) {
        return;
    }
    if ($session_id === null) {
        $session_id = session_id();
    }
    $conn->query("DELETE FROM active_sessions WHERE session_id = '$session_id'");
}

function hasPermission($permission) {
    if (!isset($_SESSION['user_id'])) return false;
    if ($_SESSION['role'] == 'admin') return true; // المدير لديه جميع الصلاحيات
    
    $permissions = [
        'can_view' => $_SESSION['can_view'] ?? 0,
        'can_add' => $_SESSION['can_add'] ?? 0,
        'can_edit' => $_SESSION['can_edit'] ?? 0,
        'can_delete' => $_SESSION['can_delete'] ?? 0,
        'can_manage_users' => $_SESSION['can_manage_users'] ?? 0
    ];
    
    return isset($permissions[$permission]) && $permissions[$permission] == 1;
}

function canViewDocuments() {
    return hasPermission('can_view');
}

function canAddDocuments() {
    return hasPermission('can_add');
}

function canEditDocuments() {
    return hasPermission('can_edit');
}

function canDeleteDocuments() {
    return hasPermission('can_delete');
}

function canManageUsers() {
    return hasPermission('can_manage_users');
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
}

function requirePermission($permission, $redirect = 'index.php') {
    if (!hasPermission($permission)) {
        header("Location: $redirect?error=ليس لديك صلاحية للوصول إلى هذه الصفحة");
        exit;
    }
}

function requireLogin($redirect = 'login.php') {
    if (!isset($_SESSION['user_id'])) {
        header("Location: $redirect");
        exit;
    }
}

function canDeleteDocument($document_user_id) {
    // يمكن حذف الوثيقة إذا كان المستخدم هو من أضافها أو لديه صلاحية حذف أو مدير
    return isAdmin() || 
           canDeleteDocuments() || 
           (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $document_user_id);
}

function canEditDocument($document_user_id) {
    // يمكن تعديل الوثيقة إذا كان المستخدم هو من أضافها أو لديه صلاحية تعديل أو مدير
    return isAdmin() || 
           canEditDocuments() || 
           (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $document_user_id);
}
?>
