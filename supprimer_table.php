<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
include 'conBD.php';

$id = intval($_GET['id'] ?? 0);
if ($id) {
    // Vérifier qu'il n'y a pas de commandes actives sur cette table
    $check = $pdo->prepare("SELECT COUNT(*) FROM commande WHERE id_table=? AND statut='en cours'");
    $check->execute([$id]);
    if ($check->fetchColumn() == 0) {
        $pdo->prepare("DELETE FROM table_restaurant WHERE id_table = ?")->execute([$id]);
    }
}
header('Location: table.php');
exit;
