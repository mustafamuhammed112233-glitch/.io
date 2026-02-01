<?php
require 'config.php';

// 1. كلمة المرور الجديدة التي تريدها
$new_password = "password"; 

// 2. تشفير كلمة المرور
$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

// 3. تحديث قاعدة البيانات
$sql = "UPDATE users SET password = ? WHERE username = 'admin'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $hashed_password);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo "✅ تم تحديث كلمة مرور الأدمن بنجاح. كلمة المرور هي: " . $new_password;
    } else {
        echo "⚠️ لم يتم التحديث. ربما المستخدم 'admin' غير موجود في قاعدة البيانات.";
        // محاولة إنشاء المستخدم إذا لم يكن موجوداً
        echo "<br>جاري محاولة إنشاء المستخدم...";
        $insert = "INSERT INTO users (username, password, full_name, role, can_view, can_add, can_edit, can_delete, can_manage_users) VALUES 
        ('admin', '$hashed_password', 'مدير النظام', 'admin', 1, 1, 1, 1, 1)";
        if ($conn->query($insert)) {
            echo "<br>✅ تم إنشاء حساب الأدمن بنجاح.";
        } else {
            echo "<br>❌ فشل الإنشاء: " . $conn->error;
        }
    }
} else {
    echo "❌ حدث خطأ في الاستعلام: " . $conn->error;
}
?>