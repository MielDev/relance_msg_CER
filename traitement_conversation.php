<?php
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
// Inclusion du fichier de connexion
require_once 'connexion.php';

// Connexion à la base de données
$pdo = connexionBDD();

// Définition du mot de passe
$correct_password = "moignon168@gmail.com"; // Changez ceci par votre mot de passe souhaité

// Fonction pour obtenir l'IP réelle du visiteur
function getClientIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    return $ip;
}

// Vérification du blocage IP
$ip = getClientIP();
$blocked_ips_file = 'blocked_ips.txt';

if (file_exists($blocked_ips_file)) {
    $blocked_ips = file_get_contents($blocked_ips_file);
    if (strpos($blocked_ips, $ip) !== false) {
        die("Votre IP a été bloquée pour des raisons de sécurité.");
    }
}

// Initialisation du compteur de tentatives
if (!isset($_SESSION['password_attempts'])) {
    $_SESSION['password_attempts'] = 0;
}

// Vérification du mot de passe
if (!isset($_SESSION['password_verified'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['security_password'])) {
        if ($_POST['security_password'] === $correct_password) {
            $_SESSION['password_verified'] = true;
        } else {
            $_SESSION['password_attempts']++;
            
            // Si 3 tentatives échouées
            if ($_SESSION['password_attempts'] >= 3) {
                // Lors du blocage de l'IP, nous allons stocker ces informations
                $blocking_info = [
                    'ip' => $ip,
                    'time' => $current_utc_time,
                    'user' => $user_login
                ];
                // Stocker les informations de blocage (en JSON pour faciliter la lecture ultérieure)
                file_put_contents('blocked_ips_info.json', json_encode($blocking_info) . "\n", FILE_APPEND);
                file_put_contents($blocked_ips_file, $ip . "\n", FILE_APPEND);
                session_destroy();
                
                // Afficher le template de blocage au lieu du message simple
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
            
            // Afficher le formulaire de mot de passe avec message d'erreur
            // echo "Mot de passe incorrect. Tentatives restantes : " . (3 - $_SESSION['password_attempts']);
            ?>
           
           <!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérification de Sécurité</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4CAF50;
            --error-color: #dc3545;
            --text-color: #2c3e50;
            --border-color: #e9ecef;
            --background-color: #f8f9fa;
            --box-shadow: 0 8px 24px rgba(0,0,0,0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e9f2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            color: var(--text-color);
        }

        .container {
            width: 100%;
            max-width: 400px;
            padding: 20px;
        }

        .security-form {
            background: white;
            padding: 2.5rem;
            border-radius: 16px;
            box-shadow: var(--box-shadow);
            animation: fadeIn 0.5s ease-in-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .form-header i {
            font-size: 3rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }

        .form-header h2 {
            color: var(--text-color);
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .form-header p {
            color: #6c757d;
            font-size: 0.9rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .form-group i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #adb5bd;
        }

        .form-control {
            width: 100%;
            padding: 1rem 1rem 1rem 2.5rem;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: var(--background-color);
        }

        .form-control:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 4px rgba(76, 175, 80, 0.1);
        }

        .submit-btn {
            width: 100%;
            padding: 1rem;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .submit-btn:hover {
            background: #43a047;
            transform: translateY(-1px);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        .error-message {
            background: #fff5f5;
            color: var(--error-color);
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            border-left: 4px solid var(--error-color);
            font-size: 0.9rem;
        }

        .attempts-left {
            text-align: center;
            margin-top: 1rem;
            font-size: 0.9rem;
            color: #6c757d;
        }

        /* Animation de chargement */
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
            display: flex;
            justify-content: center;
            align-items: center;
        }

    </style>
</head>
<body>
    <div class="container">
        <form method="POST" class="security-form" id="securityForm">
            <div class="form-header">
                <i class="fas fa-shield-alt"></i>
                <h2>Vérification de Sécurité</h2>
                <p>Veuillez vous authentifier pour continuer</p>
            </div>

            <?php if (isset($_POST['security_password']) && $_POST['security_password'] !== $correct_password): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    Mot de passe incorrect. Tentatives restantes : <?= (3 - $_SESSION['password_attempts']) ?>
                </div>
            <?php endif; ?>

            <div class="form-group">
                <i class="fas fa-lock"></i>
                <input 
                    type="password" 
                    name="security_password" 
                    class="form-control" 
                    placeholder="Entrez le mot de passe"
                    required 
                    autocomplete="current-password"
                >
            </div>

            <button type="submit" class="submit-btn">
                <i class="fas fa-sign-in-alt"></i>
                Valider
            </button>

            <?php if (isset($_SESSION['password_attempts']) && $_SESSION['password_attempts'] > 0): ?>
                <div class="attempts-left">
                    <i class="fas fa-info-circle"></i>
                    <?= (3 - $_SESSION['password_attempts']) ?> tentatives restantes
                </div>
            <?php endif; ?>
        </form>
    </div>

    <script>
        document.getElementById('securityForm').addEventListener('submit', function(e) {
            this.classList.add('loading');
        });
    </script>
</body>
</html>
            <?php
            exit();
        }
    } else {
        // Afficher le formulaire de mot de passe initial
        ?>
           <!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérification de Sécurité</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4CAF50;
            --error-color: #dc3545;
            --text-color: #2c3e50;
            --border-color: #e9ecef;
            --background-color: #f8f9fa;
            --box-shadow: 0 8px 24px rgba(0,0,0,0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e9f2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            color: var(--text-color);
        }

        .container {
            width: 100%;
            max-width: 400px;
            padding: 20px;
        }

        .security-form {
            background: white;
            padding: 2.5rem;
            border-radius: 16px;
            box-shadow: var(--box-shadow);
            animation: fadeIn 0.5s ease-in-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .form-header i {
            font-size: 3rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }

        .form-header h2 {
            color: var(--text-color);
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .form-header p {
            color: #6c757d;
            font-size: 0.9rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .form-group i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #adb5bd;
        }

        .form-control {
            width: 100%;
            padding: 1rem 1rem 1rem 2.5rem;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: var(--background-color);
        }

        .form-control:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 4px rgba(76, 175, 80, 0.1);
        }

        .submit-btn {
            width: 100%;
            padding: 1rem;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .submit-btn:hover {
            background: #43a047;
            transform: translateY(-1px);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        .error-message {
            background: #fff5f5;
            color: var(--error-color);
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            border-left: 4px solid var(--error-color);
            font-size: 0.9rem;
        }

        .attempts-left {
            text-align: center;
            margin-top: 1rem;
            font-size: 0.9rem;
            color: #6c757d;
        }

        /* Animation de chargement */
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
            display: flex;
            justify-content: center;
            align-items: center;
        }

    </style>
</head>
<body>
    <div class="container">
        <form method="POST" class="security-form" id="securityForm">
            <div class="form-header">
                <i class="fas fa-shield-alt"></i>
                <h2>Vérification de Sécurité</h2>
                <p>Veuillez vous authentifier pour continuer</p>
            </div>

            <?php if (isset($_POST['security_password']) && $_POST['security_password'] !== $correct_password): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    Mot de passe incorrect. Tentatives restantes : <?= (3 - $_SESSION['password_attempts']) ?>
                </div>
            <?php endif; ?>

            <div class="form-group">
                <i class="fas fa-lock"></i>
                <input 
                    type="password" 
                    name="security_password" 
                    class="form-control" 
                    placeholder="Entrez le mot de passe"
                    required 
                    autocomplete="current-password"
                >
            </div>

            <button type="submit" class="submit-btn">
                <i class="fas fa-sign-in-alt"></i>
                Valider
            </button>

            <?php if (isset($_SESSION['password_attempts']) && $_SESSION['password_attempts'] > 0): ?>
                <div class="attempts-left">
                    <i class="fas fa-info-circle"></i>
                    <?= (3 - $_SESSION['password_attempts']) ?> tentatives restantes
                </div>
            <?php endif; ?>
        </form>
    </div>

    <script>
        document.getElementById('securityForm').addEventListener('submit', function(e) {
            this.classList.add('loading');
        });
    </script>
</body>
</html>
        <?php
        exit();
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if(isset($_POST['client_id']) && is_array($_POST['client_id'])) {
        foreach($_POST['client_id'] as $client_id) {
            $profil_fictif_id = $_POST['profil_fictif_id'];
            $contenu_message = $_POST['contenu_message'];
            // $expediteur_id = $_POST['expediteur_id'];
            $expediteur_type = $_POST['expediteur_type'];

            // Validation des données
            if (empty($client_id) || empty($profil_fictif_id) || empty($contenu_message)) {
                die("Erreur : Veuillez sélectionner un client, un profil fictif et saisir un message.");
            }

            try {
                // Début de la transaction
                $pdo->beginTransaction();

                // Vérifier si une conversation existe déjà
                $stmt_verif_conversation = $pdo->prepare("SELECT id FROM Conversations 
                    WHERE client_id = :client_id 
                    AND profil_fictif_id = :profil_fictif_id
                    AND status != 'terminee'");
                $stmt_verif_conversation->execute([
                    ':client_id' => $client_id,
                    ':profil_fictif_id' => $profil_fictif_id
                ]);
                $conversation_existante = $stmt_verif_conversation->fetch(PDO::FETCH_ASSOC);

                // Créer ou utiliser une conversation existante
                if ($conversation_existante) {
                    $conversation_id = $conversation_existante['id'];
                } else {
                    // Créer une nouvelle conversation
                    $stmt_conversation = $pdo->prepare("INSERT INTO Conversations 
                        (client_id, profil_fictif_id, status, est_active, createdAt, updatedAt) 
                        VALUES (:client_id, :profil_fictif_id, 'active', 1, NOW(), NOW())");
                    $stmt_conversation->execute([
                        ':client_id' => $client_id,
                        ':profil_fictif_id' => $profil_fictif_id
                    ]);
                    $conversation_id = $pdo->lastInsertId();
                }

                // Insérer le message
                $stmt_message = $pdo->prepare("INSERT INTO Messages 
                    (contenu, expediteur_type, expediteur_id, conversation_id, lu, createdAt, updatedAt) 
                    VALUES (:contenu, :expediteur_type, :expediteur_id, :conversation_id, 0, NOW(), NOW())");
                $stmt_message->execute([
                    ':contenu' => $contenu_message,
                    ':expediteur_type' => $expediteur_type,
                    ':expediteur_id' => 14,
                    ':conversation_id' => $conversation_id
                ]);

                // Validation de la transaction
                $pdo->commit();

                echo "<script>
                    alert('Conversation créée et message envoyé avec succès !');
                    window.location.href = 'index.php';
                </script>";

            } catch(PDOException $e) {
                // Annulation de la transaction en cas d'erreur
                $pdo->rollBack();
                
                // Journalisation de l'erreur
                error_log("Erreur lors de la création de la conversation : " . $e->getMessage());
                
                die("Une erreur est survenue. Détails : " . $e->getMessage());
            }
        }
    }
}
?>