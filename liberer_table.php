<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
include 'conBD.php';

$id = intval($_GET['id'] ?? 0);
if ($id) {
    $pdo->prepare("UPDATE table_restaurant SET statut='libre' WHERE id_table=?")->execute([$id]);
}
header('Location: table.php');
exit;
