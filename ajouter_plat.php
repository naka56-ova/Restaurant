<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: /login.php'); exit; }
include 'conBD.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom   = trim($_POST['nom_plat'] ?? '');
    $prix  = floatval($_POST['prix'] ?? 0);
    $dispo = intval($_POST['disponibilite'] ?? 1);
    $cat   = !empty($_POST['id_categorie']) ? intval($_POST['id_categorie']) : null;

    if ($nom && $prix >= 0) {
        $stmt = $pdo->prepare("INSERT INTO plat (nom_plat, prix, disponibilite, id_categorie) VALUES (?,?,?,?)");
        $stmt->execute([$nom, $prix, $dispo, $cat]);
    }
}
header('Location: menu.php?msg=ajoute');
exit;
