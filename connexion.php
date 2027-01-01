<?php
// connexion.php
require_once __DIR__ . '/config.php';

function connexionBDD(): PDO {
    try {
        // utf8mb4 obligatoire : l'« utf8 » de MySQL ne connaît pas les émojis.
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE,        PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        // L'API enregistre toutes les dates en UTC : NOW() doit faire pareil.
        $pdo->exec("SET time_zone = '+00:00'");
        return $pdo;
    } catch (PDOException $e) {
        error_log("Erreur de connexion BDD : " . $e->getMessage());
        http_response_code(500);
        die("Erreur interne. Veuillez réessayer plus tard.");
    }
}

/** Date de la base (UTC) affichée à l'heure de Paris. */
function formaterDate(?string $date): string {
    if (!$date) {
        return 'N/A';
    }
    return (new DateTime($date, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('Europe/Paris'))
        ->format('d/m/Y H:i');
}

/** Envoie une réponse JSON et s'arrête. */
function repondre_json(int $code, array $reponse): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($reponse, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit();
}
