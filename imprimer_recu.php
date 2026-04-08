<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
include 'conBD.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { echo 'ID de commande invalide.'; exit; }

// Récupérer les infos de la commande
$cmd = $pdo->prepare("SELECT c.*, t.numero as num_table, u.nom as nom_serveur, u.prenom as prenom_serveur 
    FROM commande c 
    LEFT JOIN table_restaurant t ON c.id_table = t.id_table 
    LEFT JOIN utilisateur u ON c.id_serveur = u.id_user 
    WHERE c.id_commande = ?");
$cmd->execute([$id]);
$c = $cmd->fetch();

if (!$c) { echo 'Commande introuvable.'; exit; }

// Récupérer les lignes de commande
$lignes = $pdo->prepare("SELECT lc.*, p.nom_plat, p.prix FROM ligne_commande lc LEFT JOIN plat p ON lc.id_plat = p.id_plat WHERE lc.id_commande = ?");
$lignes->execute([$id]);
$lignes = $lignes->fetchAll();

// Récupérer le paiement
$paiement = $pdo->prepare("SELECT * FROM paiement WHERE id_commande = ? ORDER BY date_paiement DESC LIMIT 1");
$paiement->execute([$id]);
$pay = $paiement->fetch();

$total = 0;
foreach ($lignes as $l) { $total += $l['prix_total']; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Reçu #<?= $id ?></title>
    <style>
        body { 
            font-family: 'Courier New', Courier, monospace; 
            width: 72mm; /* Better compatibility for 80mm printers */
            margin: 0 auto; 
            color: #000; 
            font-size: 13px; 
            line-height: 1.4;
        }
        .center { text-align: center; }
        .header { margin-bottom: 15px; }
        .restaurant-name { font-size: 20px; font-weight: bold; margin-bottom: 5px; text-transform: uppercase; }
        .separator { border-top: 1px dashed #000; margin: 10px 0; }
        
        .receipt-info { margin-bottom: 15px; font-size: 12px; }
        .receipt-info div { display: flex; justify-content: space-between; }
        
        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .items-table th { text-align: left; border-bottom: 1px dashed #000; padding-bottom: 5px; font-size: 11px; }
        .items-table td { padding: 6px 0; vertical-align: top; font-size: 12px; }
        .qty { width: 15%; text-align: center; }
        .name { width: 55%; }
        .price { width: 30%; text-align: right; }
        
        .total-section { font-weight: bold; margin-bottom: 15px; }
        .total-row { display: flex; justify-content: space-between; font-size: 16px; margin-top: 5px; }
        .payment-info { font-size: 11px; margin-top: 8px; font-weight: normal; }
        
        .footer { margin-top: 25px; font-size: 11px; }
        
        @media print {
            .no-print { display: none; }
            body { width: 100%; padding: 0 2mm; }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print" style="padding: 10px; background: #f4f4f4; text-align: center; margin-bottom: 20px; border-radius: 8px; font-family: sans-serif;">
        <button onclick="window.print()" style="padding: 8px 16px; cursor: pointer;">Imprimer</button>
        <button onclick="window.history.back()" style="padding: 8px 16px; cursor: pointer;">Retour</button>
    </div>

    <div class="center header">
        <div class="restaurant-name">Serine&fils</div>
        <div style="font-size: 12px;">Tél: +228 00 000 00 00</div>
        <div style="font-size: 12px;">Lome, TOGO</div>
    </div>

    <div class="separator"></div>

    <div class="receipt-info">
        <div style="justify-content: center; font-weight: bold; font-size: 14px; margin-bottom: 8px;">REÇU DE CAISSE</div>
        <div><span>No Commande:</span> <strong><?= str_pad($id, 6, '0', STR_PAD_LEFT) ?></strong></div>
        <div><span>Date:</span> <?= date('d/m/Y H:i', strtotime($c['date_commande'])) ?></div>
        <div><span>Table:</span> <?= $c['num_table'] ?></div>
        <div><span>Serveur:</span> <?= htmlspecialchars($c['prenom_serveur'].' '.$c['nom_serveur']) ?></div>
    </div>

    <div class="separator"></div>

    <table class="items-table">
        <thead>
            <tr>
                <th class="name">PLAT</th>
                <th class="qty">QTÉ</th>
                <th class="price">TOTAL</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($lignes as $l): ?>
            <tr>
                <td class="name"><?= htmlspecialchars($l['nom_plat']) ?></td>
                <td class="qty"><?= $l['quantite'] ?></td>
                <td class="price"><?= number_format($l['prix_total'], 0, ',', ' ') ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="separator"></div>

    <div class="total-section">
        <div class="total-row">
            <span>TOTAL:</span>
            <span><?= number_format($total, 0, ',', ' ') ?> XOF</span>
        </div>
        
        <?php if ($pay): ?>
        <div class="payment-info">
            <div style="display: flex; justify-content: space-between; margin-top: 8px;">
                <span>MODE DE PAIEMENT:</span>
                <span><?= strtoupper(str_replace('_', ' ', $pay['mode_paiement'] ?? 'ESPECES')) ?></span>
            </div>
            <div style="display: flex; justify-content: space-between;">
                <span>PAYÉ LE:</span>
                <span><?= date('d/m/Y H:i', strtotime($pay['date_paiement'])) ?></span>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="separator"></div>

    <div class="center footer">
        <p>Merci de votre visite !</p>
        <p>À bientôt chez Serine&fils</p>
        <p style="margin-top: 10px; font-style: italic; font-size: 9px;">Logiciel de Gestion v1.0</p>
    </div>

</body>
</html>
