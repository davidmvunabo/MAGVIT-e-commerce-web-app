<?php
require_once 'functions.php';
requireLogin();

$message = '';

// Récupérer le message de suppression s'il existe
if (isset($_SESSION['delete_message'])) {
    $message = $_SESSION['delete_message'];
    unset($_SESSION['delete_message']);
}

// Gérer la suppression d'un médicament
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $pdo = getDB();
    $id = intval($_GET['id']);
    $delete_success = false;
    $error_message = '';
    
    try {
        // Vérifier d'abord s'il y a des ventes associées
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM details_vente WHERE id_medicament = ?");
        $stmt->execute([$id]);
        $ventes_count = $stmt->fetchColumn();
        
        if ($ventes_count > 0) {
            // Il y a des ventes - on ne peut pas supprimer à cause de l'historique
            $error_message = 'Impossible de supprimer ce médicament car il a des ventes associées dans l\'historique.';
        } else {
            // Pas de ventes - on peut supprimer
            $stmt = $pdo->prepare("DELETE FROM demandes_besoins WHERE id_medicament = ?");
            $stmt->execute([$id]);
            
            $stmt = $pdo->prepare("DELETE FROM prix_achat WHERE id_medicament = ?");
            $stmt->execute([$id]);
            
            $stmt = $pdo->prepare("DELETE FROM mouvements_stock WHERE id_medicament = ?");
            $stmt->execute([$id]);
            
            // Supprimer le médicament
            $stmt = $pdo->prepare("DELETE FROM medicaments WHERE id = ?");
            $stmt->execute([$id]);
            
            $delete_success = true;
            $message = 'Médicament supprimé avec succès.';
        }
    } catch (Exception $e) {
        $error_message = 'Erreur lors de la suppression: ' . $e->getMessage();
    }
    
    if (!$delete_success && !empty($error_message)) {
        $message = $error_message;
    }
    
    // Stocker le message dans la session pour l'afficher après la redirection
    $_SESSION['delete_message'] = $message;
    
    // Rediriger pour éviter la soumission double
    header('Location: stock.php' . ($delete_success ? '' : '?error=1'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = getDB();

    if (isset($_POST['add'])) {
        $nom = sanitize($_POST['nom']);
        $dosage = sanitize($_POST['dosage']);
        $category_id = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;
        $prix_detail = floatval($_POST['prix_detail']);
        $prix_gros = floatval($_POST['prix_gros']);
        $qte_stock = intval($_POST['qte_stock']);
        $date_peremption = $_POST['date_peremption'];
        $seuil_alerte = intval($_POST['seuil_alerte']);

        // Gestion de l'upload d'image
        $image_path = null;
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $file_type = $_FILES['product_image']['type'];
            $file_size = $_FILES['product_image']['size'];

            if (in_array($file_type, $allowed_types) && $file_size <= 2 * 1024 * 1024) { // 2MB max
                $extension = pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION);
                $filename = uniqid('product_') . '.' . $extension;
                $upload_path = 'uploads/products/' . $filename;

                if (!is_dir('uploads/products/')) {
                    mkdir('uploads/products/', 0755, true);
                }

                if (move_uploaded_file($_FILES['product_image']['tmp_name'], $upload_path)) {
                    $image_path = $upload_path;
                }
            }
        }

        $stmt = $pdo->prepare("INSERT INTO medicaments (nom, dosage, category_id, prix_detail, prix_gros, qte_stock, date_peremption, seuil_alerte, image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$nom, $dosage, $category_id, $prix_detail, $prix_gros, $qte_stock, $date_peremption, $seuil_alerte, $image_path]);
        
        // Enregistrer le mouvement d'entrée en stock
        $medicament_id = $pdo->lastInsertId();
        $stmt = $pdo->prepare("INSERT INTO mouvements_stock (id_medicament, type_mouvement, quantite, motif, user_id) VALUES (?, 'entree', ?, ?, ?)");
        $stmt->execute([$medicament_id, $qte_stock, 'Ajout initial du médicament', $_SESSION['user_id'] ?? null]);
        
        $message = 'Médicament ajouté avec succès.';
    } elseif (isset($_POST['update'])) {
        $id = intval($_POST['id']);
        $qte_ajout = intval($_POST['qte_ajout']);
        $motif = sanitize($_POST['motif'] ?? 'Réapprovisionnement');

        $stmt = $pdo->prepare("UPDATE medicaments SET qte_stock = qte_stock + ? WHERE id = ?");
        $stmt->execute([$qte_ajout, $id]);
        
        // Enregistrer le mouvement d'entrée en stock
        $stmt = $pdo->prepare("INSERT INTO mouvements_stock (id_medicament, type_mouvement, quantite, motif, user_id) VALUES (?, 'entree', ?, ?, ?)");
        $stmt->execute([$id, $qte_ajout, $motif, $_SESSION['user_id'] ?? null]);
        
        $message = 'Stock mis à jour avec succès.';
    } elseif (isset($_POST['edit'])) {
        $id = intval($_POST['id']);
        $nom = sanitize($_POST['nom']);
        $dosage = sanitize($_POST['dosage']);
        $category_id = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;
        $prix_detail = floatval($_POST['prix_detail']);
        $prix_gros = floatval($_POST['prix_gros']);
        $date_peremption = $_POST['date_peremption'];
        $seuil_alerte = intval($_POST['seuil_alerte']);

        // Gestion de l'upload d'image si une nouvelle image est fournie
        $image_path_update = "";
        $image_params = [];
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $file_type = $_FILES['product_image']['type'];
            $file_size = $_FILES['product_image']['size'];

            if (in_array($file_type, $allowed_types) && $file_size <= 2 * 1024 * 1024) { // 2MB max
                $extension = pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION);
                $filename = uniqid('product_') . '.' . $extension;
                $upload_path = 'uploads/products/' . $filename;

                if (!is_dir('uploads/products/')) {
                    mkdir('uploads/products/', 0755, true);
                }

                if (move_uploaded_file($_FILES['product_image']['tmp_name'], $upload_path)) {
                    $image_path_update = ", image_path = ?";
                    $image_params[] = $upload_path;
                }
            }
        }

        $stmt = $pdo->prepare("UPDATE medicaments SET nom = ?, dosage = ?, category_id = ?, prix_detail = ?, prix_gros = ?, date_peremption = ?, seuil_alerte = ?{$image_path_update} WHERE id = ?");
        $params = [$nom, $dosage, $category_id, $prix_detail, $prix_gros, $date_peremption, $seuil_alerte];
        if (!empty($image_params)) {
            $params = array_merge($params, $image_params);
        }
        $params[] = $id;
        $stmt->execute($params);

        $message = 'Médicament modifié avec succès.';
    }
}

