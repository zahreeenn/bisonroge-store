<?php
require_once '../config/db.php';

$id = $_GET['id'] ?? '';
if ($id) {
    $stmt = $pdo->prepare("DELETE FROM produk WHERE id_produk = ?");
    $stmt->execute([$id]);
}

header("Location: index.php");
exit;
?>