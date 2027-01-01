<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . '/connexion.php';
require_once __DIR__ . '/essais.php';

$current_utc_time = date('Y-m-d H:i:s');
$user_login = $_SESSION['user_login'] ?? 'Visiteur';

// IP : on utilise uniquement REMOTE_ADDR (non falsifiable côté client)
$ip = filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP) ?: '0.0.0.0';

// Génération du token CSRF si absent
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Vérification du blocage IP
if (adresse_bloquee($ip)) {
    $fin_blocage = fin_blocage($ip);
        ?>
        <!DOCTYPE html>
        <html lang="fr">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Accès Bloqué | Sécurité</title>
            <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
            <style>
                :root {
                    --primary-color: #2c3e50;
                    --error-color: #e74c3c;
                    --warning-color: #f39c12;
                    --success-color: #27ae60;
                    --background-color: #ecf0f1;
                    --card-background: #ffffff;
                    --text-color: #2c3e50;
                }

                * {
                    margin: 0;
                    padding: 0;
                    box-sizing: border-box;
                }

                body {
                    font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
                    background: var(--background-color);
                    min-height: 100vh;
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    padding: 20px;
                }

                .error-container {
                    max-width: 800px;
                    width: 100%;
                    animation: slideIn 0.5s ease-out;
                }

                @keyframes slideIn {
                    from {
                        transform: translateY(-50px);
                        opacity: 0;
                    }
                    to {
                        transform: translateY(0);
                        opacity: 1;
                    }
                }

                .error-card {
                    background: var(--card-background);
                    border-radius: 20px;
                    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
                    overflow: hidden;
                }

                .error-header {
                    background: var(--error-color);
                    color: white;
                    padding: 2rem;
                    text-align: center;
                    position: relative;
                }

                .error-icon {
                    font-size: 4rem;
                    margin-bottom: 1rem;
                    animation: pulse 2s infinite;
                }

                @keyframes pulse {
                    0% { transform: scale(1); }
                    50% { transform: scale(1.1); }
                    100% { transform: scale(1); }
                }

                .error-title {
                    font-size: 2rem;
                    font-weight: 600;
                    margin-bottom: 0.5rem;
                }

                .error-subtitle {
                    font-size: 1.1rem;
                    opacity: 0.9;
                }

                .error-body {
                    padding: 2rem;
                }

                .info-grid {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                    gap: 1.5rem;
                    margin: 2rem 0;
                }

                .info-card {
                    background: #f8f9fa;
                    border-radius: 15px;
                    padding: 1.5rem;
                    transition: transform 0.3s ease;
                    border: 1px solid rgba(0,0,0,0.1);
                }

                .info-card:hover {
                    transform: translateY(-5px);
                }

                .info-icon {
                    font-size: 2rem;
                    margin-bottom: 1rem;
                    color: var(--error-color);
                }

                .info-label {
                    font-size: 0.9rem;
                    color: #666;
                    margin-bottom: 0.5rem;
                }

                .info-value {
                    font-family: 'Consolas', monospace;
                    font-size: 1.1rem;
                    color: var(--primary-color);
                    background: rgba(236, 240, 241, 0.5);
                    padding: 0.75rem;
                    border-radius: 8px;
                    border: 1px solid rgba(0,0,0,0.1);
                    word-break: break-all;
                }

                .action-buttons {
                    display: flex;
                    justify-content: center;
                    gap: 1rem;
                    margin-top: 2rem;
                }

                .btn {
                    padding: 1rem 2rem;
                    border-radius: 10px;
                    text-decoration: none;
                    font-weight: 600;
                    transition: all 0.3s ease;
                    display: inline-flex;
                    align-items: center;
                    gap: 0.5rem;
                }

                .btn-primary {
                    background: var(--error-color);
                    color: white;
                }

                .btn-primary:hover {
                    background: #c0392b;
                    transform: translateY(-2px);
                }

                .security-notice {
                    text-align: center;
                    margin-top: 2rem;
                    padding: 1rem;
                    background: rgba(231, 76, 60, 0.1);
                    border-radius: 10px;
                    color: var(--text-color);
                }

                @media (max-width: 768px) {
                    .error-container {
                        margin: 1rem;
                    }
                    .info-grid {
                        grid-template-columns: 1fr;
                    }
                }
            </style>
        </head>
        <body>
            <div class="error-container">
                <div class="error-card">
                    <div class="error-header">
                        <i class="fas fa-shield-alt error-icon"></i>
                        <h1 class="error-title">Accès Bloqué</h1>
                        <p class="error-subtitle">Mesure de sécurité activée</p>
                    </div>

                    <div class="error-body">
                        <div class="info-grid">
                            <div class="info-card">
                                <i class="fas fa-network-wired info-icon"></i>
                                <div class="info-label">Adresse IP</div>
                                <div class="info-value"><?= htmlspecialchars($ip) ?></div>
                            </div>

                            <div class="info-card">
                                <i class="fas fa-clock info-icon"></i>
                                <div class="info-label">Date et Heure (UTC)</div>
                                <div class="info-value"><?= htmlspecialchars($current_utc_time) ?></div>
                            </div>

                            <div class="info-card">
                                <i class="fas fa-user info-icon"></i>
                                <div class="info-label">Utilisateur</div>
                                <div class="info-value"><?= htmlspecialchars($user_login) ?></div>
                            </div>
                        </div>

                        <div class="action-buttons">
                            <a href="mailto:kadmieltognon5@gmail.com" class="btn btn-primary">
                                <i class="fas fa-envelope"></i>
                                Contacter le Support
                            </a>
                        </div>

                        <div class="security-notice">
                            <i class="fas fa-exclamation-triangle"></i>
                            Votre accès a été bloqué suite à de multiples tentatives de connexion échouées.
<?php if ($fin_blocage): ?>
                                Vous pourrez réessayer le <strong><?= formaterDate("@$fin_blocage") ?></strong> (heure de Paris).
                            <?php else: ?>
                                Contactez le support pour le lever.
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit();
}

