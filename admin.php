<?php
require_once 'functions.php';
requireLogin();
requireAdmin();

$pdo = getDB();

// Statistiques principales
try {
$today = date('Y-m-d');
$thisMonth = date('Y-m');

// Ventes du jour (inclut les ventes physiques et commandes en ligne)
$stmt = $pdo->prepare("SELECT SUM(total_usd) as ca_jour FROM ventes WHERE DATE(date_vente) = ?");
$stmt->execute([$today]);
$ca_jour = floatval($stmt->fetch()['ca_jour'] ?? 0);

// Ajouter les commandes en ligne payées du jour
try {
    $stmt = $pdo->prepare("SELECT SUM(total) as ca_commandes FROM commandes_client WHERE DATE(date_commande) = ? AND mode_paiement = 'maintenant'");
    $stmt->execute([$today]);
    $ca_commandes = floatval($stmt->fetch()['ca_commandes'] ?? 0);
    $ca_jour += $ca_commandes;
} catch (Exception $e) {
    // Table commandes_client n'existe peut-être pas encore
    $ca_commandes = 0;
}

// Ventes du mois
$stmt = $pdo->prepare("SELECT SUM(total_usd) as ca_mois FROM ventes WHERE DATE_FORMAT(date_vente, '%Y-%m') = ?");
$stmt->execute([$thisMonth]);
$ca_mois = floatval($stmt->fetch()['ca_mois'] ?? 0);

// Commandes en ligne du jour
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_commandes FROM commandes_client WHERE DATE(date_commande) = ?");
    $stmt->execute([$today]);
    $total_commandes_jour = intval($stmt->fetch()['total_commandes'] ?? 0);
} catch (Exception $e) {
    $total_commandes_jour = 0;
}

