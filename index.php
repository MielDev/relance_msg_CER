<?php

// Activer le mode de débogage PHP
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Ajouter cette fonction avant son utilisation
function getClientIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    return filter_var($ip, FILTER_VALIDATE_IP);
}

session_start();
$current_utc_time = date('Y-m-d H:i:s');
$user_login = isset($_SESSION['user_login']) ? $_SESSION['user_login'] : 'Visiteur';

// Vérification du blocage IP
$ip = getClientIP();
$blocked_ips_file = 'blocked_ips.txt';

if (file_exists($blocked_ips_file)) {
    $blocked_ips = file_get_contents($blocked_ips_file);
    if (strpos($blocked_ips, $ip) !== false) {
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
                            Cette mesure est temporaire et vise à protéger la sécurité de nos utilisateurs.
                        </div>
                    </div>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit();
    }
}
// Connexion à la base de données
$host = '127.0.0.1';
$dbname = 'cloudexpert';
$username = 'cloudexpertremote';
$password = 'mpompompo';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// Récupérer la liste des Clients
$stmt_clients = $pdo->query("SELECT id, username, username, interresser_par, sexe FROM Clients");
$Clients = $stmt_clients->fetchAll(PDO::FETCH_ASSOC);

// Récupérer la liste des profils fictifs
$stmt_profils = $pdo->query("SELECT id, username, username, sexe FROM ProfilFictifs");
$profils_fictifs = $stmt_profils->fetchAll(PDO::FETCH_ASSOC);

// Récupération des Conversations existantes avec les détails du client et du profil fictif
$stmt_conversations = $pdo->query("
    SELECT 
        c.id AS conversation_id, 
        c.status, 
        c.est_active,
        cl.username AS username_client, 
        pf.username AS username_profil_fictif,
        (SELECT contenu FROM Messages WHERE conversation_id = c.id ORDER BY createdAt DESC LIMIT 1) AS dernier_message,
        (SELECT expediteur_type FROM Messages WHERE conversation_id = c.id ORDER BY createdAt DESC LIMIT 1) AS dernier_expediteur_type,
        (SELECT createdAt FROM Messages WHERE conversation_id = c.id ORDER BY createdAt DESC LIMIT 1) AS date_dernier_message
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
        WHERE createdAt = (
            SELECT MAX(createdAt) 
            FROM Messages m2 
            WHERE m2.conversation_id = m1.conversation_id
        )
    ) m ON m.conversation_id = c.id
    WHERE TIMESTAMPDIFF(MINUTE, m.createdAt, NOW()) >= :intervalle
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
    <title>Création de Conversation</title>
    <!-- Inclure jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Inclure Select2 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

     <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <link href="styles.css" rel="stylesheet">
    
    <!-- <style>
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
    </style> -->
</head>
<body class="bg-light">
    
