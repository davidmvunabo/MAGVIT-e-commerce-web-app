<?php
require_once 'functions.php';
requireLogin();

// Vérifier que l'utilisateur est admin ou pharmacien
if (!hasRole('admin') && !hasRole('pharmacist')) {
    header('Location: home.php');
    exit;
}

$pdo = getDB();

// Récupérer les commandes en attente de livraison avec positions clients
$stmt = $pdo->prepare("
    SELECT c.*, l.statut as statut_livraison, l.date_livraison_estimee
    FROM commandes_client c
    LEFT JOIN livraison l ON c.id = l.commande_id
    WHERE c.statut IN ('en_preparation', 'en_livraison')
    ORDER BY c.date_commande ASC
");
$stmt->execute();
$commandes = $stmt->fetchAll();

// Récupérer les livreurs disponibles (sans livraison en cours)
$stmt = $pdo->prepare("
    SELECT l.* FROM livreurs l
    WHERE l.statut != 'indisponible'
    AND NOT EXISTS (
        SELECT 1 FROM livraison lv
        WHERE lv.livreur_id = l.id
        AND lv.statut IN ('en_cours', 'en_attente')
    )
    ORDER BY l.nom, l.prenom
");
$stmt->execute();
$livreurs = $stmt->fetchAll();

// Statistiques
$totalCommandes = count($commandes);
$enPreparation = count(array_filter($commandes, function($c) { return $c['statut'] === 'en_preparation'; }));
$enLivraison = count(array_filter($commandes, function($c) { return $c['statut'] === 'en_livraison'; }));
$livreursDisponibles = count($livreurs); // Maintenant on compte tous les livreurs filtrés (vraiment disponibles)
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carte de Livraison - MAGVIT</title>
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
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--light-bg);
            overflow-x: hidden;
        }

        /* Sidebar */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 280px;
            height: 100vh;
            background: linear-gradient(180deg, var(--secondary-black) 0%, #333 100%);
            color: white;
            z-index: 1000;
            transform: translateX(0);
            transition: transform 0.3s ease;
        }

        .sidebar.collapsed {
            transform: translateX(-100%);
        }

        .sidebar-header {
            padding: 1.5rem;
            background: var(--primary-orange);
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header h4 {
            margin: 0;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .sidebar-menu {
            padding: 1rem 0;
            overflow-y: auto;
            max-height: calc(100vh - 80px); /* Laisser de la place pour le header */
        }

        .menu-section {
            margin-bottom: 2rem;
        }

        .menu-section-title {
            padding: 0.5rem 1.5rem;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: rgba(255,255,255,0.6);
            margin-bottom: 0.5rem;
        }

        .menu-item {
            display: block;
            padding: 0.75rem 1.5rem;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .menu-item:hover,
        .menu-item.active {
            background: rgba(255,140,0,0.1);
            color: white;
            border-left-color: var(--primary-orange);
            text-decoration: none;
        }

        .menu-item i {
            width: 20px;
            margin-right: 0.75rem;
            text-align: center;
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            transition: margin-left 0.3s ease;
        }

        .main-content.expanded {
            margin-left: 0;
        }

        /* Header */
        .top-header {
            background: white;
            border-bottom: 1px solid var(--border-color);
            padding: 1rem 2rem;
            position: sticky;
            top: 0;
            z-index: 999;
        }

        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .menu-toggle {
            background: none;
            border: none;
            font-size: 1.25rem;
            color: var(--secondary-black);
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .menu-toggle:hover {
            background: var(--light-bg);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-orange);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }

        .map-container {
            height: 600px;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
        }

        #map {
            height: 100%;
            width: 100%;
            border-radius: 12px;
        }

        .stats-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s ease;
        }

        .stats-card:hover {
            transform: translateY(-2px);
        }

        .order-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            cursor: pointer;
            border-left: 3px solid transparent;
        }

        .order-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            border-left-color: var(--primary-orange);
        }

        .order-card.selected {
            border-left: 3px solid var(--primary-orange);
            box-shadow: 0 4px 20px rgba(255,140,0,0.2);
            background: linear-gradient(135deg, rgba(255,140,0,0.05) 0%, rgba(255,165,0,0.05) 100%);
        }

        .leaflet-popup-content-wrapper {
            border-radius: 8px;
        }

        .leaflet-popup-content {
            margin: 0;
        }

        .custom-popup {
            min-width: 250px;
        }

        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .btn-custom {
            border-radius: 8px;
            font-weight: 500;
            padding: 0.5rem 1rem;
        }

        .delivery-info {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
        }

        .filter-section {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h4>
                <i class="fas fa-shopping-bag"></i>
                <span>MAGVIT</span>
            </h4>
            <small class="text-light opacity-75">Point de Vente</small>
        </div>

        <div class="sidebar-menu">
            <!-- Caisse -->
            <div class="menu-section">
                <div class="menu-section-title">Point de Vente</div>
                <a href="pos.php" class="menu-item">
                    <i class="fas fa-cash-register"></i>
                    <span>Caisse</span>
                </a>
            </div>

            <!-- Gestion Produits -->
            <div class="menu-section">
                <div class="menu-section-title">Gestion Produits</div>
                <a href="stock.php" class="menu-item">
                    <i class="fas fa-box"></i>
                    <span>Stock & Produits</span>
                </a>
                <a href="categories.php" class="menu-item">
                    <i class="fas fa-tags"></i>
                    <span>Catégories</span>
                </a>
                <a href="product_images.php" class="menu-item">
                    <i class="fas fa-images"></i>
                    <span>Images Produits</span>
                </a>
                <a href="prix_achat.php" class="menu-item">
                    <i class="fas fa-dollar-sign"></i>
                    <span>Prix d'Achat</span>
                </a>
            </div>

            <!-- Ventes & Commandes -->
            <div class="menu-section">
                <div class="menu-section-title">Ventes & Commandes</div>
                <a href="ventes.php" class="menu-item">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Ventes Physiques</span>
                </a>
                <a href="admin_commandes.php" class="menu-item">
                    <i class="fas fa-shopping-bag"></i>
                    <span>Commandes en Ligne</span>
                </a>
                <a href="delivery_map.php" class="menu-item active">
                    <i class="fas fa-map-marked-alt"></i>
                    <span>Carte Livraison</span>
                </a>
            </div>

            <!-- Finances & Rapports -->
            <div class="menu-section">
                <div class="menu-section-title">Finances & Rapports</div>
                <a href="credits.php" class="menu-item">
                    <i class="fas fa-credit-card"></i>
                    <span>Crédits</span>
                </a>
                <a href="mouvements_stock.php" class="menu-item">
                    <i class="fas fa-exchange-alt"></i>
                    <span>Mouvements Stock</span>
                </a>
                <a href="reports.php" class="menu-item">
                    <i class="fas fa-chart-bar"></i>
                    <span>Rapports</span>
                </a>
            </div>

            <!-- Administration -->
            <?php if (hasRole('admin')): ?>
            <div class="menu-section">
                <div class="menu-section-title">Administration</div>
                <a href="admin.php" class="menu-item">
                    <i class="fas fa-user-shield"></i>
                    <span>Administration</span>
                </a>
                <a href="gestion_utilisateurs.php" class="menu-item">
                    <i class="fas fa-users"></i>
                    <span>Utilisateurs</span>
                </a>
                <a href="gestion_livreurs.php" class="menu-item">
                    <i class="fas fa-truck"></i>
                    <span>Livreurs</span>
                </a>
                <a href="admin_paiement.php" class="menu-item">
                    <i class="fas fa-money-check"></i>
                    <span>Méthodes Paiement</span>
                </a>
            </div>
            <?php endif; ?>

            <!-- Paramètres -->
            <div class="menu-section">
                <div class="menu-section-title">Paramètres</div>
                <a href="update_profile.php" class="menu-item">
                    <i class="fas fa-user-edit"></i>
                    <span>Modifier Profil</span>
                </a>
                <a href="change_password.php" class="menu-item">
                    <i class="fas fa-key"></i>
                    <span>Changer Mot de Passe</span>
                </a>
                <a href="logout.php" class="menu-item text-danger">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Déconnexion</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Top Header -->
        <header class="top-header">
            <div class="container-fluid">
                <div class="header-content">
                    <button class="menu-toggle" id="menuToggle">
                        <i class="fas fa-bars"></i>
                    </button>

                    <div class="user-info">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                        </div>
                        <div>
                            <div class="fw-semibold"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
                            <small class="text-muted"><?php echo hasRole('admin') ? 'Administrateur' : 'Pharmacien'; ?></small>
                        </div>
                    </div>
                </div>
            </div>
        </header>

    <div class="container-fluid my-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><i class="fas fa-map-marked-alt"></i> Carte de Livraison</h1>
            <div>
                <button class="btn btn-primary btn-custom" onclick="centerOnPharmacy()">
                    <i class="fas fa-building"></i> Centre Pharmacie
                </button>
                <button class="btn btn-success btn-custom" onclick="refreshData()">
                    <i class="fas fa-sync-alt"></i> Actualiser
                </button>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card p-3 text-center">
                    <div class="mb-2">
                        <i class="fas fa-shopping-cart fa-2x text-primary"></i>
                    </div>
                    <h4 class="mb-1"><?php echo $totalCommandes; ?></h4>
                    <small class="text-muted">Commandes actives</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card p-3 text-center">
                    <div class="mb-2">
                        <i class="fas fa-clock fa-2x text-warning"></i>
                    </div>
                    <h4 class="mb-1"><?php echo $enPreparation; ?></h4>
                    <small class="text-muted">En préparation</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card p-3 text-center">
                    <div class="mb-2">
                        <i class="fas fa-truck fa-2x text-info"></i>
                    </div>
                    <h4 class="mb-1"><?php echo $enLivraison; ?></h4>
                    <small class="text-muted">En livraison</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card p-3 text-center">
                    <div class="mb-2">
                        <i class="fas fa-user-check fa-2x text-success"></i>
                    </div>
                    <h4 class="mb-1"><?php echo $livreursDisponibles; ?></h4>
                    <small class="text-muted">Livreurs disponibles</small>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Carte -->
            <div class="col-lg-8">
                <div class="map-container">
                    <div id="map"></div>
                </div>

                <!-- Informations de livraison sélectionnée -->
                <div id="deliveryInfo" class="delivery-info" style="display: none;">
                    <h5><i class="fas fa-info-circle"></i> Détails de la commande</h5>
                    <div id="deliveryDetails"></div>
                    <div class="mt-3">
                        <select id="livreurSelect" class="form-select form-select-sm d-inline-block w-auto">
                            <option value="">Choisir un livreur</option>
                            <?php foreach ($livreurs as $livreur): ?>
                                <option value="<?php echo $livreur['id']; ?>">
                                    <?php echo htmlspecialchars($livreur['prenom'] . ' ' . $livreur['nom']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button id="assignLivreur" class="btn btn-success btn-sm">
                            <i class="fas fa-user-plus"></i> Assigner
                        </button>
                        <button id="refreshClientPosition" class="btn btn-info btn-sm">
                            <i class="fas fa-sync-alt"></i> Actualiser position client
                        </button>
                        <button id="startDelivery" class="btn btn-primary btn-sm" disabled>
                            <i class="fas fa-play"></i> Démarrer livraison
                        </button>
                        <button id="completeDelivery" class="btn btn-success btn-sm" disabled>
                            <i class="fas fa-check-circle"></i> Livraison terminée
                        </button>
                    </div>
                </div>
            </div>

            <!-- Liste des commandes -->
            <div class="col-lg-4">
                <div class="filter-section">
                    <h5><i class="fas fa-filter"></i> Commandes à livrer</h5>
                    <div class="mb-3">
                        <select id="statusFilter" class="form-select">
                            <option value="all">Toutes les commandes</option>
                            <option value="en_preparation">En préparation</option>
                            <option value="en_livraison">En livraison</option>
                        </select>
                    </div>
                </div>

                <div id="ordersList">
                    <?php if (empty($commandes)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                            <h5>Aucune commande active</h5>
                            <p>Toutes les livraisons sont terminées !</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($commandes as $commande): ?>
                            <div class="order-card p-3 mb-3" data-order-id="<?php echo $commande['id']; ?>"
                                  data-lat="<?php echo $commande['latitude'] ?: 5.3167; ?>"
                                  data-lng="<?php echo $commande['longitude'] ?: -4.0333; ?>"
                                  data-client-lat="<?php echo $commande['position_client_lat'] ?: ''; ?>"
                                  data-client-lng="<?php echo $commande['position_client_lng'] ?: ''; ?>"
                                  data-realtime-lat="<?php echo $commande['position_client_lat'] ?: ''; ?>"
                                  data-realtime-lng="<?php echo $commande['position_client_lng'] ?: ''; ?>"
                                  data-address="<?php echo htmlspecialchars($commande['adresse_livraison']); ?>"
                                  onclick="selectOrder(<?php echo $commande['id']; ?>)"
                                  style="cursor: pointer;">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h6 class="mb-0">#<?php echo str_pad($commande['id'], 6, '0', STR_PAD_LEFT); ?></h6>
                                <div>
                                    <span class="status-badge bg-<?php
                                            echo $commande['statut'] === 'en_preparation' ? 'warning' : 'info';
                                        ?>">
                                            <?php echo $commande['statut'] === 'en_preparation' ? 'Prep' : 'Livraison'; ?>
                                        </span>
                                    <small class="text-muted ms-2">
                                        <i class="fas fa-mouse-pointer"></i> Cliquer pour sélectionner
                                    </small>
                                </div>
                            </div>
                                <p class="mb-1 small">
                                    <i class="fas fa-user me-1"></i>
                                    <?php echo htmlspecialchars($commande['client_nom'] . ' ' . $commande['client_prenom']); ?>
                                </p>
                                <p class="mb-1 small">
                                    <i class="fas fa-phone me-1"></i>
                                    <?php echo htmlspecialchars($commande['client_telephone']); ?>
                                </p>
                                <p class="mb-1 small">
                                    <i class="fas fa-map-marker-alt me-1"></i>
                                    <?php echo htmlspecialchars(substr($commande['adresse_livraison'], 0, 30)) . '...'; ?>
                                </p>
                                <p class="mb-1 small <?php echo ($commande['position_client_lat'] && $commande['position_client_lng']) ? 'text-success' : 'text-muted'; ?>">
                                    <i class="fas fa-crosshairs me-1"></i>
                                    <?php if ($commande['position_client_lat'] && $commande['position_client_lng']): ?>
                                        Position GPS capturée
                                        <br><small class="text-muted">Coordonnées précises disponibles</small>
                                    <?php else: ?>
                                        Position GPS non capturée
                                        <br><small class="text-muted">Adresse géocodée uniquement</small>
                                    <?php endif; ?>
                                </p>
                                <p class="mb-0 small text-muted">
                                    <i class="fas fa-calendar me-1"></i>
                                    <?php echo date('d/m H:i', strtotime($commande['date_commande'])); ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Coordonnées de la pharmacie (géolocalisation automatique)
        let PHARMACY_LAT = 5.3167; // Valeur par défaut Abidjan
        let PHARMACY_LNG = -4.0333;

        let map;
        let markers = [];
        let routingControl = null;
        let selectedOrderId = null;

        // Initialiser la carte
        function initMap() {
            map = L.map('map').setView([PHARMACY_LAT, PHARMACY_LNG], 12);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(map);

            // Marquer la pharmacie
            const pharmacyMarker = L.marker([PHARMACY_LAT, PHARMACY_LNG], {
                icon: L.divIcon({
                    className: 'pharmacy-marker',
                    html: '<div style="background: #dc3545; width: 30px; height: 30px; border-radius: 50%; border: 3px solid white; display: flex; align-items: center; justify-content: center;"><i class="fas fa-building" style="color: white; font-size: 12px;"></i></div>',
                    iconSize: [30, 30],
                    iconAnchor: [15, 15]
                })
            }).addTo(map);

            pharmacyMarker.bindPopup('<div class="custom-popup"><h6>Ets. la grace | AGROVET</h6><p>Pharmacie centrale</p></div>');

            // Charger les commandes sur la carte
            loadOrdersOnMap();
        }

        // Charger les commandes sur la carte
        function loadOrdersOnMap() {
            // Supprimer les anciens marqueurs
            markers.forEach(marker => map.removeLayer(marker));
            markers = [];

            document.querySelectorAll('.order-card').forEach(card => {
                const orderId = card.dataset.orderId;
                const lat = parseFloat(card.dataset.lat) || 5.3167; // Adresse géocodée
                const lng = parseFloat(card.dataset.lng) || -4.0333;
                const clientLat = card.dataset.clientLat ? parseFloat(card.dataset.clientLat) : null;
                const clientLng = card.dataset.clientLng ? parseFloat(card.dataset.clientLng) : null;
                const realtimeLat = card.dataset.realtimeLat ? parseFloat(card.dataset.realtimeLat) : null;
                const realtimeLng = card.dataset.realtimeLng ? parseFloat(card.dataset.realtimeLng) : null;
                const address = card.dataset.address;

                // Créer un marqueur pour l'adresse de livraison (géocodée)
                const addressMarker = L.marker([lat, lng], {
                    icon: L.divIcon({
                        className: 'address-marker',
                        html: '<div style="background: #ffc107; width: 25px; height: 25px; border-radius: 50%; border: 2px solid white; display: flex; align-items: center; justify-content: center;"><i class="fas fa-map-marker-alt" style="color: #000; font-size: 10px;"></i></div>',
                        iconSize: [25, 25],
                        iconAnchor: [12, 12]
                    })
                }).addTo(map);

                // Marqueur pour la position GPS du client (si capturée lors de la commande)
                let clientGpsMarker = null;
                if (clientLat && clientLng) {
                    clientGpsMarker = L.marker([clientLat, clientLng], {
                        icon: L.divIcon({
                            className: 'client-gps-marker',
                            html: '<div style="background: #17a2b8; width: 22px; height: 22px; border-radius: 50%; border: 2px solid white; display: flex; align-items: center; justify-content: center;"><i class="fas fa-crosshairs" style="color: white; font-size: 9px;"></i></div>',
                            iconSize: [22, 22],
                            iconAnchor: [11, 11]
                        })
                    }).addTo(map);
                }

                // Marqueur pour la position temps réel du client (si partagée)
                let realtimeMarker = null;
                if (realtimeLat && realtimeLng) {
                    realtimeMarker = L.marker([realtimeLat, realtimeLng], {
                        icon: L.divIcon({
                            className: 'realtime-marker',
                            html: '<div style="background: #28a745; width: 20px; height: 20px; border-radius: 50%; border: 2px solid white; display: flex; align-items: center; justify-content: center;"><i class="fas fa-user" style="color: white; font-size: 8px;"></i></div>',
                            iconSize: [20, 20],
                            iconAnchor: [10, 10]
                        })
                    }).addTo(map);

                    // Animation de pulse pour le marqueur temps réel
                    realtimeMarker._icon.style.animation = 'pulse 2s infinite';
                }

                // Popup pour l'adresse
                let addressPopupContent = `<div class="custom-popup">
                    <h6><i class="fas fa-map-marker-alt"></i> Adresse de livraison</h6>
                    <p>Commande #${orderId.toString().padStart(6, '0')}</p>
                    <p><strong>${address}</strong></p>`;

                if (clientLat && clientLng) {
                    addressPopupContent += `<p><i class="fas fa-crosshairs text-info"></i> Position GPS client disponible</p>`;
                }

                if (realtimeLat && realtimeLng) {
                    addressPopupContent += `<p><i class="fas fa-user text-success"></i> Position temps réel active</p>`;
                }

                addressPopupContent += `<button class="btn btn-sm btn-primary mt-2" onclick="selectOrder(${orderId})">Voir détails</button></div>`;

                addressMarker.bindPopup(addressPopupContent);

                // Popup pour la position GPS du client
                if (clientGpsMarker) {
                    clientGpsMarker.bindPopup(`<div class="custom-popup">
                        <h6><i class="fas fa-crosshairs text-info"></i> Position GPS du client</h6>
                        <p>Commande #${orderId.toString().padStart(6, '0')}</p>
                        <p><small>Capturée lors de la commande</small></p>
                        <small class="text-muted">Précision: Position initiale</small>
                    </div>`);
                }

                // Popup pour la position temps réel
                if (realtimeMarker) {
                    realtimeMarker.bindPopup(`<div class="custom-popup">
                        <h6><i class="fas fa-user text-success"></i> Position actuelle du client</h6>
                        <p>Commande #${orderId.toString().padStart(6, '0')}</p>
                        <small class="text-muted">Mise à jour en temps réel</small>
                    </div>`);
                }

                markers.push(addressMarker);
                if (clientGpsMarker) markers.push(clientGpsMarker);
                if (realtimeMarker) markers.push(realtimeMarker);
            });
        }

        // Sélectionner une commande
        function selectOrder(orderId) {
            selectedOrderId = orderId;

            // Mettre en surbrillance la carte sélectionnée
            document.querySelectorAll('.order-card').forEach(card => {
                card.classList.remove('selected');
            });
            document.querySelector(`[data-order-id="${orderId}"]`).classList.add('selected');

            // Afficher les détails
            const card = document.querySelector(`[data-order-id="${orderId}"]`);
            const address = card.dataset.address;

            document.getElementById('deliveryDetails').innerHTML = card.innerHTML;
            document.getElementById('deliveryInfo').style.display = 'block';

            // Calculer l'itinéraire
            calculateRoute(orderId);
        }

        // Calculer l'itinéraire
        function calculateRoute(orderId) {
            const card = document.querySelector(`[data-order-id="${orderId}"]`);
            const addressLat = parseFloat(card.dataset.lat);
            const addressLng = parseFloat(card.dataset.lng);
            const gpsLat = card.dataset.clientLat ? parseFloat(card.dataset.clientLat) : null;
            const gpsLng = card.dataset.clientLng ? parseFloat(card.dataset.clientLng) : null;

            // Priorité: Position GPS du client > Géocodage de l'adresse
            const targetLat = gpsLat || addressLat;
            const targetLng = gpsLng || addressLng;

            // Supprimer l'ancien itinéraire
            if (routingControl) {
                map.removeControl(routingControl);
            }

            // Créer le nouvel itinéraire
            routingControl = L.Routing.control({
                waypoints: [
                    L.latLng(PHARMACY_LAT, PHARMACY_LNG),
                    L.latLng(targetLat, targetLng)
                ],
                routeWhileDragging: false,
                createMarker: function() { return null; }, // Pas de marqueurs par défaut
                lineOptions: {
                    styles: [{
                        color: gpsLat ? '#28a745' : '#007bff', // Vert si GPS, bleu sinon
                        weight: 6,
                        opacity: 0.8
                    }]
                },
                language: 'fr'
            }).addTo(map);

            // Centrer sur la destination
            setTimeout(() => {
                const bounds = L.latLngBounds([
                    [PHARMACY_LAT, PHARMACY_LNG],
                    [targetLat, targetLng]
                ]);
                map.fitBounds(bounds, { padding: [20, 20] });
            }, 500);
        }

        // Mettre à jour le marqueur client
        function updateClientMarker(orderId, lat, lng) {
            const card = document.querySelector(`[data-order-id="${orderId}"]`);
            card.dataset.clientLat = lat;
            card.dataset.clientLng = lng;

            // Supprimer les anciens marqueurs client pour cette commande
            markers.forEach(marker => {
                if (marker.options.icon && marker.options.icon.options.className === 'client-marker') {
                    const popupContent = marker.getPopup().getContent();
                    if (popupContent.includes(`Commande #${orderId.toString().padStart(6, '0')}`)) {
                        map.removeLayer(marker);
                    }
                }
            });

            // Créer le nouveau marqueur client
            const clientMarker = L.marker([lat, lng], {
                icon: L.divIcon({
                    className: 'client-marker',
                    html: '<div style="background: #28a745; width: 20px; height: 20px; border-radius: 50%; border: 2px solid white; display: flex; align-items: center; justify-content: center;"><i class="fas fa-user" style="color: white; font-size: 8px;"></i></div>',
                    iconSize: [20, 20],
                    iconAnchor: [10, 10]
                })
            }).addTo(map);

            clientMarker.bindPopup(`<div class="custom-popup">
                <h6><i class="fas fa-user text-success"></i> Position actuelle du client</h6>
                <p>Commande #${orderId.toString().padStart(6, '0')}</p>
                <small class="text-muted">Mise à jour en temps réel</small>
            </div>`);

            markers.push(clientMarker);

            // Recalculer l'itinéraire avec la nouvelle position
            if (selectedOrderId === orderId) {
                calculateRoute(orderId);
            }
        }

        // Centrer sur la pharmacie
        function centerOnPharmacy() {
            map.setView([PHARMACY_LAT, PHARMACY_LNG], 15);
        }

        // Actualiser les données
        function refreshData() {
            location.reload();
        }

        // Assigner un livreur
        document.getElementById('assignLivreur').addEventListener('click', function() {
            const livreurId = document.getElementById('livreurSelect').value;
            if (!livreurId) {
                alert('Veuillez sélectionner un livreur.');
                return;
            }
            if (!selectedOrderId) {
                alert('Veuillez d\'abord sélectionner une commande en cliquant dessus.');
                return;
            }

            const btn = this;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Assignation...';
            btn.disabled = true;

            fetch('ajax_assign_livreur.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `order_id=${selectedOrderId}&livreur_id=${livreurId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Afficher notification de succès
                    showNotification('Livreur assigné avec succès !', 'success');

                    // Activer le bouton de démarrage de livraison
                    document.getElementById('startDelivery').disabled = false;

                    // Mettre à jour l'interface après un court délai
                    setTimeout(() => {
                        refreshData();
                    }, 1500);
                } else {
                    showNotification('Erreur: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                showNotification('Erreur de connexion', 'danger');
            })
            .finally(() => {
                btn.innerHTML = originalText;
                btn.disabled = false;
            });
        });

        // Actualiser la position du client
        document.getElementById('refreshClientPosition').addEventListener('click', function() {
            if (!selectedOrderId) return;

            const btn = this;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Actualisation...';
            btn.disabled = true;

            fetch('ajax_refresh_client_position.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `order_id=${selectedOrderId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Mettre à jour l'affichage avec la nouvelle position
                    if (data.position) {
                        updateClientMarker(selectedOrderId, data.position.lat, data.position.lng);
                        alert('Position client mise à jour !');
                    } else {
                        alert('Le client n\'a pas encore partagé sa position.');
                    }
                } else {
                    alert('Erreur: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('Erreur de connexion');
            })
            .finally(() => {
                btn.innerHTML = originalText;
                btn.disabled = false;
            });
        });

        // Démarrer la livraison
        document.getElementById('startDelivery').addEventListener('click', function() {
            if (!selectedOrderId) return;

            if (confirm('Confirmer le démarrage de la livraison ?')) {
                fetch('ajax_start_delivery.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `order_id=${selectedOrderId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Livraison démarrée !');
                        document.getElementById('completeDelivery').disabled = false;
                        refreshData();
                    } else {
                        alert('Erreur: ' + data.message);
                    }
                });
            }
        });

        // Marquer la livraison comme terminée
        document.getElementById('completeDelivery').addEventListener('click', function() {
            if (!selectedOrderId) return;

            if (confirm('Confirmer que la livraison est terminée ? Une vente sera enregistrée automatiquement.')) {
                fetch('ajax_complete_delivery.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `order_id=${selectedOrderId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Livraison terminée ! Vente enregistrée.');
                        // Ouvrir le reçu dans une nouvelle fenêtre
                        if (data.receipt_url) {
                            window.open(data.receipt_url, '_blank');
                        }
                        refreshData();
                    } else {
                        alert('Erreur: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    alert('Erreur de connexion');
                });
            }
        });

        // Filtrage des commandes
        document.getElementById('statusFilter').addEventListener('change', function() {
            const filter = this.value;
            document.querySelectorAll('.order-card').forEach(card => {
                if (filter === 'all') {
                    card.style.display = 'block';
                } else {
                    const status = card.querySelector('.status-badge').textContent.toLowerCase();
                    card.style.display = status.includes(filter.replace('_', ' ')) ? 'block' : 'none';
                }
            });
        });

        // Géolocalisation des livreurs
        function updateLivreurPosition(position) {
            const latitude = position.coords.latitude;
            const longitude = position.coords.longitude;

            fetch('ajax_update_livreur_position.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `latitude=${latitude}&longitude=${longitude}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    console.log('Position mise à jour');
                }
            })
            .catch(error => console.error('Erreur mise à jour position:', error));
        }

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

        // Détecter la position de l'ordinateur (pharmacie)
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

        // Fonction de notification
        function showNotification(message, type = 'info') {
            // Créer l'élément de notification
            const notification = document.createElement('div');
            notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
            notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'danger' ? 'exclamation-triangle' : 'info-circle'} me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;

            // Ajouter au body
            document.body.appendChild(notification);

            // Auto-suppression après 5 secondes
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, 5000);
        }

        // Initialisation
        document.addEventListener('DOMContentLoaded', async function() {
            await detectPharmacyLocation();
            initMap();
            startGeolocationTracking();
        });
    </script>
    </div>

    <script>
        // Toggle sidebar
        document.getElementById('menuToggle').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');

            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('expanded');
        });

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const menuToggle = document.getElementById('menuToggle');

            if (window.innerWidth <= 768 &&
                !sidebar.contains(event.target) &&
                !menuToggle.contains(event.target) &&
                !sidebar.classList.contains('collapsed')) {
                sidebar.classList.add('collapsed');
                document.getElementById('mainContent').classList.add('expanded');
            }
        });

        // Highlight active menu item
        document.querySelectorAll('.menu-item').forEach(item => {
            if (item.href === window.location.href) {
                item.classList.add('active');
            }
        });
    </script>
</body>
</html>