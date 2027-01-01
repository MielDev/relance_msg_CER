<?php
// Essais de mot de passe, comptés par adresse IP sur le serveur : effacer ses cookies n'y change rien.
// Après MAX_LOGIN_ATTEMPTS erreurs, l'adresse est bloquée, puis tout s'oublie au bout de DUREE_ESSAIS.
// Les adresses écrites à la main dans blocked_ips.txt restent bloquées tant qu'on ne les retire pas.

const FICHIER_ESSAIS = __DIR__ . '/essais_ip.json';
// Une ligne JSON par blocage ou déblocage. Rien n'y est jamais effacé.
const HISTORIQUE_BLOCAGES = __DIR__ . '/historique_blocages.txt';
const DUREE_ESSAIS = 24 * 3600; // secondes après la dernière erreur

/** Adresse comptée. En IPv6, un abonné dispose de tout un bloc /64 : il compte pour une seule adresse. */
function adresse_comptee(string $ip): string
{
    $octets = filter_var($ip, FILTER_VALIDATE_IP) ? inet_pton($ip) : false;
    if ($octets === false || strlen($octets) !== 16) {
        return $ip;
    }
    // IPv4 écrite en IPv6 (::ffff:1.2.3.4) : on garde l'adresse IPv4.
    if (str_starts_with($octets, str_repeat("\0", 10) . "\xff\xff")) {
        return inet_ntop(substr($octets, 12));
    }
    return inet_ntop(substr($octets, 0, 8) . str_repeat("\0", 8)) . '/64';
}

/** Moment où le blocage se lève, ou null si l'adresse n'a pas épuisé ses essais. */
function fin_blocage(string $ip): ?int
{
    $essai = lire_essais()[adresse_comptee($ip)] ?? null;
    return $essai && $essai['nombre'] >= MAX_LOGIN_ATTEMPTS ? $essai['date'] + DUREE_ESSAIS : null;
}

function adresse_bloquee(string $ip): bool
{
    $a_la_main = is_file(BLOCKED_IPS_FILE) ? file(BLOCKED_IPS_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
    return in_array($ip, $a_la_main, true)
        || in_array(adresse_comptee($ip), $a_la_main, true)
        || fin_blocage($ip) !== null;
}

function essais_restants(string $ip): int
{
    return max(0, MAX_LOGIN_ATTEMPTS - (lire_essais()[adresse_comptee($ip)]['nombre'] ?? 0));
}

/** Les essais encore valables. Un fichier illisible donne une liste vide : compter_essai() refusera alors la connexion. */
function lire_essais(): array
{
    $fichier = is_file(FICHIER_ESSAIS) ? fopen(FICHIER_ESSAIS, 'r') : false;
    if (!$fichier || !flock($fichier, LOCK_SH)) {
        return [];
    }
    $essais = decoder_essais(stream_get_contents($fichier));
    fclose($fichier);
    return $essais;
}

function decoder_essais(string $contenu): array
{
    return array_filter(
        json_decode($contenu, true) ?: [],
        static fn(array $essai): bool => $essai['date'] > time() - DUREE_ESSAIS
    );
}

/**
 * Lit et modifie les essais sans qu'une autre requête puisse passer en même temps.
 * @param callable(array &$essais): mixed $action
 */
function modifier_essais(callable $action): mixed
{
    $fichier = fopen(FICHIER_ESSAIS, 'c+');
    if (!$fichier || !flock($fichier, LOCK_EX)) {
        throw new RuntimeException('Fichier des essais inaccessible : ' . FICHIER_ESSAIS);
    }
    try {
        $essais = decoder_essais(stream_get_contents($fichier));
        $resultat = $action($essais);

        $contenu = json_encode($essais, JSON_FORCE_OBJECT);
        rewind($fichier);
        if (!ftruncate($fichier, 0) || fwrite($fichier, $contenu) !== strlen($contenu) || !fflush($fichier)) {
            throw new RuntimeException('Écriture des essais impossible : ' . FICHIER_ESSAIS);
        }
        return $resultat;
    } finally {
        fclose($fichier);
    }
}

/**
 * Compte un essai AVANT de vérifier le mot de passe : des envois simultanés ne peuvent pas dépasser la limite.
 * @return int|null essais restants si celui-ci échoue, ou null si l'adresse n'a plus le droit d'essayer
 */
function compter_essai(string $ip): ?int
{
    return modifier_essais(static function (array &$essais) use ($ip): ?int {
        $adresse = adresse_comptee($ip);
        $nombre = ($essais[$adresse]['nombre'] ?? 0) + 1;
        if ($nombre > MAX_LOGIN_ATTEMPTS) {
            return null;
        }
        $essais[$adresse] = ['nombre' => $nombre, 'date' => time()];
        return MAX_LOGIN_ATTEMPTS - $nombre;
    });
}

function oublier_essais(string $ip): void
{
    modifier_essais(static function (array &$essais) use ($ip): void {
        unset($essais[adresse_comptee($ip)]);
    });
}

/** @param string $evenement 'blocage' ou 'deblocage' */
function noter_evenement(string $ip, string $evenement): void
{
    $ligne = json_encode(['ip' => adresse_comptee($ip), 'time' => gmdate('Y-m-d H:i:s'), 'evenement' => $evenement]) . "\n";
    if (file_put_contents(HISTORIQUE_BLOCAGES, $ligne, FILE_APPEND | LOCK_EX) === false) {
        error_log('Historique des blocages inaccessible : ' . HISTORIQUE_BLOCAGES);
    }
}

/**
 * Tous les blocages, du plus récent au plus ancien, y compris ceux notés par l'ancienne version de l'outil.
 * @return list<array{ip: string, debut: int, fin: int, a_la_main: bool}>
 */
function historique_blocages(): array
{
    $blocages = [];
    foreach ([BLOCKED_IPS_JSON, HISTORIQUE_BLOCAGES] as $fichier) {
        foreach (is_file($fichier) ? file($fichier, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [] as $ligne) {
            $note = json_decode($ligne, true);
            if (!isset($note['ip'], $note['time'])) {
                continue;
            }
            $date = strtotime($note['time'] . ' UTC');
            if (($note['evenement'] ?? 'blocage') === 'blocage') {
                $blocages[] = ['ip' => $note['ip'], 'debut' => $date, 'fin' => $date + DUREE_ESSAIS, 'a_la_main' => false];
                continue;
            }
            // Un déblocage met fin au dernier blocage de la même adresse.
            for ($i = count($blocages) - 1; $i >= 0; $i--) {
                if ($blocages[$i]['ip'] === $note['ip']) {
                    $blocages[$i] = ['fin' => $date, 'a_la_main' => true] + $blocages[$i];
                    break;
                }
            }
        }
    }
    return array_reverse($blocages);
}
