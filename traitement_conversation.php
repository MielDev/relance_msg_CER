<?php
// traitement_conversation.php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . '/connexion.php';
require_once __DIR__ . '/destinataires.php';

$current_utc_time = date('Y-m-d H:i:s');
$user_login = $_SESSION['user_login'] ?? 'Visiteur';

// ── Fonction IP sécurisée ──────────────────────────────────────────────────────
// On utilise uniquement REMOTE_ADDR (non falsifiable par l'utilisateur).
// Si ton serveur est derrière un reverse-proxy de confiance, ajoute ici
// la logique de whitelist d'IPs proxy plutôt que de faire confiance aveuglément
// aux headers HTTP_X_FORWARDED_FOR / HTTP_CLIENT_IP.
function getClientIP(): string {
    return filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP) ?: '0.0.0.0';
}

// ── Vérification du blocage IP ────────────────────────────────────────────────
$ip = getClientIP();

if (file_exists(BLOCKED_IPS_FILE)) {
    $blocked_ips = file($blocked_ips_file = BLOCKED_IPS_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (in_array($ip, $blocked_ips, true)) {
        renderBlockedPage($ip, $current_utc_time, $user_login);
        exit();
    }
}

// ── Mot de passe obligatoire : il se donne sur la page de connexion ────────────
if (empty($_SESSION['password_verified'])) {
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
        http_response_code(403);
        die("Token de sécurité invalide. Veuillez recharger la page.");
    }

    if (isset($_POST['client_id']) && is_array($_POST['client_id'])) {

        $profil_fictif_id  = filter_input(INPUT_POST, 'profil_fictif_id', FILTER_VALIDATE_INT);
        $contenu_message   = trim($_POST['contenu_message'] ?? '');
        $expediteur_type   = 'moderateur'; // Valeur fixée côté serveur, jamais depuis $_POST

        if (!$profil_fictif_id || empty($contenu_message)) {
            die("Erreur : données manquantes ou invalides.");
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
                http_response_code(409);
                die(htmlspecialchars($e->getMessage()));
            } catch (PDOException $e) {
                $pdo->rollBack();
                error_log("Erreur création conversation client #$client_id : " . $e->getMessage());
                die("Une erreur interne est survenue. Veuillez réessayer.");
            }
        }

        $resultat = $envois > 0 ? 'Conversations créées avec succès !' : 'Aucun message envoyé.';
        if ($refuses['bloque'] > 0) {
            $resultat .= " Membres ignorés, car ils ont bloqué ce profil : {$refuses['bloque']}.";
        }
        if ($refuses['supprime'] > 0) {
            $resultat .= " Comptes supprimés ignorés : {$refuses['supprime']}.";
        }

        if ($refuses['profil'] > 0) {
            $resultat .= ' ' . MESSAGES_REFUS['profil'];
        }

        echo '<script>alert(' . json_encode($resultat, JSON_UNESCAPED_UNICODE) . "); window.location.href='index.php';</script>";
    }
}

// ═════════════════════════════════════════════════════════════════════════════
// Fonctions de rendu
// ═════════════════════════════════════════════════════════════════════════════

function renderBlockedPage(string $ip, string $time, string $user): void {
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accès Bloqué</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root { --error:#e74c3c; --primary:#2c3e50; --bg:#ecf0f1; }
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Segoe UI',system-ui,sans-serif; background:var(--bg); min-height:100vh; display:flex; justify-content:center; align-items:center; padding:20px; }
        .card { background:#fff; border-radius:20px; box-shadow:0 10px 30px rgba(0,0,0,.1); overflow:hidden; max-width:700px; width:100%; }
        .card-header { background:var(--error); color:#fff; padding:2rem; text-align:center; }
        .card-header i { font-size:4rem; display:block; margin-bottom:1rem; }
        .card-header h1 { font-size:2rem; font-weight:600; }
        .card-body { padding:2rem; }
        .info-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:1.5rem; margin-bottom:2rem; }
        .info-item { background:#f8f9fa; border-radius:12px; padding:1rem; border:1px solid rgba(0,0,0,.08); }
        .info-label { font-size:.85rem; color:#666; margin-bottom:.4rem; }
        .info-value { font-family:monospace; font-size:1rem; color:var(--primary); word-break:break-all; }
        .notice { text-align:center; padding:1rem; background:rgba(231,76,60,.08); border-radius:10px; color:var(--primary); }
        .btn { display:inline-flex; align-items:center; gap:.5rem; margin-top:1.5rem; padding:.8rem 1.5rem; background:var(--error); color:#fff; border-radius:8px; text-decoration:none; font-weight:600; transition:background .2s; }
        .btn:hover { background:#c0392b; }
        .actions { text-align:center; }
    </style>
</head>
<body>
<div class="card">
    <div class="card-header">
        <i class="fas fa-shield-alt"></i>
        <h1>Accès Bloqué</h1>
        <p>Mesure de sécurité activée</p>
    </div>
    <div class="card-body">
        <div class="info-grid">
            <div class="info-item">
                <div class="info-label"><i class="fas fa-network-wired"></i> Adresse IP</div>
                <div class="info-value"><?= htmlspecialchars($ip) ?></div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="fas fa-clock"></i> Date (UTC)</div>
                <div class="info-value"><?= htmlspecialchars($time) ?></div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="fas fa-user"></i> Utilisateur</div>
                <div class="info-value"><?= htmlspecialchars($user) ?></div>
            </div>
        </div>
        <div class="notice">
            <i class="fas fa-exclamation-triangle"></i>
            Votre accès a été bloqué suite à de multiples tentatives de connexion échouées.
        </div>
        <div class="actions">
            <a href="mailto:kadmieltognon5@gmail.com" class="btn">
                <i class="fas fa-envelope"></i> Contacter le support
            </a>
        </div>
    </div>
</div>
</body>
</html>
    <?php
}
