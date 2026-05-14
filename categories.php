<?php
require_once 'functions.php';
requireLogin();

$pdo = getDB();

// Récupérer toutes les catégories
$stmt = $pdo->query("SELECT * FROM categories ORDER BY nom ASC");
$categories = $stmt->fetchAll();

// Récupérer le nombre de produits par catégorie
$categoryStats = [];
foreach ($categories as $category) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM medicaments WHERE category_id = ?");
    $stmt->execute([$category['id']]);
    $categoryStats[$category['id']] = $stmt->fetch()['count'];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Catégories - MAGVIT</title>
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <link rel="icon" type="image/png" href="favicon.png">
    <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png">
    <link rel="manifest" href="site.webmanifest">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
        }

        .card-header {
            background: linear-gradient(135deg, var(--primary-orange) 0%, var(--accent-orange) 100%);
            color: var(--white);
            border-radius: 12px 12px 0 0 !important;
            font-weight: 600;
            padding: 15px 20px;
        }

        .table thead {
            background: linear-gradient(135deg, var(--primary-orange) 0%, var(--accent-orange) 100%);
            color: white;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-orange) 0%, var(--accent-orange) 100%);
            border: none;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--accent-orange) 0%, var(--primary-orange) 100%);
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
                <a href="categories.php" class="menu-item active">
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
                    <a class="nav-link" href="change_password.php"><i class="fas fa-key me-1"></i>Changer Mot de Passe</a>
                    <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i>Déconnexion</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="page-title"><i class="fas fa-tags me-2"></i>Gestion des Catégories</h2>
            <button class="btn btn-primary btn-custom" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                <i class="fas fa-plus me-2"></i>Ajouter une Catégorie
            </button>
        </div>

        <!-- Notifications -->
        <div id="notification-area"></div>

        <div class="card">
            <div class="card-header">
                <h4><i class="fas fa-list me-2"></i>Liste des Catégories</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nom</th>
                                <th>Description</th>
                                <th>Produits</th>
                                <th>Date de création</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $category): ?>
                            <tr id="category-<?php echo $category['id']; ?>">
                                <td><?php echo $category['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($category['nom']); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($category['description'] ?: 'Aucune description'); ?></td>
                                <td>
                                    <span class="badge-custom">
                                        <?php echo $categoryStats[$category['id']] ?? 0; ?> produit(s)
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($category['created_at'])); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-warning edit-category" data-category-id="<?php echo $category['id']; ?>" data-bs-toggle="modal" data-bs-target="#editCategoryModal">
                                        <i class="fas fa-edit me-1"></i>Modifier
                                    </button>
                                    <button class="btn btn-sm btn-danger delete-category ms-1" data-category-id="<?php echo $category['id']; ?>">
                                        <i class="fas fa-trash me-1"></i>Supprimer
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Ajouter Catégorie -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Ajouter une Catégorie</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="addCategoryForm">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="categoryName" class="form-label">Nom de la catégorie *</label>
                            <input type="text" class="form-control" id="categoryName" name="nom" required>
                        </div>
                        <div class="mb-3">
                            <label for="categoryDescription" class="form-label">Description</label>
                            <textarea class="form-control" id="categoryDescription" name="description" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Ajouter
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Modifier Catégorie -->
    <div class="modal fade" id="editCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Modifier la Catégorie</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editCategoryForm">
                    <input type="hidden" id="editCategoryId" name="id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="editCategoryName" class="form-label">Nom de la catégorie *</label>
                            <input type="text" class="form-control" id="editCategoryName" name="nom" required>
                        </div>
                        <div class="mb-3">
                            <label for="editCategoryDescription" class="form-label">Description</label>
                            <textarea class="form-control" id="editCategoryDescription" name="description" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Modifier
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Fonction pour afficher les notifications
            function showNotification(title, message, type) {
                const notificationArea = document.getElementById('notification-area');
                const notification = document.createElement('div');
                notification.className = 'alert alert-' + type + ' alert-dismissible fade show mt-3';
                notification.role = 'alert';
                notification.innerHTML = '<strong><i class="fas fa-bell me-2"></i>' + title + '</strong> ' + message + ' <button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
                notificationArea.appendChild(notification);

                // Auto-hide après 5 secondes
                setTimeout(() => {
                    notification.remove();
                }, 5000);
            }

            // Ajouter une catégorie
            $('#addCategoryForm').on('submit', function(e) {
                e.preventDefault();

                const formData = new FormData(this);
                const submitBtn = $(this).find('button[type="submit"]');
                submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Ajout en cours...');

                $.ajax({
                    url: 'ajax_categories.php',
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    success: function(data) {
                        if (data.success) {
                            $('#addCategoryModal').modal('hide');
                            $('#addCategoryForm')[0].reset();
                            showNotification('Succès', data.message, 'success');
                            // Recharger la page pour afficher la nouvelle catégorie
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            showNotification('Erreur', data.message, 'danger');
                        }
                    },
                    error: function() {
                        showNotification('Erreur', 'Une erreur est survenue lors de l\'ajout', 'danger');
                    },
                    complete: function() {
                        submitBtn.prop('disabled', false).html('<i class="fas fa-save me-2"></i>Ajouter');
                    }
                });
            });

            // Modifier une catégorie
            $('.edit-category').on('click', function() {
                const categoryId = $(this).data('category-id');

                // Récupérer les données de la catégorie
                $.ajax({
                    url: 'ajax_categories.php',
                    method: 'GET',
                    data: { action: 'get', id: categoryId },
                    dataType: 'json',
                    success: function(data) {
                        if (data.success) {
                            $('#editCategoryId').val(data.category.id);
                            $('#editCategoryName').val(data.category.nom);
                            $('#editCategoryDescription').val(data.category.description);
                        }
                    }
                });
            });

            // Soumettre la modification
            $('#editCategoryForm').on('submit', function(e) {
                e.preventDefault();

                const formData = new FormData(this);
                formData.append('action', 'update');
                const submitBtn = $(this).find('button[type="submit"]');
                submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Modification...');

                $.ajax({
                    url: 'ajax_categories.php',
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    success: function(data) {
                        if (data.success) {
                            $('#editCategoryModal').modal('hide');
                            showNotification('Succès', data.message, 'success');
                            // Recharger la page pour afficher les modifications
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            showNotification('Erreur', data.message, 'danger');
                        }
                    },
                    error: function() {
                        showNotification('Erreur', 'Une erreur est survenue lors de la modification', 'danger');
                    },
                    complete: function() {
                        submitBtn.prop('disabled', false).html('<i class="fas fa-save me-2"></i>Modifier');
                    }
                });
            });

            // Supprimer une catégorie
            $('.delete-category').on('click', function() {
                const categoryId = $(this).data('category-id');
                const categoryName = $(this).closest('tr').find('td:nth-child(2)').text().trim();

                Swal.fire({
                    title: 'Confirmation de suppression',
                    text: `Êtes-vous sûr de vouloir supprimer la catégorie "${categoryName}" ? Cette action est irréversible.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Oui, supprimer',
                    cancelButtonText: 'Annuler'
                }).then((result) => {
                    if (result.isConfirmed) {
                        const btn = $(this);
                        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Suppression...');

                        $.ajax({
                            url: 'ajax_categories.php',
                            method: 'POST',
                            data: { action: 'delete', id: categoryId },
                            dataType: 'json',
                            success: function(data) {
                                if (data.success) {
                                    $('#category-' + categoryId).fadeOut();
                                    showNotification('Succès', data.message, 'success');
                                } else {
                                    showNotification('Erreur', data.message, 'danger');
                                    btn.prop('disabled', false).html('<i class="fas fa-trash me-1"></i>Supprimer');
                                }
                            },
                            error: function() {
                                showNotification('Erreur', 'Une erreur est survenue lors de la suppression', 'danger');
                                btn.prop('disabled', false).html('<i class="fas fa-trash me-1"></i>Supprimer');
                            }
                        });
                    }
                });
            });
        });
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