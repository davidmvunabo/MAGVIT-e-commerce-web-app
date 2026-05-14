<?php
// Partage de position en temps réel pour les clients
$token = isset($_GET['token']) ? trim($_GET['token']) : '';

if (empty($token)) {
    die('Token manquant ou invalide');
}

require_once 'config.php';
$pdo = getDB();

// Vérifier si le token existe et récupérer la commande
$stmt = $pdo->prepare("
    SELECT c.*, l.statut as statut_livraison
    FROM commandes_client c
    LEFT JOIN livraison l ON c.id = l.commande_id
    WHERE c.position_token = ? AND c.statut IN ('en_preparation', 'en_livraison')
");
$stmt->execute([$token]);
$commande = $stmt->fetch();

if (!$commande) {
    die('Token invalide ou commande non trouvée');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Partager ma position - MAGVIT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-green: #1B7F37;
            --primary-blue: #0056B3;
            --light-bg: #f8fafc;
            --dark-color: #1a1a1a;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-blue) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .position-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            padding: 2rem;
            max-width: 500px;
            width: 100%;
            margin: 1rem;
        }

        .logo-section {
            text-align: center;
            margin-bottom: 2rem;
        }

        .logo-section i {
            font-size: 3rem;
            color: var(--primary-green);
            margin-bottom: 1rem;
        }

        .status-indicator {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .status-preparing {
            background: #fff3cd;
            color: #856404;
        }

        .status-delivering {
            background: #cce7ff;
            color: #004085;
        }

        .position-display {
            background: var(--light-bg);
            border-radius: 12px;
            padding: 1.5rem;
            margin: 1rem 0;
            text-align: center;
        }

        .position-coords {
            font-family: monospace;
            background: white;
            padding: 0.5rem;
            border-radius: 6px;
            margin-top: 0.5rem;
        }

        .btn-custom {
            border-radius: 12px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-success {
            background: linear-gradient(135deg, var(--primary-green), #28a745);
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(27, 127, 55, 0.3);
        }

        .btn-warning {
            background: linear-gradient(135deg, #ffc107, #fd7e14);
            color: #000;
        }

        .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(255, 193, 7, 0.3);
        }

        .loading-spinner {
            display: none;
            margin-left: 0.5rem;
        }

        .order-info {
            background: var(--light-bg);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="position-card">
            <div class="logo-section">
                <i class="fas fa-map-marker-alt pulse"></i>
                <h2 class="mb-1">MAGVIT</h2>
                <p class="text-muted mb-0">Partage de position en temps réel</p>
            </div>

            <div class="order-info">
                <h5 class="mb-1">
                    <i class="fas fa-shopping-bag me-2"></i>
                    Commande #<?php echo str_pad($commande['id'], 6, '0', STR_PAD_LEFT); ?>
                </h5>
                <p class="mb-1">
                    <i class="fas fa-user me-2"></i>
                    <?php echo htmlspecialchars($commande['client_nom'] . ' ' . $commande['client_prenom']); ?>
                </p>
                <p class="mb-0">
                    <i class="fas fa-map-marker-alt me-2"></i>
                    <?php echo htmlspecialchars(substr($commande['adresse_livraison'], 0, 50)); ?>
                    <?php if (strlen($commande['adresse_livraison']) > 50) echo '...'; ?>
                </p>
            </div>

            <div class="text-center mb-3">
                <span class="status-indicator <?php echo $commande['statut_livraison'] === 'en_cours' ? 'status-delivering' : 'status-preparing'; ?>">
                    <i class="fas fa-truck me-1"></i>
                    <?php echo $commande['statut_livraison'] === 'en_cours' ? 'En cours de livraison' : 'Préparation en cours'; ?>
                </span>
            </div>

            <div class="position-display">
                <h6 class="mb-1">
                    <i class="fas fa-crosshairs me-2"></i>
                    Votre position actuelle
                </h6>
                <div id="positionStatus" class="text-muted">
                    <i class="fas fa-spinner fa-spin me-2"></i>
                    Recherche de votre position...
                </div>
                <div id="positionCoords" class="position-coords" style="display: none;">
                    <!-- Coordonnées affichées ici -->
                </div>
            </div>

            <div class="d-grid gap-2">
                <button id="sharePositionBtn" class="btn btn-success btn-custom" onclick="startPositionSharing()">
                    <i class="fas fa-share-alt me-2"></i>
                    Partager ma position
                    <div class="loading-spinner" id="loadingSpinner">
                        <i class="fas fa-spinner fa-spin"></i>
                    </div>
                </button>

                <button id="stopSharingBtn" class="btn btn-warning btn-custom" onclick="stopPositionSharing()" style="display: none;">
                    <i class="fas fa-stop me-2"></i>
                    Arrêter le partage
                </button>
            </div>

            <div class="text-center mt-3">
                <small class="text-muted">
                    <i class="fas fa-info-circle me-1"></i>
                    Votre position est automatiquement partagée avec votre livreur pour une livraison plus précise.
                </small>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let watchId = null;
        let isSharing = false;
        const token = '<?php echo htmlspecialchars($token); ?>';

        // Démarrer le partage de position
        function startPositionSharing() {
            if (isSharing) return;

            const btn = document.getElementById('sharePositionBtn');
            const loadingSpinner = document.getElementById('loadingSpinner');
            const stopBtn = document.getElementById('stopSharingBtn');
            const statusDiv = document.getElementById('positionStatus');

            btn.disabled = true;
            loadingSpinner.style.display = 'inline-block';
            statusDiv.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Activation du GPS...';

            if ("geolocation" in navigator) {
                const options = {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 30000
                };

                watchId = navigator.geolocation.watchPosition(
                    function(position) {
                        updatePosition(position.coords.latitude, position.coords.longitude);
                    },
                    function(error) {
                        handleGeolocationError(error);
                    },
                    options
                );

                // Simuler l'activation (le callback watchPosition peut prendre du temps)
                setTimeout(() => {
                    if (!isSharing) {
                        isSharing = true;
                        btn.style.display = 'none';
                        stopBtn.style.display = 'block';
                        loadingSpinner.style.display = 'none';
                        btn.disabled = false;
                        statusDiv.innerHTML = '<i class="fas fa-check-circle text-success me-2"></i>Position partagée avec votre livreur';
                        statusDiv.className = 'text-success';
                    }
                }, 2000);

            } else {
                handleGeolocationError({ code: 'NOT_SUPPORTED' });
            }
        }

        // Arrêter le partage de position
        function stopPositionSharing() {
            if (watchId) {
                navigator.geolocation.clearWatch(watchId);
                watchId = null;
            }

            isSharing = false;
            document.getElementById('sharePositionBtn').style.display = 'block';
            document.getElementById('stopSharingBtn').style.display = 'none';
            document.getElementById('positionStatus').innerHTML = '<i class="fas fa-pause me-2"></i>Partage arrêté';
            document.getElementById('positionStatus').className = 'text-muted';
            document.getElementById('positionCoords').style.display = 'none';
        }

        // Mettre à jour la position
        function updatePosition(latitude, longitude) {
            const coordsDiv = document.getElementById('positionCoords');
            coordsDiv.innerHTML = `Lat: ${latitude.toFixed(6)}, Lng: ${longitude.toFixed(6)}`;
            coordsDiv.style.display = 'block';

            // Envoyer la position au serveur
            fetch('ajax_update_client_position.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `token=${token}&latitude=${latitude}&longitude=${longitude}`
            })
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    console.error('Erreur mise à jour position:', data.message);
                }
            })
            .catch(error => {
                console.error('Erreur réseau:', error);
            });
        }

        // Gérer les erreurs de géolocalisation
        function handleGeolocationError(error) {
            const statusDiv = document.getElementById('positionStatus');
            const btn = document.getElementById('sharePositionBtn');
            const loadingSpinner = document.getElementById('loadingSpinner');

            btn.disabled = false;
            loadingSpinner.style.display = 'none';

            let message = '';
            switch(error.code) {
                case error.PERMISSION_DENIED:
                    message = '<i class="fas fa-exclamation-triangle text-danger me-2"></i>Permission GPS refusée. Veuillez autoriser l\'accès à votre position.';
                    break;
                case error.POSITION_UNAVAILABLE:
                    message = '<i class="fas fa-exclamation-triangle text-warning me-2"></i>Position indisponible. Vérifiez votre connexion GPS.';
                    break;
                case error.TIMEOUT:
                    message = '<i class="fas fa-exclamation-triangle text-warning me-2"></i>Délai dépassé. Réessayez.';
                    break;
                case 'NOT_SUPPORTED':
                    message = '<i class="fas fa-exclamation-triangle text-danger me-2"></i>Géolocalisation non supportée par votre navigateur.';
                    break;
                default:
                    message = '<i class="fas fa-exclamation-triangle text-danger me-2"></i>Erreur inconnue.';
                    break;
            }

            statusDiv.innerHTML = message;
        }

        // Vérifier si la géolocalisation est disponible au chargement
        document.addEventListener('DOMContentLoaded', function() {
            if (!("geolocation" in navigator)) {
                document.getElementById('positionStatus').innerHTML =
                    '<i class="fas fa-exclamation-triangle text-danger me-2"></i>Géolocalisation non supportée par votre navigateur.';
                document.getElementById('sharePositionBtn').disabled = true;
            } else {
                document.getElementById('positionStatus').innerHTML =
                    '<i class="fas fa-info-circle text-primary me-2"></i>Cliquez sur "Partager ma position" pour commencer.';
            }
        });

        // Arrêter automatiquement le partage après un certain temps (optionnel)
        setTimeout(() => {
            if (isSharing) {
                // Optionnel: arrêter automatiquement après 2 heures
                // stopPositionSharing();
            }
        }, 2 * 60 * 60 * 1000); // 2 heures
    </script>
</body>
</html>