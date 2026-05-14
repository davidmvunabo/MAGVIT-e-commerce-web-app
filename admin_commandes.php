<?php
session_start();
require_once 'functions.php';
requireLogin();

// Vérifier que l'utilisateur est connecté et est pharmacien ou admin
if (!hasRole('admin') && !hasRole('pharmacist')) {
    header('Location: login.php');
    exit;
}

// Gestion des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_status'])) {
        $commandeId = (int)$_POST['commande_id'];
        $newStatus = $_POST['statut'];

        $stmt = getDB()->prepare("UPDATE commandes_client SET statut = ? WHERE id = ?");
        $stmt->execute([$newStatus, $commandeId]);
    }

    if (isset($_POST['update_livraison'])) {
        $commandeId = (int)$_POST['commande_id'];
        $statutLivraison = $_POST['statut_livraison'];
        $dateEstimee = !empty($_POST['date_livraison_estimee']) ? $_POST['date_livraison_estimee'] : null;
        $notes = trim($_POST['notes_livraison'] ?? '');

        $stmt = getDB()->prepare("
            UPDATE livraison SET
            statut = ?,
            date_livraison_estimee = ?,
            notes = ?
            WHERE commande_id = ?
        ");
        $stmt->execute([$statutLivraison, $dateEstimee, $notes, $commandeId]);
    }

    if (isset($_POST['marquer_livree'])) {
        $commandeId = (int)$_POST['commande_id'];

        $pdo = getDB();
        $pdo->beginTransaction();
        try {
            // Marquer comme livrée
            $stmt = $pdo->prepare("UPDATE commandes_client SET statut = 'livree' WHERE id = ?");
            $stmt->execute([$commandeId]);

            $stmt = $pdo->prepare("UPDATE livraison SET statut = 'livree', date_livraison_reelle = NOW() WHERE commande_id = ?");
            $stmt->execute([$commandeId]);

            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
        }
    }

    header('Location: admin_commandes.php');
    exit;
}

