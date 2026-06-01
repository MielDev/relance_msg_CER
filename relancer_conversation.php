
<!-- Créez un fichier relancer_conversation.php -->
<?php
// relancer_conversation.php
// Connexion à la base de données (réutilisez le code de connexion)
 $host = '127.0.0.1';
$dbname = 'cloudexpert';
$username = 'cloudexpertremote';
$password = 'mpompompo';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $conversation_id = $_POST['conversation_id'];
    $message_relance = $_POST['message_relance'];

    try {
        // Récupérer les informations de la conversation
        $stmt = $pdo->prepare("
            SELECT client_id, profil_fictif_id 
            FROM Conversations 
            WHERE id = :conversation_id
        ");
        $stmt->execute([':conversation_id' => $conversation_id]);
        $conversation = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$conversation) {
            die("Conversation non trouvée.");
        }

        // Insérer le nouveau message
        $stmt_message = $pdo->prepare("
            INSERT INTO Messages 
            (contenu, expediteur_type, expediteur_id, conversation_id, lu, createdAt, updatedAt) 
            VALUES (:contenu, 'moderateur', :expediteur_id, :conversation_id, 0, NOW(), NOW())
        ");
        $stmt_message->execute([
            ':contenu' => $message_relance,
            ':expediteur_id' => 14, // Remplacez par votre ID de modérateur
            ':conversation_id' => $conversation_id
        ]);

        // Mettre à jour le statut de la conversation si nécessaire
        $stmt_conversation = $pdo->prepare("
            UPDATE Conversations 
            SET status = 'active', 
                est_active = 1, 
                updatedAt = NOW() 
            WHERE id = :conversation_id
        ");
        $stmt_conversation->execute([':conversation_id' => $conversation_id]);

        // Redirection avec message de succès
        header("Location: index.php?success=1");
        exit();

    } catch(PDOException $e) {
        die("Erreur lors de la relance de la conversation : " . $e->getMessage());
    }
}
?>