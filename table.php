<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
if (!empty($_SESSION['user']['doit_changer_mdp'])) { header('Location: changer_mdp.php'); exit; }
include 'conBD.php';

$msg = $_GET['msg'] ?? '';
$tables = $pdo->query(
    "SELECT t.*,
            (SELECT COUNT(*) FROM commande c WHERE c.id_table = t.id_table AND c.statut = 'en cours') as commandes_actives
     FROM table_restaurant t ORDER BY t.numero"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tables — Serine&fils</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav class="sidebar">
  <div class="brand">Serine&fils</div>
  <ul class="nav-links">
    <li><a href="dashboard.php">Tableau de bord</a></li>
    <li><a href="commande.php">Commandes</a></li>
    <li><a href="menu.php">Menu & Plats</a></li>
    <li><a href="table.php" class="active">Tables</a></li>
    <li><a href="stock.php">Stock</a></li>
    <li><a href="utilisateur.php">Utilisateurs</a></li>
    <li><a href="statistiques.php">Statistiques</a></li>
    <li><a href="logout.php">Déconnexion</a></li>
  </ul>
</nav>
<div class="main-content">
  <div class="topbar">
    <div>
      <h1 class="page-title">Tables</h1>
      <p class="page-subtitle">Plan de salle</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('modalAjouter')">+ Ajouter une table</button>
  </div>

  <?php if ($msg === 'ajoute'): ?>
  <div class="alert alert-success">✓ Table ajoutée.</div>
  <?php endif; ?>

  <!-- Légende -->
  <div class="d-flex gap-12 mb-24">
    <span class="badge badge-success">● Libre</span>
    <span class="badge badge-danger">● Occupée</span>
    <span class="badge badge-warning">● Réservée</span>
  </div>

  <!-- Grille des tables -->
  <div class="tables-grid mb-24">
    <?php foreach ($tables as $t): ?>
    <div class="table-card <?= $t['statut'] ?>" onclick="openTableModal(<?= $t['id_table'] ?>, <?= $t['numero'] ?>, '<?= $t['statut'] ?>', <?= $t['nombre_places'] ?>)">
      <div class="table-number"><?= $t['numero'] ?></div>
      <div class="table-places"><?= $t['nombre_places'] ?> places</div>
      <div style="margin-top:12px;">
        <?php if ($t['statut'] === 'libre'): ?>
          <span class="badge badge-success">Libre</span>
        <?php elseif ($t['statut'] === 'occupee'): ?>
          <span class="badge badge-danger">Occupée</span>
          <?php if ($t['commandes_actives'] > 0): ?>
          <br><span class="badge badge-warning" style="margin-top:4px;"><?= $t['commandes_actives'] ?> commande(s)</span>
          <?php endif; ?>
        <?php else: ?>
          <span class="badge badge-warning">Réservée</span>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Liste détaillée -->
  <div class="card">
    <div class="card-header"><span class="card-title">Récapitulatif</span></div>
    <div class="table-wrapper">
      <table>
        <thead>
          <tr><th>#</th><th>N° Table</th><th>Capacité</th><th>Statut</th><th>Commandes actives</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($tables as $t): ?>
          <tr>
            <td class="text-muted fs-12"><?= $t['id_table'] ?></td>
            <td class="fw-600">Table <?= $t['numero'] ?></td>
            <td><?= $t['nombre_places'] ?> places</td>
            <td>
              <?php
                $map = ['libre'=>'badge-success','occupee'=>'badge-danger','reservee'=>'badge-warning'];
                echo '<span class="badge '.($map[$t['statut']]??'badge-muted').'">'.ucfirst($t['statut']).'</span>';
              ?>
            </td>
            <td><?= $t['commandes_actives'] > 0 ? '<span class="badge badge-warning">'.$t['commandes_actives'].'</span>' : '—' ?></td>
            <td>
              <div class="d-flex gap-12">
                <?php if ($t['statut'] !== 'libre'): ?>
                <a href="liberer_table.php?id=<?= $t['id_table'] ?>" class="btn btn-outline btn-sm">Libérer</a>
                <?php endif; ?>
                <a href="supprimer_table.php?id=<?= $t['id_table'] ?>"
                   onclick="return confirm('Supprimer cette table ?')"
                   class="btn btn-danger btn-sm">Supprimer</a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Modal Ajouter -->
  <div class="modal-overlay" id="modalAjouter">
    <div class="modal">
      <div class="modal-header">
        <span class="modal-title">Ajouter une table</span>
        <button class="modal-close" onclick="closeModal('modalAjouter')">✕</button>
      </div>
      <form method="POST" action="ajouter_table.php">
        <div class="modal-body">
          <div class="form-grid">
            <div class="form-group">
              <label class="form-label">Numéro de table</label>
              <input type="number" name="numero" class="form-control" required min="1">
            </div>
            <div class="form-group">
              <label class="form-label">Nombre de places</label>
              <input type="number" name="nombre_places" class="form-control" required min="1" value="4">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Statut initial</label>
            <select name="statut" class="form-control">
              <option value="libre">Libre</option>
              <option value="reservee">Réservée</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline" onclick="closeModal('modalAjouter')">Annuler</button>
          <button type="submit" class="btn btn-primary">Ajouter</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Table -->
  <div class="modal-overlay" id="modalTable">
    <div class="modal">
      <div class="modal-header">
        <span class="modal-title" id="modal-table-title">Table</span>
        <button class="modal-close" onclick="closeModal('modalTable')">✕</button>
      </div>
      <div class="modal-body">
        <p id="modal-table-info" class="text-muted mb-24"></p>
        <form method="POST" action="changer_statut_table.php">
          <input type="hidden" name="id_table" id="modal-table-id">
          <div class="form-group">
            <label class="form-label">Changer le statut</label>
            <select name="statut" id="modal-table-statut" class="form-control">
              <option value="libre">Libre</option>
              <option value="occupee">Occupée</option>
              <option value="reservee">Réservée</option>
            </select>
          </div>
          <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Enregistrer</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

function openTableModal(id, numero, statut, places) {
  document.getElementById('modal-table-title').textContent = 'Table ' + numero;
  document.getElementById('modal-table-info').textContent = places + ' places — Statut actuel : ' + statut;
  document.getElementById('modal-table-id').value = id;
  document.getElementById('modal-table-statut').value = statut;
  openModal('modalTable');
}

document.querySelectorAll('.modal-overlay').forEach(o => {
  o.addEventListener('click', e => { if (e.target === o) o.classList.remove('open'); });
});
</script>
</body>
</html>