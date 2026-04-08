<?php
// changer_statut.php
session_start();
if (!isset($_SESSION['user'])) { header('Location: /login.php'); exit; }
include 'conBD.php';

$id = intval($_GET['id'] ?? 0);
$statut = $_GET['statut'] ?? '';
$allowed = ['en cours','servie','payee','annulee'];

if ($id && in_array($statut, $allowed)) {
    $pdo->prepare("UPDATE commande SET statut=? WHERE id_commande=?")->execute([$statut, $id]);

    // Libérer la table si la commande est payée ou annulée
    if ($statut === 'annulee' || $statut === 'payee') {
        $cmd = $pdo->prepare("SELECT id_table FROM commande WHERE id_commande=?");
        $cmd->execute([$id]);
        $row = $cmd->fetch();
        if ($row) {
            $check = $pdo->prepare("SELECT COUNT(*) FROM commande WHERE id_table=? AND statut='en cours'");
            $check->execute([$row['id_table']]);
            if ($check->fetchColumn() == 0) {
                $pdo->prepare("UPDATE table_restaurant SET statut='libre' WHERE id_table=?")->execute([$row['id_table']]);
            }
        }
    }
}
header('Location: commande.php');
exit;