<div class="container">
    <div class="form-container">
        <div class="form-header">
            <h1 class="mb-0">
                <i class="fas fa-comments me-2"></i>
                Créer une Nouvelle Conversation
            </h1>
        </div>

        <form id="conversationForm" action="traitement_conversation.php" method="post">
            <!-- Section Clients -->
            <div class="form-section">
                <div class="form-section-title">
                    <i class="fas fa-users"></i>
                    Sélection des Clients
                </div>
                
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">
                            <i class="fas fa-venus-mars me-1"></i>
                            Filtrer par sexe
                        </label>
                        <select id="clientSexeFilter" class="form-select">
                            <option value="">Tous les sexes</option>
                            <option value="Femme">Femme</option>
                            <option value="Homme">Homme</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">
                            <i class="fas fa-heart me-1"></i>
                            Filtrer par préférence
                        </label>
                        <select id="clientInterestFilter" class="form-select">
                            <option value="">Toutes les préférences</option>
                            <option value="Femme">Intéressé par les femmes</option>
                            <option value="Homme">Intéressé par les hommes</option>
                            <option value="Tous">Intéressé par tous</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label">
                            <i class="fas fa-user-check me-1"></i>
                            Sélectionner les Clients
                        </label>
                        <select id="clientSelect" name="client_id[]" class="form-select select2-multiple" required multiple>
                            <?php foreach($Clients as $client): ?>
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

            <!-- Section Profils Fictifs -->
            <div class="form-section">
                <div class="form-section-title">
                    <i class="fas fa-user-circle"></i>
                    Sélection du Profil Fictif
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">
                            <i class="fas fa-filter me-1"></i>
                            Filtrer par sexe
                        </label>
                        <select id="sexeFilter" class="form-select">
                            <option value="">Tous les profils</option>
                            <option value="Femme">Femme</option>
                            <option value="Homme">Homme</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">
                            <i class="fas fa-user-circle me-1"></i>
                            Profil Fictif
                        </label>
                        <select id="profilFictifSelect" name="profil_fictif_id" class="form-select select2-single" required>
                            <option value="">Sélectionnez un profil fictif</option>
                            <?php foreach($profils_fictifs as $profil): ?>
                                <option value="<?= htmlspecialchars($profil['id']) ?>" 
                                        data-sexe="<?= htmlspecialchars($profil['sexe']) ?>">
                                    <?= htmlspecialchars($profil['username']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Section Message -->
            <div class="form-section">
                <div class="form-section-title">
                    <i class="fas fa-envelope"></i>
                    Message Initial
                </div>

                <div class="form-group">
                    <textarea name="contenu_message" rows="5" class="form-control" 
                              placeholder="Écrivez votre message initial ici..." required></textarea>
                </div>
            </div>

            <input type="hidden" name="expediteur_type" value="moderateur">
            
            <div class="text-center mt-4">
                <button type="submit" class="btn btn-submit btn-lg">
                    <i class="fas fa-paper-plane me-2"></i>
                    Créer la Conversation
                </button>
            </div>
        </form>
    </div>
</div>

    
<!-- Après le formulaire de création de conversation, ajoutez ce code -->
 
<div class="container mt-4">
    <h2 class="text-center mb-4">Gestion des Conversations</h2>
    
    <div class="table-responsive">
        <table id="conversationsTable" class="table table-striped table-bordered">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Client</th>
                    <th>Profil Fictif</th>
                    <th>Statut</th>
                    <th>Dernier Message</th>
                    <th>Expéditeur</th>
                    <th>Date Dernier Message</th>
                    <!-- <th>Actions</th> -->
                </tr>
            </thead>
            <tbody>
                <?php foreach($Conversations as $conversation): ?>
                <tr>
                    <td><?= htmlspecialchars($conversation['conversation_id']) ?></td>
                    <td><?= htmlspecialchars($conversation['username_client']) ?></td>
                    <td><?= htmlspecialchars($conversation['username_profil_fictif']) ?></td>
                    <td>
                        <span class="status-badge <?= $conversation['status'] === 'active' ? 'status-active' : 'status-inactive' ?>">
                            <?= htmlspecialchars($conversation['status']) ?>
                        </span>
                    </td>
                  
                               <td style="white-space: pre-wrap;">
    <?= htmlspecialchars($conversation['dernier_message'] ?? 'Aucun message') ?>
</td>
                    <td><?= htmlspecialchars($conversation['dernier_expediteur_type'] ?? 'N/A') ?></td>
                    <td data-order="<?= strtotime($conversation['date_dernier_message'] ?? '') ?>">
                        <?= $conversation['date_dernier_message'] ? date('d/m/Y H:i', strtotime($conversation['date_dernier_message'])) : 'N/A' ?>
                    </td>

                    <!-- <td>
                        <div class="action-buttons">
                            <form action="relancer_conversation.php" method="post" class="relance-form">
                                <input type="hidden" name="conversation_id" value="<?= $conversation['conversation_id'] ?>">
                                <textarea name="message_relance" class="relance-textarea" rows="2" placeholder="Message de relance" require></textarea>
                                <button type="submit" class="btn btn-primary btn-sm">
                                    <i class="fas fa-paper-plane"></i> Relancer
                                </button>
                                <button type="button" class="btn btn-info btn-sm view-details" data-id="<?= $conversation['conversation_id'] ?>">
                                    <i class="fas fa-eye"></i> Voir
                                </button>
                            </form>
                        </div>
                    </td> -->
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>



<div class="container py-4">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h2 class="mb-0">Messages par Intervalle de Temps</h2>
            <div class="btn-group">
                <button class="btn btn-light" id="refreshButton">
                    <i class="fas fa-sync-alt"></i> Actualiser
                </button>
            </div>
        </div>
        
        <div class="card-body">
            <!-- Formulaire de sélection d'intervalle -->
            <form method="GET" class="mb-4">
                <div class="row align-items-end">
                    <div class="col-md-8">
                        <label for="intervalle" class="form-label">
                            <i class="fas fa-clock"></i> Afficher les Conversations avec un dernier message depuis :
                        </label>
                        <select name="intervalle" id="intervalle" class="form-select select2">
                            <?php foreach($intervalles as $minutes => $libelle): ?>
                                <option value="<?= $minutes ?>" <?= $minutes == $intervalle_selectionne ? 'selected' : '' ?>>
                                    <?= $libelle ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-filter"></i> Filtrer
                        </button>
                    </div>
                </div>
            </form>

            <div class="table-responsive">
                <table id="messagesTable" class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Client</th>
                            <th>Profil Fictif</th>
                            <th>Dernier Message</th>
                            <th>Expéditeur</th>
                            <th>Date Dernier Message</th>
                            <th>Temps Écoulé</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($conversations_filtrees)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4">
                                    <i class="fas fa-inbox fa-2x mb-2 text-muted"></i>
                                    <p class="mb-0">Aucune conversation trouvée</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach($conversations_filtrees as $conversation): ?>
                                <tr class="<?= $conversation['minutes_depuis_message'] > 120 ? 'expired' : '' ?>">
                                    <td><?= htmlspecialchars($conversation['conversation_id']) ?></td>
                                    <td>
                                        <i class="fas fa-user"></i> 
                                        <?= htmlspecialchars($conversation['username_client']) ?>
                                    </td>
                                    <td>
                                        <i class="fas fa-user-circle"></i>
                                        <?= htmlspecialchars($conversation['username_profil_fictif']) ?>
                                    </td>
                                   <td style="white-space: pre-wrap;">
    <?= htmlspecialchars($conversation['dernier_message'] ?? 'Aucun message') ?>
</td>
                                    <td>
                                        <i class="fas <?= $conversation['dernier_expediteur_type'] == 'client' ? 'fa-user' : 'fa-robot' ?>"></i>
                                        <?= htmlspecialchars($conversation['dernier_expediteur_type'] ?? 'N/A') ?>
                                    </td>
                                    <td>
                                        <?php 
                                            $date = new DateTime($conversation['date_dernier_message']);
                                            echo $date->format('d/m/Y H:i');
                                        ?>
                                    </td>
                                    <td>
                                        <?php
                                            $minutes = $conversation['minutes_depuis_message'];
                                            $badgeClass = $minutes > 120 ? 'minutes-danger' : 
                                                        ($minutes > 60 ? 'minutes-warning' : 'minutes-normal');
                                        ?>
                                        <span class="minutes-badge <?= $badgeClass ?>">
                                            <?= $minutes ?> min
                                        </span>
                                    </td>
                                    <td>
                                        <div class="relance-form">
                                            <form action="relancer_conversation.php" method="post">
                                                <input type="hidden" name="conversation_id" value="<?= $conversation['conversation_id'] ?>">
                                               <textarea 
    name="message_relance" 
    class="relance-textarea" 
    placeholder="Message de relance..."
    required
    minlength="2"
></textarea>
                                                <div class="action-buttons">
                                                    <button type="submit" class="btn btn-primary btn-sm">
                                                        <i class="fas fa-paper-plane"></i> Relancer
                                                    </button>
                                                    <!-- <button type="button" class="btn btn-info btn-sm view-details"
                                                        data-id="<?= $conversation['conversation_id'] ?>">
                                                        <i class="fas fa-eye"></i> Voir
                                                    </button> -->
                                                </div>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>



<!-- Ajoutez ce script pour améliorer l'affichage -->
<!-- <style>
    table {
        margin-top: 20px;
        width: 100%;
        border-collapse: collapse;
    }
    table th, table td {
        border: 1px solid #ddd;
        padding: 8px;
        text-align: left;
    }
    table th {
        background-color: #f2f2f2;
    }
    textarea {
        width: 100%;
        margin-bottom: 5px;
    }
</style> -->



<!-- Scripts -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    $('#conversationsTable').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/fr-FR.json'
        },
        responsive: true,
        dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>' +
             '<"row"<"col-sm-12"tr>>' +
             '<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
        pageLength: 10,
        lengthMenu: [[5, 10, 25, 50, -1], [5, 10, 25, 50, "Tous"]],
        order: [[6, 'desc']], // Trie par date du dernier message
        columnDefs: [
            {
                targets: 6,
                orderable: false
            }
        ]
    });

    // Gestionnaire pour le bouton "Voir"
    $('.view-details').on('click', function() {
        const conversationId = $(this).data('id');
        // Ajoutez ici votre logique pour afficher les détails
        alert('Affichage des détails de la conversation ' + conversationId);
    });

    // Animation du formulaire de relance
    $('.relance-textarea').focus(function() {
        $(this).animate({
            height: '100px'
        }, 200);
    }).blur(function() {
        if (!$(this).val()) {
            $(this).animate({
                height: '40px'
            }, 200);
        }
    });
});
</script>




