<?php
require 'config.php';

// Redirect helper
function redirect_back($id, $params = []) {
    $url = 'edit_document.php?id=' . urlencode($id);
    if (!empty($params)) {
        $url .= '&' . http_build_query($params);
    }
    header('Location: ' . $url);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$id = $_POST['id'] ?? 0;
$doc = $conn->query("SELECT * FROM documents WHERE id = $id")->fetch_assoc();

if (!$doc) {
    redirect_back($id, ['error' => 'وثيقة غير موجودة']);
}

// التحقق من الصلاحيات - يمكن للمالك أو المدير حذف الصورة
if ($_SESSION['role'] != 'admin' && $doc['uploaded_by'] != $_SESSION['user_id']) {
    redirect_back($id, ['error' => 'غير مصرح لك']);
}

// التحقق من وجود الملف
if (!$doc['file_path'] || !file_exists($doc['file_path'])) {
    redirect_back($id, ['error' => 'الملف غير موجود']);
}

// التحقق من أن الملف صورة
$file_extension = strtolower(pathinfo($doc['file_path'], PATHINFO_EXTENSION));
$is_image = in_array($file_extension, ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp']);

if (!$is_image) {
    redirect_back($id, ['error' => 'نوع الملف ليس صورة']);
}

// حذف الملف من الخادم
if (!@unlink($doc['file_path'])) {
    redirect_back($id, ['error' => 'فشل حذف الملف من الخادم']);
}

// تحديث قاعدة البيانات - تعيين file_path إلى null
$stmt = $conn->prepare("UPDATE documents SET file_path = NULL WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    redirect_back($id, ['msg' => 'تم حذف الصورة بنجاح']);
} else {
    redirect_back($id, ['error' => 'خطأ في تحديث قاعدة البيانات']);
}
?>