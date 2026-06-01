<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des IP Bloquées | Administration</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2c3e50;
            --accent-color: #3498db;
            --danger-color: #e74c3c;
            --success-color: #2ecc71;
            --warning-color: #f1c40f;
            --background-color: #f5f6fa;
            --card-bg: #ffffff;
            --border-color: #dcdde1;
            --text-color: #2d3436;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: var(--background-color);
            color: var(--text-color);
            line-height: 1.6;
            padding: 2rem;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .dashboard-header {
            background: var(--card-bg);
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .dashboard-title {
            display: flex;
            align-items: center;
            gap: 1rem;
            color: var(--primary-color);
        }

        .dashboard-title i {
            font-size: 2rem;
            color: var(--accent-color);
        }

        .info-bar {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .info-card {
            background: var(--card-bg);
            padding: 1rem;
            border-radius: 10px;
            box-shadow: var(--shadow);
            flex: 1;
        }

        .info-card-title {
            color: var(--accent-color);
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-card-value {
            font-size: 1.1rem;
            font-weight: 600;
        }

        .ip-list-container {
            background: var(--card-bg);
            border-radius: 15px;
            box-shadow: var(--shadow);
            padding: 1.5rem;
        }

        .ip-list {
            list-style: none;
            margin-bottom: 1.5rem;
        }

        .ip-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            border: 1px solid var(--border-color);
            margin-bottom: 0.5rem;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .ip-item:hover {
            background: #f8f9fa;
            transform: translateX(5px);
        }

        .ip-item.selected {
            background: rgba(52, 152, 219, 0.1);
            border-color: var(--accent-color);
        }

        .ip-item i {
            margin-right: 1rem;
            color: var(--accent-color);
        }

        .actions {
            display: flex;
            gap: 1rem;
        }

        .btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }

        .btn-danger {
            background: var(--danger-color);
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .empty-state {
            text-align: center;
            padding: 2rem;
            color: #666;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 1rem;
            border-radius: 8px;
            background: var(--success-color);
            color: white;
            animation: fadeIn 0.3s ease;
            box-shadow: var(--shadow);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="dashboard-header">
            <div class="dashboard-title">
                <i class="fas fa-shield-alt"></i>
                <h1>Gestion des IP Bloquées</h1>
            </div>
            <div class="current-time">
                <i class="far fa-clock"></i>
                <?php
                $current_utc_time = isset($current_utc_time) ? $current_utc_time : 'Heure actuelle non définie';
                echo $current_utc_time;
                ?>
            </div>
        </div>

        <div class="info-bar">
            <div class="info-card">
                <div class="info-card-title">
                    <i class="fas fa-user"></i>
                    Administrateur
                </div>
                <div class="info-card-value"><?php
                $user_login = isset($user_login) ? $user_login : 'Invité';
                echo $user_login;
                ?></div>
            </div>
            <div class="info-card">
                <div class="info-card-title">
                    <i class="fas fa-ban"></i>
                    Total IP Bloquées
                </div>
                <div class="info-card-value" id="totalIPs">0</div>
            </div>
        </div>

        <div class="ip-list-container">
            <ul id="ipList" class="ip-list"></ul>
            <div class="actions">
                <button id="deleteButton" class="btn btn-danger" disabled>
                    <i class="fas fa-trash-alt"></i>
                    Supprimer la sélection
                </button>
            </div>
        </div>
    </div>

    <script>
        const ipList = document.getElementById('ipList');
        const deleteButton = document.getElementById('deleteButton');
        const totalIPsCounter = document.getElementById('totalIPs');
        let selectedLine = null;

        function showNotification(message) {
            const notification = document.createElement('div');
            notification.className = 'notification';
            notification.innerHTML = `<i class="fas fa-check-circle"></i> ${message}`;
            document.body.appendChild(notification);
            setTimeout(() => notification.remove(), 3000);
        }

        // Charger et afficher les IPs
        fetch('blocked_ips.txt')
            .then(response => response.text())
            .then(data => {
                const lines = data.split('\n').filter(line => line.trim());
                totalIPsCounter.textContent = lines.length;

                if (lines.length === 0) {
                    ipList.innerHTML = `
                        <div class="empty-state">
                            <i class="fas fa-check-circle" style="font-size: 3rem; color: var(--success-color); margin-bottom: 1rem;"></i>
                            <p>Aucune IP bloquée actuellement</p>
                        </div>
                    `;
                    return;
                }

                lines.forEach((line, index) => {
                    const li = document.createElement('li');
                    li.className = 'ip-item';
                    li.innerHTML = `
                        <i class="fas fa-ban"></i>
                        <span>${line}</span>
                    `;
                    li.onclick = () => {
                        if (selectedLine) {
                            selectedLine.classList.remove('selected');
                        }
                        selectedLine = li;
                        li.classList.add('selected');
                        deleteButton.disabled = false;
                    };
                    ipList.appendChild(li);
                });
            });

        // Gérer la suppression
        deleteButton.onclick = () => {
            if (selectedLine) {
                selectedLine.remove();
                showNotification('IP supprimée avec succès');
                selectedLine = null;
                deleteButton.disabled = true;
                totalIPsCounter.textContent = ipList.children.length;
            }
        };
    </script>
</body>
</html>