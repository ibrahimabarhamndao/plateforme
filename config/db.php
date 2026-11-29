<?php
// Identifiants lus dans les variables d'environnement (Vercel, serveur)
$host     = getenv('DB_HOST');
$dbname   = getenv('DB_NAME');
$username = getenv('DB_USER');
$password = getenv('DB_PASS');

// En local : fichier non versionné qui définit les mêmes variables
if (!$host && file_exists(__DIR__ . '/db.local.php')) {
    require __DIR__ . '/db.local.php';
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    error_log($e->getMessage());               // détail dans les logs serveur
    die("Erreur de connexion à la base de données.");  // message neutre pour l'utilisateur
}