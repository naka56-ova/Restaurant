<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: /login.php'); exit; }
include 'conBD.php';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id    = intval($_POST['id_plat'] ?? 0);
    $nom   = trim($_POST['nom_plat'] ?? '');
    $prix  = floatval($_POST['prix'] ?? 0);
    $dispo = intval($_POST['disponibilite'] ?? 1);
    $cat   = !empty($_POST['id_categorie']) ? intval($_POST['id_categorie']) : null;

    if ($id && $nom) {
        $stmt = $pdo->prepare("UPDATE plat SET nom_plat=?, prix=?, disponibilite=?, id_categorie=? WHERE id_plat=?");
        $stmt->execute([$nom, $prix, $dispo, $cat, $id]);
    }
}
header('Location: menu.php?msg=modifie');
exit;
