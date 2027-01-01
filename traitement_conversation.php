<?php
// traitement_conversation.php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . '/connexion.php';
require_once __DIR__ . '/essais.php';
require_once __DIR__ . '/destinataires.php';

// ── Adresse bloquée ou mot de passe absent : index.php affiche la page qui convient
$ip = filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP) ?: '0.0.0.0';

if (adresse_bloquee($ip) || empty($_SESSION['password_verified'])) {
    header('Location: index.php');
    exit();
}

// ── Génération du token CSRF si absent ────────────────────────────────────────
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ── Traitement du formulaire de création de conversation ──────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Vérification CSRF
    if (
        empty($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        repondre_json(403, ['message' => "Session expirée. Rechargez la page pour vous reconnecter."]);
    }

    if (isset($_POST['client_id']) && is_array($_POST['client_id'])) {

        $profil_fictif_id  = filter_input(INPUT_POST, 'profil_fictif_id', FILTER_VALIDATE_INT);
        $contenu_message   = trim($_POST['contenu_message'] ?? '');
        $expediteur_type   = 'moderateur'; // Valeur fixée côté serveur, jamais depuis $_POST

        if (!$profil_fictif_id || empty($contenu_message)) {
            repondre_json(400, ['message' => 'Choisissez un profil et écrivez un message.']);
        }

        $pdo = connexionBDD();
        $envois = 0;
        $refuses = ['bloque' => 0, 'supprime' => 0, 'profil' => 0];

        foreach ($_POST['client_id'] as $raw_client_id) {
            $client_id = filter_var($raw_client_id, FILTER_VALIDATE_INT);
            if (!$client_id || $client_id <= 0) continue;

            try {
                $pdo->beginTransaction();

                $refus = motifRefus($pdo, $client_id, $profil_fictif_id);
                if ($refus !== null) {
                    $pdo->rollBack();
                    $refuses[$refus]++;
                    continue;
                }

                // Une conversation terminée est rouverte : jamais deux pour le même couple.
                $stmt_verif = $pdo->prepare("
                    SELECT id, status FROM Conversations
                    WHERE client_id = :client_id
                    AND profil_fictif_id = :profil_fictif_id
                    ORDER BY status = 'terminee', id
                    LIMIT 1
                ");
                $stmt_verif->execute([
                    ':client_id'       => $client_id,
                    ':profil_fictif_id' => $profil_fictif_id,
                ]);
                $conv_existante = $stmt_verif->fetch(PDO::FETCH_ASSOC);

                if ($conv_existante) {
                    $conversation_id = $conv_existante['id'];
                    if ($conv_existante['status'] === 'terminee') {
                        $pdo->prepare("
                            UPDATE Conversations
                            SET status = 'active', est_active = 1, updatedAt = NOW()
                            WHERE id = :id
                        ")->execute([':id' => $conversation_id]);
                    }
                } else {
                    $stmt_conv = $pdo->prepare("
                        INSERT INTO Conversations
                            (client_id, profil_fictif_id, status, est_active, createdAt, updatedAt)
                        VALUES
                            (:client_id, :profil_fictif_id, 'active', 1, NOW(), NOW())
                    ");
                    $stmt_conv->execute([
                        ':client_id'        => $client_id,
                        ':profil_fictif_id' => $profil_fictif_id,
                    ]);
                    $conversation_id = $pdo->lastInsertId();
                }

                $stmt_msg = $pdo->prepare("
                    INSERT INTO Messages
                        (contenu, expediteur_type, expediteur_id, conversation_id, lu, createdAt, updatedAt)
                    VALUES
                        (:contenu, :expediteur_type, :expediteur_id, :conversation_id, 0, NOW(), NOW())
                ");
                $stmt_msg->execute([
                    ':contenu'          => $contenu_message,
                    ':expediteur_type'  => $expediteur_type,
                    ':expediteur_id'    => MODERATEUR_ID,
                    ':conversation_id'  => $conversation_id,
                ]);
                noterMontant($pdo, (int) $pdo->lastInsertId());

                $pdo->commit();
                $envois++;

            } catch (ModerateurInvalide $e) {
                $pdo->rollBack();
                error_log($e->getMessage());
                repondre_json(409, ['message' => $e->getMessage()]);
            } catch (PDOException $e) {
                $pdo->rollBack();
                error_log("Erreur création conversation client #$client_id : " . $e->getMessage());
                repondre_json(500, ['message' => "Une erreur est survenue après $envois envoi(s). Vérifiez les conversations avant de recommencer."]);
            }
        }

        $resultat = match ($envois) {
            0 => 'Aucun message envoyé.',
            1 => 'Message envoyé à 1 client.',
            default => "Message envoyé à $envois clients."
        };
        if ($refuses['bloque'] > 0) {
            $resultat .= " Membres ignorés, car ils ont bloqué ce profil : {$refuses['bloque']}.";
        }
        if ($refuses['supprime'] > 0) {
            $resultat .= " Comptes supprimés ignorés : {$refuses['supprime']}.";
        }

        if ($refuses['profil'] > 0) {
            $resultat .= ' ' . MESSAGES_REFUS['profil'];
        }

        repondre_json(200, ['message' => $resultat, 'envois' => $envois]);
    }
}

header('Location: index.php');
