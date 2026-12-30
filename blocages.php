<?php
// blocages.php — Un membre ne reçoit rien d'un profil qu'il a bloqué.

// Condition SQL à utiliser dans une requête où « c » désigne Conversations.
const CONDITION_SANS_BLOCAGE = 'NOT EXISTS (
    SELECT 1 FROM ProfileBlocks pb
    WHERE pb.clientId = c.client_id AND pb.profileId = c.profil_fictif_id
)';

/**
 * À appeler dans une transaction : la ligne du membre reste verrouillée jusqu'à
 * la fin, comme dans l'API, pour qu'un blocage ne passe pas pendant l'envoi.
 */
function profilEstBloque(PDO $pdo, int $client_id, int $profil_fictif_id): bool {
    $pdo->prepare('SELECT id FROM Clients WHERE id = :id FOR UPDATE')->execute([':id' => $client_id]);

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM ProfileBlocks WHERE clientId = :client_id AND profileId = :profil_id');
    $stmt->execute([':client_id' => $client_id, ':profil_id' => $profil_fictif_id]);
    return (int) $stmt->fetchColumn() > 0;
}
