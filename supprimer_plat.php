<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: /login.php'); exit; }
include 'conBD.php';


$id = intval($_GET['id'] ?? 0);
if ($id) {
    $pdo->prepare("DELETE FROM plat WHERE id_plat = ?")->execute([$id]);
}
header('Location: menu.php?msg=supprime');
exit;
