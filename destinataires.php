<?php
// destinataires.php — Qui peut encore recevoir un message.
// Jamais un compte supprimé, ni un membre qui a bloqué le profil, ni au nom d'un profil suspendu.

// Condition SQL à utiliser dans une requête où « c » désigne Conversations et « cl » Clients.
const CONDITION_JOIGNABLE = 'cl.id IS NOT NULL AND cl.isDeleted IS NOT TRUE AND NOT EXISTS (
    SELECT 1 FROM ProfileBlocks pb
    WHERE pb.clientId = c.client_id AND pb.profileId = c.profil_fictif_id
) AND EXISTS (
    SELECT 1 FROM ProfilFictifs p
    WHERE p.id = c.profil_fictif_id AND p.isDeleted IS NOT TRUE
)';

const MESSAGES_REFUS = [
    'bloque'   => 'Ce membre a bloqué ce profil.',
    'supprime' => 'Ce compte a été supprimé.',
    'profil'   => 'Ce profil fictif est suspendu ou supprimé.',
];

/** Le modérateur de config.php ne permet pas de noter le montant. */
class ModerateurInvalide extends RuntimeException {}

/**
 * Renvoie 'supprime', 'bloque', 'profil' (suspendu), ou null si l'envoi est permis.
 * À appeler dans une transaction : la ligne du membre reste verrouillée jusqu'à
 * la fin, comme dans l'API, pour que rien ne change pendant l'envoi.
 */
function motifRefus(PDO $pdo, int $client_id, int $profil_fictif_id): ?string {
    $stmt = $pdo->prepare('SELECT isDeleted FROM Clients WHERE id = :id FOR UPDATE');
    $stmt->execute([':id' => $client_id]);
    $client = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$client || $client['isDeleted']) {
        return 'supprime';
    }

    $stmt = $pdo->prepare('SELECT isDeleted FROM ProfilFictifs WHERE id = :id LOCK IN SHARE MODE');
    $stmt->execute([':id' => $profil_fictif_id]);
    $profil = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$profil || $profil['isDeleted']) {
        return 'profil';
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM ProfileBlocks WHERE clientId = :client_id AND profileId = :profil_id');
    $stmt->execute([':client_id' => $client_id, ':profil_id' => $profil_fictif_id]);
    return $stmt->fetchColumn() > 0 ? 'bloque' : null;
}

/**
 * Note le message dans le registre des montants, avec le prix et le compte principal
 * du moment. À appeler dans la transaction qui vient d'enregistrer le message : sans
 * montant noté, l'exception doit annuler l'envoi.
 */
function noterMontant(PDO $pdo, int $message_id): void {
    $stmt = $pdo->prepare("
        INSERT INTO MessageEarnings (message_id, moderateur_id, compte_principal_id, prix, sentAt)
        SELECT m.id, mo.id, cp.id, cp.prix_message, m.createdAt
        FROM Messages m
        JOIN Moderateurs mo ON mo.id = m.expediteur_id
        JOIN ComptePrincipals cp ON cp.id = mo.compte_principal_id
        WHERE m.id = :id AND m.expediteur_type = 'moderateur'
    ");
    $stmt->execute([':id' => $message_id]);

    if ($stmt->rowCount() !== 1) {
        throw new ModerateurInvalide("Envoi annulé : le modérateur n° " . MODERATEUR_ID
            . " (MODERATEUR_ID dans config.php) n'existe pas ou n'a pas de compte principal.");
    }
}
