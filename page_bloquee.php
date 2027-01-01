<?php
// Adresse bloquée, affichée par index.php. Variables attendues : $ip, $fin_blocage (null = sans limite de temps).
$fichier = static fn(string $nom): string => "connexion/$nom?v=" . filemtime(__DIR__ . "/connexion/$nom");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#0b1838">
    <title>CER — Adresse bloquée</title>
    <link rel="stylesheet" href="<?= $fichier('commun.css') ?>">
    <link rel="stylesheet" href="<?= $fichier('connexion.css') ?>">
</head>
<body>
<main class="ciel">
    <div class="etoiles" aria-hidden="true"></div>
    <svg class="nuages" viewBox="0 0 1440 120" preserveAspectRatio="none" aria-hidden="true"><path d="M0 120V74c40-34 104-38 150-8 30-50 118-60 168-14 44-26 104-20 134 16 46-58 150-62 204-8 40-26 96-22 128 10 36-56 138-66 194-16 44-30 110-26 144 10 42-38 112-42 156-4 46-32 114-30 162 8v52Z"/></svg>
    <div class="lettre bloquee">
        <p class="tampon" aria-hidden="true">Retour à l'envoyeur</p>
        <h1>Adresse bloquée</h1>
        <p>Trop de mots de passe incorrects ont été envoyés depuis votre connexion.</p>
        <?php if ($fin_blocage): ?>
            <p>Vous pourrez réessayer le <strong><?= formaterDate("@$fin_blocage") ?></strong>, heure de Paris.</p>
        <?php else: ?>
            <p>Ce blocage n'a pas de date de fin. Écrivez au support pour le lever.</p>
        <?php endif; ?>
        <p class="detail">Votre adresse : <?= htmlspecialchars($ip) ?></p>
        <a class="envoyer" href="mailto:kadmieltognon5@gmail.com">Écrire au support</a>
    </div>
</main>
</body>
</html>
