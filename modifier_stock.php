<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
include 'conBD.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id    = intval($_POST['id_stock'] ?? 0);
    $nom   = trim($_POST['nom_produit'] ?? '');
    $qte   = floatval($_POST['quantite'] ?? 0);
    $seuil = floatval($_POST['seuil_alerte'] ?? 0);

    if ($id && $nom) {
        $pdo->prepare("UPDATE stock SET nom_produit=?, quantite=?, seuil_alerte=? WHERE id_stock=?")
            ->execute([$nom, $qte, $seuil, $id]);
    }
}
header('Location: stock.php?msg=modifie');
exit;
