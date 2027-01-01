<?php
// L'outil lui-même, affiché par index.php. Variable attendue : $donnees.
// Le contenu des listes est dessiné par outil/outil.js.
$fichier = static fn(string $nom): string => "$nom?v=" . filemtime(__DIR__ . "/$nom");

$onglets = [
    'relances' => ['À relancer', '<path d="M6 4h12a3 3 0 0 1 3 3v6a3 3 0 0 1-3 3h-7l-5 4v-4a3 3 0 0 1-3-3V7a3 3 0 0 1 3-3Z"/><path d="M8 10q1.5 1.5 3 0m2 0q1.5 1.5 3 0"/>'],
    'conversations' => ['Conversations', '<path d="M4 6h16M4 12h16M4 18h10"/>'],
    'nouvelle' => ['Nouvelle', '<path d="M12 5v14M5 12h14"/>'],
    'blocages' => ['Blocages', '<path d="M12 3 5 6v5c0 5 3 8 7 10 4-2 7-5 7-10V6Z"/>'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>CER — Outil de relance</title>
    <link rel="stylesheet" href="<?= $fichier('connexion/commun.css') ?>">
    <link rel="stylesheet" href="<?= $fichier('outil/outil.css') ?>">
    <script>document.documentElement.dataset.theme = localStorage.getItem('cer-relance-theme') || 'nuit';</script>
    <script src="<?= $fichier('outil/outil.js') ?>" defer></script>
</head>
<body>
<header class="barre">
    <a class="marque" href="#relances">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12 22 3l-6 18-5-7Z"/></svg>
        <span>CER <span>Relance</span></span>
    </a>
    <nav class="onglets" aria-label="Navigation principale">
        <?php foreach ($onglets as $nom => [$titre, $icone]): ?>
            <a href="#<?= $nom ?>">
                <svg viewBox="0 0 24 24" aria-hidden="true"><?= $icone ?></svg>
                <?= $titre ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <button type="button" class="theme" aria-label="Mode clair">
        <svg class="soleil" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4.5"/><path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22M5 5l1.7 1.7M17.3 17.3 19 19M19 5l-1.7 1.7M6.7 17.3 5 19"/></svg>
        <svg class="lune" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5Z"/></svg>
    </button>
</header>

<main>
    <section id="ecran-relances" aria-labelledby="titre-relances" hidden>
        <h1 id="titre-relances" tabindex="-1"></h1>
        <fieldset class="choix" id="intervalle">
            <legend>Sans nouveau message depuis</legend>
            <?php foreach ([10 => '10 min', 30 => '30 min', 60 => '1 h', 600 => '10 h', 1440 => '24 h'] as $minutes => $libelle): ?>
                <label><input type="radio" name="intervalle" value="<?= $minutes ?>"<?= $minutes === 1440 ? ' checked' : '' ?>><span><?= $libelle ?></span></label>
            <?php endforeach; ?>
        </fieldset>

        <div class="atelier">
            <div class="colonne">
                <div class="outils">
                    <input type="search" id="chercher-relance" placeholder="Nom ou message" aria-label="Chercher dans les conversations à relancer">
                    <select id="tri-relance" aria-label="Trier">
                        <option value="longtemps">Endormies depuis longtemps</option>
                        <option value="recent">Endormies récemment</option>
                    </select>
                </div>
                <ul class="dormeurs"></ul>
                <div class="pages"></div>
            </div>

            <form class="lettre" id="lettre-relance" hidden>
                <button type="button" class="fermer" aria-label="Fermer la lettre">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6 18 18M18 6 6 18"/></svg>
                </button>
                <h2></h2>
                <p class="de-la-part"></p>
                <blockquote></blockquote>
                <label for="message_relance">Votre relance</label>
                <textarea id="message_relance" name="message_relance" rows="5" minlength="2" required></textarea>
                <p class="message" role="alert"></p>
                <button type="submit" class="envoyer">Envoyer la relance</button>
            </form>
        </div>
    </section>

    <section id="ecran-conversations" aria-labelledby="titre-conversations" hidden>
        <h1 id="titre-conversations" tabindex="-1">Toutes les conversations</h1>
        <fieldset class="choix" id="statuts">
            <legend>Afficher</legend>
        </fieldset>
        <div class="outils">
            <input type="search" id="chercher-conversation" placeholder="Nom ou message" aria-label="Chercher dans toutes les conversations">
            <select id="tri-conversation" aria-label="Trier">
                <option value="recent">Plus récentes</option>
                <option value="ancien">Plus anciennes</option>
                <option value="client">Client, de A à Z</option>
            </select>
        </div>
        <table>
            <thead><tr><th>Client</th><th>Profil fictif</th><th>Dernier message</th><th>Date</th><th>Statut</th></tr></thead>
            <tbody></tbody>
        </table>
        <div class="pages"></div>
    </section>

    <section id="ecran-nouvelle" aria-labelledby="titre-nouvelle" hidden>
        <h1 id="titre-nouvelle" tabindex="-1">Écrire à des clients</h1>
        <div class="atelier">
            <div class="colonne destinataires">
                <div class="annuaire" id="annuaire-clients">
                    <h2>À qui ?</h2>
                    <input type="search" placeholder="Chercher un client" aria-label="Chercher un client">
                    <div class="filtres">
                        <select data-filtre="sexe" aria-label="Sexe du client">
                            <option value="">Tous les sexes</option>
                            <option value="Femme">Femmes</option>
                            <option value="Homme">Hommes</option>
                        </select>
                        <select data-filtre="recherche" aria-label="Ce que le client recherche">
                            <option value="">Toutes les préférences</option>
                            <option value="Femme">Cherche une femme</option>
                            <option value="Homme">Cherche un homme</option>
                        </select>
                    </div>
                    <ul></ul>
                </div>
                <div class="annuaire" id="annuaire-profils">
                    <h2>De la part de qui ?</h2>
                    <input type="search" placeholder="Chercher un profil fictif" aria-label="Chercher un profil fictif">
                    <div class="filtres">
                        <select data-filtre="sexe" aria-label="Sexe du profil">
                            <option value="">Tous les sexes</option>
                            <option value="Femme">Femmes</option>
                            <option value="Homme">Hommes</option>
                        </select>
                    </div>
                    <ul></ul>
                </div>
            </div>

            <form class="lettre" id="lettre-nouvelle" novalidate>
                <h2></h2>
                <p class="de-la-part"></p>
                <label for="contenu_message">Votre message</label>
                <textarea id="contenu_message" name="contenu_message" rows="7"></textarea>
                <p class="message" role="alert"></p>
                <button type="submit" class="envoyer"></button>
            </form>
        </div>
    </section>

    <section id="ecran-blocages" aria-labelledby="titre-blocages" hidden>
        <h1 id="titre-blocages" tabindex="-1">Historique des blocages</h1>
        <p class="sous-titre">Une adresse est bloquée 24 heures après <?= MAX_LOGIN_ATTEMPTS ?> erreurs de mot de passe.</p>
        <table>
            <thead><tr><th>Adresse IP</th><th>Bloquée le</th><th>Fin du blocage</th><th>État</th><th><span class="cache">Action</span></th></tr></thead>
            <tbody></tbody>
        </table>
        <div class="pages"></div>
    </section>
</main>

<div class="annonce" role="status"></div>
<script type="application/json" id="donnees"><?= json_encode($donnees + ['jeton' => $_SESSION['csrf_token']], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
</body>
</html>
