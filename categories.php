<?php require 'config.php';
requirePermission('can_view');

$selected = $_GET['category'] ?? '';

/* Add-category feature removed. */

$cats = $conn->query("SELECT c.name AS category, COALESCE(d.cnt,0) as cnt FROM categories c LEFT JOIN (SELECT category, COUNT(*) as cnt FROM documents GROUP BY category) d ON c.name = d.category ORDER BY d.cnt DESC, c.name ASC");

// اجمع عدادات التصنيفات من قاعدة البيانات ثم أضف التصنيفات الافتراضية إذا لم تكن موجودة
$cat_counts = [];
if ($cats->num_rows) {
    while ($c = $cats->fetch_assoc()) {
        if ($c['category']) $cat_counts[$c['category']] = (int)$c['cnt'];
    }
}
$all_cats = array_values(array_unique(array_merge(array_keys($category_labels), array_keys($cat_counts))));


?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>التصنيفات</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>
    <main>
        <div style="display:flex; justify-content:space-between; align-items:center; gap:12px;">
            <h2>التصنيفات</h2>
            <div style="display:flex; gap:10px; align-items:center;">
                <!-- Add-category input and button removed -->
                <a href="add_document.php" class="btn">➕ إضافة وثيقة</a>
            </div>
        </div>

        <div style="margin-top:18px;">
            <table>
                <thead>
                    <tr><th>التصنيف</th><th>عدد الوثائق</th><th>عرض</th></tr>
                </thead>
                <tbody>
                <?php foreach ($all_cats as $cat_name): ?>
                    <tr>
                        <td title="<?php echo htmlspecialchars($cat_name); ?>"><?php echo htmlspecialchars($category_labels[$cat_name] ?? $cat_name); ?></td>
                        <td><?php echo isset($cat_counts[$cat_name]) ? (int)$cat_counts[$cat_name] : 0; ?></td>
                        <td><a href="library.php?category=<?php echo urlencode($cat_name); ?>">عرض الوثائق</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>
