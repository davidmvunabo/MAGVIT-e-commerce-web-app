<?php
require_once 'functions.php';
requireLogin();
requireAdmin();

$pdo = getDB();

// Récupérer les utilisateurs en attente de validation
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE is_verified = 0 AND role != 'admin' ORDER BY created_at DESC");
    $stmt->execute();
    $pendingUsers = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {
    $pendingUsers = [];
}

// Récupérer les pharmaciens
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE is_verified = 1 AND role = 'pharmacist' ORDER BY username ASC");
    $stmt->execute();
    $pharmacists = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {
    $pharmacists = [];
}

// Statistiques
$pendingCount = count($pendingUsers);
$pharmacistsCount = count($pharmacists);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Utilisateurs - MAGVIT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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
            max-height: calc(100vh - 80px);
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

        .stat-card {
            border-left: 4px solid var(--primary-orange);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-orange) 0%, var(--accent-orange) 100%);
            border: none;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--accent-orange) 0%, var(--primary-orange) 100%);
        }
    </style>

    <script>
        $(document).ready(function() {
            // Validation des utilisateurs
            $('body').on('click', '.verify-user', function(e) {
                e.preventDefault();
                const buttonElement = $(e.target).closest('.verify-user');
                const userId = buttonElement.data('user-id');

                buttonElement.prop('disabled', true);
                buttonElement.html('<i class="fas fa-spinner fa-spin me-1"></i>Validation...');

                $.ajax({
                    url: 'ajax_verify_user.php',
                    method: 'POST',
                    data: { user_id: userId },
                    dataType: 'json',
                    success: function(data) {
                        if (data.success) {
                            $('#user-' + userId).remove();
                            showNotification('Succès', data.message, 'success');

                            // Mettre à jour le compteur
                            const pendingCount = $('#pending-users');
                            if (pendingCount.length) {
                                pendingCount.text(parseInt(pendingCount.text()) - 1);
                            }
                        } else {
                            showNotification('Erreur', data.message, 'danger');
                            buttonElement.prop('disabled', false);
                            buttonElement.html('<i class="fas fa-check me-1"></i>Valider');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX error:', error);
                        showNotification('Erreur', 'Une erreur est survenue lors de la validation', 'danger');
                        buttonElement.prop('disabled', false);
                        buttonElement.html('<i class="fas fa-check me-1"></i>Valider');
                    }
                });
            });

            // Blocage/déblocage des utilisateurs
            $('body').on('click', '.block-user', function(e) {
                e.preventDefault();
                const buttonElement = $(e.target).closest('.block-user');
                const userId = buttonElement.data('user-id');
                const action = buttonElement.data('action');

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
        });

        // Fonction de notification
        function showNotification(title, message, type) {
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

            let toastContainer = document.querySelector('.toast-container');
            if (!toastContainer) {
                toastContainer = document.createElement('div');
                toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
                document.body.appendChild(toastContainer);
            }

            toastContainer.insertAdjacentHTML('beforeend', toastHtml);
            const toast = new bootstrap.Toast(toastContainer.lastElementChild);
            toast.show();

            setTimeout(() => {
                toastContainer.lastElementChild.remove();
            }, 5000);
        }
    </script>
<body>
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
            <!-- Tableau de bord -->
            <div class="menu-section">
                <div class="menu-section-title">Tableau de bord</div>
                <a href="admin.php" class="menu-item">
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
                    <span>Caisse</span>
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
                <a href="gestion_utilisateurs.php" class="menu-item active">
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

    <div class="container-fluid py-4">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-0">
                    <i class="fas fa-users me-2"></i>
                    Gestion des Utilisateurs
                </h1>
                <p class="text-muted mb-0">Administration des comptes utilisateur</p>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card stat-card">
                    <div class="card-body text-center">
                        <div class="h1 mb-2"><?php echo $pendingCount; ?></div>
                        <h5 class="card-title">Comptes en attente</h5>
                        <small class="text-muted">Validation requise</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card">
                    <div class="card-body text-center">
                        <div class="h1 mb-2"><?php echo $pharmacistsCount; ?></div>
                        <h5 class="card-title">Pharmaciens actifs</h5>
                        <small class="text-muted">Utilisateurs validés</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card">
                    <div class="card-body text-center">
                        <div class="h1 mb-2"><?php echo $pendingCount + $pharmacistsCount; ?></div>
                        <h5 class="card-title">Total utilisateurs</h5>
                        <small class="text-muted">Tous rôles confondus</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Comptes en attente -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-user-clock me-2"></i>Comptes en attente de validation</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($pendingUsers)): ?>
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
                                    <td><?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?></td>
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
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                        <h5>Tous les comptes sont validés</h5>
                        <p class="text-muted">Il n'y a actuellement aucun compte en attente de validation.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Utilisateurs pharmacien -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-user-shield me-2"></i>Utilisateurs Pharmacien</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($pharmacists)): ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nom d'utilisateur</th>
                                    <th>Nom</th>
                                    <th>Prénom</th>
                                    <th>Email</th>
                                    <th>Téléphone</th>
                                    <th>Statut</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="pharmacists-table">
                                <?php foreach ($pharmacists as $user): ?>
                                <tr id="pharmacist-<?php echo $user['id']; ?>">
                                    <td><?php echo $user['id']; ?></td>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['nom'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($user['prenom'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($user['email'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($user['telephone'] ?? ''); ?></td>
                                    <td>
                                        <?php if ($user['is_blocked'] == 1): ?>
                                            <span class="badge bg-danger">Bloqué</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Actif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($user['is_blocked'] == 0): ?>
                                            <button class="btn btn-sm btn-danger block-user" data-user-id="<?php echo $user['id']; ?>" data-action="block">
                                                <i class="fas fa-ban me-1"></i>Bloquer
                                            </button>
                                        <?php else: ?>
                                            <button class="btn btn-sm btn-success block-user" data-user-id="<?php echo $user['id']; ?>" data-action="unblock">
                                                <i class="fas fa-check-circle me-1"></i>Débloquer
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-user-shield fa-3x text-primary mb-3"></i>
                        <h5>Aucun pharmacien enregistré</h5>
                        <p class="text-muted">Il n'y a actuellement aucun utilisateur pharmacien.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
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