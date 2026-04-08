<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
include 'conBD.php';

$id = intval($_GET['id'] ?? 0);
if ($id) {
    // Récupérer le total de la commande
    $total = $pdo->prepare("SELECT COALESCE(SUM(prix_total),0) FROM ligne_commande WHERE id_commande=?");
    $total->execute([$id]);
    $montant = floatval($total->fetchColumn());

    $mode = $_GET['mode'] ?? 'especes';
    $modes_valides = ['especes', 'wave', 'orange_money', 'free_money'];
    if (!in_array($mode, $modes_valides)) { $mode = 'especes'; }

    $pdo->beginTransaction();
    try {
        // Marquer commande comme payée
        $pdo->prepare("UPDATE commande SET statut='payee' WHERE id_commande=?")->execute([$id]);

        // Insérer paiement
        $pdo->prepare("INSERT INTO paiement (id_commande, montant, mode_paiement) VALUES (?,?,?)")
            ->execute([$id, $montant, $mode]);

        // Libérer la table si plus de commandes actives
        $row = $pdo->prepare("SELECT id_table FROM commande WHERE id_commande=?");
        $row->execute([$id]);
        $t = $row->fetch();
        if ($t) {
            $actives = $pdo->prepare("SELECT COUNT(*) FROM commande WHERE id_table=? AND statut='en cours'");
            $actives->execute([$t['id_table']]);
            if ($actives->fetchColumn() == 0) {
                $pdo->prepare("UPDATE table_restaurant SET statut='libre' WHERE id_table=?")->execute([$t['id_table']]);
            }
        }

        $pdo->commit();
        if (isset($_GET['print'])) {
            header('Location: imprimer_recu.php?id='.$id);
            exit;
        }
    } catch (Exception $e) {
        $pdo->rollBack();
    }
}
header('Location: commande.php');
exit;
