<?php
// connexion.php
function connexionBDD() {
    $host = '127.0.0.1';
$dbname = 'cloudexpert';
$username = 'cloudexpertremote';
$password = 'mpompompo';
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch(PDOException $e) {
        // Gestion des erreurs de connexion
        error_log("Erreur de connexion à la base de données : " . $e->getMessage());
        die("Erreur de connexion à la base de données. Veuillez réessayer plus tard.");
    }
}
?>