// ── Mot de passe obligatoire avant tout accès aux données ─────────────────────
if (empty($_SESSION['password_verified'])) {
    $erreur_connexion = '';
    // La page de connexion envoie le formulaire sans se recharger ; sans JavaScript, il part normalement.
    $veut_json = ($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json';
    $repondre = static function (array $reponse): never {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($reponse, JSON_UNESCAPED_UNICODE);
        exit();
    };

    try {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_string($_POST['security_password'] ?? null)) {
            if (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
                $erreur_connexion = 'Session expirée. Veuillez réessayer.';
            } else {
                $essais_restants = compter_essai($ip);

                if ($essais_restants !== null && password_verify($_POST['security_password'], ADMIN_PASSWORD_HASH)) {
                    oublier_essais($ip);
                    session_regenerate_id(true);
                    $_SESSION['password_verified'] = true;
                    if ($veut_json) {
                        $repondre(['ouvert' => true]);
                    }
                    header('Location: index.php');
                    exit();
                }

                if (!$essais_restants) {
                    if ($essais_restants === 0) {
                        noter_evenement($ip, 'blocage');
                    }
                    session_destroy();
                    if ($veut_json) {
                        $repondre(['bloque' => true]);
                    }
                    header('Location: index.php'); // affiche la page « Accès Bloqué »
                    exit();
                }

                $erreur_connexion = 'Mot de passe incorrect. ' . ($essais_restants === 1
                    ? 'Encore une erreur et votre adresse sera bloquée.'
                    : "Essais restants : $essais_restants.");
            }
        }
        $essais_restants ??= essais_restants($ip);
    } catch (RuntimeException $e) {
        // Sans compteur, aucun mot de passe n'est accepté : la limite ne doit jamais sauter.
        error_log($e->getMessage());
        $erreur_connexion = 'Connexion impossible pour le moment. Prévenez l\'administrateur.';
        $essais_restants = MAX_LOGIN_ATTEMPTS;
    }

    if ($veut_json) {
        $repondre(['message' => $erreur_connexion, 'essais' => $essais_restants, 'csrf_token' => $_SESSION['csrf_token']]);
    }
    require __DIR__ . '/page_connexion.php';
    exit();
}

// Connexion à la base de données
require_once __DIR__ . '/destinataires.php';
$pdo = connexionBDD();

// Récupérer la liste des Clients
$stmt_clients = $pdo->query("SELECT id, username, username, interresser_par, sexe FROM Clients WHERE isDeleted IS NOT TRUE");
$Clients = $stmt_clients->fetchAll(PDO::FETCH_ASSOC);

