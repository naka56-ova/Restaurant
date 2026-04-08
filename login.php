<?php
session_start();
if (isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    include 'conBD.php';

    $email = trim($_POST['email'] ?? '');
    $mdp   = trim($_POST['mot_de_passe'] ?? '');

    try {
        $stmt = $pdo->prepare("SELECT * FROM utilisateur WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // Vérification : on accepte le hash OU le texte clair (pour dépanner l'utilisateur)
            if (password_verify($mdp, $user['mot_de_passe']) || $mdp === $user['mot_de_passe']) {
                $_SESSION['user'] = $user;
                if ($user['doit_changer_mdp']) {
                    header('Location: changer_mdp.php');
                } else {
                    header('Location: dashboard.php');
                }
                exit;
            } else {
                $error = "Mot de passe incorrect pour cet email.";
            }
        } else {
            $error = "Aucun utilisateur trouvé avec cet email ($email).";
        }
    } catch (PDOException $e) {
        $error = "Erreur base de données : " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Connexion — Serine&fils</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="login-page">
  <div class="login-box">
    <div class="login-logo">
      <div class="brand">login</div>
      <div class="tagline">Système de gestion</div>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger">⚠ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label class="form-label">Adresse email</label>
        <input type="email" name="email" class="form-control"
               placeholder="vous@restaurant.com" required
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Mot de passe</label>
        <input type="password" name="mot_de_passe" class="form-control"
               placeholder="••••••••" required>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:8px;">
        Se connecter
      </button>
      <div style="text-align: center; margin-top: 15px;">
        <a href="mot_de_passe_oublie.php" style="color: var(--text-dim); font-size: 13px; text-decoration: none;">Mot de passe oublié ?</a>
      </div>
    </form>

    <div class="divider"></div>
    <p class="text-center" style="font-size:12px;color:var(--text-dim);">
      Compte de démonstration : admin@restaurant.com / admin123
    </p>
  </div>
</div>
</body>
</html>