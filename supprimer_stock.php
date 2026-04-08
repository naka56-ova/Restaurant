<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
include 'conBD.php';

$id = intval($_GET['id'] ?? 0);
if ($id) {
    $pdo->prepare("DELETE FROM stock WHERE id_stock = ?")->execute([$id]);
}
header('Location: stock.php?msg=supprime');
exit;
