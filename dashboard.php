<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
if (!empty($_SESSION['user']['doit_changer_mdp'])) {
    header('Location: changer_mdp.php');
    exit;
}
include 'conBD.php';

$page_subtitle = date('l d F Y');

// Stats
$stats = [];
$stats['commandes_jour']  = $pdo->query("SELECT COUNT(*) FROM commande WHERE DATE(date_commande) = CURDATE()")->fetchColumn();
$stats['ca_jour']         = $pdo->query("SELECT COALESCE(SUM(montant),0) FROM paiement WHERE DATE(date_paiement) = CURDATE()")->fetchColumn();
$stats['tables_occupees'] = $pdo->query("SELECT COUNT(*) FROM table_restaurant WHERE statut = 'occupee'")->fetchColumn();
$stats['tables_total']    = $pdo->query("SELECT COUNT(*) FROM table_restaurant")->fetchColumn();
$stats['plats_disponibles'] = $pdo->query("SELECT COUNT(*) FROM plat WHERE disponibilite = 1")->fetchColumn();
$stats['alertes_stock']   = $pdo->query("SELECT COUNT(*) FROM stock WHERE quantite <= seuil_alerte")->fetchColumn();

// Commandes récentes
$commandes = $pdo->query(
    "SELECT c.*, t.numero as num_table, u.nom, u.prenom
     FROM commande c
     LEFT JOIN table_restaurant t ON c.id_table = t.id_table
     LEFT JOIN utilisateur u ON c.id_serveur = u.id_user
     ORDER BY c.date_commande DESC LIMIT 8"
)->fetchAll();

// Alertes stock
$alertes = $pdo->query(
    "SELECT * FROM stock WHERE quantite <= seuil_alerte ORDER BY quantite ASC LIMIT 5"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tableau de bord — Serine&fils</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav class="sidebar">
  <div class="brand">Serine&fils</div>
  <ul class="nav-links">
    <li><a href="dashboard.php" class="active">Tableau de bord</a></li>
    <li><a href="commande.php">Commandes</a></li>
    <li><a href="menu.php">Menu & Plats</a></li>
    <li><a href="table.php">Tables</a></li>
    <li><a href="stock.php">Stock</a></li>
    <li><a href="utilisateur.php">Utilisateurs</a></li>
    <li><a href="statistiques.php">Statistiques</a></li>
    <li><a href="logout.php">Déconnexion</a></li>
  </ul>
</nav>
<div class="main-content">
  <div class="topbar">
    <div>
      <h1 class="page-title">Tableau de bord</h1>
      <p class="page-subtitle"><?= $page_subtitle ?></p>
    </div>
  </div>

  <div class="stats-grid">
    <div class="stat-card">
      <span class="stat-icon">◉</span>
      <div class="stat-value"><?= $stats['commandes_jour'] ?></div>
      <div class="stat-label">Commandes aujourd'hui</div>
    </div>
    <div class="stat-card">
      <span class="stat-icon">◈</span>
      <div class="stat-value"><?= number_format($stats['ca_jour'], 0, ',', ' ') ?> <small style="font-size:16px">XOF</small></div>
      <div class="stat-label">Chiffre d'affaires</div>
    </div>
    <div class="stat-card">
      <span class="stat-icon">⬡</span>
      <div class="stat-value"><?= $stats['tables_occupees'] ?><small style="font-size:16px;color:var(--text-muted);">/<?= $stats['tables_total'] ?></small></div>
      <div class="stat-label">Tables occupées</div>
    </div>
    <div class="stat-card">
      <span class="stat-icon">◎</span>
      <div class="stat-value"><?= $stats['plats_disponibles'] ?></div>
      <div class="stat-label">Plats disponibles</div>
    </div>
    <?php if ($stats['alertes_stock'] > 0): ?>
    <div class="stat-card" style="border-color:rgba(192,57,43,0.4);">
      <span class="stat-icon">⚠</span>
      <div class="stat-value" style="color:#e74c3c;"><?= $stats['alertes_stock'] ?></div>
      <div class="stat-label">Alertes stock</div>
    </div>
    <?php endif; ?>
  </div>

  <div class="grid-2">
    <!-- Commandes récentes -->
    <div class="card">
      <div class="card-header">
        <span class="card-title">Commandes récentes</span>
        <a href="commande.php" class="btn btn-outline btn-sm">Voir tout</a>
      </div>
      <div class="table-wrapper">
        <table>
          <thead>
            <tr><th>#</th><th>Table</th><th>Serveur</th><th>Statut</th><th>Heure</th></tr>
          </thead>
          <tbody>
            <?php foreach ($commandes as $cmd): ?>
            <tr>
              <td class="text-gold fw-600">#<?= $cmd['id_commande'] ?></td>
              <td>Table <?= $cmd['num_table'] ?></td>
              <td><?= htmlspecialchars($cmd['prenom'] . ' ' . $cmd['nom']) ?></td>
              <td>
                <?php
                  $badges = [
                    'en cours' => 'badge-warning',
                    'servie'   => 'badge-info',
                    'payee'    => 'badge-success',
                    'annulee'  => 'badge-danger',
                  ];
                  $b = $badges[$cmd['statut']] ?? 'badge-muted';
                ?>
                <span class="badge <?= $b ?>"><?= ucfirst($cmd['statut']) ?></span>
              </td>
              <td class="text-muted fs-12"><?= date('H:i', strtotime($cmd['date_commande'])) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($commandes)): ?>
            <tr><td colspan="5" style="text-align:center;color:var(--text-dim);padding:32px;">Aucune commande</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Alertes stock -->
    <div class="card">
      <div class="card-header">
        <span class="card-title">Alertes stock</span>
        <a href="stock.php" class="btn btn-outline btn-sm">Gérer le stock</a>
      </div>
      <div class="table-wrapper">
        <table>
          <thead>
            <tr><th>Produit</th><th>Qté</th><th>Seuil</th><th>État</th></tr>
          </thead>
          <tbody>
            <?php foreach ($alertes as $s): ?>
            <tr>
              <td><?= htmlspecialchars($s['nom_produit']) ?></td>
              <td class="fw-600" style="color:#e74c3c;"><?= $s['quantite'] ?></td>
              <td class="text-muted"><?= $s['seuil_alerte'] ?></td>
              <td><span class="badge badge-danger">⚠ Alerte</span></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($alertes)): ?>
            <tr><td colspan="4" style="text-align:center;color:var(--text-dim);padding:32px;">✓ Stock nominal</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
</body>
</html>
