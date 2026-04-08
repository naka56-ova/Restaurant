<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
include 'conBD.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $numero  = intval($_POST['numero'] ?? 0);
    $places  = intval($_POST['nombre_places'] ?? 4);
    $statut  = $_POST['statut'] ?? 'libre';
    $statuts = ['libre', 'reservee'];

    if ($numero > 0 && in_array($statut, $statuts)) {
        try {
            $pdo->prepare("INSERT INTO table_restaurant (numero, nombre_places, statut) VALUES (?,?,?)")
                ->execute([$numero, $places, $statut]);
            header('Location: table.php?msg=ajoute');
        } catch (PDOException $e) {
            header('Location: table.php?msg=erreur');
        }
        exit;
    }
}
header('Location: table.php');
exit;
