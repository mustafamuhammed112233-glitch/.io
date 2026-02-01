<?php require 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') header("Location: index.php");
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_user'])) {
    $user = $_POST['username'];
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $name = $_POST['full_name'];
    $role = $_POST['role'];
    $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $user, $pass, $name, $role);
    $stmt->execute();
}
if (isset($_GET['delete'])) {
    $conn->query("DELETE FROM users WHERE id = " . intval($_GET['delete']) . " AND id != " . $_SESSION['user_id']);
    header("Location: users.php");
}
$users = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="UTF-8">
    <title>إدارة المستخدمين</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>
    <div class="breadcrumbs">
        <a href="index.php">الرئيسية</a>
        <span>/</span>
        <span>إدارة المستخدمين</span>
    </div>
    <main>
        <form method="POST" class="form">
            <h3>➕ إضافة مستخدم جديد</h3>
            <input type="text" name="username" placeholder=" اسم المستخدم" required>
            <input type="password" name="password" placeholder=" كلمة المرور" required>
            <input type="text" name="full_name" placeholder=" الاسم الكامل" required>
            <select name="role">
                <option value="user"> مستخدم</option>
                <option value="admin"> مدير</option>
            </select>
            <button type="submit" name="add_user" class="btn btn-primary">✅ إضافة المستخدم</button>
        </form>
        <div class="table-container" style="margin-top: 30px;">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th> اسم المستخدم</th>
                        <th> الاسم الكامل</th>
                        <th> الدور</th>
                        <th> تاريخ الإنشاء</th>
                        <th> الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $count = 0;
                    $users->data_seek(0);
                    while ($u = $users->fetch_assoc()): 
                        $count++;
                    ?>
                    <tr>
                        <td><?php echo $count; ?></td>
                        <td><strong><?php echo htmlspecialchars($u['username']); ?></strong></td>
                        <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                        <td>
                            <span class="badge <?php echo $u['role'] == 'admin' ? 'badge-warning' : 'badge-primary'; ?>">
                                <?php echo $u['role'] == 'admin' ? ' مدير' : ' مستخدم'; ?>
                            </span>
                        </td>
                        <td><?php echo date('Y-m-d', strtotime($u['created_at'])); ?></td>
                        <td>
                            <?php if ($u['id'] != $_SESSION['user_id']): ?>
                            <a href="users.php?delete=<?php echo $u['id']; ?>" class="btn btn-danger" onclick="return confirm('⚠️ هل أنت متأكد من حذف هذا المستخدم؟')">🗑️ حذف</a>
                            <?php else: ?>
                            <span style="color: var(--gray);">المستخدم الحالي</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>
    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