// Toutes les commandes en attente
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as commandes_attente FROM commandes_client WHERE statut = 'en_attente'");
    $stmt->execute();
    $commandes_attente = intval($stmt->fetch()['commandes_attente'] ?? 0);
} catch (Exception $e) {
    $commandes_attente = 0;
}

    // Crédits en attente
    $stmt = $pdo->query("SELECT COUNT(*) as nb_credits, SUM(total_usd) as total_credits FROM ventes WHERE type_paiement = 'credit' AND statut_paiement = 'en_attente'");
    $creditsData = $stmt->fetch();
    $nb_credits_en_attente = intval($creditsData['nb_credits'] ?? 0);
    $total_credits_en_attente = floatval($creditsData['total_credits'] ?? 0);

    // Utilisateurs et comptes
    $stmt = $pdo->prepare("SELECT COUNT(*) as comptes_attente FROM users WHERE is_verified = 0 AND role != 'admin'");
    $stmt->execute();
    $comptes_attente = intval($stmt->fetch()['comptes_attente'] ?? 0);

    $stmt = $pdo->prepare("SELECT COUNT(*) as total_pharmacists FROM users WHERE is_verified = 1 AND role = 'pharmacist'");
    $stmt->execute();
    $total_pharmacists = intval($stmt->fetch()['total_pharmacists'] ?? 0);

    // Récupérer la liste des pharmaciens
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE is_verified = 1 AND role = 'pharmacist' ORDER BY username ASC");
        $stmt->execute();
        $pharmacists = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {
        $pharmacists = [];
    }

    // Stock et produits
    $stmt = $pdo->query("SELECT COUNT(*) as total_produits FROM medicaments");
    $total_produits = intval($stmt->fetch()['total_produits'] ?? 0);

    $stmt = $pdo->query("SELECT COUNT(*) as stock_faible FROM medicaments WHERE qte_stock <= seuil_alerte AND qte_stock > 0");
    $stock_faible = intval($stmt->fetch()['stock_faible'] ?? 0);

    $stmt = $pdo->query("SELECT COUNT(*) as rupture_stock FROM medicaments WHERE qte_stock = 0");
    $rupture_stock = intval($stmt->fetch()['rupture_stock'] ?? 0);

    // Livraisons
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as livraisons_actives FROM livraison WHERE statut IN ('en_cours', 'en_attente')");
        $livraisons_actives = intval($stmt->fetch()['livraisons_actives'] ?? 0);
    } catch (Exception $e) {
        $livraisons_actives = 0;
    }

    // Demandes de besoins
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as demandes_attente FROM demandes_besoins WHERE statut = 'en_attente'");
        $stmt->execute();
        $demandes_attente = intval($stmt->fetch()['demandes_attente'] ?? 0);
    } catch (Exception $e) {
        $demandes_attente = 0;
    }

    // Livreurs
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as total_livreurs FROM livreurs");
        $total_livreurs = intval($stmt->fetch()['total_livreurs'] ?? 0);

        $stmt = $pdo->query("SELECT COUNT(*) as livreurs_disponibles FROM livreurs WHERE statut = 'disponible'");
        $livreurs_disponibles = intval($stmt->fetch()['livreurs_disponibles'] ?? 0);
    } catch (Exception $e) {
        $total_livreurs = 0;
        $livreurs_disponibles = 0;
    }

    // Utilisateurs en attente de validation
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE is_verified = 0 AND role != 'admin' ORDER BY created_at DESC");
        $stmt->execute();
        $pendingUsers = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {
        $pendingUsers = [];
    }

    // Demandes de besoins en attente
    try {
        $stmt = $pdo->prepare("
            SELECT d.*, m.nom, m.dosage, u.username as demandeur
            FROM demandes_besoins d
            JOIN medicaments m ON d.id_medicament = m.id
            JOIN users u ON d.user_id = u.id
            WHERE d.statut = 'en_attente'
            ORDER BY d.date_demande DESC
        ");
        $stmt->execute();
        $demandesEnAttente = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {
        $demandesEnAttente = [];
    }

    // Récupérer les ventes récentes pour compter celles du jour
    try {
        $stmt = $pdo->query("SELECT id, date_vente FROM ventes ORDER BY date_vente DESC LIMIT 100");
        $ventes_count = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {
        $ventes_count = [];
    }

    // Compter les ventes du jour
    $ventes_du_jour = 0;
    if (is_array($ventes_count) && !empty($ventes_count)) {
        $ventes_du_jour = count(array_filter($ventes_count, function($v) {
            return isset($v['date_vente']) && date('Y-m-d', strtotime($v['date_vente'])) == date('Y-m-d');
        }));
    }

    // Récupérer les ventes récentes pour l'affichage
    try {
        $stmt = $pdo->query("
            SELECT v.*,
                   COUNT(d.id) as nb_produits,
                   COALESCE(u.username, 'Système') as operateur
            FROM ventes v
            LEFT JOIN details_vente d ON v.id = d.id_vente
            LEFT JOIN users u ON v.user_id = u.id
            GROUP BY v.id
            ORDER BY v.date_vente DESC
            LIMIT 20
        ");
        $ventes = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {
        $ventes = [];
    }

} catch (Exception $e) {
    // En cas d'erreur, définir des valeurs par défaut
    error_log("Erreur dans les statistiques admin: " . $e->getMessage());
    $ca_jour = 0.00;
    $ca_mois = 0.00;
    $total_commandes_jour = 0;
    $commandes_attente = 0;
    $nb_credits_en_attente = 0;
    $total_credits_en_attente = 0.00;
    $comptes_attente = 0;
    $total_pharmacists = 0;
    $total_produits = 0;
    $stock_faible = 0;
    $rupture_stock = 0;
    $livraisons_actives = 0;
    $demandes_attente = 0;
    $total_livreurs = 0;
    $livreurs_disponibles = 0;
    $ventes_du_jour = 0;
    $pendingUsers = [];
    $demandesEnAttente = [];
    $ventes = [];
    $ventes_count = [];
}

// Alertes système
$alertes = [];

if ($comptes_attente > 0) {
    $alertes[] = [
        'type' => 'info',
        'icon' => 'fas fa-user-plus',
        'title' => 'Comptes en attente',
        'message' => "$comptes_attente compte(s) utilisateur en attente de validation.",
        'action' => '#users-section',
        'action_text' => 'Voir les comptes'
    ];
}

if ($commandes_attente > 0) {
    $alertes[] = [
        'type' => 'warning',
        'icon' => 'fas fa-shopping-cart',
        'title' => 'Commandes en attente',
        'message' => "$commandes_attente commande(s) en ligne en attente de traitement.",
        'action' => 'admin_commandes.php',
        'action_text' => 'Voir les commandes'
    ];
}

if ($stock_faible > 0) {
    $alertes[] = [
        'type' => 'warning',
        'icon' => 'fas fa-exclamation-triangle',
        'title' => 'Stock faible',
        'message' => "$stock_faible produit(s) en stock faible.",
        'action' => 'stock.php',
        'action_text' => 'Voir le stock'
    ];
}

if ($rupture_stock > 0) {
    $alertes[] = [
        'type' => 'danger',
        'icon' => 'fas fa-times-circle',
        'title' => 'Rupture de stock',
        'message' => "$rupture_stock produit(s) en rupture de stock.",
        'action' => 'stock.php',
        'action_text' => 'Voir le stock'
    ];
}

if ($nb_credits_en_attente > 0) {
    $alertes[] = [
        'type' => 'info',
        'icon' => 'fas fa-credit-card',
        'title' => 'Crédits en attente',
        'message' => "$nb_credits_en_attente crédit(s) en attente pour " . number_format($total_credits_en_attente, 2) . " USD.",
        'action' => 'credits.php',
        'action_text' => 'Voir les crédits'
    ];
}

if ($demandes_attente > 0) {
    $alertes[] = [
        'type' => 'info',
        'icon' => 'fas fa-clipboard-list',
        'title' => 'Demandes de besoins',
        'message' => "$demandes_attente demande(s) de réapprovisionnement en attente.",
        'action' => '#demandes-section',
        'action_text' => 'Voir les demandes'
    ];
}

// Vérifier les méthodes de paiement
try {
    $stmt = $pdo->query("SELECT COUNT(*) as nb_paiements FROM config_paiement WHERE actif = 1");
    $nbPaiementsActifs = intval($stmt->fetch()['nb_paiements'] ?? 0);

    if ($nbPaiementsActifs == 0) {
        $alertes[] = [
            'type' => 'danger',
            'icon' => 'fas fa-exclamation-triangle',
            'title' => 'Configuration paiement',
            'message' => 'Aucune méthode de paiement configurée pour la boutique.',
            'action' => 'admin_paiement.php',
            'action_text' => 'Configurer'
        ];
    }
} catch (Exception $e) {
    // Table config_paiement n'existe peut-être pas encore
    $alertes[] = [
        'type' => 'warning',
        'icon' => 'fas fa-database',
        'title' => 'Configuration requise',
        'message' => 'La configuration de paiement doit être initialisée.',
        'action' => 'admin_paiement.php',
        'action_text' => 'Configurer'
    ];
}

    // Toutes les demandes (pour historique)
    $stmt = $pdo->prepare("
        SELECT d.*, m.nom, m.dosage, u.username as demandeur 
        FROM demandes_besoins d 
        JOIN medicaments m ON d.id_medicament = m.id 
        JOIN users u ON d.user_id = u.id 
        ORDER BY d.date_demande DESC
    ");
    $stmt->execute();
    $toutesDemandes = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - MAGVIT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-orange: #FF8C00;
            --secondary-black: #000000;
            --accent-orange: #FFA500;
            --light-bg: #f8fafc;
            --dark-bg: #1a1a1a;
            --border-color: #e2e8f0;
            --shadow: 0 2px 10px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.15);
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

        .header-info {
            display: flex;
            align-items: center;
            gap: 1rem;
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

        /* Stats Cards */
        .stats-container {
            padding: 2rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary-orange);
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }

        .stat-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--secondary-black);
            margin-bottom: 0.25rem;
        }

        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
            font-weight: 500;
        }

        /* Alertes */
        .alerts-container {
            margin-bottom: 2rem;
        }

        .alert-custom {
            border-radius: 12px;
            border: none;
            padding: 1rem 1.5rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .alert-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        /* Sections */
        .content-section {
            margin-bottom: 3rem;
        }

        .section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.5rem;
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--secondary-black);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .section-actions {
            display: flex;
            gap: 0.5rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main-content {
                margin-left: 0;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .header-content {
                flex-direction: column;
                gap: 1rem;
                align-items: stretch;
            }

            .section-header {
                flex-direction: column;
                gap: 1rem;
                align-items: stretch;
            }

            .section-actions {
                justify-content: center;
            }
        }

        /* Animations */
        .fade-in {
            animation: fadeIn 0.5s ease-in-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
        }

        ::-webkit-scrollbar-track {
            background: var(--light-bg);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--primary-orange);
            border-radius: 3px;
        }

        :root {
            --primary-green: #1B7F37;
            --primary-blue: #0056B3;
            --dark-color: #1a1a1a;
            --light-bg: #f8fafc;
            --white: #ffffff;
            --border-color: #e2e8f0;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-bg);
        }
        .navbar-custom {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-blue) 100%) !important;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .navbar-brand {
            font-weight: 700;
            font-size: 1.4rem;
            letter-spacing: 0.5px;
        }
        .nav-link {
            font-weight: 500;
            padding: 0.5rem 1rem !important;
            border-radius: 6px;
            transition: all 0.3s ease;
        }
        .nav-link:hover {
            background-color: rgba(255,255,255,0.15);
        }
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        .card-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-blue) 100%);
            color: var(--white);
            border-radius: 12px 12px 0 0 !important;
            font-weight: 600;
        }
        .stat-card {
            background: var(--white);
            border-left: 4px solid var(--primary-green);
        }
        .stat-card h3 {
            color: var(--primary-green);
            font-weight: 700;
        }
        .table {
            background: var(--white);
            border-radius: 8px;
            overflow: hidden;
        }
        .table thead {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-blue) 100%);
            color: var(--white);
        }
        .table-striped > tbody > tr:nth-of-type(odd) {
            --bs-table-accent-bg: #f8fafc;
        }
        .page-title {
            color: var(--dark-color);
            font-weight: 700;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 3px solid var(--primary-green);
            display: inline-block;
        }
        .live-indicator {
            display: inline-block;
            width: 10px;
            height: 10px;
            background-color: #22c55e;
            border-radius: 50%;
            margin-right: 8px;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            transition: all 0.3s ease;
        }
        .stat-value.updated {
            transform: scale(1.1);
            color: var(--primary-green);
        }
        .new-sale-row {
            animation: slideIn 0.5s ease-out;
            background-color: rgba(27, 127, 55, 0.1) !important;
        }
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        .alert-badge {
            background: #dc3545;
            color: white;
            border-radius: 50%;
            padding: 2px 8px;
            font-size: 12px;
            margin-left: 5px;
        }
        .auto-refresh-info {
            font-size: 0.85rem;
            color: #6c757d;
        }
    </style>
