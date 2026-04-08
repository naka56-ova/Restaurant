<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
if (!empty($_SESSION['user']['doit_changer_mdp'])) { header('Location: changer_mdp.php'); exit; }
include 'conBD.php';

$msg = $_GET['msg'] ?? '';
$statut_filter = $_GET['statut'] ?? '';

$sql = "SELECT c.*, t.numero as num_table, u.nom, u.prenom,
               COALESCE(SUM(lc.prix_total),0) as total
        FROM commande c
        LEFT JOIN table_restaurant t ON c.id_table = t.id_table
        LEFT JOIN utilisateur u ON c.id_serveur = u.id_user
        LEFT JOIN ligne_commande lc ON c.id_commande = lc.id_commande
        WHERE 1=1";
$params = [];
if ($statut_filter) { $sql .= " AND c.statut = ?"; $params[] = $statut_filter; }
$sql .= " GROUP BY c.id_commande ORDER BY c.date_commande DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$commandes = $stmt->fetchAll();

$tables   = $pdo->query("SELECT * FROM table_restaurant WHERE statut = 'libre' ORDER BY numero")->fetchAll();
$plats    = $pdo->query("SELECT p.*, c.nom_categorie FROM plat p LEFT JOIN categorie c ON p.id_categorie = c.id_categorie WHERE p.disponibilite = 1 ORDER BY nom_plat")->fetchAll();
$serveurs = $pdo->query("SELECT * FROM utilisateur WHERE role IN ('serveur','admin') ORDER BY nom")->fetchAll();
$statuts  = ['en cours', 'servie', 'payee', 'annulee'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Commandes — Serine&fils</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav class="sidebar">
  <div class="brand">Serine&fils</div>
  <ul class="nav-links">
    <li><a href="dashboard.php">Tableau de bord</a></li>
    <li><a href="commande.php" class="active">Commandes</a></li>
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
      <h1 class="page-title">Commandes</h1>
      <p class="page-subtitle">Suivi en temps réel</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('modalNouvelle')">+ Nouvelle commande</button>
  </div>

  <?php if ($msg === 'cree'): ?>
  <div class="alert alert-success">✓ Commande créée avec succès.</div>
  <?php endif; ?>

  <!-- Filtres par statut -->
  <div class="d-flex gap-12 mb-24" style="flex-wrap:wrap;">
    <a href="commande.php" class="btn <?= !$statut_filter ? 'btn-primary' : 'btn-outline' ?>">Toutes</a>
    <?php foreach ($statuts as $s): ?>
    <a href="?statut=<?= $s ?>" class="btn <?= $statut_filter === $s ? 'btn-primary' : 'btn-outline' ?>">
      <?= ucfirst($s) ?>
    </a>
    <?php endforeach; ?>
  </div>

  <div class="card">
    <div class="card-header">
      <span class="card-title"><?= count($commandes) ?> commande<?= count($commandes) > 1 ? 's' : '' ?></span>
    </div>
    <div class="table-wrapper">
      <table>
        <thead>
          <tr>
            <th>#</th><th>Table</th><th>Serveur</th><th>Date & Heure</th><th>Total</th><th>Statut</th><th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($commandes as $cmd): ?>
          <?php
            $badges = [
              'en cours' => 'badge-warning',
              'servie'   => 'badge-info',
              'payee'    => 'badge-success',
              'annulee'  => 'badge-danger',
            ];
            $b = $badges[$cmd['statut']] ?? 'badge-muted';
          ?>
          <tr>
            <td class="text-gold fw-600">#<?= $cmd['id_commande'] ?></td>
            <td>Table <?= $cmd['num_table'] ?></td>
            <td><?= htmlspecialchars($cmd['prenom'] . ' ' . $cmd['nom']) ?></td>
            <td class="text-muted fs-12"><?= date('d/m H:i', strtotime($cmd['date_commande'])) ?></td>
            <td class="fw-600"><?= number_format($cmd['total'], 0, ',', ' ') ?> XOF</td>
            <td><span class="badge <?= $b ?>"><?= ucfirst($cmd['statut']) ?></span></td>
            <td>
              <div class="d-flex gap-12">
                <?php if ($cmd['statut'] === 'payee'): ?>
                <a href="imprimer_recu.php?id=<?= $cmd['id_commande'] ?>" target="_blank" class="btn btn-outline btn-sm">🖨️ Imprimer</a>
                <?php endif; ?>
                <?php if ($cmd['statut'] === 'servie'): ?>
                <button class="btn btn-primary btn-sm" onclick="ouvrirPaiement(<?= $cmd['id_commande'] ?>)">Payer</button>
                <?php elseif ($cmd['statut'] === 'en cours'): ?>
                <a href="changer_statut.php?id=<?= $cmd['id_commande'] ?>&statut=servie" class="btn btn-outline btn-sm">Marquer servie</a>
                <?php endif; ?>
                <?php if (in_array($cmd['statut'], ['en cours', 'servie'])): ?>
                <button class="btn btn-danger btn-sm" onclick="annulerCommande(<?= $cmd['id_commande'] ?>)">Annuler</button>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($commandes)): ?>
          <tr><td colspan="7" style="text-align:center;color:var(--text-dim);padding:40px;">Aucune commande</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Modal Nouvelle Commande -->
  <div class="modal-overlay" id="modalNouvelle">
    <div class="modal" style="max-width:600px;">
      <div class="modal-header">
        <span class="modal-title">Nouvelle commande</span>
        <button class="modal-close" onclick="closeModal('modalNouvelle')">✕</button>
      </div>
      <form method="POST" action="ajouter_commande.php">
        <div class="modal-body">
          <div class="form-grid">
            <div class="form-group">
              <label class="form-label">Table</label>
              <select name="id_table" class="form-control" required>
                <option value="">Sélectionner…</option>
                <?php foreach ($tables as $t): ?>
                <option value="<?= $t['id_table'] ?>">Table <?= $t['numero'] ?> (<?= $t['nombre_places'] ?> places)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Serveur</label>
              <select name="id_serveur" class="form-control" required>
                <?php foreach ($serveurs as $s): ?>
                <option value="<?= $s['id_user'] ?>" <?= $s['id_user'] == $_SESSION['user']['id_user'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($s['prenom'] . ' ' . $s['nom']) ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Plats</label>
            <div id="lignes-commande">
              <div class="ligne-row" style="display:flex;gap:8px;margin-bottom:8px;align-items:center;">
                <select name="plats[]" class="form-control" style="flex:2;" required>
                  <option value="">Choisir un plat…</option>
                  <?php foreach ($plats as $p): ?>
                  <option value="<?= $p['id_plat'] ?>"><?= htmlspecialchars($p['nom_plat']) ?> — <?= number_format($p['prix'], 0) ?> XOF</option>
                  <?php endforeach; ?>
                </select>
                <input type="number" name="quantites[]" class="form-control" style="width:80px;" placeholder="Qté" min="1" value="1" required>
                <button type="button" class="btn btn-danger btn-icon" onclick="this.parentElement.remove()">✕</button>
              </div>
            </div>
            <button type="button" class="btn btn-outline btn-sm" onclick="ajouterLigne()" style="margin-top:8px;">
              + Ajouter un plat
            </button>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline" onclick="closeModal('modalNouvelle')">Annuler</button>
          <button type="submit" class="btn btn-primary">Créer la commande</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Détails -->
  <div class="modal-overlay" id="modalDetails">
    <div class="modal" style="max-width:500px;">
      <div class="modal-header">
        <span class="modal-title" id="details-title">Commande #</span>
        <button class="modal-close" onclick="closeModal('modalDetails')">✕</button>
      </div>
      <div class="modal-body" id="details-body">
        <p class="text-muted">Chargement…</p>
      </div>
    </div>
  </div>

  <!-- Modal Paiement -->
  <div class="modal-overlay" id="modalPaiement">
    <div class="modal" style="max-width:400px;">
      <div class="modal-header">
        <span class="modal-title">Règlement de la commande</span>
        <button class="modal-close" onclick="closeModal('modalPaiement')">✕</button>
      </div>
      <div class="modal-body">
        <p style="text-align:center;color:var(--text-dim);margin-bottom:24px;">Choisissez le mode de paiement :</p>
        <div style="display:grid;gap:12px;">
          <a id="pay-cash" href="#" class="btn btn-outline" style="justify-content:center;padding:16px;">
            <span style="font-size:20px;margin-right:12px;">💵</span> Espèces
          </a>
          <a id="pay-wave" href="#" class="btn btn-outline" style="justify-content:center;padding:16px;border-color:#1dbcf0;color:#1dbcf0;">
            <span style="font-size:20px;margin-right:12px;">🌊</span> Wave
          </a>
          <a id="pay-orange" href="#" class="btn btn-outline" style="justify-content:center;padding:16px;border-color:#ff7900;color:#ff7900;">
            <span style="font-size:20px;margin-right:12px;">🍊</span> Orange Money
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
const platsData = <?= json_encode($plats) ?>;

function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

function ajouterLigne() {
  const container = document.getElementById('lignes-commande');
  const div = document.createElement('div');
  div.className = 'ligne-row';
  div.style.cssText = 'display:flex;gap:8px;margin-bottom:8px;align-items:center;';
  div.innerHTML = `
    <select name="plats[]" class="form-control" style="flex:2;" required>
      <option value="">Choisir un plat…</option>
      ${platsData.map(p => `<option value="${p.id_plat}">${p.nom_plat} — ${Number(p.prix).toLocaleString()} XOF</option>`).join('')}
    </select>
    <input type="number" name="quantites[]" class="form-control" style="width:80px;" placeholder="Qté" min="1" value="1" required>
    <button type="button" class="btn btn-danger btn-icon" onclick="this.parentElement.remove()">✕</button>
  `;
  container.appendChild(div);
}

function voirDetails(id) {
  document.getElementById('details-title').textContent = 'Commande #' + id;
  document.getElementById('details-body').innerHTML = '<p class="text-muted">Chargement…</p>';
  openModal('modalDetails');
  fetch('details_commande.php?id=' + id)
    .then(r => r.text())
    .then(html => { document.getElementById('details-body').innerHTML = html; });
}

function ouvrirPaiement(id) {
  const modes = ['especes', 'wave', 'orange_money'];
  modes.forEach(m => {
    const el = document.getElementById('pay-' + (m === 'especes' ? 'cash' : (m === 'wave' ? 'wave' : 'orange')));
    el.href = 'payer_commande.php?id=' + id + '&mode=' + m;
    // Add a second button for each mode or a checkbox? 
    // Actually, let's just make the existing buttons redirect to print if we add a param.
  });
  // Simplified: I'll just add a "Payer et imprimer" button for cash (most common) or generic.
  if(!document.getElementById('print-payment-group')) {
      const body = document.querySelector('#modalPaiement .modal-body');
      const hr = document.createElement('hr');
      hr.style.margin = '20px 0';
      hr.style.opacity = '0.2';
      body.appendChild(hr);
      const printBtn = document.createElement('a');
      printBtn.id = 'print-pay-cash';
      printBtn.className = 'btn btn-success';
      printBtn.style.cssText = 'justify-content:center;padding:16px;width:100%;';
      printBtn.innerHTML = '<span style="font-size:20px;margin-right:12px;">🖨️</span> Payer et Imprimer (Espèces)';
      body.appendChild(printBtn);
  }
  document.getElementById('print-pay-cash').href = 'payer_commande.php?id=' + id + '&mode=especes&print=1';
  openModal('modalPaiement');
}

function annulerCommande(id) {
  if (confirm('Êtes-vous sûr de vouloir annuler cette commande ?\nLa table sera libérée si aucune autre commande n\'est en cours.')) {
    window.location.href = 'changer_statut.php?id=' + id + '&statut=annulee';
  }
}

document.querySelectorAll('.modal-overlay').forEach(o => {
  o.addEventListener('click', e => { if (e.target === o) o.classList.remove('open'); });
});
</script>
</body>
</html>