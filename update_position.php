<?php
// Mise à jour de la position GPS après commande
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

// Traitement de la mise à jour de position
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_position'])) {
    $latitude = floatval($_POST['latitude']);
    $longitude = floatval($_POST['longitude']);

    $stmt = $pdo->prepare("
        UPDATE commandes_client
        SET position_client_lat = ?, position_client_lng = ?, position_client_timestamp = NOW()
        WHERE position_token = ?
    ");

    if ($stmt->execute([$latitude, $longitude, $token])) {
        $message = 'Position GPS mise à jour avec succès !';
        $messageType = 'success';
        // Recharger les données de la commande
        $stmt = $pdo->prepare("SELECT * FROM commandes_client WHERE position_token = ?");
        $stmt->execute([$token]);
        $commande = $stmt->fetch();
    } else {
        $message = 'Erreur lors de la mise à jour de la position.';
        $messageType = 'danger';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mettre à jour ma position - Ets. la grace | AGROVET</title>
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
            font-size: 0.9rem;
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

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-blue), #0056b3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 86, 179, 0.3);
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

        .current-position {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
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
                <h2 class="mb-1">Mettre à jour ma position</h2>
                <p class="text-muted mb-0">Ets. la grace | AGROVET</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show mb-3">
                    <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="order-info">
                <h5 class="mb-1">
                    <i class="fas fa-shopping-bag me-2"></i>
                    Commande #<?php echo str_pad($commande['id'], 6, '0', STR_PAD_LEFT); ?>
                </h5>
                <p class="mb-1">
                    <i class="fas fa-user me-2"></i>
                    <?php echo htmlspecialchars($commande['client_nom'] . ' ' . $commande['client_prenom']); ?>
                </p>
                <p class="mb-1">
                    <i class="fas fa-map-marker-alt me-2"></i>
                    <?php echo htmlspecialchars(substr($commande['adresse_livraison'], 0, 50)); ?>
                    <?php if (strlen($commande['adresse_livraison']) > 50) echo '...'; ?>
                </p>
                <p class="mb-0">
                    <i class="fas fa-calendar me-2"></i>
                    Commande du <?php echo date('d/m/Y à H:i', strtotime($commande['date_commande'])); ?>
                </p>
            </div>

            <div class="text-center mb-3">
                <span class="status-indicator <?php echo $commande['statut_livraison'] === 'en_cours' ? 'status-delivering' : 'status-preparing'; ?>">
                    <i class="fas fa-truck me-1"></i>
                    <?php echo $commande['statut_livraison'] === 'en_cours' ? 'En cours de livraison' : 'Préparation en cours'; ?>
                </span>
            </div>

            <?php if ($commande['position_client_lat'] && $commande['position_client_lng']): ?>
                <div class="current-position">
                    <h6 class="mb-1">
                        <i class="fas fa-check-circle text-success me-2"></i>
                        Position actuelle enregistrée
                    </h6>
                    <p class="mb-1 small">
                        Latitude: <?php echo number_format($commande['position_client_lat'], 6); ?><br>
                        Longitude: <?php echo number_format($commande['position_client_lng'], 6); ?>
                    </p>
                    <p class="mb-0 small text-muted">
                        Dernière mise à jour: <?php echo $commande['position_client_timestamp'] ? date('d/m/Y H:i:s', strtotime($commande['position_client_timestamp'])) : 'Non disponible'; ?>
                    </p>
                </div>
            <?php endif; ?>

            <form method="post" id="positionForm">
                <div class="position-display">
                    <h6 class="mb-1">
                        <i class="fas fa-crosshairs me-2"></i>
                        Nouvelle position GPS
                    </h6>
                    <div id="positionStatus" class="text-muted">
                        <i class="fas fa-info-circle me-1"></i>
                        Cliquez sur "Capturer ma position" pour mettre à jour votre localisation
                    </div>
                    <input type="hidden" name="latitude" id="latitudeInput">
                    <input type="hidden" name="longitude" id="longitudeInput">
                </div>

                <div class="d-grid gap-2">
                    <button type="button" id="captureBtn" class="btn btn-primary btn-custom" onclick="capturePosition()">
                        <i class="fas fa-crosshairs me-2"></i>
                        Capturer ma position
                        <div class="loading-spinner" id="captureSpinner">
                            <i class="fas fa-spinner fa-spin"></i>
                        </div>
                    </button>

                    <button type="submit" name="update_position" id="updateBtn" class="btn btn-success btn-custom" disabled>
                        <i class="fas fa-save me-2"></i>
                        Mettre à jour ma position
                    </button>
                </div>
            </form>

            <div class="text-center mt-3">
                <small class="text-muted">
                    <i class="fas fa-info-circle me-1"></i>
                    Cette mise à jour permet à votre livreur de vous localiser plus facilement pour une livraison plus rapide.
                </small>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let currentPosition = null;

        function capturePosition() {
            const captureBtn = document.getElementById('captureBtn');
            const captureSpinner = document.getElementById('captureSpinner');
            const statusDiv = document.getElementById('positionStatus');
            const latInput = document.getElementById('latitudeInput');
            const lngInput = document.getElementById('longitudeInput');
            const updateBtn = document.getElementById('updateBtn');

            // Désactiver le bouton et afficher le chargement
            captureBtn.disabled = true;
            captureSpinner.style.display = 'inline-block';
            captureBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Recherche GPS...';

            statusDiv.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Recherche de votre position GPS...';
            statusDiv.className = 'text-primary';

            if ("geolocation" in navigator) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        currentPosition = position;

                        const latitude = position.coords.latitude;
                        const longitude = position.coords.longitude;
                        const accuracy = position.coords.accuracy;

                        // Stocker les coordonnées
                        latInput.value = latitude;
                        lngInput.value = longitude;

                        // Mettre à jour l'interface
                        captureBtn.disabled = false;
                        captureBtn.innerHTML = '<i class="fas fa-check text-success me-2"></i> Position capturée';
                        captureBtn.classList.remove('btn-primary');
                        captureBtn.classList.add('btn-success');
                        captureSpinner.style.display = 'none';

                        statusDiv.innerHTML = `
                            <i class="fas fa-check-circle text-success me-1"></i>
                            Position capturée avec précision de ${Math.round(accuracy)}m
                            <br><small class="text-muted">Coordonnées: ${latitude.toFixed(6)}, ${longitude.toFixed(6)}</small>
                        `;
                        statusDiv.className = 'text-success';

                        updateBtn.disabled = false;
                        updateBtn.style.animation = 'pulse 0.5s ease-in-out';
                    },
                    function(error) {
                        let errorMessage = '';

                        switch(error.code) {
                            case error.PERMISSION_DENIED:
                                errorMessage = '<i class="fas fa-exclamation-triangle text-danger me-1"></i> Permission GPS refusée. Veuillez autoriser l\'accès à votre position dans les paramètres de votre navigateur.';
                                break;
                            case error.POSITION_UNAVAILABLE:
                                errorMessage = '<i class="fas fa-exclamation-triangle text-warning me-1"></i> Position indisponible. Vérifiez votre connexion GPS.';
                                break;
                            case error.TIMEOUT:
                                errorMessage = '<i class="fas fa-exclamation-triangle text-warning me-1"></i> Délai dépassé. Réessayez.';
                                break;
                            default:
                                errorMessage = '<i class="fas fa-exclamation-triangle text-danger me-1"></i> Erreur inconnue de géolocalisation.';
                                break;
                        }

                        statusDiv.innerHTML = errorMessage;
                        statusDiv.className = 'text-danger';

                        // Réactiver le bouton
                        captureBtn.disabled = false;
                        captureBtn.innerHTML = '<i class="fas fa-crosshairs me-2"></i> Réessayer';
                        captureSpinner.style.display = 'none';
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 15000,
                        maximumAge: 300000 // 5 minutes
                    }
                );
            } else {
                statusDiv.innerHTML = '<i class="fas fa-exclamation-triangle text-danger me-1"></i> Géolocalisation non supportée par votre navigateur.';
                statusDiv.className = 'text-danger';
                captureBtn.disabled = false;
                captureBtn.innerHTML = '<i class="fas fa-crosshairs me-2"></i> Capturer ma position';
                captureSpinner.style.display = 'none';
            }
        }

        // Validation du formulaire avant soumission
        document.getElementById('positionForm').addEventListener('submit', function(e) {
            const latInput = document.getElementById('latitudeInput');
            const lngInput = document.getElementById('longitudeInput');

            if (!latInput.value || !lngInput.value) {
                e.preventDefault();
                alert('Veuillez d\'abord capturer votre position GPS.');
                return false;
            }
        });

        // Initialisation
        document.addEventListener('DOMContentLoaded', function() {
            if (!("geolocation" in navigator)) {
                document.getElementById('positionStatus').innerHTML =
                    '<i class="fas fa-exclamation-triangle text-danger me-1"></i>Géolocalisation non supportée par votre navigateur.';
                document.getElementById('captureBtn').disabled = true;
            }
        });
    </script>
</body>
</html>