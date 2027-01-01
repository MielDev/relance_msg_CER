<?php
// Essais de mot de passe, comptés par adresse IP sur le serveur : effacer ses cookies n'y change rien.

const FICHIER_ESSAIS = __DIR__ . '/essais_ip.json';
const DUREE_ESSAIS = 24 * 3600; // secondes avant l'oubli des essais ratés

/** Adresse comptée. En IPv6, un abonné dispose de tout un bloc /64 : il compte pour une seule adresse. */
function adresse_comptee(string $ip): string
{
    $octets = inet_pton($ip);
    if ($octets === false || strlen($octets) !== 16) {
        return $ip;
    }
    // IPv4 écrite en IPv6 (::ffff:1.2.3.4) : on garde l'adresse IPv4.
    if (str_starts_with($octets, str_repeat("\0", 10) . "\xff\xff")) {
        return inet_ntop(substr($octets, 12));
    }
    return inet_ntop(substr($octets, 0, 8) . str_repeat("\0", 8)) . '/64';
}

function adresse_bloquee(string $ip): bool
{
    $bloquees = is_file(BLOCKED_IPS_FILE) ? file(BLOCKED_IPS_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
    return in_array($ip, $bloquees, true) || in_array(adresse_comptee($ip), $bloquees, true);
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
        $essais = json_decode(stream_get_contents($fichier), true) ?: [];
        $essais = array_filter($essais, static fn(array $essai): bool => $essai['date'] > time() - DUREE_ESSAIS);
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

function essais_restants(string $ip): int
{
    $adresse = adresse_comptee($ip);
    $rates = modifier_essais(static fn(array &$essais): int => $essais[$adresse]['nombre'] ?? 0);
    return max(0, MAX_LOGIN_ATTEMPTS - $rates);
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
        if ($nombre > MAX_LOGIN_ATTEMPTS || adresse_bloquee($ip)) {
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

/** Bloque l'adresse. Ses essais repartent de zéro, pour le jour où elle sera débloquée à la main. */
function bloquer_adresse(string $ip, string $date, string $utilisateur): void
{
    modifier_essais(static function (array &$essais) use ($ip, $date, $utilisateur): void {
        $adresse = adresse_comptee($ip);
        $info = json_encode(['ip' => $adresse, 'time' => $date, 'user' => $utilisateur]) . "\n";
        file_put_contents(BLOCKED_IPS_JSON, $info, FILE_APPEND | LOCK_EX);
        if (file_put_contents(BLOCKED_IPS_FILE, $adresse . "\n", FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException('Blocage impossible : ' . BLOCKED_IPS_FILE);
        }
        unset($essais[$adresse]);
    });
}
