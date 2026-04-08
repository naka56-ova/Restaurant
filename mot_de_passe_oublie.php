<?php
session_start();
include 'conBD.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email)) {
        $error = "Veuillez entrer votre adresse email.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Le format de l'adresse email est invalide.";
    } else {
        $stmt = $pdo->prepare("SELECT id_user FROM utilisateur WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $update = $pdo->prepare("UPDATE utilisateur SET reset_token = ?, reset_expires = ? WHERE id_user = ?");
            if ($update->execute([$token, $expires, $user['id_user']])) {
                // Envoi de l'email réel
                $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/Restaurant/reinitialiser_mdp.php?token=" . $token;
                
                $subject = "Réinitialisation de votre mot de passe - Serine&fils";
                $message = "Bonjour,\n\nVous avez demandé la réinitialisation de votre mot de passe pour votre compte sur Serine&fils.\n\n";
                $message .= "Veuillez cliquer sur le lien ci-dessous pour changer votre mot de passe (ce lien expire dans 1 heure) :\n";
                $message .= $reset_link . "\n\n";
                $message .= "Si vous n'êtes pas à l'origine de cette demande, vous pouvez ignorer cet email.\n\nCordialement,\nL'équipe Serine&fils";
                
                $headers = "From: no-reply@lamaison.com\r\n";
                $headers .= "Reply-To: support@lamaison.com\r\n";
                $headers .= "Content-Type: text/plain; charset=utf-8\r\n";

                if (@mail($email, $subject, $message, $headers)) {
                    $success = "Un lien de réinitialisation a été envoyé à votre adresse email.";
                } else {
                    // Fallback si mail() n'est pas configuré (XAMPP local)
                    $success = "Le lien de réinitialisation a été généré avec succès !<br>";
                    $success .= "<small style='color:var(--text-dim)'>Note: PHP mail() n'est pas configuré sur ce serveur local. Voici le lien direct pour vos tests :</small><br>";
                    $success .= "<a href='$reset_link' style='color:var(--gold);'>$reset_link</a>";
                }
            } else {
                $error = "Une erreur est survenue.";
            }
        } else {
            $error = "Aucun compte n'est associé à cette adresse email.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mot de passe oublié — Serine&fils</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    body {
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      margin: 0;
      background: var(--bg-main);
    }
    .recovery-box {
      width: 100%;
      max-width: 400px;
      padding: 30px;
      background: var(--bg-card);
      border: 1px solid var(--border-color);
      border-radius: 12px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    }
    .modal-title { margin-bottom: 20px; display: block; text-align: center; font-size: 20px; font-weight: 600; color: var(--gold); }
  </style>
</head>
<body>
  <div class="recovery-box">
    <span class="modal-title">Récupération de compte</span>
    <p style="color: var(--text-dim); text-align: center; margin-bottom: 24px; font-size: 14px;">
      Entrez votre adresse email pour recevoir un lien de réinitialisation de mot de passe.
    </p>

    <?php if ($error): ?>
      <div class="alert alert-danger" style="margin-bottom: 20px;"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div class="alert alert-success" style="margin-bottom: 20px;"><?= $success ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label class="form-label">Adresse email</label>
        <input type="email" name="email" class="form-control" required placeholder="vous@mail.com">
      </div>
      <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; margin-top: 10px;">
        Envoyer le lien
      </button>
      <div style="text-align: center; margin-top: 20px;">
        <a href="login.php" style="color: var(--text-muted); font-size: 13px;">Retour à la connexion</a>
      </div>
    </form>
  </div>
</body>
</html>
