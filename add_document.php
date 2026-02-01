<?php require 'config.php';
if (!isset($_SESSION['user_id'])) header("Location: login.php");
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'] ?? '';
    $doc_num = $_POST['document_number'];
    $cat = $_POST['category'] ?? '';
    $desc = $_POST['description'];
    $doc_date = $_POST['document_date'] ?? null;
    $file = $_FILES['file'];
    $file_path = '';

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
    }

    // التحقق من وجود عمود document_date
    $check_column = $conn->query("SHOW COLUMNS FROM documents LIKE 'document_date'");
    if ($check_column->num_rows > 0) {
        $stmt = $conn->prepare("INSERT INTO documents (title, document_number, category, description, document_date, file_path, uploaded_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssi", $title, $doc_num, $cat, $desc, $doc_date, $file_path, $_SESSION['user_id']);
    } else {
        $stmt = $conn->prepare("INSERT INTO documents (title, document_number, category, description, file_path, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssi", $title, $doc_num, $cat, $desc, $file_path, $_SESSION['user_id']);
    }
    if ($stmt->execute()) {
        header("Location: index.php?msg=تمت الإضافة بنجاح");
    } else $error = "خطأ في الإضافة";
}

// احضار التصنيفات الموجودة لعرضها في النموذج
$cats = $conn->query("SELECT DISTINCT category FROM documents ORDER BY category ASC");
?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="UTF-8">
    <title>إضافة وثيقة</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>
    <div class="breadcrumbs">
        <a href="index.php">الرئيسية</a>
        <span>/</span>
        <a href="index.php">الوثائق</a>
        <span>/</span>
        <span>إضافة وثيقة</span>
    </div>
    <main>
        <?php 
        if (isset($error)) echo "<p class='error'>$error</p>"; 
        if (isset($_GET['msg'])) echo "<div class='toast' style='border-right-color: var(--success);'><strong>✓</strong> " . htmlspecialchars($_GET['msg']) . "</div>";
        ?>
        <form method="POST" enctype="multipart/form-data" class="form">
            <h3>📄 إضافة وثيقة جديدة</h3>
            <div class="form-group">
                <label>📃 عنوان الوثيقة</label>
                <input type="text" name="title" placeholder="أدخل عنوان الوثيقة" required>
            </div>
            <div class="form-group">
                <label>📂 الفئة</label>
                <select name="category" required>
                    <option value="">اختر الفئة</option>
                    <option value="كتب رسمية">📘 كتب رسمية</option>
                    <option value="معاملات">📋 معاملات</option>
                    <option value="قرارات">📜 قرارات</option>
                    <option value="تقارير">📊 تقارير</option>
                    <option value="أخرى">📁 أخرى</option>
                    <?php if (isset($cats)) { $cats->data_seek(0); while ($c = $cats->fetch_assoc()) {
                        // تجنّب تكرار القيم الافتراضية
                        if (in_array($c['category'], ['كتب رسمية','معاملات','قرارات','تقارير','أخرى'])) continue;
                        echo "<option value='".htmlspecialchars(
                        $c['category'])."'>".htmlspecialchars($c['category'])."</option>";
                    }} ?>
                </select>
            </div>
            <div class="form-group">
                <label>🔢 رقم الوثيقة</label>
                <input type="text" name="document_number" placeholder="أدخل رقم الوثيقة" required>
            </div>
            <div class="form-group">
                <label>📅 تاريخ الوثيقة</label>
                <input type="date" name="document_date" placeholder="تاريخ الوثيقة" style="padding: 14px 18px;">
            </div>
            <div class="form-group">
                <label>📄 الوصف (اختياري)</label>
                <textarea name="description" placeholder="أدخل وصف الوثيقة"></textarea>
            </div>
            <div class="form-group">
                <label>📎 الملف </label>
                <input type="file" name="file" id="file_input" accept=".pdf,.doc,.docx,.jpg,.png" style="padding: 10px;">
                <small style="color: var(--gray); display: block; margin-top: 5px;">يمكن رفع ملفات PDF, DOC, DOCX, JPG, PNG</small>
                <div id="ocr_status" style="margin-top: 10px; color: var(--primary);"></div>
            </div>
            <button type="submit" class="btn btn-primary"> إضافة الوثيقة✅</button>
        </form> 
    </main>
    <?php include __DIR__ . '/includes/footer.php'; ?>
    <script>
        document.getElementById('file_input').addEventListener('change', function() {
            const file = this.files[0];
            if (!file) return;
            const ext = file.name.split('.').pop().toLowerCase();
            if (!['jpg', 'jpeg', 'png'].includes(ext)) return;
            const statusDiv = document.getElementById('ocr_status');
            statusDiv.textContent = 'جاري استخراج النص من الصورة...';
            const formData = new FormData();
            formData.append('file', file);
            fetch('ocr_process.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    statusDiv.textContent = 'خطأ: ' + data.error;
                } else {
                    if (data.document_number) {
                        document.querySelector('input[name="document_number"]').value = data.document_number;
                    }
                    if (data.document_date) {
                        document.querySelector('input[name="document_date"]').value = data.document_date;
                    }
                    statusDiv.textContent = 'تم استخراج المعلومات تلقائياً.';
                }
            })
            .catch(error => {
                document.getElementById('ocr_status').textContent = 'خطأ في الاتصال.';
                console.error('Error:', error);
            });
        });
    </script>
</body>
</html>
