<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
if ($_SESSION['user']['role'] !== 'admin') { header('Location: index.php'); exit; }
include 'conBD.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom    = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $mdp    = $_POST['mot_de_passe'] ?? '';
    $role   = $_POST['role'] ?? 'serveur';
    $roles_valides = ['admin','serveur','cuisinier','manager'];

    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header('Location: utilisateur.php?msg=email_invalide');
        exit;
    }

    if (strlen($mdp) < 8) {
        header('Location: utilisateur.php?msg=mdp_court');
        exit;
    }

    if ($nom && in_array($role, $roles_valides)) {
        $hash = password_hash($mdp, PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare("INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role, doit_changer_mdp) VALUES (?,?,?,?,?,1)");
            $stmt->execute([$nom, $prenom, $email, $hash, $role]);
            header('Location: utilisateur.php?msg=ajoute');
        } catch (PDOException $e) {
            // Email déjà utilisé
            header('Location: utilisateur.php?msg=erreur');
        }
        exit;
    }
}
header('Location: utilisateur.php');
exit;
