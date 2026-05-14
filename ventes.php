<?php
require_once 'functions.php';
requireLogin();

// Traitement des actions POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = getDB();
    
    // Supprimer une vente
    if (isset($_POST['delete_vente'])) {
        $vente_id = intval($_POST['vente_id']);
        
        try {
            $pdo->beginTransaction();
            
            // Récupérer les détails de la vente pour restaurer le stock
            $stmt = $pdo->prepare("SELECT id_medicament, qte_vendue FROM details_vente WHERE id_vente = ?");
            $stmt->execute([$vente_id]);
            $details = $stmt->fetchAll();
            
            // Restaurer le stock pour chaque produit
            foreach ($details as $detail) {
                $stmt = $pdo->prepare("UPDATE medicaments SET qte_stock = qte_stock + ? WHERE id = ?");
                $stmt->execute([$detail['qte_vendue'], $detail['id_medicament']]);
                
                // Enregistrer le mouvement de stock (retour)
                $stmt = $pdo->prepare("INSERT INTO mouvements_stock (id_medicament, type_mouvement, quantite, motif, user_id) VALUES (?, 'entree', ?, ?, ?)");
                $stmt->execute([$detail['id_medicament'], $detail['qte_vendue'], 'Annulation vente #' . $vente_id, $_SESSION['user_id']]);
            }
            
            // Supprimer la vente (les détails seront supprimés en cascade)
            $stmt = $pdo->prepare("DELETE FROM ventes WHERE id = ?");
            $stmt->execute([$vente_id]);
            
            $pdo->commit();
            $message = "Vente #$vente_id supprimée et stock restauré avec succès.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Erreur lors de la suppression: " . $e->getMessage();
        }
    }
    
    // Modifier une vente
    if (isset($_POST['update_vente'])) {
        $vente_id = intval($_POST['vente_id']);
        $nom_acheteur = sanitize($_POST['nom_acheteur']);
        $type_paiement = $_POST['type_paiement'];
        
        try {
            $stmt = $pdo->prepare("UPDATE ventes SET nom_acheteur = ?, type_paiement = ? WHERE id = ?");
            $stmt->execute([$nom_acheteur, $type_paiement, $vente_id]);
            $message = "Vente #$vente_id modifiée avec succès.";
        } catch (Exception $e) {
            $error = "Erreur lors de la modification: " . $e->getMessage();
        }
    }
}

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Filtres de recherche
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$date_filter = isset($_GET['date']) ? $_GET['date'] : '';

// Requête pour récupérer les ventes
$pdo = getDB();
$where = "1=1";
$params = [];

if ($search) {
    $where .= " AND (v.nom_acheteur LIKE ? OR v.id LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($date_filter) {
    $where .= " AND DATE(v.date_vente) = ?";
    $params[] = $date_filter;
}

// Compter le total des ventes
$count_sql = "SELECT COUNT(*) FROM ventes v WHERE $where";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total_ventes = $stmt->fetchColumn();
$total_pages = ceil($total_ventes / $limit);

// Récupérer les ventes
$sql = "SELECT v.*, u.username as user_name 
        FROM ventes v 
        LEFT JOIN users u ON v.user_id = u.id 
        WHERE $where 
        ORDER BY v.date_vente DESC 
        LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$ventes = $stmt->fetchAll();

