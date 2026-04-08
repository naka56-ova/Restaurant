<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
include 'conBD.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = intval($_POST['id_table'] ?? 0);
    $statut = $_POST['statut'] ?? '';
    $valides = ['libre','occupee','reservee'];

    if ($id && in_array($statut, $valides)) {
        $pdo->prepare("UPDATE table_restaurant SET statut=? WHERE id_table=?")->execute([$statut, $id]);
    }
}
header('Location: table.php');
exit;