// Récupérer toutes les commandes
$stmt = getDB()->prepare("
    SELECT c.*, l.statut as statut_livraison, l.date_livraison_estimee, l.date_livraison_reelle, l.notes as notes_livraison,
           p.statut as statut_paiement, p.preuve_paiement
    FROM commandes_client c
    LEFT JOIN livraison l ON c.id = l.commande_id
    LEFT JOIN paiements p ON c.id = p.commande_id
    ORDER BY c.date_commande DESC
");
$stmt->execute();
$commandes = $stmt->fetchAll();

// Fonctions utilitaires
function getStatusBadge($status) {
    $badges = [
        'en_attente' => 'secondary',
        'confirmee' => 'info',
        'en_preparation' => 'warning',
        'en_livraison' => 'primary',
        'livree' => 'success',
        'annulee' => 'danger'
    ];
    return $badges[$status] ?? 'secondary';
}

function getStatusText($status) {
    $texts = [
        'en_attente' => 'En attente',
        'confirmee' => 'Confirmée',
        'en_preparation' => 'En préparation',
        'en_livraison' => 'En livraison',
        'livree' => 'Livrée',
        'annulee' => 'Annulée'
    ];
    return $texts[$status] ?? $status;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Commandes - MAGVIT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-orange) 0%, var(--accent-orange) 100%);
            border: none;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--accent-orange) 0%, var(--primary-orange) 100%);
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
                <a href="admin_commandes.php" class="menu-item active">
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
            <h1><i class="fas fa-shopping-cart"></i> Gestion des Commandes</h1>
            <a href="home.php" class="btn btn-secondary">
                <i class="fas fa-home"></i> Retour à l'accueil
            </a>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Client</th>
                                <th>Date</th>
                                <th>Total</th>
                                <th>Paiement</th>
                                <th>Statut Commande</th>
                                <th>Livraison</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($commandes as $commande): ?>
                                <tr>
                                    <td>#<?php echo str_pad($commande['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($commande['client_nom'] . ' ' . $commande['client_prenom']); ?><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($commande['client_email']); ?></small>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($commande['date_commande'])); ?></td>
                                    <td><?php echo number_format($commande['total'], 2); ?> USD</td>
                                    <td>
                                        <?php if ($commande['mode_paiement'] === 'maintenant'): ?>
                                            <span class="badge bg-success">Maintenant</span>
                                            <?php if ($commande['statut_paiement'] === 'verifie'): ?>
                                                <i class="fas fa-check text-success"></i>
                                            <?php elseif ($commande['preuve_paiement']): ?>
                                                <a href="<?php echo $commande['preuve_paiement']; ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-file"></i>
                                                </a>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="badge bg-info">À la livraison</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo getStatusBadge($commande['statut']); ?>">
                                            <?php echo getStatusText($commande['statut']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $commande['statut_livraison'] === 'livree' ? 'success' : 'secondary'; ?>">
                                            <?php echo ucfirst($commande['statut_livraison'] ?? 'en_attente'); ?>
                                        </span>
                                        <?php if ($commande['date_livraison_estimee']): ?>
                                            <br><small><?php echo date('d/m/Y', strtotime($commande['date_livraison_estimee'])); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                                                data-bs-target="#modalCommande<?php echo $commande['id']; ?>">
                                            <i class="fas fa-eye"></i> Détails
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($commandes)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4">
                                    <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">Aucune commande trouvée</h5>
                                    <p class="text-muted">Il n'y a actuellement aucune commande dans le système.</p>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modals pour chaque commande -->
    <?php foreach ($commandes as $commande): ?>
        <div class="modal fade" id="modalCommande<?php echo $commande['id']; ?>" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Commande #<?php echo str_pad($commande['id'], 6, '0', STR_PAD_LEFT); ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Informations client</h6>
                                <p><strong>Nom:</strong> <?php echo htmlspecialchars($commande['client_nom'] . ' ' . $commande['client_prenom']); ?></p>
                                <p><strong>Email:</strong> <?php echo htmlspecialchars($commande['client_email']); ?></p>
                                <p><strong>Téléphone:</strong> <?php echo htmlspecialchars($commande['client_telephone']); ?></p>
                                <p><strong>Adresse:</strong><br><?php echo nl2br(htmlspecialchars($commande['adresse_livraison'])); ?></p>
                            </div>
                            <div class="col-md-6">
                                <h6>Détails commande</h6>
                                <p><strong>Date:</strong> <?php echo date('d/m/Y H:i', strtotime($commande['date_commande'])); ?></p>
                                <p><strong>Total:</strong> <?php echo number_format($commande['total'], 2); ?> USD</p>
                                <p><strong>Paiement:</strong> <?php echo $commande['mode_paiement'] === 'maintenant' ? 'Maintenant' : 'À la livraison'; ?></p>
                                <?php if ($commande['notes']): ?>
                                    <p><strong>Notes:</strong> <?php echo htmlspecialchars($commande['notes']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <h6 class="mt-3">Produits commandés</h6>
                        <?php
                        $detailsStmt = getDB()->prepare("
                            SELECT dc.*, m.nom, m.dosage
                            FROM details_commande dc
                            JOIN medicaments m ON dc.medicament_id = m.id
                            WHERE dc.commande_id = ?
                        ");
                        $detailsStmt->execute([$commande['id']]);
                        $details = $detailsStmt->fetchAll();
                        ?>
                        <ul class="list-group mb-3">
                            <?php foreach ($details as $detail): ?>
                                <li class="list-group-item d-flex justify-content-between">
                                    <span>
                                        <?php echo htmlspecialchars($detail['nom']); ?>
                                        <?php if ($detail['dosage']): ?>
                                            <small class="text-muted">(<?php echo htmlspecialchars($detail['dosage']); ?>)</small>
                                        <?php endif; ?>
                                        <span class="badge bg-secondary"><?php echo $detail['quantite']; ?>x</span>
                                    </span>
                                    <span><?php echo number_format($detail['prix_unitaire'] * $detail['quantite'], 2); ?> USD</span>
                                </li>
                            <?php endforeach; ?>
                        </ul>

                        <div class="row">
                            <div class="col-md-6">
                                <h6>Statut de la commande</h6>
                                <form method="POST" class="mb-3">
                                    <input type="hidden" name="commande_id" value="<?php echo $commande['id']; ?>">
                                    <div class="mb-2">
                                        <select name="statut" class="form-select">
                                            <option value="en_attente" <?php echo $commande['statut'] === 'en_attente' ? 'selected' : ''; ?>>En attente</option>
                                            <option value="confirmee" <?php echo $commande['statut'] === 'confirmee' ? 'selected' : ''; ?>>Confirmée</option>
                                            <option value="en_preparation" <?php echo $commande['statut'] === 'en_preparation' ? 'selected' : ''; ?>>En préparation</option>
                                            <option value="en_livraison" <?php echo $commande['statut'] === 'en_livraison' ? 'selected' : ''; ?>>En livraison</option>
                                            <option value="livree" <?php echo $commande['statut'] === 'livree' ? 'selected' : ''; ?>>Livrée</option>
                                            <option value="annulee" <?php echo $commande['statut'] === 'annulee' ? 'selected' : ''; ?>>Annulée</option>
                                        </select>
                                    </div>
                                    <button type="submit" name="update_status" class="btn btn-primary btn-sm">Mettre à jour</button>
                                </form>
                            </div>
                            <div class="col-md-6">
                                <h6>Gestion de la livraison</h6>
                                <form method="POST">
                                    <input type="hidden" name="commande_id" value="<?php echo $commande['id']; ?>">
                                    <div class="mb-2">
                                        <label class="form-label">Statut livraison</label>
                                        <select name="statut_livraison" class="form-select">
                                            <option value="en_attente" <?php echo ($commande['statut_livraison'] ?? 'en_attente') === 'en_attente' ? 'selected' : ''; ?>>En attente</option>
                                            <option value="en_cours" <?php echo ($commande['statut_livraison'] ?? 'en_attente') === 'en_cours' ? 'selected' : ''; ?>>En cours</option>
                                            <option value="livree" <?php echo ($commande['statut_livraison'] ?? 'en_attente') === 'livree' ? 'selected' : ''; ?>>Livrée</option>
                                        </select>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label">Date livraison estimée</label>
                                        <input type="date" name="date_livraison_estimee" class="form-control"
                                               value="<?php echo $commande['date_livraison_estimee'] ? date('Y-m-d', strtotime($commande['date_livraison_estimee'])) : ''; ?>">
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label">Notes livraison</label>
                                        <textarea name="notes_livraison" class="form-control" rows="2"><?php echo htmlspecialchars($commande['notes_livraison'] ?? ''); ?></textarea>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <button type="submit" name="update_livraison" class="btn btn-warning btn-sm">Mettre à jour livraison</button>
                                        <button type="submit" name="marquer_livree" class="btn btn-success btn-sm"
                                                onclick="return confirm('Marquer cette commande comme livrée ?')">
                                            <i class="fas fa-check"></i> Marquer livrée
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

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

        // Highlight active menu item
        document.querySelectorAll('.menu-item').forEach(item => {
            if (item.href === window.location.href) {
                item.classList.add('active');
            }
        });
    </script>
</body>
</html>