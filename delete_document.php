<?php require 'config.php';
if (!isset($_SESSION['user_id'])) header("Location: login.php");
$id = $_GET['id'] ?? 0;
$doc = $conn->query("SELECT * FROM documents WHERE id = $id")->fetch_assoc();
if ($doc && ($_SESSION['role'] == 'admin' || $doc['uploaded_by'] == $_SESSION['user_id'])) {
    if ($doc['file_path'] && file_exists($doc['file_path'])) unlink($doc['file_path']);
    $conn->query("DELETE FROM documents WHERE id = $id");
}
header("Location: index.php");
?>