</head>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h4>
                <i class="fas fa-shopping-bag"></i>
                <span>MAGVIT</span>
            </h4>
            <small class="text-light opacity-75">Administration</small>
        </div>

        <div class="sidebar-menu">
            <!-- Dashboard -->
            <div class="menu-section">
                <div class="menu-section-title">Tableau de bord</div>
                <a href="admin.php" class="menu-item active">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Vue d'ensemble</span>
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
                <a href="pos.php" class="menu-item">
                    <i class="fas fa-cash-register"></i>
                    <span>Caisse (POS)</span>
                </a>
                <a href="ventes.php" class="menu-item">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Ventes Physiques</span>
                </a>
                <a href="admin_commandes.php" class="menu-item">
                    <i class="fas fa-shopping-bag"></i>
                    <span>Commandes en Ligne</span>
                </a>
                <a href="delivery_map.php" class="menu-item">
                    <i class="fas fa-map-marked-alt"></i>
                    <span>Carte Livraison</span>
                </a>
            </div>

            <!-- Utilisateurs & Équipe -->
            <div class="menu-section">
                <div class="menu-section-title">Utilisateurs & Équipe</div>
                 <a href="gestion_utilisateurs.php" class="menu-item">
                     <i class="fas fa-users"></i>
                     <span>Utilisateurs</span>
                 </a>
                <a href="gestion_livreurs.php" class="menu-item">
                    <i class="fas fa-truck"></i>
                    <span>Livreurs</span>
                </a>
            </div>

            <!-- Finances -->
            <div class="menu-section">
                <div class="menu-section-title">Finances</div>
                <a href="credits.php" class="menu-item">
                    <i class="fas fa-credit-card"></i>
                    <span>Crédits</span>
                </a>
                <a href="admin_paiement.php" class="menu-item">
                    <i class="fas fa-money-check"></i>
                    <span>Méthodes Paiement</span>
                </a>
            </div>

            <!-- Mouvements & Rapports -->
            <div class="menu-section">
                <div class="menu-section-title">Mouvements & Rapports</div>
                <a href="mouvements_stock.php" class="menu-item">
                    <i class="fas fa-exchange-alt"></i>
                    <span>Mouvements Stock</span>
                </a>
                <a href="reports.php" class="menu-item">
                    <i class="fas fa-chart-bar"></i>
                    <span>Rapports</span>
                </a>
            </div>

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

                    <div class="header-info">
                        <div class="user-info">
                            <div class="user-avatar">
                                <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                            </div>
                            <div>
                                <div class="fw-semibold"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
                                <small class="text-muted">Administrateur</small>
                            </div>
                        </div>
                        <div class="text-end">
                            <div class="fw-semibold"><?php echo date('d/m/Y'); ?></div>
                            <small class="text-muted"><?php echo date('H:i'); ?></small>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Statistiques principales -->
        <div class="stats-container">
            <div class="stats-grid">
                <!-- Ventes -->
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #28a745, #20c997);">
                            <i class="fas fa-dollar-sign text-white"></i>
                        </div>
                        <div class="text-end">
                            <small class="text-muted">Aujourd'hui</small>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo number_format($ca_jour, 2); ?> USD</div>
                    <div class="stat-label">Ventes du jour</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #007bff, #6610f2);">
                            <i class="fas fa-calendar-alt text-white"></i>
                        </div>
                        <div class="text-end">
                            <small class="text-muted">Ce mois</small>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo number_format($ca_mois, 2); ?> USD</div>
                    <div class="stat-label">Ventes du mois</div>
                </div>

                <!-- Commandes en ligne -->
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon" style="background: linear-gradient(135deg, var(--primary-orange), #fd7e14);">
                            <i class="fas fa-shopping-bag text-white"></i>
                        </div>
                        <div class="text-end">
                            <small class="text-muted">Aujourd'hui</small>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $total_commandes_jour; ?></div>
                    <div class="stat-label">Commandes en ligne</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #dc3545, #fd7e14);">
                            <i class="fas fa-clock text-white"></i>
                        </div>
                        <div class="text-end">
                            <small class="text-muted">En attente</small>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $commandes_attente; ?></div>
                    <div class="stat-label">Commandes en attente</div>
                </div>

                <!-- Stock -->
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #17a2b8, #20c997);">
                            <i class="fas fa-box text-white"></i>
                        </div>
                        <div class="text-end">
                            <small class="text-muted">Total</small>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $total_produits; ?></div>
                    <div class="stat-label">Produits en stock</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #ffc107, #fd7e14);">
                            <i class="fas fa-exclamation-triangle text-white"></i>
                        </div>
                        <div class="text-end">
                            <small class="text-muted">Alerte</small>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $stock_faible; ?></div>
                    <div class="stat-label">Stock faible</div>
                </div>

                <!-- Livraisons -->
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #6f42c1, #e83e8c);">
                            <i class="fas fa-truck text-white"></i>
                        </div>
                        <div class="text-end">
                            <small class="text-muted">Actives</small>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $livraisons_actives; ?></div>
                    <div class="stat-label">Livraisons actives</div>
                </div>

                <!-- Utilisateurs -->
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #fd7e14, #dc3545);">
                            <i class="fas fa-users text-white"></i>
                        </div>
                        <div class="text-end">
                            <small class="text-muted">En attente</small>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $comptes_attente; ?></div>
                    <div class="stat-label">Comptes à valider</div>
                </div>
            </div>

            <!-- Alertes système -->
            <?php if (!empty($alertes)): ?>
                <div class="alerts-container">
                    <?php foreach ($alertes as $alerte): ?>
                        <div class="alert alert-<?php echo $alerte['type']; ?> alert-custom fade-in">
                            <div class="alert-icon bg-<?php echo $alerte['type']; ?>">
                                <i class="fas fa-<?php echo $alerte['icon']; ?> text-white"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="fw-semibold"><?php echo $alerte['title']; ?></div>
                                <div><?php echo $alerte['message']; ?></div>
                                <?php if (isset($alerte['action'])): ?>
                                    <a href="<?php echo $alerte['action']; ?>" class="btn btn-sm btn-outline-<?php echo $alerte['type']; ?> mt-2">
                                        <?php echo $alerte['action_text']; ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="container-fluid mt-4">
            <!-- Comptes en attente -->
            <?php if (!empty($pendingUsers)): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h4><i class="fas fa-users-cog me-2"></i>Comptes en attente de validation</h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nom d'utilisateur</th>
                                    <th>Rôle</th>
                                    <th>Date de création</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="pending-users-table">
                                <?php foreach ($pendingUsers as $user): ?>
                                <tr id="user-<?php echo $user['id']; ?>">
                                    <td><?php echo $user['id']; ?></td>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['role']); ?></td>
                                    <td><?php echo $user['created_at']; ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-success verify-user" data-user-id="<?php echo $user['id']; ?>">
                                            <i class="fas fa-check-circle me-1"></i>Valider
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="card mb-4">
                <div class="card-body text-center">
                    <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                    <h5>Tous les comptes sont validés</h5>
                    <p class="text-muted">Il n'y a actuellement aucun compte en attente de validation.</p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Section demandes de besoins en attente -->
        <?php if (!empty($demandesEnAttente)): ?>
        <div class="card mb-4">
            <div class="card-header">
                <h4><i class="fas fa-clipboard-list me-2"></i>Demandes de besoins en attente</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Médicament</th>
                                <th>Demandeur</th>
                                <th>Quantité</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="demandes-table">
                            <?php foreach ($demandesEnAttente as $demande): ?>
                            <tr id="demande-<?php echo $demande['id']; ?>">
                                <td><?php echo $demande['id']; ?></td>
                                <td><?php echo htmlspecialchars($demande['nom'] . ' ' . $demande['dosage']); ?></td>
                                <td><?php echo htmlspecialchars($demande['demandeur']); ?></td>
                                <td><?php echo $demande['quantite']; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($demande['date_demande'])); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-success approve-demande" data-demande-id="<?php echo $demande['id']; ?>">
                                        <i class="fas fa-check-circle me-1"></i>Approuver
                                    </button>
                                    <button class="btn btn-sm btn-danger reject-demande" data-demande-id="<?php echo $demande['id']; ?>">
                                        <i class="fas fa-times me-1"></i>Rejeter
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="card mb-4">
            <div class="card-body text-center">
                <i class="fas fa-clipboard-check fa-3x text-success mb-3"></i>
                <h5>Toutes les demandes sont traitées</h5>
                <p class="text-muted">Il n'y a actuellement aucune demande de besoins en attente.</p>
            </div>
        </div>
        <?php endif; ?>

        <h3 class="mt-4 mb-3"><i class="fas fa-history me-2"></i>Historique des Ventes <small class="text-muted" style="font-size: 0.8rem;">(Mise à jour automatique)</small></h3>
        <div class="table-responsive">
            <table class="table table-striped" id="ventes-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Acheteur</th>
                        <th>Opérateur</th>
                        <th>Date</th>
                        <th>Total ($)</th>
                        <th>Produits</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="ventes-body">
                    <?php foreach ($ventes as $vente): ?>
                        <tr id="vente-<?php echo $vente['id']; ?>">
                            <td><?php echo $vente['id']; ?></td>
                            <td><?php echo htmlspecialchars($vente['nom_acheteur'] ?: 'Anonyme'); ?></td>
                            <td><?php echo htmlspecialchars($vente['operateur'] ?: 'Système'); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($vente['date_vente'])); ?></td>
                            <td><strong><?php echo number_format($vente['total_usd'] ?? 0, 2); ?></strong> $</td>
                            <td><span class="badge bg-info"><?php echo $vente['nb_produits'] ?? 0; ?></span></td>
                            <td>
                                <a href="receipt.php?vente_id=<?php echo $vente['id']; ?>" class="btn btn-sm btn-primary" target="_blank">
                                    <i class="fas fa-print"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Stocker le dernier ID de vente -->
    <input type="hidden" id="last-vente-id" value="<?php echo count($ventes) > 0 ? max(array_column($ventes, 'id')) : 0; ?>">

        <!-- Sections de contenu -->
            <!-- Actions rapides -->
            <div class="content-section">
                <div class="section-header">
                    <h3 class="section-title">
                        <i class="fas fa-bolt"></i>
                        Actions rapides
                    </h3>
                </div>
                <div class="row g-3">
                    <div class="col-lg-3 col-md-6">
                        <a href="stock.php" class="btn btn-outline-primary w-100 p-3 text-start">
                            <i class="fas fa-plus-circle fa-2x mb-2"></i>
                            <div>Ajouter un produit</div>
                        </a>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <a href="admin_commandes.php" class="btn btn-outline-success w-100 p-3 text-start">
                            <i class="fas fa-shopping-bag fa-2x mb-2"></i>
                            <div>Voir les commandes</div>
                        </a>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <a href="delivery_map.php" class="btn btn-outline-info w-100 p-3 text-start">
                            <i class="fas fa-map-marked-alt fa-2x mb-2"></i>
                            <div>Carte de livraison</div>
                        </a>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <a href="reports.php" class="btn btn-outline-warning w-100 p-3 text-start">
                            <i class="fas fa-chart-bar fa-2x mb-2"></i>
                            <div>Rapports</div>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Résumé des activités -->
            <div class="content-section">
                <div class="section-header">
                    <h3 class="section-title">
                        <i class="fas fa-chart-line"></i>
                        Résumé des activités
                    </h3>
                    <div class="section-actions">
                        <small class="text-muted">Dernière mise à jour: <?php echo date('H:i:s'); ?></small>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-users me-2"></i>Équipe</h5>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-6">
                                        <div class="h4 mb-1"><?php echo $total_pharmacists; ?></div>
                                        <small class="text-muted">Pharmaciens</small>
                                    </div>
                                    <div class="col-6">
                                        <div class="h4 mb-1"><?php echo $total_livreurs; ?></div>
                                        <small class="text-muted">Livreurs</small>
                                        <div class="small text-success"><?php echo $livreurs_disponibles; ?> disponibles</div>
                 </div>
            </div>
        </div>
    </div>
        </div>
    </div>

                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-warehouse me-2"></i>État du stock</h5>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-4">
                                        <div class="h4 mb-1 text-success"><?php echo $total_produits - $stock_faible - $rupture_stock; ?></div>
                                        <small class="text-muted">Normal</small>
                                    </div>
                                    <div class="col-4">
                                        <div class="h4 mb-1 text-warning"><?php echo $stock_faible; ?></div>
                                        <small class="text-muted">Faible</small>
                                    </div>
                                    <div class="col-4">
                                        <div class="h4 mb-1 text-danger"><?php echo $rupture_stock; ?></div>
                                        <small class="text-muted">Rupture</small>
                                    </div>
                                </div>
                 </div>
            </div>
        </div>
    </div>