// Statistiques rapides
$stmt = $pdo->query("SELECT COUNT(*) FROM ventes WHERE DATE(date_vente) = CURDATE()");
$ventes_aujourdhui = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COALESCE(SUM(total_usd), 0) FROM ventes WHERE DATE(date_vente) = CURDATE()");
$total_aujourdhui = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COALESCE(SUM(total_usd), 0) FROM ventes WHERE MONTH(date_vente) = MONTH(CURDATE()) AND YEAR(date_vente) = YEAR(CURDATE())");
$total_mois = $stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des ventes - MAGVIT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
        .stat-card {
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            color: white;
        }
        .stat-card.green {
            background: linear-gradient(135deg, var(--primary-orange) 0%, #ff6b00 100%);
        }
        .stat-card.blue {
            background: linear-gradient(135deg, var(--accent-orange) 0%, #ff6b00 100%);
        }
        .stat-card.orange {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
        }
        .table-card {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            padding: 20px;
        }
        .table thead th {
            background-color: var(--primary-orange);
            color: white;
            font-weight: 600;
            border: none;
            padding: 12px;
            white-space: nowrap;
        }
        .table tbody tr:hover {
            background-color: #f8fafc;
        }
        .table td {
            vertical-align: middle;
            padding: 12px 8px;
        }
        .btn-action {
            padding: 5px 8px;
            border-radius: 5px;
            margin: 0 2px;
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .badge-type {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
        }
        .badge-cash {
            background-color: #d4edda;
            color: #155724;
        }
        .badge-credit {
            background-color: #fff3cd;
            color: #856404;
        }
        .action-buttons {
            text-align: center;
            margin-top: 15px;
            display: flex;
            gap: 10px;
            justify-content: center;
        }
        .modal-body {
            padding: 20px;
        }
        .modal-footer {
            padding: 15px 20px;
            border-top: 1px solid var(--border-color);
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .info-label {
            font-weight: 600;
            color: var(--dark-color);
        }
        .info-value {
            color: #666;
        }
        .table-modal {
            margin-top: 15px;
        }
        .table-modal th {
            background-color: #f8f9fa;
            color: var(--dark-color);
            font-weight: 600;
        }
        .total-row {
            background-color: #e9f5e9 !important;
            font-weight: 700;
        }
        .page-title {
            color: var(--dark-color);
            font-weight: 700;
            margin-bottom: 1.5rem;
        }
        .pagination {
            margin-top: 20px;
        }
        .search-box {
            border-radius: 10px;
            border: 2px solid var(--border-color);
            padding: 10px 15px;
        }
        .search-box:focus {
            border-color: var(--primary-orange);
            box-shadow: 0 0 0 3px rgba(255, 140, 0, 0.1);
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
                <a href="ventes.php" class="menu-item active">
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

    <div class="container-fluid mt-4">
        <!-- Messages -->
        <?php if (isset($message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistiques -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="stat-card green">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0">Ventes aujourd'hui</h6>
                            <h3 class="mb-0"><?php echo $ventes_aujourdhui; ?></h3>
                        </div>
                        <i class="fas fa-calendar-day fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card blue">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0">Total aujourd'hui</h6>
                            <h3 class="mb-0"><?php echo number_format($total_aujourdhui, 2); ?> $</h3>
                        </div>
                        <i class="fas fa-dollar-sign fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card orange">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0">Total ce mois</h6>
                            <h3 class="mb-0"><?php echo number_format($total_mois, 2); ?> $</h3>
                        </div>
                        <i class="fas fa-chart-line fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres et recherche -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="get" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Rechercher</label>
                        <input type="text" name="search" class="form-control search-box" 
                               placeholder="Nom acheteur ou N° vente..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Date</label>
                        <input type="date" name="date" class="form-control search-box" 
                               value="<?php echo htmlspecialchars($date_filter); ?>">
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-success w-100">
                            <i class="fas fa-search me-2"></i>Filtrer
                        </button>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <a href="generate_sales_report.php?type=daily&date=<?php echo urlencode($date_filter ?: date('Y-m-d')); ?>&search=<?php echo urlencode($search); ?>" 
                           class="btn btn-danger w-100" 
                           target="_blank"
                           title="Exporter les ventes filtrées en PDF">
                            <i class="fas fa-file-pdf me-2"></i>PDF
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Liste des ventes -->
        <div class="table-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="page-title mb-0">
                    <i class="fas fa-list me-2"></i>Liste des ventes
                </h4>
                <span class="text-muted">Total: <?php echo $total_ventes; ?> vente(s)</span>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th style="width: 80px;">N°</th>
                            <th style="width: 140px;">Date</th>
                            <th style="width: 150px;">Client</th>
                            <th style="width: 100px;">Total</th>
                            <th style="width: 100px;">Paiement</th>
                            <th style="width: 90px;">Statut</th>
                            <th style="width: 100px;">Opérateur</th>
                            <th style="width: 130px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ventes)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    <i class="fas fa-inbox fa-3x mb-3"></i>
                                    <p>Aucune vente trouvée</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($ventes as $vente): ?>
                                <tr>
                                    <td><strong>#<?php echo str_pad($vente['id'], 5, '0', STR_PAD_LEFT); ?></strong></td>
                                    <td><small><?php echo date('d/m/Y H:i', strtotime($vente['date_vente'])); ?></small></td>
                                    <td class="text-truncate" style="max-width: 150px;" title="<?php echo htmlspecialchars($vente['nom_acheteur'] ?: 'Anonyme'); ?>">
                                        <?php echo htmlspecialchars($vente['nom_acheteur'] ?: 'Anonyme'); ?>
                                    </td>
                                    <td><span class="badge bg-primary"><?php echo number_format($vente['total_usd'], 2); ?> $</span></td>
                                    <td>
                                        <span class="badge badge-type <?php echo $vente['type_paiement'] === 'credit' ? 'badge-credit' : 'badge-cash'; ?>">
                                            <?php echo $vente['type_paiement'] === 'credit' ? 'Crédit' : 'Cash'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($vente['type_paiement'] === 'credit'): ?>
                                            <span class="badge bg-<?php echo $vente['statut_paiement'] === 'paye' ? 'success' : 'warning'; ?>">
                                                <?php echo $vente['statut_paiement'] === 'paye' ? 'Payé' : 'En attente'; ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Réglé</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($vente['user_name'] ?: 'N/A'); ?></td>
                                    <td>
                                        <button class="btn btn-info btn-action text-white" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#detailsModal<?php echo $vente['id']; ?>"
                                                title="Voir les détails">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-warning btn-action" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editModal<?php echo $vente['id']; ?>"
                                                title="Modifier">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-danger btn-action" 
                                                onclick="confirmDelete(<?php echo $vente['id']; ?>)"
                                                title="Supprimer">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Modals - Placeés hors du tableau pour un affichage correct -->
            <?php foreach ($ventes as $vente): ?>
                <!-- Modal Détails -->
                <div class="modal fade" id="detailsModal<?php echo $vente['id']; ?>" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">
                                    <i class="fas fa-receipt me-2"></i>Vente #<?php echo str_pad($vente['id'], 5, '0', STR_PAD_LEFT); ?>
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <?php
                                $stmt = $pdo->prepare("SELECT d.*, m.nom, m.dosage FROM details_vente d JOIN medicaments m ON d.id_medicament = m.id WHERE d.id_vente = ?");
                                $stmt->execute([$vente['id']]);
                                $details = $stmt->fetchAll();
                                ?>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <div class="info-row">
                                            <span class="info-label"><i class="fas fa-user me-2"></i>Client:</span>
                                            <span class="info-value"><?php echo htmlspecialchars($vente['nom_acheteur'] ?: 'Anonyme'); ?></span>
                                        </div>
                                        <div class="info-row">
                                            <span class="info-label"><i class="fas fa-calendar me-2"></i>Date:</span>
                                            <span class="info-value"><?php echo date('d/m/Y H:i', strtotime($vente['date_vente'])); ?></span>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="info-row">
                                            <span class="info-label"><i class="fas fa-user-tag me-2"></i>Opérateur:</span>
                                            <span class="info-value"><?php echo htmlspecialchars($vente['user_name'] ?: 'N/A'); ?></span>
                                        </div>
                                        <div class="info-row">
                                            <span class="info-label"><i class="fas fa-money-bill me-2"></i>Paiement:</span>
                                            <span class="info-value"><?php echo $vente['type_paiement'] === 'credit' ? '<span class="badge bg-warning text-dark">Crédit</span>' : '<span class="badge bg-success">Cash</span>'; ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="table-responsive table-modal">
                                    <table class="table table-sm table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Produit</th>
                                                <th class="text-center">Qté</th>
                                                <th class="text-end">Prix</th>
                                                <th>Type</th>
                                                <th class="text-end">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($details as $detail): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($detail['nom']); ?></td>
                                                    <td class="text-center"><?php echo $detail['qte_vendue']; ?></td>
                                                    <td class="text-end"><?php echo number_format($detail['prix_au_moment'], 2); ?> $</td>
                                                    <td><span class="badge bg-secondary"><?php echo $detail['type_prix'] === 'gros' ? 'Gros' : 'Détail'; ?></span></td>
                                                    <td class="text-end"><strong><?php echo number_format($detail['qte_vendue'] * $detail['prix_au_moment'], 2); ?> $</strong></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr class="total-row">
                                                <th colspan="4" class="text-end">TOTAL:</th>
                                                <th class="text-end"><?php echo number_format($vente['total_usd'], 2); ?> $</th>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                    <i class="fas fa-times me-1"></i>Fermer
                                </button>
                                <a href="receipt.php?vente_id=<?php echo $vente['id']; ?>" class="btn btn-primary">
                                    <i class="fas fa-print me-1"></i>Imprimer
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Modal Modifier -->
                <div class="modal fade" id="editModal<?php echo $vente['id']; ?>" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">
                                    <i class="fas fa-edit me-2"></i>Modifier la vente
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="post">
                                <div class="modal-body">
                                    <input type="hidden" name="vente_id" value="<?php echo $vente['id']; ?>">
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-user me-1"></i>Nom de l'acheteur
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                                            <input type="text" name="nom_acheteur" class="form-control" 
                                                   value="<?php echo htmlspecialchars($vente['nom_acheteur'] ?: ''); ?>">
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-credit-card me-1"></i>Type de paiement
                                        </label>
                                        <select name="type_paiement" class="form-select">
                                            <option value="cash" <?php echo $vente['type_paiement'] === 'cash' ? 'selected' : ''; ?>>💵 Cash</option>
                                            <option value="credit" <?php echo $vente['type_paiement'] === 'credit' ? 'selected' : ''; ?>>📋 Crédit</option>
                                        </select>
                                    </div>
                                    <div class="alert alert-info mb-0">
                                        <i class="fas fa-info-circle me-1"></i>
                                        <strong>Vente #<?php echo str_pad($vente['id'], 5, '0', STR_PAD_LEFT); ?></strong>
                                        - Total: <strong><?php echo number_format($vente['total_usd'], 2); ?> $</strong>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                        <i class="fas fa-times me-1"></i>Annuler
                                    </button>
                                    <button type="submit" name="update_vente" class="btn btn-success">
                                        <i class="fas fa-save me-1"></i>Enregistrer
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <nav>
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&date=<?php echo urlencode($date_filter); ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&date=<?php echo urlencode($date_filter); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&date=<?php echo urlencode($date_filter); ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>

    <!-- Formulaire de suppression (caché) -->
    <form id="deleteForm" method="post" style="display: none;">
        <input type="hidden" name="vente_id" id="deleteVenteId">
        <input type="hidden" name="delete_vente" value="1">
    </form>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function confirmDelete(venteId) {
            Swal.fire({
                title: 'Êtes-vous sûr?',
                text: "Cette action supprimera la vente et restaurera le stock. Cette action est irréversible!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Oui, supprimer!',
                cancelButtonText: 'Annuler'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('deleteVenteId').value = venteId;
                    document.getElementById('deleteForm').submit();
                }
            });
        }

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