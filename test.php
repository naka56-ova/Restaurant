<?php
$hostname = "sql213.infinityfree.com";
$bdname   = "if0_41396555_restos";
$username = "if0_41396555";
$password = "JGZYSQcuM4xIB";

try {
    $pdo = new PDO("mysql:host=$hostname;dbname=$bdname;charset=utf8", $username, $password);
    echo "Connexion réussie";
} catch (PDOException $e) {
    echo $e->getMessage();
}
?>