<?php require 'config.php';
if (!isset($_SESSION['user_id'])) header("Location: login.php");
$search = $_GET['search'] ?? '';
$cat = $_GET['category'] ?? '';
$doc_date = $_GET['document_date'] ?? '';
$view = $_GET['view'] ?? 'table';

// التحقق من وجود عمود document_date
$check_column = $conn->query("SHOW COLUMNS FROM documents LIKE 'document_date'");
$has_document_date = $check_column->num_rows > 0;

$where = "1=1";
if ($search) $where .= " AND (title LIKE '%$search%' OR document_number LIKE '%$search%')";
if ($cat) $where .= " AND category = '$cat'";
if ($doc_date && $has_document_date) $where .= " AND DATE(document_date) = '$doc_date'";
$docs = $conn->query("SELECT d.*, u.full_name FROM documents d LEFT JOIN users u ON d.uploaded_by = u.id WHERE $where ORDER BY d.created_at DESC");
$cats = $conn->query("SELECT DISTINCT category FROM documents");
// اتحاد بين التصنيفات الافتراضية لتطبيق وبعض التصنيفات الموجودة في قاعدة البيانات
$db_categories = [];
if ($cats->num_rows) {
    $cats->data_seek(0);
    while ($r = $cats->fetch_assoc()) {
        if ($r['category']) $db_categories[] = $r['category'];
    }
}
$all_categories = array_values(array_unique(array_merge(array_keys($category_labels), $db_categories)));
$total_cats = $conn->query("SELECT COUNT(DISTINCT category) as total FROM documents")->fetch_assoc()['total'];

?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - نظام الأرشفة</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>
    <div class="breadcrumbs">
        <a href="index.php">الرئيسية</a>
        <span>/</span>
        <span>الوثائق</span>
    </div>
    <main>
        <?php if (isset($_GET['msg'])): ?>
        <div class="toast" style="border-right-color: var(--success);">
            <strong>✓</strong> <?php echo htmlspecialchars($_GET['msg']); ?>
        </div>
        <script>
            setTimeout(() => document.querySelector('.toast').style.display = 'none', 5000);
        </script>
        <?php endif; ?>
      

