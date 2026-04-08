<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
include 'conBD.php';

$period = $_GET['period'] ?? 'day';
$date_filter = "";
$title_period = "";

switch ($period) {
    case 'week':
        $date_filter = "AND date_paiement >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        $title_period = "7 derniers jours";
        break;
    case 'month':
        $date_filter = "AND date_paiement >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        $title_period = "30 derniers jours";
        break;
    default:
        $date_filter = "AND DATE(date_paiement) = CURDATE()";
        $title_period = "Aujourd'hui";
        break;
}

// 1. Chiffre d'affaires total
$ca = $pdo->query("SELECT COALESCE(SUM(montant),0) FROM paiement WHERE 1=1 $date_filter")->fetchColumn();

// 2. Nombre de commandes
$nb_commandes = $pdo->query("SELECT COUNT(*) FROM paiement WHERE 1=1 $date_filter")->fetchColumn();

// 3. Plats les plus vendus
$top_plats = $pdo->query("
    SELECT p.nom_plat, SUM(lc.quantite) as total_qty, SUM(lc.prix_total) as total_revenue
    FROM ligne_commande lc
    JOIN plat p ON lc.id_plat = p.id_plat
    JOIN commande c ON lc.id_commande = c.id_commande
    JOIN paiement pay ON c.id_commande = pay.id_commande
    WHERE c.statut = 'payee' " . str_replace('date_paiement', 'pay.date_paiement', $date_filter) . "
    GROUP BY p.id_plat
    ORDER BY total_qty DESC
    LIMIT 10
")->fetchAll();

// 4. Performance des serveurs
$serveurs = $pdo->query("
    SELECT u.nom, u.prenom, COUNT(c.id_commande) as nb_services, SUM(pay.montant) as total_encaisse
    FROM commande c
    JOIN utilisateur u ON c.id_serveur = u.id_user
    JOIN paiement pay ON c.id_commande = pay.id_commande
    WHERE c.statut = 'payee' " . str_replace('date_paiement', 'pay.date_paiement', $date_filter) . "
    GROUP BY u.id_user
    ORDER BY total_encaisse DESC
")->fetchAll();

// 5. Répartition par mode de paiement
$modes = $pdo->query("
    SELECT mode_paiement, COUNT(*) as nb, SUM(montant) as total
    FROM paiement
    WHERE 1=1 $date_filter
    GROUP BY mode_paiement
")->fetchAll();

?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Statistiques — Serine</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .grid-stats-detail { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; }
    .progress-bar-container { background: var(--bg-3); height: 8px; border-radius: 4px; overflow: hidden; margin-top: 8px; }
    .progress-bar { background: var(--gold); height: 100%; border-radius: 4px; }
  </style>
</head>
<body>
<nav class="sidebar">
  <div class="brand">Serine&fils</div>
  <ul class="nav-links">
    <li><a href="dashboard.php">Tableau de bord</a></li>
    <li><a href="commande.php">Commandes</a></li>
    <li><a href="menu.php">Menu & Plats</a></li>
    <li><a href="table.php">Tables</a></li>
    <li><a href="stock.php">Stock</a></li>
    <li><a href="utilisateur.php">Utilisateurs</a></li>
    <li><a href="statistiques.php" class="active">Statistiques</a></li>
    <li><a href="logout.php">Déconnexion</a></li>
  </ul>
</nav>

<div class="main-content">
  <div class="topbar">
    <div>
      <h1 class="page-title">Statistiques</h1>
      <p class="page-subtitle">Analyse des performances — <?= $title_period ?></p>
    </div>
    <div class="d-flex gap-12">
      <a href="?period=day" class="btn <?= $period=='day'?'btn-primary':'btn-outline' ?>">Jour</a>
      <a href="?period=week" class="btn <?= $period=='week'?'btn-primary':'btn-outline' ?>">Semaine</a>
      <a href="?period=month" class="btn <?= $period=='month'?'btn-primary':'btn-outline' ?>">Mois</a>
    </div>
  </div>

  <div class="stats-grid">
    <div class="stat-card">
      <span class="stat-icon">💰</span>
      <div class="stat-value"><?= number_format($ca, 0, ',', ' ') ?> <small style="font-size:14px">XOF</small></div>
      <div class="stat-label">Chiffre d'Affaires</div>
    </div>
    <div class="stat-card">
      <span class="stat-icon">📋</span>
      <div class="stat-value"><?= $nb_commandes ?></div>
      <div class="stat-label">Commandes Payées</div>
    </div>
    <div class="stat-card">
      <span class="stat-icon">🍽️</span>
      <div class="stat-value"><?= count($top_plats) ?></div>
      <div class="stat-label">Plats Vendus</div>
    </div>
    <div class="stat-card">
      <span class="stat-icon">👤</span>
      <div class="stat-value"><?= count($serveurs) ?></div>
      <div class="stat-label">Serveurs Actifs</div>
    </div>
  </div>

  <div class="grid-stats-detail">
    <!-- Plats les plus populaires -->
    <div class="card">
      <div class="card-header">
        <span class="card-title">Plats les plus vendus</span>
      </div>
      <div class="card-body">
        <?php 
        $max_qty = !empty($top_plats) ? $top_plats[0]['total_qty'] : 1;
        foreach ($top_plats as $p): 
            $width = ($p['total_qty'] / $max_qty) * 100;
        ?>
        <div style="margin-bottom: 20px;">
          <div style="display: flex; justify-content: space-between; align-items: center;">
            <span class="fw-600"><?= htmlspecialchars($p['nom_plat']) ?></span>
            <span class="text-muted"><?= $p['total_qty'] ?> ventes (<?= number_format($p['total_revenue'], 0, ',', ' ') ?> XOF)</span>
          </div>
          <div class="progress-bar-container">
            <div class="progress-bar" style="width: <?= $width ?>%;"></div>
          </div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($top_plats)): ?>
          <p class="text-center text-muted">Aucune donnée pour cette période</p>
        <?php endif; ?>
      </div>
    </div>

    <!-- Modes de paiement -->
    <div class="card">
      <div class="card-header">
        <span class="card-title">Modes de paiement</span>
      </div>
      <div class="card-body">
        <?php foreach ($modes as $m): ?>
        <div style="margin-bottom: 16px;">
          <div style="display: flex; justify-content: space-between; align-items: center;">
            <span class="badge badge-gold"><?= strtoupper(str_replace('_', ' ', $m['mode_paiement'])) ?></span>
            <span class="fw-600"><?= number_format($m['total'], 0, ',', ' ') ?> XOF</span>
          </div>
          <p class="text-muted fs-12" style="margin-top: 4px;"><?= $m['nb'] ?> transaction(s)</p>
        </div>
        <?php endforeach; ?>
        <?php if (empty($modes)): ?>
          <p class="text-center text-muted">Aucune donnée</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="card" style="margin-top: 20px;">
    <div class="card-header">
      <span class="card-title">Classement des serveurs (par C.A encaissé)</span>
    </div>
    <div class="table-wrapper">
      <table>
        <thead>
          <tr>
            <th>Serveur</th>
            <th>Commandes servies</th>
            <th>C.A Généré</th>
            <th>Part</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($serveurs as $s): ?>
          <tr>
            <td class="fw-600"><?= htmlspecialchars($s['prenom'].' '.$s['nom']) ?></td>
            <td><?= $s['nb_services'] ?></td>
            <td class="text-gold"><?= number_format($s['total_encaisse'], 0, ',', ' ') ?> XOF</td>
            <td><?= $ca > 0 ? round(($s['total_encaisse'] / $ca) * 100, 1) : 0 ?>%</td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

</body>
</html>
