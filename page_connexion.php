<?php
// Page de connexion, affichée par index.php. Sans JavaScript, le formulaire s'affiche directement.
// Variables attendues : $erreur_connexion, $essais_restants.

/** Adresse d'un fichier de la page, renouvelée à chaque modification pour éviter une ancienne copie. */
$fichier = static fn(string $nom): string => "connexion/$nom?v=" . filemtime(__DIR__ . "/connexion/$nom");

// Place de chaque conversation endormie : gauche, haut (en %), taille (px), couleur au réveil.
$conversations_endormies = [
    [13, 20, 132, '#ffb454'],
    [22, 52, 104, '#ff8f7a'],
    [9, 74, 118, '#7fd6c2'],
    [87, 17, 118, '#9db8ff'],
    [78, 49, 100, '#ffd966'],
    [91, 70, 136, '#f5a3c7'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#0b1838">
    <title>CER — Connexion</title>
    <link rel="preload" href="connexion/polices/bricolage-grotesque.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= $fichier('commun.css') ?>">
    <link rel="stylesheet" href="<?= $fichier('connexion.css') ?>">
    <script>document.documentElement.classList.add('js');</script>
    <script src="<?= $fichier('connexion.js') ?>" defer></script>
</head>
<body>
<main class="ciel">
    <div class="aube" aria-hidden="true"></div>
    <div class="etoiles" aria-hidden="true"></div>

    <div class="bulles" aria-hidden="true">
        <?php foreach ($conversations_endormies as [$gauche, $haut, $taille, $couleur]): ?>
            <div class="bulle" style="--x:<?= $gauche ?>%;--y:<?= $haut ?>%;--taille:<?= $taille ?>px;--reveil:<?= $couleur ?>">
                <svg viewBox="0 0 120 104">
                    <path class="corps" d="M28 6h64a22 22 0 0 1 22 22v30a22 22 0 0 1-22 22H56L34 99c-2 2-5 0-4-3l3-16h-5A22 22 0 0 1 6 58V28A22 22 0 0 1 28 6Z"/>
                    <path class="dort" d="M36 40q7 7 14 0M70 40q7 7 14 0"/>
                    <g class="eveil">
                        <circle cx="43" cy="39" r="9"/><circle cx="77" cy="39" r="9"/>
                        <g class="pupilles"><circle cx="43" cy="39" r="4.5"/><circle cx="77" cy="39" r="4.5"/></g>
                        <path d="M49 58q11 10 22 0"/>
                    </g>
                </svg>
                <span>z</span><span>z</span>
            </div>
        <?php endforeach; ?>
    </div>

    <svg class="nuages" viewBox="0 0 1440 120" preserveAspectRatio="none" aria-hidden="true"><path d="M0 120V74c40-34 104-38 150-8 30-50 118-60 168-14 44-26 104-20 134 16 46-58 150-62 204-8 40-26 96-22 128 10 36-56 138-66 194-16 44-30 110-26 144 10 42-38 112-42 156-4 46-32 114-30 162 8v52Z"/></svg>

    <div class="accueil">
        <p class="marque">CER, outil de relance</p>
        <h1>Réveillez les conversations</h1>
    </div>

    <form class="lettre" method="post" action="index.php">
        <div class="timbres" aria-hidden="true">
            <?php for ($i = 1; $i <= MAX_LOGIN_ATTEMPTS; $i++): ?>
                <svg class="timbre<?= $i > $essais_restants ? ' annule' : '' ?>" viewBox="0 0 40 46">
                    <rect x="2" y="2" width="36" height="42"/>
                    <path class="motif" d="M9 27 31 13 24 34l-6-6Z"/>
                    <path class="cachet" d="M-4 15q6-6 12 0t12 0 12 0 12 0M-4 24q6-6 12 0t12 0 12 0 12 0M-4 33q6-6 12 0t12 0 12 0 12 0"/>
                </svg>
            <?php endfor; ?>
        </div>

        <h2>Accès à l'outil de relance</h2>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <label for="security_password">Mot de passe</label>
        <div class="champ">
            <input type="password" id="security_password" name="security_password" autocomplete="current-password" aria-describedby="message" required>
            <button type="button" class="voir" aria-pressed="false" aria-label="Afficher le mot de passe" hidden>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="barre" d="M4 20 20 4"/></svg>
            </button>
        </div>

        <p id="message" class="message<?= $erreur_connexion !== '' ? ' erreur' : '' ?>" role="alert"><?= htmlspecialchars($erreur_connexion) ?></p>
        <button type="submit" class="envoyer">Se connecter</button>
    </form>

    <svg class="vol" aria-hidden="true">
        <path class="trace"/>
        <path class="visee"/>
        <g class="avion">
            <polygon class="aile gauche"/><polygon class="aile droite"/>
            <polygon class="pli gauche"/><polygon class="pli droite"/>
        </g>
    </svg>

    <button type="button" class="prise" aria-label="Lancer l'avion pour afficher le mot de passe"></button>
    <p class="consigne" aria-hidden="true">Tirez l'avion en arrière, puis lâchez</p>
</main>
</body>
</html>