<?php
// نشاط اليوم والأسبوع والمستخدمون النشطون
$today_docs = $conn->query("SELECT COUNT(*) as cnt FROM documents WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['cnt'];
$week_docs = $conn->query("SELECT COUNT(*) as cnt FROM documents WHERE YEARWEEK(created_at,1) = YEARWEEK(CURDATE(),1)")->fetch_assoc()['cnt'];
$active_today = $conn->query("SELECT COUNT(DISTINCT user_id) as cnt FROM active_sessions WHERE DATE(last_activity) = CURDATE()")->fetch_assoc()['cnt'];
?>

<div class="stats-grid">
    <a href="categories.php" class="stat-card-link">
        <div class="stat-card">
            <div class="stat-icon">🏷️</div>
            <h3>التصنيفات</h3>
            <div class="stat-value"><?php echo $total_cats; ?></div>
            <small>فئة</small>
        </div>
    </a>

    <a href="stats_today.php" class="stat-card-link">
    <div class="stat-card">
        <div class="stat-icon">📈</div>
        <h3>نشاط اليوم</h3>
        <div class="stat-value"><?php echo (int)$today_docs; ?></div>
        <small>رفع وثائق اليوم</small>
    </div>
    </a>

    <a href="stats_week.php" class="stat-card-link">
    <div class="stat-card">
        <div class="stat-icon">📅</div>
        <h3>الأسبوع الجاري</h3>
        <div class="stat-value"><?php echo (int)$week_docs; ?></div>
        <small>وثائق هذا الأسبوع</small>
    </div>
    </a>

    <a href="active_users.php" class="stat-card-link">
    <div class="stat-card">
        <div class="stat-icon">👥</div>
        <h3>المستخدمون النشطون</h3>
        <div class="stat-value"><?php echo (int)$active_today; ?></div>
        <small>نشاط اليوم</small>
    </div>
    </a>
</div>

      <div class="search-box">
    <form method="GET" style="display: flex; gap: 10px; align-items: center;">
        <input type="text" name="search" placeholder="🔍 ابحث عن وثيقة..." value="<?php echo htmlspecialchars($search); ?>" style="flex-grow: 1;">
    
        <select name="category" style="width: auto; padding: 10px;">
            <option value="">كل التصنيفات</option>
            <?php 
            foreach ($all_categories as $val) {
                $label = $category_labels[$val] ?? $val;
                $selected = ($cat == $val) ? 'selected' : '';
                echo "<option value='".htmlspecialchars($val)."' $selected>".htmlspecialchars($label)."</option>";
            }
            ?>
        </select>
        <a href="categories.php" class="clear-btn" style="padding:8px 10px; margin-left:6px; text-decoration:none;">➕ إدارة التصنيفات</a> 
        
        <button type="submit" style="width: auto; padding: 0 20px;">🔍 بحث</button>
        
        <?php if ($search || $cat || $doc_date): ?>
        <a href="index.php" class="clear-btn">🧹 مسح</a>
        <?php endif; ?>
    </form>
</div>

        <div class="view-controls">
            <div class="view-toggle">
                <button class="<?php echo $view == 'table' ? 'active' : ''; ?>" onclick="setView('table')" title="عرض الجدول"> الجدول</button>
                <button class="<?php echo $view == 'cards' ? 'active' : ''; ?>" onclick="setView('cards')" title="عرض البطاقات"> البطاقات</button>
            </div>
            <div class="results-count">
                <span class="results-label">عدد النتائج:</span>
                <span class="results-number"><?php echo $docs->num_rows; ?></span>
            </div>
        </div>
        
        <?php if ($docs->num_rows > 0): ?>
        <div class="quick-actions">
            <a href="add_document.php" class="quick-action-btn">📝 إضافة وثيقة جديدة</a>
            <a href="index.php?view=<?php echo $view; ?>" class="quick-action-btn">🔄 تحديث</a>
            <?php if ($search || $cat || $doc_date): ?>
            <a href="index.php" class="quick-action-btn">🧹 مسح الفلاتر</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if ($view == 'cards'): ?>
        <div class="cards-grid" id="cards-view">
            <?php
            $docs->data_seek(0);
            if ($docs->num_rows > 0):
                $cardIndex = 0;
                while ($doc = $docs->fetch_assoc()):
            ?>
            <div class="document-card" style="animation-delay: <?php echo $cardIndex * 0.07; ?>s;">
                <div class="document-card-header">
                    <h3 class="document-card-title"><?php echo htmlspecialchars($doc['title']); ?></h3>
                    <span class="document-card-number">#<?php echo htmlspecialchars($doc['document_number']); ?></span>
                </div>
                <div class="document-card-body">
                    <span class="document-card-category badge badge-primary"><?php echo htmlspecialchars($doc['category']); ?></span>
                    <?php if ($doc['description']): ?>
                    <p class="document-card-description"><?php echo htmlspecialchars($doc['description']); ?></p>
                    <?php endif; ?>
                </div>
                <div class="document-card-footer">
                <div class="document-card-meta">
                    <?php if ($has_document_date && !empty($doc['document_date'])): ?>
                    <span>📅 تاريخ الإصدار: <?php echo date('Y-m-d', strtotime($doc['document_date'])); ?></span>
                    <?php endif; ?>
                    <span>تاريخ الأرشفة: <?php echo date('Y-m-d', strtotime($doc['created_at'])); ?></span>
                    <span>👨‍🎓 المسؤول: <?php echo htmlspecialchars($doc['full_name'] ?? 'إدارة الجامعة'); ?></span>
                </div>
                    <div class="document-card-actions">
                        <a href="view_document.php?id=<?php echo $doc['id']; ?>" class="btn-view">📖 عرض</a>
                        <?php if ($_SESSION['role'] == 'admin' || $doc['uploaded_by'] == $_SESSION['user_id']): ?>
                        <a href="delete_document.php?id=<?php echo $doc['id']; ?>" class="btn-delete" onclick="return confirm('⚠️ هل أنت متأكد من حذف هذه الوثيقة؟\n\nسيتم حذف الملف نهائياً ولن يمكن استرداده.')">🗑️ حذف</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php $cardIndex++; endwhile; ?>
            <?php else: ?>
            <div class="empty-state">
                <h3>لا توجد وثائق</h3>
                <p>ابدأ بإضافة وثيقة جديدة</p>
            </div>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="table-container" id="table-view">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>رقم الوثيقة</th>
                        <th>العنوان</th>
                        <th>الفئة</th>
                        <th>التاريخ</th>
                        <th>المضيف</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $count = 0;
                    $rowIndex = 0;
                    $docs->data_seek(0);
                    if ($docs->num_rows > 0):
                        while ($doc = $docs->fetch_assoc()):
                            $count++;
                    ?>
                    <tr style="animation-delay: <?php echo $rowIndex * 0.04; ?>s;">
                        <td><?php echo $count; ?></td>
                        <td><strong><?php echo htmlspecialchars($doc['document_number']); ?></strong></td>
                        <td><?php echo htmlspecialchars($doc['title']); ?></td>
                        <td><span class="badge badge-primary"><?php echo htmlspecialchars($doc['category']); ?></span></td>
                        <td>
                            <?php if ($has_document_date && !empty($doc['document_date'])): ?>
                            <strong>📅 <?php echo date('Y-m-d', strtotime($doc['document_date'])); ?></strong><br>
                            <small style="color: var(--gray);"><?php echo date('Y-m-d', strtotime($doc['created_at'])); ?></small>
                            <?php else: ?>
                            <strong><?php echo date('Y-m-d', strtotime($doc['created_at'])); ?></strong>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($doc['full_name'] ?? 'إدارة الجامعة'); ?></td>
                        <td>
                            <a href="view_document.php?id=<?php echo $doc['id']; ?>">📖 عرض</a>
                            <?php if ($_SESSION['role'] == 'admin' || $doc['uploaded_by'] == $_SESSION['user_id']): ?>
                            <a href="edit_document.php?id=<?php echo $doc['id']; ?>">✏️ تعديل</a>
                            <a href="delete_document.php?id=<?php echo $doc['id']; ?>" onclick="return confirm('⚠️ هل أنت متأكد من حذف هذه الوثيقة؟\n\nسيتم حذف الملف نهائياً ولن يمكن استرداده.')">🗑️ حذف</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php $rowIndex++; endwhile; ?>
                    <?php else: ?>
                    <tr>
                        <td colspan="7" class="empty-state">
                            لا توجد وثائق متاحة حالياً
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </main>
    <script>
        function setView(view) {
            const url = new URL(window.location);
            url.searchParams.set('view', view);
            window.location = url;
        }

        // تحديث نص التاريخ عند تغييره
        const dateInput = document.getElementById('document_date');
        if (dateInput) {
            const dateLabel = dateInput.nextElementSibling;
            const dateText = dateLabel.querySelector('.date-text');

            dateInput.addEventListener('change', function() {
                if (this.value) {
                    const date = new Date(this.value);
                    const formattedDate = date.toLocaleDateString('ar-SA', {
                        year: 'numeric',
                        month: '2-digit',
                        day: '2-digit'
                    });
                    dateText.textContent = formattedDate;
                    dateText.style.color = 'var(--primary)';
                    dateText.style.fontWeight = '600';
                } else {
                    dateText.textContent = 'اختر تاريخ الوثيقة';
                    dateText.style.color = '';
                    dateText.style.fontWeight = '';
                }
            });
        }

        // Simple loading states for better UX
        document.addEventListener('DOMContentLoaded', function() {
            // Smooth scrolling for anchor links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });
        });
    </script>
</body>
</html>
