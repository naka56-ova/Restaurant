<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
if (!empty($_SESSION['user']['doit_changer_mdp'])) { header('Location: changer_mdp.php'); exit; }
include 'conBD.php';

// Admin seulement
if ($_SESSION['user']['role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

$msg = $_GET['msg'] ?? '';
$utilisateurs = $pdo->query("SELECT * FROM utilisateur ORDER BY role, nom")->fetchAll();
$roles = ['admin', 'serveur', 'cuisinier', 'manager'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Utilisateurs — Serine&fils</title>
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
    <li><a href="stock.php">Stock</a></li>
    <li><a href="utilisateur.php" class="active">Utilisateurs</a></li>
    <li><a href="statistiques.php">Statistiques</a></li>
    <li><a href="logout.php">Déconnexion</a></li>
  </ul>
</nav>
<div class="main-content">
  <div class="topbar">
    <div>
      <h1 class="page-title">Utilisateurs</h1>
      <p class="page-subtitle">Gestion du personnel</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('modalAjouter')">+ Ajouter un utilisateur</button>
  </div>

  <?php if ($msg === 'ajoute'): ?><div class="alert alert-success">✓ Utilisateur créé.</div><?php endif; ?>
  <?php if ($msg === 'supprime'): ?><div class="alert alert-success">✓ Utilisateur supprimé.</div><?php endif; ?>
  <?php if ($msg === 'email_invalide'): ?><div class="alert alert-danger">⚠ L'adresse email est invalide.</div><?php endif; ?>
  <?php if ($msg === 'mdp_court'): ?><div class="alert alert-danger">⚠ Le mot de passe doit faire au moins 8 caractères.</div><?php endif; ?>
  <?php if ($msg === 'erreur'): ?><div class="alert alert-danger">⚠ Impossible de créer cet utilisateur (email déjà pris ?).</div><?php endif; ?>

  <div class="card">
    <div class="card-header">
      <span class="card-title"><?= count($utilisateurs) ?> utilisateur<?= count($utilisateurs) > 1 ? 's' : '' ?></span>
    </div>
    <div class="table-wrapper">
      <table>
        <thead>
          <tr><th>#</th><th>Nom</th><th>Email</th><th>Rôle</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($utilisateurs as $u): ?>
          <?php
            $role_badges = [
              'admin'     => 'badge-gold',
              'manager'   => 'badge-info',
              'serveur'   => 'badge-success',
              'cuisinier' => 'badge-warning',
            ];
            $rb = $role_badges[$u['role']] ?? 'badge-muted';
          ?>
          <tr>
            <td class="text-muted fs-12"><?= $u['id_user'] ?></td>
            <td>
              <div class="d-flex align-center gap-12">
                <div class="user-avatar" style="width:32px;height:32px;font-size:13px;">
                  <?= strtoupper(substr($u['prenom'] ?: $u['nom'], 0, 1)) ?>
                </div>
                <div class="fw-600"><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?></div>
              </div>
            </td>
            <td class="text-muted"><?= htmlspecialchars($u['email']) ?></td>
            <td><span class="badge <?= $rb ?>"><?= ucfirst($u['role']) ?></span></td>
            <td>
              <?php if ($u['id_user'] != $_SESSION['user']['id_user']): ?>
              <a href="supprimer_utilisateur.php?id=<?= $u['id_user'] ?>"
                 onclick="return confirm('Supprimer cet utilisateur ?')"
                 class="btn btn-danger btn-sm">Supprimer</a>
              <?php else: ?>
              <span class="text-muted fs-12">Vous</span>
              <?php endif; ?>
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
        <span class="modal-title">Ajouter un utilisateur</span>
        <button class="modal-close" onclick="closeModal('modalAjouter')">✕</button>
      </div>
      <form method="POST" action="ajouter_utilisateur.php">
        <div class="modal-body">
          <div class="form-grid">
            <div class="form-group">
              <label class="form-label">Nom</label>
              <input type="text" name="nom" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label">Prénom</label>
              <input type="text" name="prenom" class="form-control">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required>
          </div>
          <div class="form-grid">
            <div class="form-group">
              <label class="form-label">Mot de passe</label>
              <input type="password" name="mot_de_passe" class="form-control" required minlength="8">
            </div>
            <div class="form-group">
              <label class="form-label">Rôle</label>
              <select name="role" class="form-control">
                <?php foreach ($roles as $r): ?>
                <option value="<?= $r ?>"><?= ucfirst($r) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline" onclick="closeModal('modalAjouter')">Annuler</button>
          <button type="submit" class="btn btn-primary">Créer le compte</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
document.querySelectorAll('.modal-overlay').forEach(o => {
  o.addEventListener('click', e => { if (e.target === o) o.classList.remove('open'); });
});
</script>
</body>
</html>