<?php
require_once 'functions.php';
requireLogin();

// Vérifier que l'utilisateur est admin ou pharmacien
if (!hasRole('admin') && !hasRole('pharmacist')) {
    header('Location: home.php');
    exit;
}

$pdo = getDB();

// Gestion des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_livreur'])) {
        $nom = sanitize($_POST['nom']);
        $prenom = sanitize($_POST['prenom']);
        $telephone = sanitize($_POST['telephone']);
        $email = sanitize($_POST['email']);
        $password = !empty($_POST['password']) ? password_hash($_POST['password'], PASSWORD_DEFAULT) : null;

        // Vérifier si la colonne password existe
        $stmt = $pdo->query("SHOW COLUMNS FROM livreurs LIKE 'password'");
        $passwordColumnExists = $stmt->fetch();

        if ($passwordColumnExists) {
            $stmt = $pdo->prepare("INSERT INTO livreurs (nom, prenom, telephone, email, password) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$nom, $prenom, $telephone, $email, $password]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO livreurs (nom, prenom, telephone, email) VALUES (?, ?, ?, ?)");
            $stmt->execute([$nom, $prenom, $telephone, $email]);
            $message .= ' (Colonne password non disponible - exécutez add_password_to_livreurs.sql)';
        }
        $message = 'Livreur ajouté avec succès.' . ($password ? ' (Accès livreur activé)' : ' (Pas d\'accès livreur)');
    }

    if (isset($_POST['update_livreur'])) {
        $id = intval($_POST['id']);
        $nom = sanitize($_POST['nom']);
        $prenom = sanitize($_POST['prenom']);
        $telephone = sanitize($_POST['telephone']);
        $email = sanitize($_POST['email']);
        $statut = $_POST['statut'];

        // Vérifier si la colonne password existe
        $stmt = $pdo->query("SHOW COLUMNS FROM livreurs LIKE 'password'");
        $passwordColumnExists = $stmt->fetch();

        // Gestion du mot de passe
        $passwordUpdate = '';
        $params = [$nom, $prenom, $telephone, $email, $statut, $id];

        if (!empty($_POST['password']) && $passwordColumnExists) {
            $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $passwordUpdate = ', password = ?';
            array_splice($params, 4, 0, $hashed_password);
        }

        $stmt = $pdo->prepare("UPDATE livreurs SET nom = ?, prenom = ?, telephone = ?, email = ?, statut = ?{$passwordUpdate} WHERE id = ?");
        $stmt->execute($params);
        $message = 'Livreur modifié avec succès.' . (!empty($_POST['password']) ? ' (Mot de passe mis à jour)' : '');
    }

    if (isset($_POST['delete_livreur'])) {
        $id = intval($_POST['id']);
        $stmt = $pdo->prepare("DELETE FROM livreurs WHERE id = ?");
        $stmt->execute([$id]);
        $message = 'Livreur supprimé avec succès.';
    }

    if (isset($_POST['update_position'])) {
        $id = intval($_POST['livreur_id']);
        $latitude = floatval($_POST['latitude']);
        $longitude = floatval($_POST['longitude']);

        $stmt = $pdo->prepare("UPDATE livreurs SET latitude = ?, longitude = ?, derniere_mise_a_jour = NOW() WHERE id = ?");
        $stmt->execute([$latitude, $longitude, $id]);
        echo json_encode(['success' => true]);
        exit;
    }
}

