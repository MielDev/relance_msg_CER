<?php
// relancer_conversation.php
session_start();
require_once __DIR__ . '/connexion.php';
require_once __DIR__ . '/destinataires.php';

// ── 1. Authentification obligatoire ───────────────────────────────────────────
if (empty($_SESSION['password_verified'])) {
    http_response_code(403);
    die("Accès interdit. Veuillez vous authentifier via la page principale.");
}

// ── 2. Méthode POST uniquement ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die("Méthode non autorisée.");
}

// ── 3. Vérification du token CSRF ─────────────────────────────────────────────
if (
    empty($_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    http_response_code(403);
    die("Token de sécurité invalide. Veuillez recharger la page et réessayer.");
}

// ── 4. Validation des entrées ─────────────────────────────────────────────────
$conversation_id  = filter_input(INPUT_POST, 'conversation_id', FILTER_VALIDATE_INT);
$message_relance  = trim($_POST['message_relance'] ?? '');

if (!$conversation_id || $conversation_id <= 0) {
    http_response_code(400);
    die("ID de conversation invalide.");
}
if (strlen($message_relance) < 2) {
    http_response_code(400);
    die("Le message de relance est trop court.");
}

// ── 5. Connexion et traitement ─────────────────────────────────────────────────
$pdo = connexionBDD();

try {
    // Vérifier que la conversation existe
    $stmt = $pdo->prepare("SELECT client_id, profil_fictif_id FROM Conversations WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $conversation_id]);
    $conversation = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$conversation) {
        http_response_code(404);
        die("Conversation introuvable.");
    }

    $pdo->beginTransaction();

    $refus = motifRefus($pdo, (int) $conversation['client_id'], (int) $conversation['profil_fictif_id']);
    if ($refus !== null) {
        $pdo->rollBack();
        http_response_code(409);
        die(MESSAGES_REFUS[$refus] . " La relance n'a pas été envoyée.");
    }

    // Insérer le message de relance
    $stmt_msg = $pdo->prepare("
        INSERT INTO Messages
            (contenu, expediteur_type, expediteur_id, conversation_id, lu, createdAt, updatedAt)
        VALUES
            (:contenu, 'moderateur', :expediteur_id, :conversation_id, 0, NOW(), NOW())
    ");
    $stmt_msg->execute([
        ':contenu'         => $message_relance,
        ':expediteur_id'   => MODERATEUR_ID,
        ':conversation_id' => $conversation_id,
    ]);
    noterMontant($pdo, (int) $pdo->lastInsertId());

    // Réactiver la conversation
    $stmt_conv = $pdo->prepare("
        UPDATE Conversations
        SET status = 'active', est_active = 1, updatedAt = NOW()
        WHERE id = :id
    ");
    $stmt_conv->execute([':id' => $conversation_id]);

    $pdo->commit();

    header("Location: index.php?success=1");
    exit();

} catch (ModerateurInvalide $e) {
    $pdo->rollBack();
    error_log($e->getMessage());
    http_response_code(409);
    die(htmlspecialchars($e->getMessage()));
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Erreur relance conversation #$conversation_id : " . $e->getMessage());
    http_response_code(500);
    die("Une erreur interne est survenue. Veuillez réessayer.");
}
