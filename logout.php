<?php
require 'config.php';
// حذف الجلسة من قاعدة البيانات
if (isset($_SESSION['user_id'])) {
    removeUserSession();
}
// تدمير الجلسة
session_destroy();
header("Location: login.php");
exit;
?>
