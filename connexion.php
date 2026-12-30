<?php
// connexion.php
require_once __DIR__ . '/config.php';

function connexionBDD(): PDO {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE,        PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        return $pdo;
    } catch (PDOException $e) {
        error_log("Erreur de connexion BDD : " . $e->getMessage());
        http_response_code(500);
        die("Erreur interne. Veuillez réessayer plus tard.");
    }
}