// Récupérer tous les livreurs
$stmt = $pdo->query("SELECT * FROM livreurs ORDER BY nom, prenom");
$livreurs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Livreurs - MAGVIT</title>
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
            min-height: 100vh;
            transition: margin-left 0.3s ease;
        }

        .main-content.expanded {
            margin-left: 0;
        }

        /* Top Header */
        .top-header {
            background: white;
            border-bottom: 1px solid var(--border-color);
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 999;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            max-width: 100%;
        }

        .menu-toggle {
            background: none;
            border: none;
            color: var(--secondary-black);
            font-size: 1.25rem;
            padding: 0.5rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            display: none;
        }

        .menu-toggle:hover {
            background: var(--light-bg);
        }

        .header-info {
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-orange);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        /* Content */
        .content-wrapper {
            padding: 2rem;
        }

        .page-title {
            color: var(--secondary-black);
            font-weight: 700;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        /* Cards */
        .livreur-card {
            background: white;
            border-radius: 12px;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            margin-bottom: 1rem;
            border: 1px solid var(--border-color);
        }

        .livreur-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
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

        /* Modals */
        .modal-content {
            border-radius: 12px;
            border: none;
            box-shadow: var(--shadow-lg);
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary-orange) 0%, var(--accent-orange) 100%);
            color: white;
            border-radius: 12px 12px 0 0;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main-content {
                margin-left: 0;
            }

            .menu-toggle {
                display: block;
            }

            .header-info {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }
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
            <small class="text-light opacity-75">Administration</small>
        </div>

        <div class="sidebar-menu">
            <!-- Dashboard -->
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
                <a href="gestion_livreurs.php" class="menu-item active">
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

        <div class="content-wrapper">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="page-title">
                    <i class="fas fa-truck"></i> Gestion des Livreurs
                </h1>
                <button class="btn btn-livreur" data-bs-toggle="modal" data-bs-target="#addLivreurModal">
                    <i class="fas fa-plus"></i> Ajouter un livreur
                </button>
            </div>

        <?php if (isset($message)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <?php foreach ($livreurs as $livreur): ?>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="livreur-card p-3">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <h5 class="mb-1"><?php echo htmlspecialchars($livreur['prenom'] . ' ' . $livreur['nom']); ?></h5>
                                <small class="text-muted">ID: <?php echo $livreur['id']; ?></small>
                            </div>
                            <span class="status-badge bg-<?php
                                echo $livreur['statut'] === 'disponible' ? 'success' :
                                     ($livreur['statut'] === 'en_livraison' ? 'warning' : 'secondary');
                            ?>">
                                <?php echo ucfirst($livreur['statut']); ?>
                            </span>
                        </div>

                        <div class="mb-2">
                            <i class="fas fa-phone me-2 text-muted"></i>
                            <?php echo htmlspecialchars($livreur['telephone']); ?>
                        </div>

                        <?php if ($livreur['email']): ?>
                            <div class="mb-2">
                                <i class="fas fa-envelope me-2 text-muted"></i>
                                <?php echo htmlspecialchars($livreur['email']); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($livreur['latitude'] && $livreur['longitude']): ?>
                            <div class="mb-2">
                                <i class="fas fa-map-marker-alt me-2 text-muted"></i>
                                Position GPS disponible
                            </div>
                            <small class="text-muted">
                                Dernière mise à jour: <?php echo $livreur['derniere_mise_a_jour'] ? date('d/m/Y H:i', strtotime($livreur['derniere_mise_a_jour'])) : 'Jamais'; ?>
                            </small>
                        <?php else: ?>
                            <div class="mb-2">
                                <i class="fas fa-map-marker-alt me-2 text-muted"></i>
                                <span class="text-warning">Position GPS non définie</span>
                            </div>
                        <?php endif; ?>

                        <div class="d-flex gap-2 mt-3">
                            <button class="btn btn-sm btn-outline-primary edit-livreur"
                                    data-id="<?php echo $livreur['id']; ?>"
                                    data-nom="<?php echo htmlspecialchars($livreur['nom']); ?>"
                                    data-prenom="<?php echo htmlspecialchars($livreur['prenom']); ?>"
                                    data-telephone="<?php echo htmlspecialchars($livreur['telephone']); ?>"
                                    data-email="<?php echo htmlspecialchars($livreur['email'] ?? ''); ?>"
                                    data-statut="<?php echo $livreur['statut']; ?>">
                                <i class="fas fa-edit"></i> Modifier
                            </button>
                            <button class="btn btn-sm btn-outline-danger delete-livreur"
                                    data-id="<?php echo $livreur['id']; ?>"
                                    data-nom="<?php echo htmlspecialchars($livreur['prenom'] . ' ' . $livreur['nom']); ?>">
                                <i class="fas fa-trash"></i> Supprimer
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

            <?php if (empty($livreurs)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                    <h3>Aucun livreur enregistré</h3>
                    <p>Ajoutez des livreurs pour pouvoir assigner les livraisons.</p>
                </div>
            <?php endif; ?>
        </div>

    <!-- Modal Ajouter Livreur -->
    <div class="modal fade" id="addLivreurModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus"></i> Ajouter un livreur</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nom *</label>
                                <input type="text" class="form-control" name="nom" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Prénom *</label>
                                <input type="text" class="form-control" name="prenom" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Téléphone *</label>
                            <input type="tel" class="form-control" name="telephone" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Mot de passe</label>
                            <input type="password" class="form-control" name="password" placeholder="Pour connexion livreur">
                            <small class="text-muted">Laissez vide pour désactiver l'accès livreur</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" name="add_livreur" class="btn btn-livreur">Ajouter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Modifier Livreur -->
    <div class="modal fade" id="editLivreurModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit"></i> Modifier le livreur</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post">
                    <input type="hidden" name="id" id="editLivreurId">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nom *</label>
                                <input type="text" class="form-control" name="nom" id="editNom" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Prénom *</label>
                                <input type="text" class="form-control" name="prenom" id="editPrenom" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Téléphone *</label>
                            <input type="tel" class="form-control" name="telephone" id="editTelephone" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" id="editEmail">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Mot de passe</label>
                            <input type="password" class="form-control" name="password" id="editPassword" placeholder="Nouveau mot de passe (optionnel)">
                            <small class="text-muted">Laissez vide pour garder le mot de passe actuel</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Statut</label>
                            <select class="form-select" name="statut" id="editStatut">
                                <option value="disponible">Disponible</option>
                                <option value="en_livraison">En livraison</option>
                                <option value="indisponible">Indisponible</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" name="update_livreur" class="btn btn-livreur">Modifier</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Supprimer Livreur -->
    <div class="modal fade" id="deleteLivreurModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-trash"></i> Confirmer la suppression</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    Êtes-vous sûr de vouloir supprimer le livreur "<span id="deleteLivreurName"></span>" ?
                    Cette action est irréversible.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <form method="post" class="d-inline">
                        <input type="hidden" name="id" id="deleteLivreurId">
                        <button type="submit" name="delete_livreur" class="btn btn-danger">Supprimer</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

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

            // Gestion des modals
            document.querySelectorAll('.edit-livreur').forEach(btn => {
                btn.addEventListener('click', function() {
                    document.getElementById('editLivreurId').value = this.dataset.id;
                    document.getElementById('editNom').value = this.dataset.nom;
                    document.getElementById('editPrenom').value = this.dataset.prenom;
                    document.getElementById('editTelephone').value = this.dataset.telephone;
                    document.getElementById('editEmail').value = this.dataset.email;
                    document.getElementById('editPassword').value = ''; // Toujours vide pour sécurité
                    document.getElementById('editStatut').value = this.dataset.statut;

                    new bootstrap.Modal(document.getElementById('editLivreurModal')).show();
                });
            });

            document.querySelectorAll('.delete-livreur').forEach(btn => {
                btn.addEventListener('click', function() {
                    document.getElementById('deleteLivreurId').value = this.dataset.id;
                    document.getElementById('deleteLivreurName').textContent = this.dataset.nom;

                    new bootstrap.Modal(document.getElementById('deleteLivreurModal')).show();
                });
            });
        </script>
</body>
</html>