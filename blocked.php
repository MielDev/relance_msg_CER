<?php
// Historique des adresses bloquées après trop d'erreurs de mot de passe.
ini_set('display_errors', 0);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . '/connexion.php';
require_once __DIR__ . '/essais.php';

$ip = filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP) ?: '0.0.0.0';

if (adresse_bloquee($ip) || empty($_SESSION['password_verified'])) {
    header('Location: index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', (string) ($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Session expirée. Veuillez recharger la page.');
    }

    $adresse = (string) ($_POST['adresse'] ?? '');
    if (fin_blocage($adresse) !== null) {
        oublier_essais($adresse);
        noter_evenement($adresse, 'deblocage');
    }
    header('Location: blocked.php');
    exit();
}

$blocages = historique_blocages();
$en_cours = count(array_filter($blocages, static fn(array $blocage): bool => $blocage['fin'] > time()));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CER — Historique des blocages</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="styles.css" rel="stylesheet">
</head>
<body>

<header class="app-header">
    <div class="app-header-inner">
        <div class="app-logo">
            <div class="logo-icon"><i class="fas fa-comments"></i></div>
            <span>CER <b>Conversations</b></span>
        </div>
        <nav class="app-nav">
            <a class="nav-tab" href="index.php"><i class="fas fa-arrow-left"></i> Retour aux relances</a>
            <a class="nav-tab active" href="blocked.php" aria-current="page"><i class="fas fa-shield-alt"></i> Blocages</a>
        </nav>
    </div>
</header>

<main class="main-content">
    <div class="section-title">
        <div class="title-icon" style="background: linear-gradient(135deg,#667eea,#764ba2);">
            <i class="fas fa-shield-alt"></i>
        </div>
        <div>
            <h2>Historique des blocages</h2>
            <p>Une adresse est bloquée 24 heures après <?= MAX_LOGIN_ATTEMPTS ?> erreurs de mot de passe.
                <?= $en_cours === 0 ? 'Aucune ne l\'est en ce moment.' : "En ce moment : $en_cours." ?></p>
        </div>
    </div>

    <div class="card">
        <?php if (!$blocages): ?>
            <div class="card-body">Aucune adresse n'a encore été bloquée.</div>
        <?php else: ?>
            <div class="table-wrapper">
                <table id="blocagesTable" class="table">
                    <thead>
                        <tr><th>Adresse IP</th><th>Bloquée le</th><th>État</th><th>Fin du blocage</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($blocages as $blocage): ?>
                            <?php $est_bloquee = $blocage['fin'] > time(); ?>
                            <tr>
                                <td><?= htmlspecialchars($blocage['ip']) ?></td>
                                <td data-order="<?= $blocage['debut'] ?>"><?= formaterDate("@{$blocage['debut']}") ?></td>
                                <td>
                                    <?php if ($est_bloquee): ?>
                                        <span class="badge badge-danger">Bloquée</span>
                                    <?php elseif ($blocage['a_la_main']): ?>
                                        <span class="badge badge-info">Débloquée à la main</span>
                                    <?php else: ?>
                                        <span class="badge badge-success">Terminé</span>
                                    <?php endif; ?>
                                </td>
                                <td data-order="<?= $blocage['fin'] ?>"><?= formaterDate("@{$blocage['fin']}") ?></td>
                                <td>
                                    <?php if ($est_bloquee): ?>
                                        <form method="post">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="adresse" value="<?= htmlspecialchars($blocage['ip']) ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-primary">Débloquer</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</main>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
<script>
$('#blocagesTable').DataTable({
    language: { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/fr-FR.json' },
    order: [[1, 'desc']],
    pageLength: 15,
    columnDefs: [{ targets: 4, orderable: false }]
});
</script>
</body>
</html>
