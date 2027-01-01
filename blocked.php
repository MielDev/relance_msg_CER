<?php
// Débloque une adresse. L'historique s'affiche dans l'onglet « Blocages » de index.php.
ini_set('display_errors', 0);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . '/connexion.php';
require_once __DIR__ . '/essais.php';

$ip = filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP) ?: '0.0.0.0';

if (adresse_bloquee($ip) || empty($_SESSION['password_verified'])) {
    header('Location: index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', (string) ($_POST['csrf_token'] ?? ''))) {
        repondre_json(403, ['message' => 'Session expirée. Rechargez la page.']);
    }

    $adresse = (string) ($_POST['adresse'] ?? '');
    if (fin_blocage($adresse) !== null) {
        oublier_essais($adresse);
        noter_evenement($adresse, 'deblocage');
    }
    repondre_json(200, ['message' => "Adresse $adresse débloquée."]);
}

header('Location: index.php#blocages');
