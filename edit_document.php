<?php require 'config.php';
if (!isset($_SESSION['user_id'])) header("Location: login.php");

$id = $_GET['id'] ?? 0;
$doc = $conn->query("SELECT * FROM documents WHERE id = $id")->fetch_assoc();
if (!$doc) header("Location: index.php");

// التحقق من الصلاحيات - يمكن للمالك أو المدير تعديل الوثيقة
if ($_SESSION['role'] != 'admin' && $doc['uploaded_by'] != $_SESSION['user_id']) {
    header("Location: index.php");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $doc_num = $_POST['document_number'];
    $cat = $_POST['category'];
    $desc = $_POST['description'];
    $doc_date = $_POST['document_date'] ?? null;
    $file = $_FILES['file'];
    $file_path = $doc['file_path']; // الاحتفاظ بالملف القديم إذا لم يتم تحميل جديد

    // تأكد من وجود الفئة في جدول التصنيفات (إن لم تكن موجودة)
    if (!$cat) $cat = 'أخرى';
    $cat_ins = $conn->prepare("INSERT IGNORE INTO categories (name) VALUES (?)");
    $cat_ins->bind_param("s", $cat);
    $cat_ins->execute();
    $cat_ins->close();

    if ($file['name']) {
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $file_path = 'uploads/' . time() . '_' . $file['name'];
        if (!is_dir('uploads')) mkdir('uploads', 0777, true);
        move_uploaded_file($file['tmp_name'], $file_path);

        // حذف الملف القديم إذا كان موجوداً
        if ($doc['file_path'] && file_exists($doc['file_path']) && $doc['file_path'] != $file_path) {
            unlink($doc['file_path']);
        }
    }

    // تحديث الوثيقة مع تاريخ الوثيقة
    $stmt = $conn->prepare("UPDATE documents SET title=?, document_number=?, category=?, description=?, document_date=?, file_path=? WHERE id=?");
    $stmt->bind_param("ssssssi", $title, $doc_num, $cat, $desc, $doc_date, $file_path, $id);

    if ($stmt->execute()) {
        header("Location: view_document.php?id=$id&msg=تم التعديل بنجاح");
    } else {
        $error = "خطأ في التعديل";
    }
}

// التحقق من وجود عمود document_date وإنشاؤه إذا لم يكن موجوداً
$check_column = $conn->query("SHOW COLUMNS FROM documents LIKE 'document_date'");
if ($check_column->num_rows == 0) {
    // إضافة عمود document_date إذا لم يكن موجوداً
    $conn->query("ALTER TABLE documents ADD COLUMN document_date DATE NULL");
}
$has_document_date = true;
?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="UTF-8">
    <title>تعديل وثيقة</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>
    <div class="breadcrumbs">
        <a href="index.php">الرئيسية</a>
        <span>/</span>
        <a href="index.php">الوثائق</a>
        <span>/</span>
        <a href="view_document.php?id=<?php echo $id; ?>">تفاصيل الوثيقة</a>
        <span>/</span>
        <span>تعديل الوثيقة</span>
    </div>
    <main>
        <?php
        if (isset($error)) echo "<div class='toast' style='border-right-color: var(--accent);'><strong>⚠</strong> " . htmlspecialchars($error) . "</div>";
        if (isset($_GET['msg'])) echo "<div class='toast' style='border-right-color: var(--success);'><strong>✓</strong> " . htmlspecialchars($_GET['msg']) . "</div>";
        if (isset($_GET['error'])) echo "<div class='toast' style='border-right-color: var(--accent);'><strong>⚠</strong> " . htmlspecialchars($_GET['error']) . "</div>";
        ?>
        <form method="POST" enctype="multipart/form-data" class="form">
            <h3>📝 تعديل الوثيقة</h3>
            <div class="form-group">
                <label>📝 عنوان الوثيقة</label>
                <input type="text" name="title" placeholder="أدخل عنوان الوثيقة" value="<?php echo htmlspecialchars($doc['title']); ?>" required>
            </div>
            <div class="form-group">
                <label>🔢 رقم الوثيقة</label>
                <input type="text" name="document_number" placeholder="أدخل رقم الوثيقة" value="<?php echo htmlspecialchars($doc['document_number']); ?>" required>
            </div>
            <div class="form-group">
                <label>📂 الفئة</label>
                <select name="category" required>
                    <option value="">اختر الفئة</option>
                    <option value="كتب رسمية" <?php echo ($doc['category'] == 'كتب رسمية') ? 'selected' : ''; ?>>📘 كتب رسمية</option>
                    <option value="معاملات" <?php echo ($doc['category'] == 'معاملات') ? 'selected' : ''; ?>>📋 معاملات</option>
                    <option value="قرارات" <?php echo ($doc['category'] == 'قرارات') ? 'selected' : ''; ?>>📜 قرارات</option>
                    <option value="تقارير" <?php echo ($doc['category'] == 'تقارير') ? 'selected' : ''; ?>>📊 تقارير</option>
                    <option value="أخرى" <?php echo ($doc['category'] == 'أخرى') ? 'selected' : ''; ?>>📁 أخرى</option>
                </select>
            </div>
            <div class="form-group">
                <label>📅 تاريخ الوثيقة</label>
                <input type="date" name="document_date" value="<?php echo htmlspecialchars($doc['document_date'] ?? ''); ?>" style="padding: 14px 18px;" required>
                <small style="color: var(--primary); display: block; margin-top: 5px; font-weight: 500;">📅 تاريخ إصدار الوثيقة (مطلوب)</small>
            </div>
            <div class="form-group">
                <label>📄 الوصف (اختياري)</label>
                <textarea name="description" placeholder="أدخل وصف الوثيقة"><?php echo htmlspecialchars($doc['description'] ?? ''); ?></textarea>
            </div>
            <div class="form-group">
                <label>📎 الملف (اتركه فارغاً للاحتفاظ بالملف الحالي)</label>
                <input type="file" name="file" accept=".pdf,.doc,.docx,.jpg,.png">
                <?php if ($doc['file_path'] && file_exists($doc['file_path'])): ?>
                    <div style="display:flex; align-items:center; gap:10px; margin-top:6px;">
                        <small style="color: var(--success);">📎 ملف موجود حالياً: <?php echo htmlspecialchars(basename($doc['file_path'])); ?></small>
                        <button type="button" id="delete-image-inline-btn" class="btn-delete-image" aria-label="حذف الصورة"> 🗑️ <span class="btn-text">حذف الصورة</span></button>
                    </div>
                <?php endif; ?>
                <small style="color: var(--gray); display: block; margin-top: 5px;">يمكن رفع ملفات PDF, DOC, DOCX, JPG, PNG</small>
            </div>
            <button type="submit">💾 حفظ التعديلات</button>
        </form>
        <?php if ($doc['file_path'] && file_exists($doc['file_path'])): ?>
            <!-- Hidden form (outside main form) submitted by the inline delete button -->
            <form id="delete-image-form" method="post" action="delete_image.php" style="display:none;">
                <input type="hidden" name="id" value="<?php echo $doc['id']; ?>">
            </form>
        <?php endif; ?>
    </main>
    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
