<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
if ($_SESSION['user']['role'] !== 'admin') { header('Location: index.php'); exit; }
include 'conBD.php';

$id = intval($_GET['id'] ?? 0);
// Empêcher de supprimer son propre compte
if ($id && $id != $_SESSION['user']['id_user']) {
    $pdo->prepare("DELETE FROM utilisateur WHERE id_user = ?")->execute([$id]);
}
header('Location: utilisateur.php?msg=supprime');
exit;
