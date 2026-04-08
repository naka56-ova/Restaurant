<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
} else if (!empty($_SESSION['user']['doit_changer_mdp'])) {
    header('Location: changer_mdp.php');
} else {
    header('Location: dashboard.php');
}
exit;