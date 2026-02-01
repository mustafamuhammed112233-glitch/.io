<?php require 'config.php';
requirePermission('can_manage_users', 'index.php');

// حذف جلسة محددة
if (isset($_GET['logout_session'])) {
    $session_id = $_GET['logout_session'];
    removeUserSession($session_id);
    header("Location: active_users.php?msg=تم تسجيل خروج الجلسة");
    exit;
}

// حذف جميع جلسات مستخدم
if (isset($_GET['logout_user'])) {
    $user_id = intval($_GET['logout_user']);
    $conn->query("DELETE FROM active_sessions WHERE user_id = $user_id");
    header("Location: active_users.php?msg=تم تسجيل خروج جميع جلسات المستخدم");
    exit;
}

$active_users = getActiveUsers();
?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المستخدمون النشطون</title>
    <link rel="stylesheet" href="style.css">
</head>
<body data-reload="30000">
    <header>
        <div class="header-top">
            <h1>👥 المستخدمون النشطون</h1>
            <div>
                <a href="index.php">🔙 العودة</a>
                <a href="logout.php">تسجيل الخروج</a>
            </div>
        </div>
        <nav>
            <a href="index.php">🏠 الرئيسية</a>
            <?php if (canAddDocuments()): ?><a href="add_document.php">➕ إضافة وثيقة</a><?php endif; ?>
            <?php if (canManageUsers()): ?><a href="users.php">👥 إدارة المستخدمين</a><?php endif; ?>
            <?php if (canManageUsers()): ?><a href="active_users.php">🟢 المستخدمون النشطون</a><?php endif; ?>
        </nav>
        <div class="breadcrumbs">
            <a href="index.php">الرئيسية</a>
            <span>/</span>
            <span>المستخدمون النشطون</span>
        </div>
    </header>
    <main>
        <?php if (isset($_GET['msg'])): ?>
        <div class="toast" style="border-right-color: var(--success);">
            <strong>✓</strong> <?php echo htmlspecialchars($_GET['msg']); ?>
        </div>
        <?php endif; ?>

        <div class="stats-grid" style="margin-bottom: 30px;">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <h3>المستخدمون النشطون</h3>
                <div class="stat-value"><?php echo getActiveUsersCount(); ?></div>
            </div>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th> المستخدم</th>
                        <th> الاسم الكامل</th>
                        <th> الدور</th>
                        <th> عدد الجلسات</th>
                        <th> آخر نشاط</th>
                        <th> الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $count = 0;
                    if ($active_users->num_rows > 0):
                        while ($user = $active_users->fetch_assoc()): 
                            $count++;
                            $last_activity = strtotime($user['last_activity']);
                            $time_diff = time() - $last_activity;
                            $minutes = floor($time_diff / 60);
                    ?>
                    <tr>
                        <td><?php echo $count; ?></td>
                        <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                        <td>
                            <span class="badge <?php echo $user['role'] == 'admin' ? 'badge-warning' : 'badge-primary'; ?>">
                                <?php echo $user['role'] == 'admin' ? ' مدير' : ' مستخدم'; ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-success"><?php echo $user['session_count']; ?> جلسة</span>
                        </td>
                        <td>
                            <?php if ($minutes < 1): ?>
                                <span style="color: var(--success);">🟢 الآن</span>
                            <?php elseif ($minutes < 5): ?>
                                <span style="color: var(--success);">🟢 منذ <?php echo $minutes; ?> دقيقة</span>
                            <?php elseif ($minutes < 15): ?>
                                <span style="color: var(--warning);">🟡 منذ <?php echo $minutes; ?> دقيقة</span>
                            <?php else: ?>
                                <span style="color: var(--gray);">⚪ منذ <?php echo $minutes; ?> دقيقة</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                            <a href="active_users.php?logout_user=<?php echo $user['id']; ?>" 
                               onclick="return confirm('⚠️ هل أنت متأكد من تسجيل خروج جميع جلسات هذا المستخدم؟')"
                               style="color: var(--warning);">🚪 تسجيل خروج</a>
                            <?php else: ?>
                            <span style="color: var(--gray);">أنت</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php 
                        endwhile;
                    else:
                    ?>
                    <tr>
                        <td colspan="7" class="empty-state">
                            لا يوجد مستخدمون نشطون حالياً
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div style="background: white; padding: 20px; border-radius: var(--radius-lg); margin-top: 20px; box-shadow: var(--shadow);">
            <h3 style="margin-bottom: 15px; color: var(--primary);">ℹ️ معلومات</h3>
            <ul style="line-height: 2; color: var(--gray);">
                <li>المستخدمون النشطون هم الذين قاموا بتسجيل الدخول خلال آخر 15 دقيقة</li>
                <li>الجلسات المنتهية (أكثر من ساعة بدون نشاط) يتم حذفها تلقائياً</li>
                <li>يمكن للمدير تسجيل خروج أي مستخدم من جميع أجهزته</li>
                <li>كل مستخدم يمكنه تسجيل الدخول من عدة أجهزة في نفس الوقت</li>
            </ul>
        </div>
    </main>
    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
