<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
include 'conBD.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom    = trim($_POST['nom_produit'] ?? '');
    $qte    = floatval($_POST['quantite'] ?? 0);
    $seuil  = floatval($_POST['seuil_alerte'] ?? 10);

    if ($nom) {
        $pdo->prepare("INSERT INTO stock (nom_produit, quantite, seuil_alerte) VALUES (?,?,?)")
            ->execute([$nom, $qte, $seuil]);
    }
}
header('Location: stock.php?msg=ajoute');
exit;
