<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
if (!empty($_SESSION['user']['doit_changer_mdp'])) { header('Location: changer_mdp.php'); exit; }
include 'conBD.php';

$msg    = $_GET['msg'] ?? '';
$filter = $_GET['filter'] ?? '';

$sql = "SELECT * FROM stock";
if ($filter === 'alerte') $sql .= " WHERE quantite <= seuil_alerte";
$sql .= " ORDER BY nom_produit";
$produits = $pdo->query($sql)->fetchAll();

$alertes = $pdo->query("SELECT COUNT(*) FROM stock WHERE quantite <= seuil_alerte")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Stock — Serine&fils</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav class="sidebar">
  <div class="brand">Serine&fils</div>
  <ul class="nav-links">
    <li><a href="dashboard.php">Tableau de bord</a></li>
    <li><a href="commande.php">Commandes</a></li>
    <li><a href="menu.php">Menu & Plats</a></li>
    <li><a href="table.php">Tables</a></li>
    <li><a href="stock.php" class="active">Stock</a></li>
    <li><a href="utilisateur.php">Utilisateurs</a></li>
    <li><a href="statistiques.php">Statistiques</a></li>
    <li><a href="logout.php">Déconnexion</a></li>
  </ul>
</nav>
<div class="main-content">
  <div class="topbar">
    <div>
      <h1 class="page-title">Stock</h1>
      <p class="page-subtitle">Gestion des inventaires</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('modalAjouter')">+ Ajouter un produit</button>
  </div>

  <?php if ($msg === 'ajoute'): ?><div class="alert alert-success">✓ Produit ajouté.</div><?php endif; ?>
  <?php if ($msg === 'modifie'): ?><div class="alert alert-success">✓ Stock mis à jour.</div><?php endif; ?>
  <?php if ($alertes > 0): ?>
  <div class="alert alert-danger">⚠ <?= $alertes ?> produit(s) en dessous du seuil d'alerte !</div>
  <?php endif; ?>

  <div class="d-flex gap-12 mb-24">
    <a href="stock.php" class="btn <?= !$filter ? 'btn-primary' : 'btn-outline' ?>">Tous les produits</a>
    <a href="?filter=alerte" class="btn <?= $filter === 'alerte' ? 'btn-primary' : 'btn-outline' ?>">
      ⚠ Alertes seulement <?php if ($alertes > 0): ?><span class="badge badge-danger"><?= $alertes ?></span><?php endif; ?>
    </a>
  </div>

  <div class="card">
    <div class="card-header">
      <span class="card-title"><?= count($produits) ?> produit<?= count($produits) > 1 ? 's' : '' ?></span>
    </div>
    <div class="table-wrapper">
      <table>
        <thead>
          <tr><th>#</th><th>Produit</th><th>Quantité</th><th>Seuil d'alerte</th><th>État</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($produits as $s): ?>
          <?php $alerte = $s['quantite'] <= $s['seuil_alerte']; ?>
          <tr>
            <td class="text-muted fs-12"><?= $s['id_stock'] ?></td>
            <td class="fw-600"><?= htmlspecialchars($s['nom_produit']) ?></td>
            <td class="<?= $alerte ? 'fw-600' : '' ?>" style="color:<?= $alerte ? '#e74c3c' : 'var(--text)' ?>">
              <?= $s['quantite'] ?>
            </td>
            <td class="text-muted"><?= $s['seuil_alerte'] ?></td>
            <td>
              <?php if ($alerte): ?>
                <span class="badge badge-danger">⚠ Alerte</span>
              <?php else: ?>
                <span class="badge badge-success">✓ OK</span>
              <?php endif; ?>
            </td>
            <td>
              <div class="d-flex gap-12">
                <button class="btn btn-outline btn-sm"
                  onclick="openEdit(<?= $s['id_stock'] ?>, '<?= addslashes($s['nom_produit']) ?>', <?= $s['quantite'] ?>, <?= $s['seuil_alerte'] ?>)">
                  Modifier
                </button>
                <a href="supprimer_stock.php?id=<?= $s['id_stock'] ?>"
                   onclick="return confirm('Supprimer ce produit ?')"
                   class="btn btn-danger btn-sm">Supprimer</a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($produits)): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--text-dim);padding:40px;">Aucun produit</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Modal Ajouter -->
  <div class="modal-overlay" id="modalAjouter">
    <div class="modal">
      <div class="modal-header">
        <span class="modal-title">Ajouter un produit</span>
        <button class="modal-close" onclick="closeModal('modalAjouter')">✕</button>
      </div>
      <form method="POST" action="ajouter_stock.php">
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label">Nom du produit</label>
            <input type="text" name="nom_produit" class="form-control" required placeholder="Ex: Riz basmati…">
          </div>
          <div class="form-grid">
            <div class="form-group">
              <label class="form-label">Quantité initiale</label>
              <input type="number" name="quantite" class="form-control" required min="0" value="0">
            </div>
            <div class="form-group">
              <label class="form-label">Seuil d'alerte</label>
              <input type="number" name="seuil_alerte" class="form-control" required min="0" value="10">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline" onclick="closeModal('modalAjouter')">Annuler</button>
          <button type="submit" class="btn btn-primary">Ajouter</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Modifier -->
  <div class="modal-overlay" id="modalModifier">
    <div class="modal">
      <div class="modal-header">
        <span class="modal-title">Modifier le stock</span>
        <button class="modal-close" onclick="closeModal('modalModifier')">✕</button>
      </div>
      <form method="POST" action="modifier_stock.php">
        <input type="hidden" name="id_stock" id="edit_id">
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label">Nom du produit</label>
            <input type="text" name="nom_produit" id="edit_nom" class="form-control" required>
          </div>
          <div class="form-grid">
            <div class="form-group">
              <label class="form-label">Quantité</label>
              <input type="number" name="quantite" id="edit_qte" class="form-control" required min="0">
            </div>
            <div class="form-group">
              <label class="form-label">Seuil d'alerte</label>
              <input type="number" name="seuil_alerte" id="edit_seuil" class="form-control" required min="0">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline" onclick="closeModal('modalModifier')">Annuler</button>
          <button type="submit" class="btn btn-primary">Enregistrer</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
function openEdit(id, nom, qte, seuil) {
  document.getElementById('edit_id').value = id;
  document.getElementById('edit_nom').value = nom;
  document.getElementById('edit_qte').value = qte;
  document.getElementById('edit_seuil').value = seuil;
  openModal('modalModifier');
}
document.querySelectorAll('.modal-overlay').forEach(o => {
  o.addEventListener('click', e => { if (e.target === o) o.classList.remove('open'); });
});
</script>
</body>
</html>