<?php
// relancer_conversation.php
session_start();
require_once __DIR__ . '/connexion.php';
require_once __DIR__ . '/destinataires.php';

// ── 1. Authentification obligatoire ───────────────────────────────────────────
if (empty($_SESSION['password_verified'])) {
    repondre_json(403, ['message' => "Session expirée. Rechargez la page pour vous reconnecter."]);
}

// ── 2. Méthode POST uniquement ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    repondre_json(405, ['message' => "Méthode non autorisée."]);
}

// ── 3. Vérification du token CSRF ─────────────────────────────────────────────
if (
    empty($_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    repondre_json(403, ['message' => "Session expirée. Rechargez la page pour vous reconnecter."]);
}

// ── 4. Validation des entrées ─────────────────────────────────────────────────
$conversation_id  = filter_input(INPUT_POST, 'conversation_id', FILTER_VALIDATE_INT);
$message_relance  = trim($_POST['message_relance'] ?? '');

if (!$conversation_id || $conversation_id <= 0) {
    repondre_json(400, ['message' => "ID de conversation invalide."]);
}
if (strlen($message_relance) < 2) {
    repondre_json(400, ['message' => "Le message de relance est trop court."]);
}

// ── 5. Connexion et traitement ─────────────────────────────────────────────────
$pdo = connexionBDD();

try {
    // Vérifier que la conversation existe
    $stmt = $pdo->prepare("SELECT client_id, profil_fictif_id FROM Conversations WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $conversation_id]);
    $conversation = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$conversation) {
        repondre_json(404, ['message' => "Conversation introuvable."]);
    }

    $pdo->beginTransaction();

    $refus = motifRefus($pdo, (int) $conversation['client_id'], (int) $conversation['profil_fictif_id']);
    if ($refus !== null) {
        $pdo->rollBack();
        repondre_json(409, ['message' => MESSAGES_REFUS[$refus] . " La relance n'a pas été envoyée."]);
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

    repondre_json(200, ['message' => 'Relance envoyée.']);

} catch (ModerateurInvalide $e) {
    $pdo->rollBack();
    error_log($e->getMessage());
    repondre_json(409, ['message' => $e->getMessage()]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Erreur relance conversation #$conversation_id : " . $e->getMessage());
    repondre_json(500, ['message' => "Une erreur interne est survenue. Veuillez réessayer."]);
}