// Récupérer la liste des profils fictifs
$stmt_profils = $pdo->query("SELECT id, username, username, sexe FROM ProfilFictifs WHERE isDeleted IS NOT TRUE");
$profils_fictifs = $stmt_profils->fetchAll(PDO::FETCH_ASSOC);

// Récupération des Conversations existantes avec les détails du client et du profil fictif
$stmt_conversations = $pdo->query("
    SELECT 
        c.id AS conversation_id, 
        c.status, 
        c.est_active,
        cl.username AS username_client, 
        pf.username AS username_profil_fictif,
        (SELECT contenu FROM Messages WHERE conversation_id = c.id ORDER BY createdAt DESC, id DESC LIMIT 1) AS dernier_message,
        (SELECT expediteur_type FROM Messages WHERE conversation_id = c.id ORDER BY createdAt DESC, id DESC LIMIT 1) AS dernier_expediteur_type,
        (SELECT createdAt FROM Messages WHERE conversation_id = c.id ORDER BY createdAt DESC, id DESC LIMIT 1) AS date_dernier_message
    FROM Conversations c
    LEFT JOIN Clients cl ON c.client_id = cl.id
    LEFT JOIN ProfilFictifs pf ON c.profil_fictif_id = pf.id
    ORDER BY date_dernier_message DESC
");
$Conversations = $stmt_conversations->fetchAll(PDO::FETCH_ASSOC);



// Définition des intervalles de temps en minutes
$intervalles = [
    10 => '10 minutes',
    30 => '30 minutes', 
    60 => '1 heure', 
    600 => '10 heures', 
    1440 => '24 heures'
];

// Récupération de l'intervalle sélectionné (par défaut 30 minutes)
$intervalle_selectionne = isset($_GET['intervalle']) ? intval($_GET['intervalle']) : 1440;

// Requête pour récupérer les Conversations avec des Messages plus anciens que l'intervalle spécifié
$query = "
    SELECT 
        c.id AS conversation_id, 
        cl.username AS username_client, 
        pf.username AS username_profil_fictif,
        m.contenu AS dernier_message,
        m.expediteur_type AS dernier_expediteur_type,
        m.createdAt AS date_dernier_message,
        TIMESTAMPDIFF(MINUTE, m.createdAt, NOW()) AS minutes_depuis_message
    FROM Conversations c
    LEFT JOIN Clients cl ON c.client_id = cl.id
    LEFT JOIN ProfilFictifs pf ON c.profil_fictif_id = pf.id
    LEFT JOIN (
        SELECT conversation_id, contenu, expediteur_type, createdAt
        FROM Messages m1
        WHERE m1.id = (
            SELECT m2.id
            FROM Messages m2
            WHERE m2.conversation_id = m1.conversation_id
            ORDER BY m2.createdAt DESC, m2.id DESC
            LIMIT 1
        )
    ) m ON m.conversation_id = c.id
    WHERE TIMESTAMPDIFF(MINUTE, m.createdAt, NOW()) >= :intervalle
      AND " . CONDITION_JOIGNABLE . "
    ORDER BY minutes_depuis_message DESC
";

$stmt = $pdo->prepare($query);
$stmt->bindParam(':intervalle', $intervalle_selectionne, PDO::PARAM_INT);
$stmt->execute();
$conversations_filtrees = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CER — Gestion des Conversations</title>

    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="styles.css" rel="stylesheet">
</head>
<body>

<!-- ══════════════ HEADER ══════════════ -->
<header class="app-header">
    <div class="app-header-inner">
        <div class="app-logo">
            <div class="logo-icon"><i class="fas fa-comments"></i></div>
            <span>CER <b>Conversations</b></span>
        </div>
        <nav class="app-nav">
            <button class="nav-tab active" data-tab="tab-relance">
                <i class="fas fa-bolt"></i> Relances
            </button>
            <button class="nav-tab" data-tab="tab-conversations">
                <i class="fas fa-list"></i> Toutes les Conversations
            </button>
            <button class="nav-tab" data-tab="tab-create">
                <i class="fas fa-plus-circle"></i> Nouvelle Conversation
            </button>
            <a class="nav-tab" href="blocked.php">
                <i class="fas fa-shield-alt"></i> Blocages
            </a>
        </nav>
    </div>
</header>

<?php if (isset($_GET['success'])): ?>
<div class="toast-success" id="toastSuccess">
    <i class="fas fa-check-circle"></i> Action effectuée avec succès !
</div>
<?php endif; ?>

<div class="main-content">

    <!-- ══════════════ ONGLET RELANCES ══════════════ -->
    <section class="tab-section active" id="tab-relance">

        <div class="section-title">
            <div class="title-icon" style="background: linear-gradient(135deg,#eb3349,#f45c43);">
                <i class="fas fa-bolt"></i>
            </div>
            <div>
                <h2>Conversations à Relancer</h2>
                <p>Conversations sans réponse depuis un certain temps</p>
            </div>
        </div>

        <!-- Stats chips -->
        <div class="stats-row">
            <div class="stat-chip">
                <div class="chip-icon" style="background:linear-gradient(135deg,#667eea,#764ba2);">
                    <i class="fas fa-comments"></i>
                </div>
                <div>
                    <div class="chip-value"><?= count($conversations_filtrees) ?></div>
                    <div class="chip-label">À relancer</div>
                </div>
            </div>
            <div class="stat-chip">
                <div class="chip-icon" style="background:linear-gradient(135deg,#eb3349,#f45c43);">
                    <i class="fas fa-fire"></i>
                </div>
                <div>
                    <div class="chip-value"><?= count(array_filter($conversations_filtrees, fn($c) => $c['minutes_depuis_message'] > 120)) ?></div>
                    <div class="chip-label">Urgentes (+2h)</div>
                </div>
            </div>
            <div class="stat-chip">
                <div class="chip-icon" style="background:linear-gradient(135deg,#f7971e,#ffd200);">
                    <i class="fas fa-clock"></i>
                </div>
                <div>
                    <div class="chip-value"><?= $intervalle_selectionne >= 60 ? round($intervalle_selectionne/60).'h' : $intervalle_selectionne.'min' ?></div>
                    <div class="chip-label">Filtre actuel</div>
                </div>
            </div>
        </div>

        <!-- Filtre intervalle -->
        <form method="GET" action="">
            <div class="filter-bar">
                <label for="intervalle"><i class="fas fa-clock"></i> Dernier message depuis :</label>
                <select name="intervalle" id="intervalle" class="form-select">
                    <?php foreach ($intervalles as $minutes => $libelle): ?>
                        <option value="<?= $minutes ?>" <?= $minutes == $intervalle_selectionne ? 'selected' : '' ?>>
                            <?= htmlspecialchars($libelle) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn-filter">
                    <i class="fas fa-filter"></i> Filtrer
                </button>
                <button type="button" class="btn-refresh" id="refreshButton">
                    <i class="fas fa-sync-alt"></i> Actualiser
                </button>
            </div>
        </form>

        <!-- Tableau relances -->
        <div class="card">
            <div class="card-body" style="padding:0;">
                <div class="table-wrapper">
                    <table id="messagesTable" class="table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Client</th>
                                <th>Profil Fictif</th>
                                <th>Dernier Message</th>
                                <th>Expéditeur</th>
                                <th>Date</th>
                                <th>Temps écoulé</th>
                                <th>Relancer</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($conversations_filtrees)): ?>
                            <tr>
                                <td colspan="8" style="text-align:center; padding:3rem; color:#718096;">
                                    <i class="fas fa-inbox" style="font-size:2rem; display:block; margin-bottom:.5rem; opacity:.4;"></i>
                                    Aucune conversation à relancer pour cet intervalle
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($conversations_filtrees as $conv): ?>
                            <?php
                                $mins = $conv['minutes_depuis_message'];
                                $minClass = $mins > 120 ? 'danger' : ($mins > 60 ? 'warn' : 'ok');
                                $clientInitial = strtoupper(substr($conv['username_client'] ?? '?', 0, 1));
                                $profilInitial = strtoupper(substr($conv['username_profil_fictif'] ?? '?', 0, 1));
                                $avatarColors = ['#667eea','#764ba2','#11998e','#2193b0','#f7971e','#eb3349'];
                                $avatarColor = $avatarColors[ord($clientInitial) % count($avatarColors)];
                                $profilColor  = $avatarColors[ord($profilInitial) % count($avatarColors)];
                            ?>
                            <tr class="<?= $mins > 120 ? 'expired' : '' ?>">
                                <td><span class="badge badge-muted"><?= htmlspecialchars($conv['conversation_id']) ?></span></td>
                                <td>
                                    <div class="user-cell">
                                        <div class="user-avatar" style="background:<?= $avatarColor ?>;"><?= $clientInitial ?></div>
                                        <span class="user-name"><?= htmlspecialchars($conv['username_client']) ?></span>
                                    </div>
                                </td>
                                <td>
                                    <div class="user-cell">
                                        <div class="user-avatar" style="background:<?= $profilColor ?>;"><?= $profilInitial ?></div>
                                        <span class="user-name"><?= htmlspecialchars($conv['username_profil_fictif'] ?? 'Profil supprimé') ?></span>
                                    </div>
                                </td>
                                <td><span class="msg-preview" title="<?= htmlspecialchars($conv['dernier_message'] ?? '') ?>"><?= htmlspecialchars($conv['dernier_message'] ?? 'Aucun message') ?></span></td>
                                <td>
                                    <?php $exp = $conv['dernier_expediteur_type'] ?? 'N/A'; ?>
                                    <span class="badge <?= $exp === 'client' ? 'badge-info' : 'badge-primary' ?>">
                                        <i class="fas <?= $exp === 'client' ? 'fa-user' : 'fa-robot' ?>"></i>
                                        <?= htmlspecialchars($exp) ?>
                                    </span>
                                </td>
                                <td><?= formaterDate($conv['date_dernier_message']) ?></td>
                                <td><span class="min-badge <?= $minClass ?>"><?= $mins ?> min</span></td>
                                <td>
                                    <form action="relancer_conversation.php" method="post">
                                        <input type="hidden" name="conversation_id" value="<?= htmlspecialchars($conv['conversation_id']) ?>">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                        <div class="relance-zone">
                                            <textarea name="message_relance" class="relance-input" placeholder="Votre message de relance..." required minlength="2"></textarea>
                                            <button type="submit" class="btn-relance">
                                                <i class="fas fa-paper-plane"></i> Relancer
                                            </button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <!-- ══════════════ ONGLET TOUTES CONVERSATIONS ══════════════ -->
    <section class="tab-section" id="tab-conversations">

        <div class="section-title">
            <div class="title-icon" style="background:linear-gradient(135deg,#2193b0,#6dd5ed);">
                <i class="fas fa-list"></i>
            </div>
            <div>
                <h2>Toutes les Conversations</h2>
                <p>Vue globale de toutes les conversations actives et inactives</p>
            </div>
        </div>

        <!-- Stats chips -->
        <div class="stats-row">
            <div class="stat-chip">
                <div class="chip-icon" style="background:linear-gradient(135deg,#2193b0,#6dd5ed);">
                    <i class="fas fa-comments"></i>
                </div>
                <div>
                    <div class="chip-value"><?= count($Conversations) ?></div>
                    <div class="chip-label">Total</div>
                </div>
            </div>
            <div class="stat-chip">
                <div class="chip-icon" style="background:linear-gradient(135deg,#11998e,#38ef7d);">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div>
                    <div class="chip-value"><?= count(array_filter($Conversations, fn($c) => $c['status'] === 'active')) ?></div>
                    <div class="chip-label">Actives</div>
                </div>
            </div>
            <div class="stat-chip">
                <div class="chip-icon" style="background:linear-gradient(135deg,#eb3349,#f45c43);">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div>
                    <div class="chip-value"><?= count(array_filter($Conversations, fn($c) => $c['status'] !== 'active')) ?></div>
                    <div class="chip-label">Inactives</div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body" style="padding:1.5rem;">
                <div class="table-wrapper">
                    <table id="conversationsTable" class="table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Client</th>
                                <th>Profil Fictif</th>
                                <th>Statut</th>
                                <th>Dernier Message</th>
                                <th>Expéditeur</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($Conversations as $conv): ?>
                            <?php
                                $clientInitial = strtoupper(substr($conv['username_client'] ?? '?', 0, 1));
                                $profilInitial = strtoupper(substr($conv['username_profil_fictif'] ?? '?', 0, 1));
                                $avatarColors = ['#667eea','#764ba2','#11998e','#2193b0','#f7971e','#eb3349'];
                                $avatarColor = $avatarColors[ord($clientInitial) % count($avatarColors)];
                                $profilColor  = $avatarColors[ord($profilInitial) % count($avatarColors)];
                            ?>
                            <tr>
                                <td><span class="badge badge-muted"><?= htmlspecialchars($conv['conversation_id']) ?></span></td>
                                <td>
                                    <div class="user-cell">
                                        <div class="user-avatar" style="background:<?= $avatarColor ?>;"><?= $clientInitial ?></div>
                                        <span class="user-name"><?= htmlspecialchars($conv['username_client']) ?></span>
                                    </div>
                                </td>
                                <td>
                                    <div class="user-cell">
                                        <div class="user-avatar" style="background:<?= $profilColor ?>;"><?= $profilInitial ?></div>
                                        <span class="user-name"><?= htmlspecialchars($conv['username_profil_fictif'] ?? 'Profil supprimé') ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge <?= $conv['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>">
                                        <i class="fas <?= $conv['status'] === 'active' ? 'fa-circle' : 'fa-times-circle' ?>" style="font-size:.6rem;"></i>
                                        <?= htmlspecialchars($conv['status']) ?>
                                    </span>
                                </td>
                                <td><span class="msg-preview" title="<?= htmlspecialchars($conv['dernier_message'] ?? '') ?>"><?= htmlspecialchars($conv['dernier_message'] ?? 'Aucun message') ?></span></td>
                                <td>
                                    <?php $exp = $conv['dernier_expediteur_type'] ?? 'N/A'; ?>
                                    <span class="badge <?= $exp === 'client' ? 'badge-info' : 'badge-primary' ?>">
                                        <i class="fas <?= $exp === 'client' ? 'fa-user' : 'fa-robot' ?>"></i>
                                        <?= htmlspecialchars($exp) ?>
                                    </span>
                                </td>
                                <td data-order="<?= strtotime($conv['date_dernier_message'] ?? '') ?>">
                                    <?= formaterDate($conv['date_dernier_message']) ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <!-- ══════════════ ONGLET CRÉER CONVERSATION ══════════════ -->
    <section class="tab-section" id="tab-create">

        <div class="section-title">
            <div class="title-icon" style="background:linear-gradient(135deg,#667eea,#764ba2);">
                <i class="fas fa-plus-circle"></i>
            </div>
            <div>
                <h2>Nouvelle Conversation</h2>
                <p>Créer une conversation entre un ou plusieurs clients et un profil fictif</p>
            </div>
        </div>

        <div class="form-card">
            <div class="form-card-header">
                <h2><i class="fas fa-comments"></i> Paramètres de la conversation</h2>
                <p>Sélectionnez les participants et rédigez le message d'ouverture</p>
            </div>
            <div class="form-card-body">
                <form id="conversationForm" action="traitement_conversation.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                    <!-- Bloc Clients -->
                    <div class="form-block">
                        <div class="form-block-label"><i class="fas fa-users"></i> Clients</div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Filtrer par sexe</label>
                                <select id="clientSexeFilter" class="form-select">
                                    <option value="">Tous les sexes</option>
                                    <option value="Femme">Femme</option>
                                    <option value="Homme">Homme</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Filtrer par préférence</label>
                                <select id="clientInterestFilter" class="form-select">
                                    <option value="">Toutes les préférences</option>
                                    <option value="Femme">Intéressé par les femmes</option>
                                    <option value="Homme">Intéressé par les hommes</option>
                                    <option value="Tous">Intéressé par tous</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Sélectionner les clients <span style="color:#eb3349;">*</span></label>
                                <select id="clientSelect" name="client_id[]" class="form-select" required multiple>
                                    <?php foreach ($Clients as $client): ?>
                                    <option value="<?= htmlspecialchars($client['id']) ?>"
                                            data-interesse="<?= htmlspecialchars($client['interresser_par']) ?>"
                                            data-sexe="<?= htmlspecialchars($client['sexe']) ?>">
                                        <?= htmlspecialchars($client['username']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Bloc Profil Fictif -->
                    <div class="form-block">
                        <div class="form-block-label"><i class="fas fa-user-circle"></i> Profil Fictif</div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Filtrer par sexe</label>
                                <select id="sexeFilter" class="form-select">
                                    <option value="">Tous les profils</option>
                                    <option value="Femme">Femme</option>
                                    <option value="Homme">Homme</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Profil fictif <span style="color:#eb3349;">*</span></label>
                                <select id="profilFictifSelect" name="profil_fictif_id" class="form-select" required>
                                    <option value="">Sélectionnez un profil fictif</option>
                                    <?php foreach ($profils_fictifs as $profil): ?>
                                    <option value="<?= htmlspecialchars($profil['id']) ?>"
                                            data-sexe="<?= htmlspecialchars($profil['sexe']) ?>">
                                        <?= htmlspecialchars($profil['username']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Bloc Message -->
                    <div class="form-block">
                        <div class="form-block-label"><i class="fas fa-envelope"></i> Message d'ouverture</div>
                        <textarea name="contenu_message" class="form-control" rows="5"
                                  placeholder="Rédigez le message d'ouverture de la conversation..." required></textarea>
                    </div>

                    <div style="text-align:center; margin-top:1.5rem;">
                        <button type="submit" class="btn-submit-main">
                            <i class="fas fa-paper-plane"></i>
                            Créer la Conversation
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>

</div><!-- /main-content -->


<!-- ══════════════ SCRIPTS ══════════════ -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function () {

    // ── Navigation par onglets ──────────────────────────────────
    $('.nav-tab[data-tab]').on('click', function () {
        const target = $(this).data('tab');
        $('.nav-tab').removeClass('active');
        $(this).addClass('active');
        $('.tab-section').removeClass('active');
        $('#' + target).addClass('active');
    });

    // Ouvrir directement l'onglet relance si succès
    <?php if (isset($_GET['success'])): ?>
    // déjà sur relance par défaut
    <?php endif; ?>

    // ── Toast auto-hide ─────────────────────────────────────────
    setTimeout(() => $('#toastSuccess').remove(), 3600);

    // ── Refresh ─────────────────────────────────────────────────
    $('#refreshButton').on('click', () => location.reload());

    // ── DataTable : Relances ────────────────────────────────────
    $('#messagesTable').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/fr-FR.json' },
        order: [[6, 'desc']],
        pageLength: 15,
        responsive: true,
        columnDefs: [{ targets: 7, orderable: false }]
    });

    // ── DataTable : Toutes conversations ────────────────────────
    $('#conversationsTable').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/fr-FR.json' },
        order: [[6, 'desc']],
        pageLength: 15,
        responsive: true,
        columnDefs: [{ targets: 6, orderable: false }]
    });

    // ── Select2 : clients ───────────────────────────────────────
    function initClientSelect2() {
        $('#clientSelect').select2({
            placeholder: 'Sélectionnez un ou plusieurs clients',
            allowClear: true,
            multiple: true,
            theme: 'bootstrap-5',
            language: {
                noResults: () => 'Aucun client trouvé',
                searching: () => 'Recherche...',
            },
            templateResult: (item) => {
                if (!item.id) return item.text;
                const icon = item.element.dataset.sexe === 'Homme' ? 'fa-mars' : 'fa-venus';
                return $(`<span><i class="fas ${icon} me-1"></i> ${item.text}</span>`);
            }
        });
    }
    initClientSelect2();

    // ── Select2 : profil fictif ─────────────────────────────────
    $('#profilFictifSelect').select2({
        placeholder: 'Sélectionnez un profil fictif',
        allowClear: true,
        theme: 'bootstrap-5',
        language: { noResults: () => 'Aucun profil trouvé' }
    });

    // ── Filtre sexe profils fictifs ─────────────────────────────
    $('#sexeFilter').on('change', function () {
        const val = $(this).val();
        $('#profilFictifSelect').val(null).trigger('change');
        $('#profilFictifSelect option').each(function () {
            $(this).prop('disabled', val && $(this).data('sexe') !== val && $(this).val() !== '');
        });
        $('#profilFictifSelect').trigger('change');
    });

    // ── Filtre clients ──────────────────────────────────────────
    function filterClients() {
        const interest = $('#clientInterestFilter').val();
        const sexe     = $('#clientSexeFilter').val();
        $('#clientSelect').val(null).trigger('change');
        $('#clientSelect option').each(function () {
            if (!$(this).val()) return;
            const matchI = !interest || interest === $(this).data('interesse') || $(this).data('interesse') === 'Tous';
            const matchS = !sexe || sexe === $(this).data('sexe');
            $(this).prop('disabled', !(matchI && matchS));
        });
        $('#clientSelect').trigger('change');
    }
    $('#clientInterestFilter, #clientSexeFilter').on('change', filterClients);

    // ── Textarea relance : expand on focus ──────────────────────
    $(document).on('focus', '.relance-input', function () {
        $(this).css('height', '72px');
    }).on('blur', '.relance-input', function () {
        if (!$(this).val()) $(this).css('height', '38px');
    });

});
</script>

</body>
</html>

<?php