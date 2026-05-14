<?php
require_once 'functions.php';
requireLogin();

// Vérifier que l'utilisateur est admin ou pharmacien
if (!hasRole('admin') && !hasRole('pharmacist')) {
    header('Location: home.php');
    exit;
}

$pdo = getDB();

// Gestion de l'ajout/modification d'image
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_image'])) {
    $medicament_id = intval($_POST['medicament_id']);

    // Vérifier que le médicament existe
    $stmt = $pdo->prepare("SELECT id, nom FROM medicaments WHERE id = ?");
    $stmt->execute([$medicament_id]);
    $medicament = $stmt->fetch();

    if ($medicament) {
        $image_path = null;
        $success = false;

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
                    $success = true;
                }
            }
        }

        if ($success) {
            $stmt = $pdo->prepare("UPDATE medicaments SET image_path = ? WHERE id = ?");
            $stmt->execute([$image_path, $medicament_id]);
            $message = 'Image ajoutée/modifiée avec succès pour le produit "' . htmlspecialchars($medicament['nom']) . '"';
            $message_type = 'success';
        } else {
            $message = 'Erreur lors de l\'upload de l\'image';
            $message_type = 'danger';
        }
    } else {
        $message = 'Produit non trouvé';
        $message_type = 'danger';
    }
}

// Gestion de la suppression d'image
if (isset($_GET['delete_image']) && isset($_GET['id'])) {
    $medicament_id = intval($_GET['id']);

    // Récupérer l'image actuelle
    $stmt = $pdo->prepare("SELECT image_path, nom FROM medicaments WHERE id = ?");
    $stmt->execute([$medicament_id]);
    $medicament = $stmt->fetch();

    if ($medicament && $medicament['image_path']) {
        // Supprimer le fichier physique
        if (file_exists($medicament['image_path'])) {
            unlink($medicament['image_path']);
        }

        // Supprimer de la base de données
        $stmt = $pdo->prepare("UPDATE medicaments SET image_path = NULL WHERE id = ?");
        $stmt->execute([$medicament_id]);

        $message = 'Image supprimée avec succès pour le produit "' . htmlspecialchars($medicament['nom']) . '"';
        $message_type = 'success';
    } else {
        $message = 'Produit ou image non trouvé';
        $message_type = 'danger';
    }
}

