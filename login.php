<?php require 'config.php';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user = $_POST['username'];
    $pass = $_POST['password'];
    
    // التحقق من وجود الأعمدة الجديدة
    $check_columns = $conn->query("SHOW COLUMNS FROM users LIKE 'can_view'");
    $has_new_columns = $check_columns->num_rows > 0;
    
    if ($has_new_columns) {
        $stmt = $conn->prepare("SELECT id, username, password, full_name, role, can_view, can_add, can_edit, can_delete, can_manage_users, status FROM users WHERE username = ?");
    } else {
    $stmt = $conn->prepare("SELECT id, username, password, full_name, role FROM users WHERE username = ?");
    }
    
    $stmt->bind_param("s", $user);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    if ($row && password_verify($pass, $row['password'])) {
        // التحقق من حالة المستخدم
        if ($has_new_columns && isset($row['status']) && $row['status'] == 'inactive') {
            $error = "حسابك معطل. يرجى الاتصال بالمدير";
        } else {
            // تسجيل معلومات الجلسة
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['username'] = $row['username'];
        $_SESSION['full_name'] = $row['full_name'];
        $_SESSION['role'] = $row['role'];
            
            // تعيين الصلاحيات (إذا كانت موجودة أو القيم الافتراضية)
            if ($has_new_columns) {
                $_SESSION['can_view'] = $row['can_view'] ?? 1;
                $_SESSION['can_add'] = $row['can_add'] ?? ($row['role'] == 'admin' ? 1 : 0);
                $_SESSION['can_edit'] = $row['can_edit'] ?? ($row['role'] == 'admin' ? 1 : 0);
                $_SESSION['can_delete'] = $row['can_delete'] ?? ($row['role'] == 'admin' ? 1 : 0);
                $_SESSION['can_manage_users'] = $row['can_manage_users'] ?? ($row['role'] == 'admin' ? 1 : 0);
            } else {
                // القيم الافتراضية للمستخدمين القدامى
                $_SESSION['can_view'] = 1;
                $_SESSION['can_add'] = $row['role'] == 'admin' ? 1 : 0;
                $_SESSION['can_edit'] = $row['role'] == 'admin' ? 1 : 0;
                $_SESSION['can_delete'] = $row['role'] == 'admin' ? 1 : 0;
                $_SESSION['can_manage_users'] = $row['role'] == 'admin' ? 1 : 0;
            }
            
            $_SESSION['login_time'] = time();
            
            // إضافة الجلسة إلى قاعدة البيانات (إذا كان الجدول موجوداً)
            if (function_exists('updateUserActivity')) {
                updateUserActivity();
            }
            
        header("Location: index.php");
            exit;
        }
    } else $error = "اسم المستخدم أو كلمة المرور غير صحيحة";
}
?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="UTF-8">
    <title>تسجيل الدخول - نظام الأرشفة</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-body">
    <div class="login-container">
        <h1>📁 نظام الأرشفة الإلكتروني</h1>
        <?php 
        // التحقق من وجود الأعمدة الجديدة
        $check_columns = $conn->query("SHOW COLUMNS FROM users LIKE 'can_view'");
        if ($check_columns->num_rows == 0) {
            echo "<div style='background: #fff3cd; border: 1px solid #ffc107; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>
                <strong>⚠️ تنبيه:</strong> يرجى تحديث قاعدة البيانات أولاً.
                <br><a href='update_database.php' style='color: #667eea; font-weight: bold;'>اضغط هنا لتحديث قاعدة البيانات</a>
            </div>";
        }
        if (isset($error)) echo "<p class='error'>$error</p>"; 
        ?>
        <form method="POST">
            <input type="text" name="username" placeholder=" اسم المستخدم" required autofocus>
            <input type="password" name="password" placeholder=" كلمة المرور" required>
            <button type="submit" class="btn btn-primary"> تسجيل الدخول</button>
        </form>
    </div>
</body>
</html>
