<?php require 'config.php';
if (!isset($_SESSION['user_id'])) header("Location: login.php");
$id = $_GET['id'] ?? 0;
$doc = $conn->query("SELECT d.*, u.full_name FROM documents d LEFT JOIN users u ON d.uploaded_by = u.id WHERE d.id = $id")->fetch_assoc();
if (!$doc) header("Location: index.php");

// التحقق من وجود عمود document_date
$check_column = $conn->query("SHOW COLUMNS FROM documents LIKE 'document_date'");
$has_document_date = $check_column->num_rows > 0;
?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="UTF-8">
    <title>عرض الوثيقة</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>
    <main>
        <?php
        if (isset($_GET['msg'])) echo "<div class='toast' style='border-right-color: var(--success);'><strong>✓</strong> " . htmlspecialchars($_GET['msg']) . "</div>";
        ?>
        <div class="document-view">
            <h2><?php echo htmlspecialchars($doc['title']); ?></h2>
            <div class="info-grid">
                <div class="info-item">
                    <strong>🔢 رقم الوثيقة الأكاديمي</strong>
                    <span><?php echo htmlspecialchars($doc['document_number']); ?></span>
                </div>
                <div class="info-item">
                    <strong>🏷️ التصنيف الأكاديمي</strong>
                    <span class="badge badge-primary"><?php echo htmlspecialchars($doc['category']); ?></span>
                </div>
                <?php if ($has_document_date && !empty($doc['document_date'])): ?>
                <div class="info-item">
                    <strong>📅 تاريخ الإصدار الرسمي</strong>
                    <span><?php echo date('Y-m-d', strtotime($doc['document_date'])); ?></span>
                </div>
                <?php endif; ?>
                <div class="info-item">
                    <strong>📚 تاريخ الأرشفة</strong>
                    <span><?php echo date('Y-m-d H:i', strtotime($doc['created_at'])); ?></span>
                </div>
                <div class="info-item">
                    <strong>👨‍🎓 المسؤول الأكاديمي</strong>
                    <span><?php echo htmlspecialchars($doc['full_name'] ?? 'إدارة الجامعة'); ?></span>
                </div>
            </div>
            <?php if ($doc['description']): ?>
            <div style="background: var(--light); padding: 20px; border-radius: var(--radius); margin: 20px 0;">
                <strong style="display: block; margin-bottom: 10px; color: var(--gray);">📄 الوصف</strong>
                <p style="margin: 0; line-height: 1.8;"><?php echo nl2br(htmlspecialchars($doc['description'])); ?></p>
            </div>
            <?php endif; ?>
            <?php if ($doc['file_path'] && file_exists($doc['file_path'])): ?>
            <?php
            $file_extension = strtolower(pathinfo($doc['file_path'], PATHINFO_EXTENSION));
            $is_image = in_array($file_extension, ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp']);
            ?>

            <?php if ($is_image): ?>
            <div class="document-image-preview">
                <img src="<?php echo htmlspecialchars($doc['file_path']); ?>" alt="صورة الوثيقة" onclick="openModal(this.src, '<?php echo htmlspecialchars($doc['title']); ?>')">
                <div class="image-caption">انقر على الصورة للتكبير</div>
            </div>
            <?php endif; ?>

            <div style="text-align: center; margin-top: 30px;">
                <a href="<?php echo htmlspecialchars($doc['file_path']); ?>" target="_blank" class="btn btn-primary">⬇️ تحميل الملف</a>
            </div>
            <?php endif; ?>
        </div>

        <!-- Modal لعرض الصورة -->
        <div id="imageModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 id="modalTitle">صورة الوثيقة</h3>
                    <span class="close" onclick="closeModal()">&times;</span>
                </div>
                <div class="modal-body">
                    <img id="modalImage" src="" alt="صورة الوثيقة">
                </div>
            </div>
        </div>

    </main>
    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