// Récupérer tous les médicaments avec leurs catégories et images
$stmt = $pdo->query("
    SELECT m.*, c.nom as category_name
    FROM medicaments m
    LEFT JOIN categories c ON m.category_id = c.id
    ORDER BY m.nom ASC
");
$medicaments = $stmt->fetchAll();

// Statistiques
$total_products = count($medicaments);
$products_with_images = count(array_filter($medicaments, function($m) { return !empty($m['image_path']); }));
$products_without_images = $total_products - $products_with_images;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Images Produits - MAGVIT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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

        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .card:hover {
            transform: translateY(-2px);
        }

        .stats-card {
            border-left: 4px solid var(--primary-orange);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-orange) 0%, var(--accent-orange) 100%);
            border: none;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--accent-orange) 0%, var(--primary-orange) 100%);
        }

        .product-image {
            width: 100%;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid var(--border-color);
        }

        .product-image.no-image {
            background: var(--light-bg);
            border: 2px dashed #dee2e6;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
        }

        .product-item {
            transition: all 0.3s ease;
        }

        .product-item.hidden {
            opacity: 0.3;
            transform: scale(0.95);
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
                <a href="product_images.php" class="menu-item active">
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

    <div class="container-fluid my-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><i class="fas fa-images"></i> Gestion des Images Produits</h1>
        </div>

        <!-- Statistiques -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card stats-card text-center">
                    <div class="card-body">
                        <h5 class="card-title text-primary"><?php echo $total_products; ?></h5>
                        <p class="card-text">Total produits</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stats-card text-center">
                    <div class="card-body">
                        <h5 class="card-title text-success"><?php echo $products_with_images; ?></h5>
                        <p class="card-text">Avec image</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stats-card text-center">
                    <div class="card-body">
                        <h5 class="card-title text-warning"><?php echo $products_without_images; ?></h5>
                        <p class="card-text">Sans image</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Messages -->
        <?php if (isset($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Filtres -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <select class="form-select" id="filterCategory">
                            <option value="">Toutes les catégories</option>
                            <?php
                            $catStmt = $pdo->query("SELECT * FROM categories ORDER BY nom");
                            while ($cat = $catStmt->fetch()):
                            ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['nom']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <select class="form-select" id="filterImage">
                            <option value="">Tous les produits</option>
                            <option value="with">Avec image</option>
                            <option value="without">Sans image</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <input type="text" class="form-control" id="searchProduct" placeholder="Rechercher un produit...">
                    </div>
                </div>
            </div>
        </div>

        <!-- Liste des produits -->
        <div class="row" id="productsList">
            <?php foreach ($medicaments as $med): ?>
                <div class="col-lg-4 col-md-6 mb-4 product-item"
                     data-category="<?php echo $med['category_id']; ?>"
                     data-has-image="<?php echo !empty($med['image_path']) ? 'with' : 'without'; ?>">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-4">
                                    <?php if (!empty($med['image_path']) && file_exists($med['image_path'])): ?>
                                        <img src="<?php echo htmlspecialchars($med['image_path']); ?>"
                                             alt="Image de <?php echo htmlspecialchars($med['nom']); ?>"
                                             class="product-image">
                                    <?php else: ?>
                                        <div class="product-image no-image">
                                            <i class="fas fa-image fa-2x"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-8">
                                    <h6 class="card-title"><?php echo htmlspecialchars($med['nom']); ?></h6>
                                    <?php if ($med['dosage']): ?>
                                        <p class="text-muted small mb-1"><?php echo htmlspecialchars($med['dosage']); ?></p>
                                    <?php endif; ?>
                                    <?php if ($med['category_name']): ?>
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($med['category_name']); ?></span>
                                    <?php endif; ?>
                                    <p class="text-success fw-bold mb-1"><?php echo number_format($med['prix_detail'], 2); ?> USD</p>
                                    <small class="text-muted">Stock: <?php echo $med['qte_stock']; ?></small>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer">
                            <button class="btn btn-sm btn-primary edit-image-btn"
                                    data-id="<?php echo $med['id']; ?>"
                                    data-name="<?php echo htmlspecialchars($med['nom']); ?>"
                                    data-current-image="<?php echo htmlspecialchars($med['image_path'] ?? ''); ?>">
                                <i class="fas fa-edit"></i>
                                <?php echo !empty($med['image_path']) ? 'Modifier' : 'Ajouter'; ?> image
                            </button>
                            <?php if (!empty($med['image_path'])): ?>
                                <a href="?delete_image=1&id=<?php echo $med['id']; ?>"
                                   class="btn btn-sm btn-outline-danger ms-1"
                                   onclick="return confirm('Supprimer cette image ?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Modal pour modifier l'image -->
    <div class="modal fade" id="editImageModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-image"></i> Modifier l'image du produit</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="medicament_id" id="editImageMedicamentId">
                        <p><strong>Produit:</strong> <span id="editImageProductName"></span></p>

                        <div id="currentImageDisplay" class="mb-3" style="display: none;">
                            <label class="form-label">Image actuelle:</label>
                            <img id="currentImagePreview" src="" alt="Image actuelle" class="img-fluid" style="max-height: 200px;">
                        </div>

                        <div class="mb-3">
                            <label for="productImageInput" class="form-label">Nouvelle image *</label>
                            <input type="file" class="form-control" id="productImageInput" name="product_image" accept="image/*" required>
                            <small class="text-muted">Formats acceptés: JPG, PNG, GIF. Taille max: 2MB</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" name="update_image" class="btn btn-primary">
                            <i class="fas fa-save"></i> Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Gestion du modal d'édition d'image
        document.querySelectorAll('.edit-image-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.dataset.id;
                const name = this.dataset.name;
                const currentImage = this.dataset.currentImage;

                document.getElementById('editImageMedicamentId').value = id;
                document.getElementById('editImageProductName').textContent = name;

                const currentImageDisplay = document.getElementById('currentImageDisplay');
                const currentImagePreview = document.getElementById('currentImagePreview');

                if (currentImage) {
                    currentImagePreview.src = currentImage;
                    currentImageDisplay.style.display = 'block';
                    document.getElementById('productImageInput').required = false;
                } else {
                    currentImageDisplay.style.display = 'none';
                    document.getElementById('productImageInput').required = true;
                }

                new bootstrap.Modal(document.getElementById('editImageModal')).show();
            });
        });

        // Filtres
        function filterProducts() {
            const categoryFilter = document.getElementById('filterCategory').value;
            const imageFilter = document.getElementById('filterImage').value;
            const searchTerm = document.getElementById('searchProduct').value.toLowerCase();

            document.querySelectorAll('.product-item').forEach(item => {
                const category = item.dataset.category;
                const hasImage = item.dataset.hasImage;
                const productName = item.querySelector('.card-title').textContent.toLowerCase();

                const categoryMatch = !categoryFilter || category === categoryFilter;
                const imageMatch = !imageFilter || hasImage === imageFilter;
                const searchMatch = !searchTerm || productName.includes(searchTerm);

                const shouldShow = categoryMatch && imageMatch && searchMatch;
                item.style.display = shouldShow ? 'block' : 'none';
                item.classList.toggle('hidden', !shouldShow);
            });
        }

        document.getElementById('filterCategory').addEventListener('change', filterProducts);
        document.getElementById('filterImage').addEventListener('change', filterProducts);
        document.getElementById('searchProduct').addEventListener('input', filterProducts);
    </script>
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