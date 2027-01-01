<?php
// Tout ce que l'outil affiche. Le navigateur trie, cherche et filtre lui-même.
require_once __DIR__ . '/destinataires.php';
require_once __DIR__ . '/essais.php';

/** « masculin », « Hommes », « féminin », « Femme »… : ces valeurs viennent de plusieurs formulaires. */
function genre(?string $valeur): ?string
{
    return match (mb_strtolower(mb_substr(trim((string) $valeur), 0, 1))) {
        'h', 'm' => 'Homme',
        'f' => 'Femme',
        default => null
    };
}

function donnees_outil(PDO $pdo): array
{
    $conversations = $pdo->query('
        SELECT c.id, c.status AS statut, cl.username AS client, pf.username AS profil,
               m.contenu AS message, m.expediteur_type AS expediteur, m.createdAt AS date_message,
               TIMESTAMPDIFF(MINUTE, m.createdAt, NOW()) AS minutes,
               (' . CONDITION_JOIGNABLE . ') AS joignable
        FROM Conversations c
        LEFT JOIN Clients cl ON cl.id = c.client_id
        LEFT JOIN ProfilFictifs pf ON pf.id = c.profil_fictif_id
        LEFT JOIN Messages m ON m.id = (
            SELECT m2.id FROM Messages m2
            WHERE m2.conversation_id = c.id
            ORDER BY m2.createdAt DESC, m2.id DESC
            LIMIT 1
        )
        ORDER BY m.createdAt DESC, c.id DESC
    ')->fetchAll(PDO::FETCH_ASSOC);

    $clients = $pdo->query('
        SELECT id, username AS nom, sexe, interresser_par AS recherche
        FROM Clients WHERE isDeleted IS NOT TRUE ORDER BY username
    ')->fetchAll(PDO::FETCH_ASSOC);

    $profils = $pdo->query('
        SELECT id, username AS nom, sexe FROM ProfilFictifs WHERE isDeleted IS NOT TRUE ORDER BY username
    ')->fetchAll(PDO::FETCH_ASSOC);

    return [
        'conversations' => array_map(static fn(array $c): array => [
            'id' => (int) $c['id'],
            'statut' => $c['statut'],
            'client' => $c['client'] ?? 'Client supprimé',
            'profil' => $c['profil'] ?? 'Profil supprimé',
            'message' => $c['message'],
            'auteur' => $c['expediteur'] === 'client' ? 'client' : 'profil',
            'date' => $c['date_message'] ? formaterDate($c['date_message']) : null,
            'minutes' => $c['minutes'] === null ? null : (int) $c['minutes'],
            'joignable' => (bool) $c['joignable']
        ], $conversations),
        'clients' => array_map(static fn(array $c): array => [
            'id' => (int) $c['id'],
            'nom' => $c['nom'],
            'sexe' => genre($c['sexe']),
            'recherche' => genre($c['recherche'])
        ], $clients),
        'profils' => array_map(static fn(array $p): array => [
            'id' => (int) $p['id'],
            'nom' => $p['nom'],
            'sexe' => genre($p['sexe'])
        ], $profils),
        'blocages' => array_map(static fn(array $b): array => [
            'adresse' => $b['ip'],
            'debut' => formaterDate("@{$b['debut']}"),
            'fin' => formaterDate("@{$b['fin']}"),
            'etat' => $b['fin'] > time() ? 'bloquee' : ($b['a_la_main'] ? 'debloquee' : 'terminee')
        ], historique_blocages())
    ];
}
