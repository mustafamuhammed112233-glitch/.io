<?php require 'config.php';
if (!isset($_SESSION['user_id'])) header("Location: login.php");

$docs = $conn->query("SELECT d.*, u.full_name FROM documents d LEFT JOIN users u ON d.uploaded_by = u.id WHERE DATE(d.created_at) = CURDATE() ORDER BY d.created_at DESC");

// تأكد أن فئات الوثائق موجودة في جدول التصنيفات
$distinct_cats = $conn->query("SELECT DISTINCT category FROM documents WHERE DATE(created_at) = CURDATE() AND category IS NOT NULL");
if ($distinct_cats->num_rows) {
    $ins = $conn->prepare("INSERT IGNORE INTO categories (name) VALUES (?)");
    while ($r = $distinct_cats->fetch_assoc()) {
        if ($r['category']) { $ins->bind_param("s", $r['category']); $ins->execute(); }
    }
    $ins->close();
}
?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="utf-8">
    <title>نشاط اليوم</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>
    <div class="breadcrumbs">
        <a href="index.php">الرئيسية</a>
        <span>/</span>
        <span>نشاط اليوم</span>
    </div>
    <main>
        <h2>نشاط اليوم</h2>
        <?php if ($docs->num_rows > 0): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr><th>#</th><th>رقم الوثيقة</th><th>العنوان</th><th>الفئة</th><th>التاريخ</th><th>المحمل</th><th>إجراءات</th></tr>
                    </thead>
                    <tbody>
                    <?php $i = 0; while ($d = $docs->fetch_assoc()): $i++; ?>
                        <tr>
                            <td><?php echo $i; ?></td>
                            <td><?php echo htmlspecialchars($d['document_number']); ?></td>
                            <td><?php echo htmlspecialchars($d['title']); ?></td>
                            <td><?php echo htmlspecialchars($d['category']); ?></td>
                            <td><?php echo date('Y-m-d H:i', strtotime($d['created_at'])); ?></td>
                            <td><?php echo htmlspecialchars($d['full_name'] ?? ''); ?></td>
                            <td><a href="view_document.php?id=<?php echo $d['id']; ?>">عرض</a></td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state"><h3>لا يوجد نشاط اليوم</h3></div>
        <?php endif; ?>
    </main>
</body>
</html>