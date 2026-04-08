<?php
session_start();
include 'conBD.php';

$error = '';
$success = '';
$token = $_GET['token'] ?? '';

if (empty($token)) {
    header('Location: login.php');
    exit;
}

$stmt = $pdo->prepare("SELECT id_user FROM utilisateur WHERE reset_token = ? AND reset_expires > NOW()");
$stmt->execute([$token]);
$user = $stmt->fetch();

if (!$user) {
    $error = "Le lien est invalide ou a expiré.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    $new_mdp = $_POST['new_mdp'] ?? '';
    $confirm_mdp = $_POST['confirm_mdp'] ?? '';

    if (strlen($new_mdp) < 8) {
        $error = "Le mot de passe doit faire au moins 8 caractères.";
    } elseif ($new_mdp !== $confirm_mdp) {
        $error = "Les mots de passe ne correspondent pas.";
    } else {
        $hash = password_hash($new_mdp, PASSWORD_DEFAULT);
        $update = $pdo->prepare("UPDATE utilisateur SET mot_de_passe = ?, reset_token = NULL, reset_expires = NULL, doit_changer_mdp = 0 WHERE id_user = ?");
        if ($update->execute([$hash, $user['id_user']])) {
            $success = "Mot de passe réinitialisé avec succès ! Redirection...";
            header("refresh:2;url=login.php");
        } else {
            $error = "Une erreur est survenue lors de la mise à jour.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Réinitialiser le mot de passe — Serine&fils</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .reset-box {
      max-width: 400px;
      margin: 80px auto;
      padding: 30px;
      background: var(--bg-card);
      border: 1px solid var(--border-color);
      border-radius: 12px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    }
    .modal-title { margin-bottom: 20px; display: block; text-align: center; font-size: 20px; font-weight: 600; color: var(--gold); }
  </style>
</head>
<body style="background: var(--bg-main);">
  <div class="reset-box">
    <span class="modal-title">Nouveau mot de passe</span>
    
    <?php if ($error): ?>
      <div class="alert alert-danger" style="margin-bottom: 20px;"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div class="alert alert-success" style="margin-bottom: 20px;"><?= $success ?></div>
    <?php endif; ?>

    <?php if ($user && !$success): ?>
    <form method="POST">
      <div class="form-group">
        <label class="form-label">Nouveau mot de passe</label>
        <input type="password" name="new_mdp" class="form-control" required minlength="6" placeholder="Au moins 6 caractères">
      </div>
      <div class="form-group">
        <label class="form-label">Confirmer le nouveau mot de passe</label>
        <input type="password" name="confirm_mdp" class="form-control" required minlength="6" placeholder="Répéter le nouveau mot de passe">
      </div>
      <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; margin-top: 10px;">
        Réinitialiser
      </button>
    </form>
    <?php endif; ?>

    <div style="text-align: center; margin-top: 20px;">
      <a href="login.php" style="color: var(--text-muted); font-size: 13px;">Retour à la connexion</a>
    </div>
  </div>
</body>
</html>
