<?php
// Shared header include - expects `config.php` already required by the including page
?>
<header>
    <div class="header-top">
        <h1>   نظام الأرشفة الإلكتروني </h1>
        <div>
            <?php if (function_exists('canManageUsers') && canManageUsers()): ?>
            <a href="active_users.php">المستخدمون النشطون</a>
            <?php endif; ?>
            <a href="logout.php">تسجيل الخروج</a>
        </div>
    </div>
    <nav>
        <a href="index.php"><span class="nav-icon">🏛️</span><span class="nav-text">الرئيسية</span></a>
        <?php if (function_exists('canAddDocuments') && canAddDocuments()): ?><a href="add_document.php"><span class="nav-icon">📄</span><span class="nav-text">إضافة وثيقة</span></a><?php endif; ?>
        <?php if (function_exists('canManageUsers') && canManageUsers()): ?><a href="users.php"><span class="nav-icon">👨‍🎓</span><span class="nav-text">إدارة المستخدمين</span></a><?php endif; ?>
    </nav>
</header>
