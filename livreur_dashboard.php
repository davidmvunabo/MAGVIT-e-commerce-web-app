<?php
session_start();
require_once 'functions.php';

// Vérifier si le livreur est connecté
if (!isset($_SESSION['livreur_id'])) {
    header('Location: livreur_login.php');
    exit;
}

$pdo = getDB();

// Récupérer les informations du livreur
$stmt = $pdo->prepare("SELECT * FROM livreurs WHERE id = ?");
$stmt->execute([$_SESSION['livreur_id']]);
$livreur = $stmt->fetch();

if (!$livreur) {
    session_destroy();
    header('Location: livreur_login.php');
    exit;
}

// Récupérer les livraisons assignées au livreur
$stmt = $pdo->prepare("
    SELECT c.*, lv.statut as statut_livraison, lv.date_livraison_estimee,
           c.client_nom, c.client_prenom, c.client_email, c.client_telephone, c.adresse_livraison
    FROM commandes_client c
    LEFT JOIN livraison lv ON c.id = lv.commande_id
    WHERE lv.livreur_id = ? AND c.statut IN ('en_preparation', 'en_livraison')
    ORDER BY c.date_commande ASC
");
$stmt->execute([$_SESSION['livreur_id']]);
$livraisons = $stmt->fetchAll();

// Statistiques
$totalLivraisons = count($livraisons);
$livraisonsEnCours = count(array_filter($livraisons, function($l) { return $l['statut_livraison'] === 'en_cours'; }));
$livraisonsPretes = count(array_filter($livraisons, function($l) { return $l['statut'] === 'en_preparation'; }));
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Livreur - MAGVIT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-orange: #FF8C00;
            --secondary-black: #000000;
            --accent-orange: #FFA500;
            --light-bg: #f8fafc;
            --white: #ffffff;
            --border-color: #e2e8f0;
            --success-green: #28a745;
            --warning-yellow: #ffc107;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--light-bg);
            overflow-x: hidden;
        }

        /* Header */
        .livreur-header {
            background: linear-gradient(135deg, var(--primary-orange) 0%, var(--accent-orange) 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }

        .livreur-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .livreur-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: 600;
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-disponible {
            background: var(--success-green);
            color: white;
        }

        .status-en-livraison {
            background: var(--warning-yellow);
            color: var(--secondary-black);
        }

        /* Stats Cards */
        .stats-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            padding: 1.5rem;
            text-align: center;
            transition: transform 0.3s ease;
            border-left: 4px solid var(--primary-orange);
        }

        .stats-card:hover {
            transform: translateY(-2px);
        }

        /* Delivery Cards */
        .delivery-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 1rem;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .delivery-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }

        .delivery-card.selected {
            border-left: 4px solid var(--primary-orange);
            background: #fff8f0;
        }

        /* Map Container */
        .map-container {
            height: 500px;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
        }

        #map {
            height: 100%;
            width: 100%;
            border-radius: 12px;
        }

        /* Buttons */
        .btn-livreur {
            background: linear-gradient(135deg, var(--primary-orange) 0%, var(--accent-orange) 100%);
            border: none;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-livreur:hover {
            background: linear-gradient(135deg, var(--accent-orange) 0%, var(--primary-orange) 100%);
            transform: translateY(-1px);
            color: white;
        }

        .btn-livreur:disabled {
            background: #6c757d;
            cursor: not-allowed;
            transform: none;
        }

        /* Modal */
        .modal-content {
            border-radius: 12px;
            border: none;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary-orange) 0%, var(--accent-orange) 100%);
            color: white;
            border-radius: 12px 12px 0 0;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="livreur-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div class="livreur-info">
                    <div class="livreur-avatar">
                        <?php echo strtoupper(substr($livreur['prenom'], 0, 1)); ?>
                    </div>
                    <div>
                        <h4 class="mb-0"><?php echo htmlspecialchars($livreur['prenom'] . ' ' . $livreur['nom']); ?></h4>
                        <small>Livreur MAGVIT</small>
                    </div>
                </div>

                <div class="text-end">
                    <span class="status-badge status-<?php echo $livreur['statut']; ?>">
                        <i class="fas fa-circle me-1"></i>
                        <?php echo ucfirst($livreur['statut']); ?>
                    </span>
                    <div class="mt-2">
                        <a href="livreur_logout.php" class="btn btn-outline-light btn-sm">
                            <i class="fas fa-sign-out-alt me-1"></i>Déconnexion
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="container">
        <!-- Statistiques -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="stats-card">
                    <h3 class="text-primary"><?php echo $totalLivraisons; ?></h3>
                    <p class="mb-0">Total livraisons</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card">
                    <h3 class="text-warning"><?php echo $livraisonsPretes; ?></h3>
                    <p class="mb-0">Prêtes à livrer</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card">
                    <h3 class="text-success"><?php echo $livraisonsEnCours; ?></h3>
                    <p class="mb-0">En cours</p>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Liste des livraisons -->
            <div class="col-md-4">
                <h5 class="mb-3">
                    <i class="fas fa-list me-2"></i>Mes livraisons
                </h5>

                <?php if (empty($livraisons)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-truck fa-3x text-muted mb-3"></i>
                        <h6 class="text-muted">Aucune livraison assignée</h6>
                        <p class="text-muted small">Vous serez notifié quand de nouvelles livraisons vous seront assignées.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($livraisons as $livraison): ?>
                        <div class="delivery-card p-3" data-order-id="<?php echo $livraison['id']; ?>">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h6 class="mb-0">#<?php echo str_pad($livraison['id'], 6, '0', STR_PAD_LEFT); ?></h6>
                                <span class="badge bg-<?php echo $livraison['statut'] === 'en_preparation' ? 'warning' : 'primary'; ?>">
                                    <?php echo $livraison['statut'] === 'en_preparation' ? 'Prête' : 'En cours'; ?>
                                </span>
                            </div>

                            <div class="mb-2">
                                <strong><?php echo htmlspecialchars($livraison['client_nom'] . ' ' . $livraison['client_prenom']); ?></strong><br>
                                <small class="text-muted">
                                    <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($livraison['client_telephone']); ?>
                                    <a href="https://wa.me/<?php echo preg_replace('/\D/', '', $livraison['client_telephone']); ?>" target="_blank" class="ms-2 text-success" title="Contacter sur WhatsApp">
                                        <i class="fab fa-whatsapp"></i>
                                    </a>
                                </small>
                            </div>

                            <div class="mb-2">
                                <small class="text-muted">
                                    <i class="fas fa-map-marker-alt me-1"></i>
                                    <?php echo htmlspecialchars(substr($livraison['adresse_livraison'], 0, 50)); ?>
                                    <?php if (strlen($livraison['adresse_livraison']) > 50): ?>...<?php endif; ?>
                                </small>
                            </div>

                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-success fw-bold">
                                    <?php echo number_format($livraison['total'], 2); ?> USD
                                </small>
                                <?php if ($livraison['statut'] === 'en_preparation'): ?>
                                    <button class="btn btn-livreur btn-sm" onclick="startDelivery(<?php echo $livraison['id']; ?>)">
                                        <i class="fas fa-play me-1"></i>Démarrer
                                    </button>
                                <?php elseif ($livraison['statut_livraison'] === 'en_cours'): ?>
                                    <button class="btn btn-success btn-sm" onclick="completeDelivery(<?php echo $livraison['id']; ?>)">
                                        <i class="fas fa-check me-1"></i>Terminer
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Carte -->
            <div class="col-md-8">
                <h5 class="mb-3">
                    <i class="fas fa-map-marked-alt me-2"></i>Carte de livraison
                </h5>

                <div class="map-container">
                    <div id="map"></div>
                </div>

                <div class="text-center">
                    <button class="btn btn-livreur me-2" onclick="centerOnPharmacy()">
                        <i class="fas fa-building me-1"></i>Centre pharmacie
                    </button>
                    <button class="btn btn-outline-primary" onclick="refreshDeliveries()">
                        <i class="fas fa-sync-alt me-1"></i>Actualiser
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de détails de livraison -->
    <div class="modal fade" id="deliveryModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-info-circle me-2"></i>Détails de la livraison
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="deliveryDetails">
                    <!-- Les détails seront chargés dynamiquement -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // Coordonnées de la pharmacie (géolocalisation automatique)
        let PHARMACY_LAT = 5.3167; // Valeur par défaut
        let PHARMACY_LNG = -4.0333;

        let map;
        let markers = [];
        let selectedOrderId = null;
        let livreurMarker = null;

        // Initialisation de la carte
        function initMap() {
            map = L.map('map').setView([PHARMACY_LAT, PHARMACY_LNG], 12);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(map);

            // Marqueur de la pharmacie
            L.marker([PHARMACY_LAT, PHARMACY_LNG], {
                icon: L.divIcon({
                    className: 'custom-div-icon',
                    html: '<div style="background: #FF8C00; border: 2px solid white; border-radius: 50%; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center;"><i class="fas fa-building" style="color: white; font-size: 12px;"></i></div>',
                    iconSize: [30, 30],
                    iconAnchor: [15, 15]
                })
            }).addTo(map).bindPopup('<strong>MAGVIT Pharmacie</strong>');

            loadDeliveries();
            startGeolocationTracking();
        }

        // Charger les livraisons
        function loadDeliveries() {
            fetch('ajax_get_livreur_deliveries.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateDeliveryMarkers(data.deliveries);
                    }
                })
                .catch(error => console.error('Erreur chargement livraisons:', error));
        }

        // Mettre à jour les marqueurs de livraison
        function updateDeliveryMarkers(deliveries) {
            // Supprimer les anciens marqueurs
            markers.forEach(marker => map.removeLayer(marker));
            markers = [];

            deliveries.forEach(delivery => {
                if (delivery.latitude && delivery.longitude) {
                    const iconColor = delivery.statut === 'en_preparation' ? '#ffc107' : '#007bff';
                    const marker = L.marker([delivery.latitude, delivery.longitude], {
                        icon: L.divIcon({
                            className: 'custom-div-icon',
                            html: `<div style="background: ${iconColor}; border: 2px solid white; border-radius: 50%; width: 25px; height: 25px; display: flex; align-items: center; justify-content: center;"><i class="fas fa-map-marker-alt" style="color: white; font-size: 10px;"></i></div>`,
                            iconSize: [25, 25],
                            iconAnchor: [12, 12]
                        })
                    }).addTo(map);

                    marker.bindPopup(`
                        <strong>Livraison #${delivery.id.toString().padStart(6, '0')}</strong><br>
                        <strong>${delivery.client_nom} ${delivery.client_prenom}</strong><br>
                        <i class="fas fa-phone me-1"></i>${delivery.client_telephone}<br>
                        <a href="https://wa.me/${delivery.client_telephone.replace(/\D/g, '')}" target="_blank" class="text-success" title="Contacter sur WhatsApp">
                            <i class="fab fa-whatsapp me-1"></i>WhatsApp
                        </a><br>
                        ${delivery.adresse_livraison}<br>
                        <small>Total: ${delivery.total} USD</small>
                    `);

                    markers.push(marker);
                }
            });
        }

        // Démarrer une livraison
        function startDelivery(orderId) {
            Swal.fire({
                title: 'Confirmer le démarrage',
                text: 'Êtes-vous sûr de vouloir démarrer cette livraison ?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#FF8C00',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Oui, démarrer',
                cancelButtonText: 'Annuler'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('ajax_livreur_start_delivery.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `order_id=${orderId}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Livraison démarrée',
                                text: 'Vous pouvez maintenant vous rendre chez le client.',
                                timer: 2000,
                                showConfirmButton: false
                            });
                            setTimeout(() => {
                                location.reload();
                            }, 1500);
                        } else {
                            Swal.fire('Erreur', data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Erreur:', error);
                        Swal.fire('Erreur', 'Une erreur est survenue', 'error');
                    });
                }
            });
        }

        // Terminer une livraison
        function completeDelivery(orderId) {
            Swal.fire({
                title: 'Confirmer la livraison',
                text: 'Êtes-vous sûr que la livraison est terminée ? Le client devra payer le montant indiqué.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Oui, livraison terminée',
                cancelButtonText: 'Annuler'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('ajax_livreur_complete_delivery.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `order_id=${orderId}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Livraison terminée !',
                                text: 'La livraison a été marquée comme terminée.',
                                timer: 3000,
                                showConfirmButton: false
                            });

                            setTimeout(() => {
                                location.reload();
                            }, 1500);
                        } else {
                            Swal.fire('Erreur', data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Erreur:', error);
                        Swal.fire('Erreur', 'Une erreur est survenue', 'error');
                    });
                }
            });
        }

        // Centrer sur la pharmacie
        function centerOnPharmacy() {
            map.setView([PHARMACY_LAT, PHARMACY_LNG], 15);
        }

        // Actualiser les livraisons
        function refreshDeliveries() {
            location.reload();
        }

        // Géolocalisation du livreur
        function startGeolocationTracking() {
            if ("geolocation" in navigator) {
                navigator.geolocation.watchPosition(
                    updateLivreurPosition,
                    function(error) {
                        console.error('Erreur géolocalisation:', error);
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 5000,
                        maximumAge: 30000
                    }
                );
            } else {
                console.log('Géolocalisation non supportée');
            }
        }

        function updateLivreurPosition(position) {
            const latitude = position.coords.latitude;
            const longitude = position.coords.longitude;

            // Mettre à jour le marqueur du livreur
            if (livreurMarker) {
                map.removeLayer(livreurMarker);
            }

            livreurMarker = L.marker([latitude, longitude], {
                icon: L.divIcon({
                    className: 'custom-div-icon',
                    html: '<div style="background: #28a745; border: 2px solid white; border-radius: 50%; width: 20px; height: 20px; display: flex; align-items: center; justify-content: center;"><i class="fas fa-truck" style="color: white; font-size: 8px;"></i></div>',
                    iconSize: [20, 20],
                    iconAnchor: [10, 10]
                })
            }).addTo(map);

            // Envoyer la position au serveur
            fetch('ajax_update_livreur_position.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `latitude=${latitude}&longitude=${longitude}`
            }).catch(error => console.error('Erreur mise à jour position:', error));
        }

        // Charger les livraisons du livreur
        function loadDeliveries() {
            fetch('ajax_get_livreur_deliveries.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateDeliveryMarkers(data.deliveries);
                        updateDeliveriesList(data.deliveries);
                    } else {
                        console.error('Erreur chargement livraisons:', data.message);
                    }
                })
                .catch(error => {
                    console.error('Erreur chargement livraisons:', error);
                });
        }

        // Mettre à jour la liste des livraisons
        function updateDeliveriesList(deliveries) {
            const container = document.querySelector('.deliveries-list');
            if (!container) return;

            container.innerHTML = '';

            if (deliveries.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-5">
                        <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                        <h5>Aucune livraison active</h5>
                        <p class="text-muted">Vous serez notifié quand de nouvelles livraisons vous seront assignées.</p>
                    </div>
                `;
                return;
            }

            deliveries.forEach(livraison => {
                const card = document.createElement('div');
                card.className = 'delivery-card p-3 mb-3';
                card.setAttribute('data-order-id', livraison.id);
                card.onclick = () => selectDelivery(livraison.id);

                card.innerHTML = `
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h6 class="mb-0">#${livraison.id.toString().padStart(6, '0')}</h6>
                        <div>
                            <span class="status-badge bg-${livraison.statut === 'en_preparation' ? 'warning' : 'info'}">
                                ${livraison.statut === 'en_preparation' ? 'Prêt' : 'En cours'}
                            </span>
                            <small class="text-muted ms-2">
                                <i class="fas fa-mouse-pointer"></i> Cliquer
                            </small>
                        </div>
                    </div>
                    <p class="mb-1 small">
                        <i class="fas fa-user me-1"></i>
                        ${livraison.client_nom} ${livraison.client_prenom}
                    </p>
                    <p class="mb-1 small">
                        <i class="fas fa-phone me-1"></i>
                        ${livraison.client_telephone}
                    </p>
                    <p class="mb-1 small">
                        <i class="fas fa-map-marker-alt me-1"></i>
                        ${livraison.adresse_livraison.substring(0, 30)}...
                    </p>
                    <p class="mb-0 small text-muted">
                        <i class="fas fa-calendar me-1"></i>
                        ${new Date(livraison.date_commande).toLocaleDateString('fr-FR')} ${new Date(livraison.date_commande).toLocaleTimeString('fr-FR', {hour: '2-digit', minute: '2-digit'})}
                    </p>
                `;

                container.appendChild(card);
            });
        }

        // Sélectionner une livraison
        function selectDelivery(orderId) {
            // Mettre en surbrillance la carte sélectionnée
            document.querySelectorAll('.delivery-card').forEach(card => {
                card.classList.remove('selected');
            });
            document.querySelector(`[data-order-id="${orderId}"]`).classList.add('selected');

            // Ici on pourrait afficher les détails de la livraison
            console.log('Livraison sélectionnée:', orderId);
        }

        // Détecter la position de la pharmacie
        function detectPharmacyLocation() {
            return new Promise((resolve, reject) => {
                if ("geolocation" in navigator) {
                    navigator.geolocation.getCurrentPosition(
                        function(position) {
                            PHARMACY_LAT = position.coords.latitude;
                            PHARMACY_LNG = position.coords.longitude;
                            console.log('Position de la pharmacie détectée:', PHARMACY_LAT, PHARMACY_LNG);
                            resolve();
                        },
                        function(error) {
                            console.warn('Géolocalisation pharmacie non disponible, utilisation coordonnées par défaut:', error.message);
                            resolve(); // Utilise les coordonnées par défaut
                        },
                        {
                            enableHighAccuracy: true,
                            timeout: 10000,
                            maximumAge: 300000 // 5 minutes
                        }
                    );
                } else {
                    console.warn('Géolocalisation non supportée, utilisation coordonnées par défaut');
                    resolve();
                }
            });
        }

        // Initialisation
        document.addEventListener('DOMContentLoaded', async function() {
            await detectPharmacyLocation();
            initMap();
            startGeolocationTracking();
            loadDeliveries(); // Charger les livraisons au démarrage
        });
    </script>
</body>
</html>