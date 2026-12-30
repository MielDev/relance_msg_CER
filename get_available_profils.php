<?php
session_start();
require_once 'connexion.php';

header('Content-Type: application/json; charset=utf-8');

// Mot de passe obligatoire (saisi sur index.php)
if (empty($_SESSION['password_verified'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Accès interdit.']);
    exit();
}

$pdo = connexionBDD();

if (isset($_POST['client_id'])) {
    $client_id = $_POST['client_id'];

    // Requête pour récupérer les profils fictifs avec lesquels le client a déjà conversé
    $stmt = $pdo->prepare("
        SELECT DISTINCT pf.id, pf.nom 
        FROM profilfictifs pf
        JOIN conversations c ON c.profil_fictif_id = pf.id
        WHERE c.client_id = :client_id 
        AND c.status != 'terminee'
    ");
    
    $stmt->execute([':client_id' => $client_id]);
    $profils = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Retourner les résultats au format JSON
    echo json_encode($profils);
} else {
    echo json_encode([]);
}
?>