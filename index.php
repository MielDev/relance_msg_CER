<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . '/connexion.php';
require_once __DIR__ . '/essais.php';

// IP : on utilise uniquement REMOTE_ADDR (non falsifiable côté client)
$ip = filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP) ?: '0.0.0.0';

// Génération du token CSRF si absent
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Vérification du blocage IP
if (adresse_bloquee($ip)) {
    $fin_blocage = fin_blocage($ip);
    require __DIR__ . '/page_bloquee.php';
    exit();
}

// ── Mot de passe obligatoire avant tout accès aux données ─────────────────────
if (empty($_SESSION['password_verified'])) {
    $erreur_connexion = '';
    // La page de connexion envoie le formulaire sans se recharger ; sans JavaScript, il part normalement.
    $veut_json = ($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json';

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
                        repondre_json(200, ['ouvert' => true]);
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
                        repondre_json(200, ['bloque' => true]);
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
        repondre_json(200, ['message' => $erreur_connexion, 'essais' => $essais_restants, 'csrf_token' => $_SESSION['csrf_token']]);
    }
    require __DIR__ . '/page_connexion.php';
    exit();
}

require_once __DIR__ . '/donnees.php';
$donnees = donnees_outil(connexionBDD());

// L'outil redemande ses données après chaque envoi, sans recharger la page.
if (isset($_GET['donnees'])) {
    repondre_json(200, $donnees);
}

require __DIR__ . '/page_outil.php';