// Récupérer les médicaments
$pdo = getDB();
$stmt = $pdo->query("SELECT * FROM medicaments ORDER BY nom");
$medicaments = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion du Stock - MAGVIT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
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
        }
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-orange) 0%, var(--accent-orange) 100%);
            border: none;
            padding: 10px 20px;
            font-weight: 600;
            border-radius: 8px;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, var(--accent-orange) 0%, var(--primary-orange) 100%);
        }
        .table {
            background: var(--white);
            border-radius: 8px;
            overflow: hidden;
        }
        .table thead {
            background: linear-gradient(135deg, var(--primary-orange) 0%, var(--accent-orange) 100%);
            color: var(--white);
        }
        .modal-header {
            background: linear-gradient(135deg, var(--primary-orange) 0%, var(--accent-orange) 100%);
            color: var(--white);
            border-radius: 8px 8px 0 0;
        }
        .modal-header .btn-close {
            filter: invert(1);
        }
        .page-title {
            color: var(--secondary-black);
            font-weight: 700;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 3px solid var(--primary-orange);
            display: inline-block;
        }
        .alert-success {
            background-color: #d4edda;
            border-color: #c3e6cb;
            border-radius: 8px;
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
                <a href="stock.php" class="menu-item active">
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
        <h2 class="page-title"><i class="fas fa-boxes me-2"></i>Gestion du Stock MAGVIT</h2>

        <?php if ($message): ?>
            <?php 
            $is_error = strpos($message, 'Erreur') !== false || strpos($message, 'Impossible') !== false;
            $alert_class = $is_error ? 'alert-danger' : 'alert-success';
            ?>
            <div class="alert <?php echo $alert_class; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addModal"><i class="fas fa-plus-circle me-2"></i>Ajouter un médicament</button>

        <table id="stockTable" class="table table-striped">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Mesures</th>
                    <th>Prix Détail ($)</th>
                    <th>Prix Gros ($)</th>
                    <th>Stock</th>
                    <th>Péremption</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($medicaments as $med): ?>
                    <?php
                    $alertClass = '';
                    $today = date('Y-m-d');
                    $expDate = $med['date_peremption'];
                    $daysToExp = (strtotime($expDate) - strtotime($today)) / (60*60*24);

                    if ($med['qte_stock'] <= $med['seuil_alerte']) {
                        $alertClass = 'table-danger';
                    } elseif ($daysToExp <= 30 && $daysToExp > 0) {
                        $alertClass = 'table-warning';
                    }
                    ?>
                    <tr class="<?php echo $alertClass; ?>">
                        <td><?php echo htmlspecialchars($med['nom']); ?></td>
                        <td><?php echo htmlspecialchars($med['dosage']); ?></td>
                        <td><?php echo number_format($med['prix_detail'], 2); ?></td>
                        <td><?php echo number_format($med['prix_gros'], 2); ?></td>
                        <td><?php echo $med['qte_stock']; ?></td>
                        <td><?php echo $med['date_peremption']; ?></td>
                        <td>
                            <button class="btn btn-sm btn-secondary" data-bs-toggle="modal" data-bs-target="#editModal" data-id="<?php echo $med['id']; ?>" data-nom="<?php echo htmlspecialchars($med['nom']); ?>" data-dosage="<?php echo htmlspecialchars($med['dosage']); ?>" data-category-id="<?php echo $med['category_id']; ?>" data-prix-detail="<?php echo $med['prix_detail']; ?>" data-prix-gros="<?php echo $med['prix_gros']; ?>" data-date-peremption="<?php echo $med['date_peremption']; ?>" data-seuil-alerte="<?php echo $med['seuil_alerte']; ?>" data-image-path="<?php echo htmlspecialchars($med['image_path'] ?? ''); ?>">
                                <i class="fas fa-edit"></i> Modifier
                            </button>
                            <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#updateModal" data-id="<?php echo $med['id']; ?>" data-nom="<?php echo htmlspecialchars($med['nom']); ?>">Réapprovisionner</button>
                            <a href="prix_achat.php?id_medicament=<?php echo $med['id']; ?>" class="btn btn-sm btn-info ms-1">
                                <i class="fas fa-dollar-sign"></i> Prix d'Achat
                            </a>
                            <button class="btn btn-sm btn-primary ms-1" data-bs-toggle="modal" data-bs-target="#demandeModal" data-id="<?php echo $med['id']; ?>" data-nom="<?php echo htmlspecialchars($med['nom']); ?>">
                                <i class="fas fa-plus-circle"></i> Demande
                            </button>
                            <a href="stock.php?delete=1&id=<?php echo $med['id']; ?>" class="btn btn-sm btn-danger ms-1" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce médicament? Cette action est irréversible.');">
                                <i class="fas fa-trash"></i> Supprimer
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Modal Ajouter -->
    <div class="modal fade" id="addModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Ajouter un médicament</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nom</label>
                            <input type="text" class="form-control" name="nom" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Mesures</label>
                            <input type="text" class="form-control" name="dosage">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Catégorie</label>
                            <select class="form-select" name="category_id">
                                <option value="">Sélectionner une catégorie</option>
                                <?php
                                $catStmt = $pdo->query("SELECT * FROM categories ORDER BY nom");
                                while ($cat = $catStmt->fetch()):
                                ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['nom']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Prix de détail ($) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control" name="prix_detail" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Prix de gros ($) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control" name="prix_gros" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Quantité initiale</label>
                            <input type="number" class="form-control" name="qte_stock" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Date de péremption</label>
                            <input type="date" class="form-control" name="date_peremption">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Seuil d'alerte</label>
                            <input type="number" class="form-control" name="seuil_alerte" value="10">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Image du produit</label>
                            <input type="file" class="form-control" name="product_image" accept="image/*">
                            <small class="text-muted">Formats acceptés: JPG, PNG, GIF. Taille max: 2MB</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" name="add" class="btn btn-primary">Ajouter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Modifier Médicament -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Modifier le médicament</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="editId">
                        <div class="mb-3">
                            <label class="form-label">Nom</label>
                            <input type="text" class="form-control" name="nom" id="editNom" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Mesures</label>
                            <input type="text" class="form-control" name="dosage" id="editDosage">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Catégorie</label>
                            <select class="form-select" name="category_id" id="editCategoryId">
                                <option value="">Sélectionner une catégorie</option>
                                <?php
                                $catStmt = $pdo->query("SELECT * FROM categories ORDER BY nom");
                                while ($cat = $catStmt->fetch()):
                                ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['nom']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Prix de détail ($) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control" name="prix_detail" id="editPrixDetail" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Prix de gros ($) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control" name="prix_gros" id="editPrixGros" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Date de péremption</label>
                            <input type="date" class="form-control" name="date_peremption" id="editDatePeremption">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Seuil d'alerte</label>
                            <input type="number" class="form-control" name="seuil_alerte" id="editSeuilAlerte" value="10">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Image du produit</label>
                            <input type="file" class="form-control" name="product_image" accept="image/*">
                            <small class="text-muted">Formats acceptés: JPG, PNG, GIF. Taille max: 2MB. Laissez vide pour conserver l'image actuelle.</small>
                            <div id="currentImageContainer" class="mt-2" style="display: none;">
                                <img id="currentImage" src="" alt="Image actuelle" style="max-width: 100px; max-height: 100px;">
                            </div>
                        </div>
                    </div>
                        <div class="mb-3">
                            <label class="form-label">Mesures</label>
                            <input type="text" class="form-control" name="dosage" id="editDosage">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Prix de détail ($) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control" name="prix_detail" id="editPrixDetail" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Prix de gros ($) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control" name="prix_gros" id="editPrixGros" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Date de péremption</label>
                            <input type="date" class="form-control" name="date_peremption" id="editDatePeremption">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Seuil d'alerte</label>
                            <input type="number" class="form-control" name="seuil_alerte" id="editSeuilAlerte" value="10">
                        </div>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>La modification du prix n'affectera pas les ventes déjà enregistrées dans l'historique.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" name="edit" class="btn btn-primary">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Réapprovisionner -->
    <div class="modal fade" id="updateModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-box-open me-2"></i>Réapprovisionner</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="updateId">
                        <p id="updateNom"></p>
                        <div class="mb-3">
                            <label class="form-label">Quantité à ajouter</label>
                            <input type="number" class="form-control" name="qte_ajout" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Motif (optionnel)</label>
                            <input type="text" class="form-control" name="motif" placeholder="Ex: Commande fournisseur, Donation..."/>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" name="update" class="btn btn-primary">Mettre à jour</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Demande de Besoin -->
    <div class="modal fade" id="demandeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Demande de Besoin</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="demandeForm">
                    <div class="modal-body">
                        <input type="hidden" id="demandeIdMedicament">
                        <p id="demandeNomMedicament"></p>
                        <div class="mb-3">
                            <label class="form-label">Quantité demandée</label>
                            <input type="number" class="form-control" id="demandeQuantite" min="1" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Motif (optionnel)</label>
                            <textarea class="form-control" id="demandeMotif" rows="3" placeholder="Expliquez le motif de votre demande..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Envoyer la demande</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#stockTable').DataTable({
                "language": {
                    "url": "//cdn.datatables.net/plug-ins/1.13.4/i18n/fr-FR.json"
                }
            });

            $('#updateModal').on('show.bs.modal', function (event) {
                var button = $(event.relatedTarget);
                var id = button.data('id');
                var nom = button.data('nom');
                var modal = $(this);
                modal.find('#updateId').val(id);
                modal.find('#updateNom').text('Médicament: ' + nom);
            });

            $('#editModal').on('show.bs.modal', function (event) {
                var button = $(event.relatedTarget);
                var modal = $(this);
                modal.find('#editId').val(button.data('id'));
                modal.find('#editNom').val(button.data('nom'));
                modal.find('#editDosage').val(button.data('dosage'));
                modal.find('#editCategoryId').val(button.data('category-id'));
                modal.find('#editPrixDetail').val(button.data('prix-detail'));
                modal.find('#editPrixGros').val(button.data('prix-gros'));
                modal.find('#editDatePeremption').val(button.data('date-peremption'));
                modal.find('#editSeuilAlerte').val(button.data('seuil-alerte'));

                // Gestion de l'image actuelle
                var currentImagePath = button.data('image-path');
                var imageContainer = modal.find('#currentImageContainer');
                var imageElement = modal.find('#currentImage');
                if (currentImagePath) {
                    imageElement.attr('src', currentImagePath);
                    imageContainer.show();
                } else {
                    imageContainer.hide();
                }
            });

            $('#demandeModal').on('show.bs.modal', function (event) {
                var button = $(event.relatedTarget);
                var id = button.data('id');
                var nom = button.data('nom');
                var modal = $(this);
                modal.find('#demandeIdMedicament').val(id);
                modal.find('#demandeNomMedicament').text('Médicament: ' + nom);
            });

            $('#demandeForm').on('submit', function(e) {
                e.preventDefault();
                
                var idMedicament = $('#demandeIdMedicament').val();
                var quantite = $('#demandeQuantite').val();
                var motif = $('#demandeMotif').val();
                
                $.ajax({
                    url: 'ajax_demandes_besoins.php',
                    method: 'POST',
                    data: {
                        action: 'create',
                        id_medicament: idMedicament,
                        quantite_demandee: quantite,
                        motif: motif
                    },
                    dataType: 'json',
                    success: function(data) {
                        if (data.success) {
                            alert('Demande de besoin créée avec succès!');
                            $('#demandeModal').modal('hide');
                            $('#demandeForm')[0].reset();
                        } else {
                            alert('Erreur: ' + data.message);
                        }
                    },
                    error: function(xhr, status, error) {
                        alert('Erreur lors de la création de la demande');
                    }
                });
            });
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