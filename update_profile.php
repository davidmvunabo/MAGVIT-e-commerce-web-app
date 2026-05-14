<?php
require_once 'functions.php';
requireLogin();

$pdo = getDB();
$userId = $_SESSION['user_id'];
$userRole = $_SESSION['role'];

// Récupérer les informations de l'utilisateur
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$userData = $stmt->fetch();

if (!$userData) {
    header('Location: logout.php');
    exit;
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $telephone = trim($_POST['telephone']);
    $adresse = trim($_POST['adresse']);
    $username = trim($_POST['username']);

        try {
        // Vérifier si le username est déjà utilisé par un autre utilisateur
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt->execute([$username, $userId]);
        if ($stmt->fetch()) {
            $error = "Ce nom d'utilisateur est déjà utilisé.";
        } else {
            // Mettre à jour les informations de l'utilisateur
            $stmt = $pdo->prepare("UPDATE users SET username = ?, nom = ?, prenom = ?, email = ?, telephone = ?, adresse = ? WHERE id = ?");
            $stmt->execute([$username, $nom, $prenom, $email, $telephone, $adresse, $userId]);
            
            // Mettre à jour la session
            $_SESSION['username'] = $username;
            
            $success = "Profil mis à jour avec succès!";
        }
    } catch (PDOException $e) {
        $error = "Erreur: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier Profil - MAGVIT</title>
    <link rel="icon" type="image/x-icon" href="favicon.ico">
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
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
        }

        .card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .card-header {
            background: linear-gradient(135deg, var(--primary-orange) 0%, var(--accent-orange) 100%);
            color: white;
            border-radius: 12px 12px 0 0 !important;
            font-weight: 600;
        }

        /* Form Elements */
        .form-control:focus {
            border-color: var(--primary-orange);
            box-shadow: 0 0 0 0.25rem rgba(255, 140, 0, 0.25);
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
            <?php if ($userRole === 'admin'): ?>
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
            <?php else: ?>
            <!-- Pharmacist Menu -->
            <div class="menu-section">
                <div class="menu-section-title">Gestion</div>
                <a href="stock.php" class="menu-item">
                    <i class="fas fa-box"></i>
                    <span>Stock & Produits</span>
                </a>
                <a href="pos.php" class="menu-item">
                    <i class="fas fa-cash-register"></i>
                    <span>Caisse (POS)</span>
                </a>
                <a href="ventes.php" class="menu-item">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Ventes Physiques</span>
                </a>
                <a href="reports.php" class="menu-item">
                    <i class="fas fa-chart-bar"></i>
                    <span>Rapports</span>
                </a>
                <a href="mouvements_stock.php" class="menu-item">
                    <i class="fas fa-exchange-alt"></i>
                    <span>Mouvements Stock</span>
                </a>
                <a href="prix_achat.php" class="menu-item">
                    <i class="fas fa-dollar-sign"></i>
                    <span>Prix d'Achat</span>
                </a>
            </div>
            <?php endif; ?>

            <!-- Paramètres -->
            <div class="menu-section">
                <div class="menu-section-title">Paramètres</div>
                <a href="update_profile.php" class="menu-item active">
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
                                <small class="text-muted"><?php echo ucfirst($userRole); ?></small>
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
            <h1 class="page-title">
                <i class="fas fa-user-edit"></i> Modifier Profil
            </h1>

            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-user me-2"></i>Informations Personnelles</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="username" class="form-label">Nom d'utilisateur *</label>
                                <input type="text" class="form-control" id="username" name="username" value="<?php echo htmlspecialchars($userData['username']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($userData['email'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="nom" class="form-label">Nom</label>
                                <input type="text" class="form-control" id="nom" name="nom" value="<?php echo htmlspecialchars($userData['nom'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="prenom" class="form-label">Prénom</label>
                                <input type="text" class="form-control" id="prenom" name="prenom" value="<?php echo htmlspecialchars($userData['prenom'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="telephone" class="form-label">Téléphone</label>
                                <input type="text" class="form-control" id="telephone" name="telephone" value="<?php echo htmlspecialchars($userData['telephone'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="adresse" class="form-label">Adresse</label>
                            <textarea class="form-control" id="adresse" name="adresse" rows="3"><?php echo htmlspecialchars($userData['adresse'] ?? ''); ?></textarea>
                        </div>

                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-livreur">
                                <i class="fas fa-save me-2"></i>Enregistrer les modifications
                            </button>
                        </div>
                    </form>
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
        </script>
    </body>
</html>
