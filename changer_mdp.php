<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }

include 'conBD.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_mdp = $_POST['current_mdp'] ?? '';
    $new_mdp     = $_POST['new_mdp'] ?? '';
    $confirm_mdp = $_POST['confirm_mdp'] ?? '';

    if (empty($current_mdp) || empty($new_mdp) || empty($confirm_mdp)) {
        $error = "Tous les champs sont obligatoires.";
    } elseif ($new_mdp !== $confirm_mdp) {
        $error = "Les nouveaux mots de passe ne correspondent pas.";
    } elseif (strlen($new_mdp) < 8) {
        $error = "Le mot de passe doit faire au moins 8 caractères.";
    } else {
        // Vérifier l'ancien mot de passe (on accepte hash ou clair pour le premier changement)
        $user_id = $_SESSION['user']['id_user'];
        $stmt = $pdo->prepare("SELECT mot_de_passe FROM utilisateur WHERE id_user = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();

        if ($user && (password_verify($current_mdp, $user['mot_de_passe']) || $current_mdp === $user['mot_de_passe'])) {
            $hash = password_hash($new_mdp, PASSWORD_DEFAULT);
            $update = $pdo->prepare("UPDATE utilisateur SET mot_de_passe = ?, doit_changer_mdp = 0 WHERE id_user = ?");
            if ($update->execute([$hash, $user_id])) {
                $_SESSION['user']['doit_changer_mdp'] = 0;
                $success = "Mot de passe mis à jour avec succès! Redirection...";
                header("refresh:2;url=dashboard.php");
            } else {
                $error = "Erreur lors de la mise à jour.";
            }
        } else {
            $error = "Le mot de passe actuel est incorrect.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Changer le mot de passe — Serine&fils</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .change-mdp-box {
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
  <div class="change-mdp-box">
    <span class="modal-title">Changement de mot de passe</span>
    <p style="color: var(--text-dim); text-align: center; margin-bottom: 24px; font-size: 14px;">
      C'est votre première connexion ou votre mot de passe a été réinitialisé. Veuillez en choisir un nouveau.
    </p>

    <?php if ($error): ?>
      <div class="alert alert-danger" style="margin-bottom: 20px;"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div class="alert alert-success" style="margin-bottom: 20px;"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label class="form-label">Mot de passe actuel</label>
        <input type="password" name="current_mdp" class="form-control" required placeholder="Mot de passe temporaire">
      </div>
      <div class="form-group">
        <label class="form-label">Nouveau mot de passe</label>
        <input type="password" name="new_mdp" class="form-control" required minlength="6" placeholder="Au moins 6 caractères">
      </div>
      <div class="form-group">
        <label class="form-label">Confirmer le nouveau mot de passe</label>
        <input type="password" name="confirm_mdp" class="form-control" required minlength="6" placeholder="Répéter le nouveau mot de passe">
      </div>
      <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; margin-top: 10px;">
        Enregistrer le mot de passe
      </button>
    </form>
  </div>
</body>
</html>
