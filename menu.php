<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
if (!empty($_SESSION['user']['doit_changer_mdp'])) { header('Location: changer_mdp.php'); exit; }
include 'conBD.php';

$msg = $_GET['msg'] ?? '';
$cat_filter = $_GET['categorie'] ?? '';
$search     = $_GET['search'] ?? '';

$sql = "SELECT p.*, c.nom_categorie
        FROM plat p
        LEFT JOIN categorie c ON p.id_categorie = c.id_categorie
        WHERE 1=1";
$params = [];
if ($cat_filter) { $sql .= " AND p.id_categorie = ?"; $params[] = $cat_filter; }
if ($search)     { $sql .= " AND p.nom_plat LIKE ?"; $params[] = "%$search%"; }
$sql .= " ORDER BY c.nom_categorie, p.nom_plat";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$plats = $stmt->fetchAll();

$categories = $pdo->query("SELECT * FROM categorie ORDER BY nom_categorie")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Menu & Plats — Serine&fils</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav class="sidebar">
  <div class="brand">Serine&fils</div>
  <ul class="nav-links">
    <li><a href="dashboard.php">Tableau de bord</a></li>
    <li><a href="commande.php">Commandes</a></li>
    <li><a href="menu.php" class="active">Menu & Plats</a></li>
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
      <h1 class="page-title">Menu &amp; Plats</h1>
      <p class="page-subtitle">Gestion de la carte</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('modalAjouter')">+ Ajouter un plat</button>
  </div>

  <?php if ($msg === 'ajoute'): ?>
  <div class="alert alert-success">✓ Plat ajouté avec succès.</div>
  <?php elseif ($msg === 'modifie'): ?>
  <div class="alert alert-success">✓ Plat modifié avec succès.</div>
  <?php elseif ($msg === 'supprime'): ?>
  <div class="alert alert-success">✓ Plat supprimé.</div>
  <?php endif; ?>

  <!-- Filtres -->
  <div class="card mb-24">
    <div class="card-body" style="padding:16px 24px;">
      <form method="GET" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
        <div class="form-group" style="margin:0;flex:1;min-width:200px;">
          <label class="form-label">Rechercher</label>
          <input type="text" name="search" class="form-control" placeholder="Nom du plat…" value="<?= htmlspecialchars($search) ?>">
        </div>
        <div class="form-group" style="margin:0;">
          <label class="form-label">Catégorie</label>
          <select name="categorie" class="form-control">
            <option value="">Toutes</option>
            <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id_categorie'] ?>" <?= $cat_filter == $cat['id_categorie'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($cat['nom_categorie']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn btn-outline">Filtrer</button>
        <a href="menu.php" class="btn btn-outline">Réinitialiser</a>
      </form>
    </div>
  </div>

  <!-- Tableau des plats -->
  <div class="card">
    <div class="card-header">
      <span class="card-title"><?= count($plats) ?> plat<?= count($plats) > 1 ? 's' : '' ?></span>
    </div>
    <div class="table-wrapper">
      <table>
        <thead>
          <tr>
            <th>#</th><th>Nom du plat</th><th>Catégorie</th><th>Prix</th><th>Disponibilité</th><th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($plats as $p): ?>
          <tr>
            <td class="text-muted fs-12"><?= $p['id_plat'] ?></td>
            <td class="fw-600"><?= htmlspecialchars($p['nom_plat']) ?></td>
            <td><span class="badge badge-gold"><?= htmlspecialchars($p['nom_categorie'] ?? '—') ?></span></td>
            <td class="text-gold fw-600"><?= number_format($p['prix'], 0, ',', ' ') ?> XOF</td>
            <td>
              <?php if ($p['disponibilite']): ?>
                <span class="badge badge-success">● Disponible</span>
              <?php else: ?>
                <span class="badge badge-danger">○ Indisponible</span>
              <?php endif; ?>
            </td>
            <td>
              <div class="d-flex gap-12">
                <button class="btn btn-outline btn-sm"
                  onclick="openEdit(<?= $p['id_plat'] ?>, '<?= addslashes($p['nom_plat']) ?>', <?= $p['prix'] ?>, <?= $p['disponibilite'] ?>, <?= $p['id_categorie'] ?? 'null' ?>)">
                  Modifier
                </button>
                <a href="supprimer_plat.php?id=<?= $p['id_plat'] ?>"
                   onclick="return confirm('Supprimer ce plat ?')"
                   class="btn btn-danger btn-sm">Supprimer</a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($plats)): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--text-dim);padding:40px;">Aucun plat trouvé</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Modal Ajouter -->
  <div class="modal-overlay" id="modalAjouter">
    <div class="modal">
      <div class="modal-header">
        <span class="modal-title">Ajouter un plat</span>
        <button class="modal-close" onclick="closeModal('modalAjouter')">✕</button>
      </div>
      <form method="POST" action="ajouter_plat.php">
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label">Nom du plat</label>
            <input type="text" name="nom_plat" class="form-control" required placeholder="Ex: Thiéboudienne…">
          </div>
          <div class="form-grid">
            <div class="form-group">
              <label class="form-label">Prix (XOF)</label>
              <input type="number" name="prix" class="form-control" step="0.01" required min="0">
            </div>
            <div class="form-group">
              <label class="form-label">Catégorie</label>
              <select name="id_categorie" class="form-control">
                <option value="">Sans catégorie</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id_categorie'] ?>"><?= htmlspecialchars($cat['nom_categorie']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Disponibilité</label>
            <select name="disponibilite" class="form-control">
              <option value="1">Disponible</option>
              <option value="0">Indisponible</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline" onclick="closeModal('modalAjouter')">Annuler</button>
          <button type="submit" class="btn btn-primary">Ajouter le plat</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Modifier -->
  <div class="modal-overlay" id="modalModifier">
    <div class="modal">
      <div class="modal-header">
        <span class="modal-title">Modifier le plat</span>
        <button class="modal-close" onclick="closeModal('modalModifier')">✕</button>
      </div>
      <form method="POST" action="modifier_plat.php">
        <input type="hidden" name="id_plat" id="edit_id">
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label">Nom du plat</label>
            <input type="text" name="nom_plat" id="edit_nom" class="form-control" required>
          </div>
          <div class="form-grid">
            <div class="form-group">
              <label class="form-label">Prix (XOF)</label>
              <input type="number" name="prix" id="edit_prix" class="form-control" step="0.01" required min="0">
            </div>
            <div class="form-group">
              <label class="form-label">Catégorie</label>
              <select name="id_categorie" id="edit_cat" class="form-control">
                <option value="">Sans catégorie</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id_categorie'] ?>"><?= htmlspecialchars($cat['nom_categorie']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Disponibilité</label>
            <select name="disponibilite" id="edit_dispo" class="form-control">
              <option value="1">Disponible</option>
              <option value="0">Indisponible</option>
            </select>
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

function openEdit(id, nom, prix, dispo, cat) {
  document.getElementById('edit_id').value = id;
  document.getElementById('edit_nom').value = nom;
  document.getElementById('edit_prix').value = prix;
  document.getElementById('edit_dispo').value = dispo;
  document.getElementById('edit_cat').value = cat || '';
  openModal('modalModifier');
}

document.querySelectorAll('.modal-overlay').forEach(overlay => {
  overlay.addEventListener('click', e => {
    if (e.target === overlay) overlay.classList.remove('open');
  });
});
</script>
</body>
</html>