</div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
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
            item.addEventListener('click', function() {
                document.querySelectorAll('.menu-item').forEach(i => i.classList.remove('active'));
                this.classList.add('active');
            });
        });

        // Auto-refresh stats every 30 seconds
        setInterval(function() {
            // Refresh critical stats
            fetch('ajax_admin_stats.php')
                .then(response => response.json())
                .then(data => {
                    // Update stats if needed
                    console.log('Stats refreshed:', data);
                })
                .catch(error => console.error('Erreur refresh stats:', error));
        }, 30000);

        // Initialize on load
        document.addEventListener('DOMContentLoaded', function() {
            // Add fade-in animation to content sections
            document.querySelectorAll('.content-section').forEach((section, index) => {
                setTimeout(() => {
                    section.classList.add('fade-in');
                }, index * 100);
            });
        });

        // Gestion des utilisateurs et demandes (code ajouté)
        $(document).ready(function() {
            console.log('jQuery ready');

            // Vérifier les éléments avec la classe verify-user
            const verifyButtons = $('.verify-user');
            console.log('Number of verify buttons:', verifyButtons.length);

            // Utiliser event delegation pour les boutons "Valider"
            $('body').on('click', '.verify-user', function(e) {
                e.preventDefault();
                console.log('Button clicked, event:', e);

                // Obtenir l'élément cliqué
                const buttonElement = $(e.target).closest('.verify-user');
                console.log('Button element:', buttonElement);
                const userId = buttonElement.data('user-id');
                console.log('User id:', userId);

                // Test direct de la fonction de vérification sans confirm
                buttonElement.prop('disabled', true);
                buttonElement.html('<i class="fas fa-spinner fa-spin me-1"></i>Validation...');

                $.ajax({
                    url: 'ajax_verify_user.php',
                    method: 'POST',
                    data: { user_id: userId },
                    dataType: 'json',
                    success: function(data) {
                        console.log('AJAX success:', JSON.stringify(data, null, 2));
                        if (data.success) {
                            // Supprimer la ligne du tableau
                            $('#user-' + userId).remove();

                            // Mettre à jour le compteur
                            const pendingCount = $('#pending-users');
                            pendingCount.text(parseInt(pendingCount.text()) - 1);

                            // Afficher notification de succès
                            showNotification('Succès', data.message, 'success');

                            // Vérifier si plus de comptes en attente
                            if (parseInt(pendingCount.text()) === 0) {
                                $('.card:has(#pending-users-table)').remove();
                            }
                        } else {
                            // Afficher erreur
                            showNotification('Erreur', data.message, 'danger');
                            buttonElement.prop('disabled', false);
                            buttonElement.html('<i class="fas fa-check me-1"></i>Valider');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX error:', error);
                        console.error('XHR:', xhr);
                        showNotification('Erreur', 'Une erreur est survenue lors de la validation', 'danger');
                        buttonElement.prop('disabled', false);
                        buttonElement.html('<i class="fas fa-check me-1"></i>Valider');
                    }
                });
            });

            // Gestion des boutons de blocage/déblocage
            $('body').on('click', '.block-user', function(e) {
                e.preventDefault();
                const buttonElement = $(e.target).closest('.block-user');
                const userId = buttonElement.data('user-id');
                const action = buttonElement.data('action');

                // Confirmer l'action
                const confirmMessage = action === 'block'
                    ? 'Êtes-vous sûr de vouloir bloquer cet utilisateur ?'
                    : 'Êtes-vous sûr de vouloir débloquer cet utilisateur ?';

                Swal.fire({
                    title: 'Confirmation',
                    text: confirmMessage,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Oui',
                    cancelButtonText: 'Non'
                }).then((result) => {
                    if (result.isConfirmed) {
                        buttonElement.prop('disabled', true);
                        buttonElement.html('<i class="fas fa-spinner fa-spin me-1"></i>Chargement...');

                        $.ajax({
                            url: 'ajax_block_user.php',
                            method: 'POST',
                            data: { user_id: userId, action: action },
                            dataType: 'json',
                            success: function(data) {
                                if (data.success) {
                                    // Mettre à jour l'interface
                                    const row = $('#pharmacist-' + userId);
                                    const statusCell = row.find('td:eq(6)');
                                    const actionCell = row.find('td:eq(7)');

                                    if (action === 'block') {
                                        statusCell.html('<span class="badge bg-danger">Bloqué</span>');
                                        actionCell.html('<button class="btn btn-sm btn-success block-user" data-user-id="' + userId + '" data-action="unblock"><i class="fas fa-check-circle me-1"></i>Débloquer</button>');
                                    } else {
                                        statusCell.html('<span class="badge bg-success">Actif</span>');
                                        actionCell.html('<button class="btn btn-sm btn-danger block-user" data-user-id="' + userId + '" data-action="block"><i class="fas fa-ban me-1"></i>Bloquer</button>');
                                    }

                                    showNotification('Succès', data.message, 'success');
                                } else {
                                    showNotification('Erreur', data.message, 'danger');
                                }

                                buttonElement.prop('disabled', false);
                                if (action === 'block') {
                                    buttonElement.html('<i class="fas fa-ban me-1"></i>Bloquer');
                                } else {
                                    buttonElement.html('<i class="fas fa-check-circle me-1"></i>Débloquer');
                                }
                            },
                            error: function(xhr, status, error) {
                                console.error('AJAX error:', error);
                                showNotification('Erreur', 'Une erreur est survenue lors de l\'action', 'danger');
                                buttonElement.prop('disabled', false);
                                if (action === 'block') {
                                    buttonElement.html('<i class="fas fa-ban me-1"></i>Bloquer');
                                } else {
                                    buttonElement.html('<i class="fas fa-check-circle me-1"></i>Débloquer');
                                }
                            }
                        });
                    }
                });
            });

            // Gestion des boutons d'approbation de demande
            $('body').on('click', '.approve-demande', function(e) {
                e.preventDefault();
                const buttonElement = $(e.target).closest('.approve-demande');
                const demandeId = buttonElement.data('demande-id');

                Swal.fire({
                    title: 'Confirmation',
                    text: 'Êtes-vous sûr de vouloir approuver cette demande ?',
                    icon: 'success',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Oui',
                    cancelButtonText: 'Non'
                }).then((result) => {
                    if (result.isConfirmed) {
                        buttonElement.prop('disabled', true);
                        buttonElement.html('<i class="fas fa-spinner fa-spin me-1"></i>Approbation...');

                        $.ajax({
                            url: 'ajax_demandes_besoins.php',
                            method: 'POST',
                            data: { action: 'approve', demande_id: demandeId },
                            dataType: 'json',
                            success: function(data) {
                                if (data.success) {
                                    // Supprimer la ligne du tableau
                                    $('#demande-' + demandeId).remove();

                                    // Mettre à jour le compteur
                                    const pendingCount = $('#pending-demandes');
                                    pendingCount.text(parseInt(pendingCount.text()) - 1);

                                    // Afficher notification de succès
                                    showNotification('Succès', data.message, 'success');

                                    // Vérifier si plus de demandes en attente
                                    if (parseInt(pendingCount.text()) === 0) {
                                        $('.card:has(#demandes-table)').remove();
                                    }
                                } else {
                                    showNotification('Erreur', data.message, 'danger');
                                    buttonElement.prop('disabled', false);
                                    buttonElement.html('<i class="fas fa-check me-1"></i>Approuver');
                                }
                            },
                            error: function(xhr, status, error) {
                                console.error('AJAX error:', error);
                                showNotification('Erreur', 'Une erreur est survenue lors de l\'approbation', 'danger');
                                buttonElement.prop('disabled', false);
                                buttonElement.html('<i class="fas fa-check me-1"></i>Approuver');
                            }
                        });
                    }
                });
            });

            // Gestion des boutons de rejet de demande
            $('body').on('click', '.reject-demande', function(e) {
                e.preventDefault();
                const buttonElement = $(e.target).closest('.reject-demande');
                const demandeId = buttonElement.data('demande-id');

                Swal.fire({
                    title: 'Confirmation',
                    text: 'Êtes-vous sûr de vouloir rejeter cette demande ?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Oui',
                    cancelButtonText: 'Non'
                }).then((result) => {
                    if (result.isConfirmed) {
                        buttonElement.prop('disabled', true);
                        buttonElement.html('<i class="fas fa-spinner fa-spin me-1"></i>Rejet...');

                        $.ajax({
                            url: 'ajax_demandes_besoins.php',
                            method: 'POST',
                            data: { action: 'reject', demande_id: demandeId },
                            dataType: 'json',
                            success: function(data) {
                                if (data.success) {
                                    // Supprimer la ligne du tableau
                                    $('#demande-' + demandeId).remove();

                                    // Mettre à jour le compteur
                                    const pendingCount = $('#pending-demandes');
                                    pendingCount.text(parseInt(pendingCount.text()) - 1);

                                    // Afficher notification de succès
                                    showNotification('Succès', data.message, 'success');

                                    // Vérifier si plus de demandes en attente
                                    if (parseInt(pendingCount.text()) === 0) {
                                        $('.card:has(#demandes-table)').remove();
                                    }
                                } else {
                                    showNotification('Erreur', data.message, 'danger');
                                    buttonElement.prop('disabled', false);
                                    buttonElement.html('<i class="fas fa-times me-1"></i>Rejeter');
                                }
                            },
                            error: function(xhr, status, error) {
                                console.error('AJAX error:', error);
                                showNotification('Erreur', 'Une erreur est survenue lors du rejet', 'danger');
                                buttonElement.prop('disabled', false);
                                buttonElement.html('<i class="fas fa-times me-1"></i>Rejeter');
                            }
                        });
                    }
                });
            });
        });

        // Fonction de notification (doit être définie)
        function showNotification(title, message, type) {
            // Créer une notification toast
            const toastHtml = `
                <div class="toast align-items-center text-white bg-${type} border-0" role="alert">
                    <div class="d-flex">
                        <div class="toast-body">
                            <strong>${title}:</strong> ${message}
                        </div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                    </div>
                </div>
            `;

            // Ajouter au conteneur de toasts (à créer si nécessaire)
            let toastContainer = document.querySelector('.toast-container');
            if (!toastContainer) {
                toastContainer = document.createElement('div');
                toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
                document.body.appendChild(toastContainer);
            }

            toastContainer.insertAdjacentHTML('beforeend', toastHtml);
            const toast = new bootstrap.Toast(toastContainer.lastElementChild);
            toast.show();

            // Supprimer après 5 secondes
            setTimeout(() => {
                toastContainer.lastElementChild.remove();
            }, 5000);
        }
    </script>
    
</body>
</html>