<script>
$(document).ready(function() {
    // Initialisation de Select2
    $('.select2').select2({
        theme: 'classic',
        width: '100%'
    });

    // Initialisation de DataTables
    const table = $('#messagesTable').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/fr-FR.json'
        },
        order: [[6, 'desc']], // Trie par temps écoulé
        pageLength: 10,
        responsive: true,
        columnDefs: [
            {
                targets: 7,
                orderable: false
            }
        ]
    });

    // Auto-refresh toutes les 60 secondes
    // setInterval(function() {
    //     location.reload();
    // }, 60000);

    // Bouton refresh manuel
    $('#refreshButton').click(function() {
        location.reload();
    });

    // Animation du textarea
    $('.relance-textarea').focus(function() {
        $(this).animate({
            height: '100px'
        }, 200);
    }).blur(function() {
        if (!$(this).val()) {
            $(this).animate({
                height: '40px'
            }, 200);
        }
    });

  

    // Bouton voir détails
    // $('.view-details').click(function() {
    //     const conversationId = $(this).data('id');
    //     // Ajoutez ici votre logique pour afficher les détails
    //     alert('Affichage des détails de la conversation ' + conversationId);
    // });
});
</script>



     <script>
        $(document).ready(function() {
    // Initialisation des Select2 avec design personnalisé
    $('#clientSelect').select2({
        placeholder: "Sélectionnez un ou plusieurs Clients",
        allowClear: true,
        multiple: true,
        theme: 'bootstrap-5',
        dropdownCssClass: "select2-dropdown-custom",
        templateResult: formatClientOption,
        templateSelection: formatClientSelection,
        language: {
            noResults: () => "Aucun client trouvé",
            searching: () => "Recherche en cours...",
            loadingMore: () => "Chargement de plus de résultats...",
        }
    });

    $('#profilFictifSelect').select2({
        placeholder: "Sélectionnez un profil fictif",
        allowClear: true,
        theme: 'bootstrap-5',
        dropdownCssClass: "select2-dropdown-custom",
        templateResult: formatProfilOption,
        templateSelection: formatProfilSelection,
        language: {
            noResults: () => "Aucun profil trouvé",
            searching: () => "Recherche en cours..."
        }
    });

    // Fonction pour formater les options des Clients
    function formatClientOption(client) {
        if (!client.id) return client.text;
        
        return $(`<div class="select2-option">
            <i class="fas ${client.element.dataset.sexe === 'Homme' ? 'fa-mars' : 'fa-venus'} me-2"></i>
            <span>${client.text}</span>
            <small class="text-muted ms-2">
                <i class="fas fa-heart"></i> 
                ${client.element.dataset.interesse}
            </small>
        </div>`);
    }

    // Fonction pour formater la sélection des Clients
    function formatClientSelection(client) {
        if (!client.id) return client.text;
        
        return $(`<span>
            <i class="fas ${client.element.dataset.sexe === 'Homme' ? 'fa-mars' : 'fa-venus'} me-1"></i>
            ${client.text}
        </span>`);
    }

    // Fonction pour formater les options des profils
    function formatProfilOption(profil) {
        if (!profil.id) return profil.text;
        
        return $(`<div class="select2-option">
            <i class="fas fa-user-circle me-2"></i>
            <span>${profil.text}</span>
            <small class="text-muted ms-2">
                <i class="fas ${profil.element.dataset.sexe === 'Homme' ? 'fa-mars' : 'fa-venus'}"></i>
            </small>
        </div>`);
    }

    // Fonction pour formater la sélection des profils
    function formatProfilSelection(profil) {
        if (!profil.id) return profil.text;
        
        return $(`<span>
            <i class="fas fa-user-circle me-1"></i>
            ${profil.text}
        </span>`);
    }

    // Gestion du filtre par sexe pour les profils fictifs avec animation
    $('#sexeFilter').change(function() {
        var selectedSexe = $(this).val();
        var profilSelect = $('#profilFictifSelect');
        
        profilSelect.val(null).trigger('change');
        
        // Ajouter une animation de chargement
        profilSelect.parent().addClass('loading');
        
        setTimeout(() => {
            profilSelect.find('option').each(function() {
                var optionSexe = $(this).data('sexe');
                if (!selectedSexe || selectedSexe === optionSexe) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
            
            // Retirer l'animation de chargement
            profilSelect.parent().removeClass('loading');
        }, 300);
    });

    // Fonction améliorée de filtrage des Clients
    function filterClients() {
        var selectedInterest = $('#clientInterestFilter').val();
        var selectedSexe = $('#clientSexeFilter').val();
        var clientSelect = $('#clientSelect');
        
        // Ajouter une animation de chargement
        clientSelect.parent().addClass('loading');
        
        setTimeout(() => {
            clientSelect.val(null).trigger('change');
            
            $('#clientSelect option').each(function() {
                if ($(this).val() === '') return;
                
                var optionInterest = $(this).data('interesse');
                var optionSexe = $(this).data('sexe');
                
                var matchInterest = !selectedInterest || 
                                  selectedInterest === optionInterest || 
                                  optionInterest === 'Tous';
                var matchSexe = !selectedSexe || selectedSexe === optionSexe;
                
                $(this).prop('disabled', !(matchInterest && matchSexe));
            });
            
            // Rafraîchir Select2 avec animation
            clientSelect.select2('destroy').select2({
                placeholder: "Sélectionnez un ou plusieurs Clients",
                allowClear: true,
                multiple: true,
                theme: 'bootstrap-5',
                templateResult: formatClientOption,
                templateSelection: formatClientSelection
            });
            
            // Retirer l'animation de chargement
            clientSelect.parent().removeClass('loading');
        }, 300);
    }

    // Gestionnaires d'événements pour les filtres avec retour visuel
    $('#clientInterestFilter, #clientSexeFilter').change(function() {
        $(this).addClass('filter-active');
        filterClients();
    });

    // Style CSS supplémentaire à ajouter
    $('<style>')
        .text(`
            .select2-dropdown-custom {
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            }
            
            .select2-option {
                padding: 6px;
                display: flex;
                align-items: center;
            }
            
            .loading {
                position: relative;
                pointer-events: none;
            }
            
            .loading::after {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(255,255,255,0.8);
                border-radius: 8px;
            }
            
            .filter-active {
                border-color: #4CAF50;
                box-shadow: 0 0 0 0.2rem rgba(76,175,80,0.25);
            }
            
            .select2-container--bootstrap-5 .select2-selection {
                border-radius: 8px;
                transition: all 0.3s ease;
            }
            
            .select2-container--bootstrap-5 .select2-selection:hover {
                border-color: #4CAF50;
            }
        `)
        .appendTo('head');
});
    </script>
</body>
</html>

<?php