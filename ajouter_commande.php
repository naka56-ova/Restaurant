<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: /login.php'); exit; }
include 'conBD.php' ;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_table   = intval($_POST['id_table'] ?? 0);
    $id_serveur = intval($_POST['id_serveur'] ?? 0);
    $plats      = $_POST['plats'] ?? [];
    $quantites  = $_POST['quantites'] ?? [];

    if ($id_table && $id_serveur && !empty($plats)) {
        $pdo->beginTransaction();
        try {
            // Create order
            $stmt = $pdo->prepare("INSERT INTO commande (id_table, id_serveur, statut) VALUES (?,?,'en cours')");
            $stmt->execute([$id_table, $id_serveur]);
            $id_commande = $pdo->lastInsertId();

            // Update table status
            $pdo->prepare("UPDATE table_restaurant SET statut='occupee' WHERE id_table=?")->execute([$id_table]);

            // Add order lines
            $stmt_plat = $pdo->prepare("SELECT prix FROM plat WHERE id_plat = ?");
            $stmt_ligne = $pdo->prepare("INSERT INTO ligne_commande (id_commande, id_plat, quantite, prix_total) VALUES (?,?,?,?)");

            foreach ($plats as $i => $id_plat) {
                $id_plat = intval($id_plat);
                $qte = intval($quantites[$i] ?? 1);
                if (!$id_plat || $qte < 1) continue;

                $stmt_plat->execute([$id_plat]);
                $prix = floatval($stmt_plat->fetchColumn());
                $stmt_ligne->execute([$id_commande, $id_plat, $qte, $prix * $qte]);
            }

            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
        }
    }
}
header('Location: commande.php?msg=cree');
exit;
