<?php
require_once 'functions.php';
requireLogin();

// Initialiser le panier
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_to_cart'])) {
        $id = intval($_POST['medicament_id']);
        $qte = intval($_POST['qte']);
        $type_prix = isset($_POST['type_prix']) ? $_POST['type_prix'] : 'detail';

        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT * FROM medicaments WHERE id = ?");
        $stmt->execute([$id]);
        $med = $stmt->fetch();

        if ($med && $med['qte_stock'] >= $qte) {
            // Sélectionner le prix en fonction du type choisi
            $prix = ($type_prix === 'gros') ? $med['prix_gros'] : $med['prix_detail'];
            
            $_SESSION['cart'][] = [
                'id' => $med['id'],
                'nom' => $med['nom'],
                'prix' => $prix,
                'type_prix' => $type_prix,
                'qte' => $qte,
                'total' => $prix * $qte
            ];
        } else {
            $message = 'Stock insuffisant.';
        }
    } elseif (isset($_POST['remove_from_cart'])) {
        $index = intval($_POST['index']);
        if (isset($_SESSION['cart'][$index])) {
            unset($_SESSION['cart'][$index]);
            $_SESSION['cart'] = array_values($_SESSION['cart']); // Réindexer
        }
    } elseif (isset($_POST['checkout'])) {
        $nom_acheteur = sanitize($_POST['nom_acheteur']);
        $type_paiement = isset($_POST['type_paiement']) ? $_POST['type_paiement'] : 'cash';
        $total = 0;
        foreach ($_SESSION['cart'] as $item) {
            $total += $item['total'];
        }

        if (!empty($_SESSION['cart'])) {
            $pdo = getDB();
            $pdo->beginTransaction();

            try {
                // Déterminer le statut du paiement
                $statut_paiement = ($type_paiement === 'credit') ? 'en_attente' : 'paye';
                
                // Insérer la vente avec le type de paiement
                $stmt = $pdo->prepare("INSERT INTO ventes (nom_acheteur, total_usd, user_id, type_paiement, statut_paiement) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$nom_acheteur, $total, $_SESSION['user_id'], $type_paiement, $statut_paiement]);
                $vente_id = $pdo->lastInsertId();

                 // Insérer les détails et décrémenter le stock
                foreach ($_SESSION['cart'] as $item) {
                    // Récupérer le dernier prix d'achat du produit
                    $stmt_pa = $pdo->prepare("SELECT prix_achat FROM prix_achat WHERE id_medicament = ? ORDER BY date_ajout DESC LIMIT 1");
                    $stmt_pa->execute([$item['id']]);
                    $prix_achat = $stmt_pa->fetchColumn();

                    // Récupérer le type de prix utilisé (detail ou gros)
                    $type_prix = isset($item['type_prix']) ? $item['type_prix'] : 'detail';

                    $stmt = $pdo->prepare("INSERT INTO details_vente (id_vente, id_medicament, qte_vendue, prix_au_moment, prix_achat, type_prix) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$vente_id, $item['id'], $item['qte'], $item['prix'], $prix_achat, $type_prix]);

                    $stmt = $pdo->prepare("UPDATE medicaments SET qte_stock = qte_stock - ? WHERE id = ?");
                    $stmt->execute([$item['qte'], $item['id']]);
                    
                    // Enregistrer le mouvement de sortie en stock
                    $stmt = $pdo->prepare("INSERT INTO mouvements_stock (id_medicament, type_mouvement, quantite, motif, user_id) VALUES (?, 'sortie', ?, ?, ?)");
                    $stmt->execute([$item['id'], $item['qte'], 'Vente #' . $vente_id, $_SESSION['user_id']]);
                }

                $pdo->commit();

                // Envoyer email confirmation à l'utilisateur
                sendSaleEmail($vente_id, $pdo);

                // Vente réussie - rediriger vers le reçu
                $_SESSION['cart'] = [];
                header('Location: receipt.php?vente_id=' . $vente_id);
                exit;
            } catch (Exception $e) {
                $pdo->rollBack();
                $message = 'Erreur lors de la vente: ' . $e->getMessage();
            }
        }
    }
}

// Calculer le total du panier
$total_panier = 0;
foreach ($_SESSION['cart'] as $item) {
    $total_panier += $item['total'];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Caisse - MAGVIT</title>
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
            --border-color: #e2e8f0;
            --shadow: 0 4px 6px rgba(0,0,0,0.05);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.1);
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
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-bg);
        }
        .navbar-custom {
            background: linear-gradient(135deg, var(--primary-orange) 0%, var(--accent-orange) 100%) !important;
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
        .search-box {
            border-radius: 10px;
            border: 2px solid var(--border-color);
            padding: 12px 15px;
            transition: all 0.3s ease;
        }
        .search-box:focus {
            border-color: var(--primary-orange);
            box-shadow: 0 0 0 3px rgba(255, 140, 0, 0.1);
        }
        .cart-item {
            background: var(--white);
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 10px;
            border-left: 3px solid var(--primary-orange);
        }
        .btn-success {
            background: linear-gradient(135deg, var(--primary-orange) 0%, #ff6b00 100%);
            border: none;
            padding: 12px 24px;
            font-weight: 600;
            border-radius: 8px;
        }
        .btn-success:hover {
            background: linear-gradient(135deg, #ff6b00 0%, var(--primary-orange) 100%);
        }
        .btn-danger {
            background: #dc3545;
            border: none;
            border-radius: 6px;
        }
        .total-display {
            background: linear-gradient(135deg, var(--primary-orange) 0%, var(--accent-orange) 100%);
            color: var(--white);
            padding: 15px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 1.2rem;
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
                <a href="pos.php" class="menu-item active">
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

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-8">
                <h2 class="page-title"><i class="fas fa-search me-2"></i>Recherche de médicaments</h2>
                <input type="text" id="search" class="form-control search-box mb-3" placeholder="Tapez le nom du médicament...">
                <div id="results"></div>
            </div>
            <div class="col-md-4">
                <h2 class="page-title"><i class="fas fa-shopping-cart me-2"></i>Panier</h2>
                <?php if ($message): ?>
                    <div class="alert alert-info"><?php echo $message; ?></div>
                <?php endif; ?>
                <div id="cart">
                    <?php if (empty($_SESSION['cart'])): ?>
                        <p>Le panier est vide.</p>
                    <?php else: ?>
                        <ul class="list-group mb-3">
                            <?php foreach ($_SESSION['cart'] as $index => $item): ?>
                                <li class="cart-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><?php echo htmlspecialchars($item['nom']); ?></strong><br>
                                        <small class="text-muted">Qté: <?php echo $item['qte']; ?></small><br>
                                        <small class="text-info">Type: <?php echo isset($item['type_prix']) && $item['type_prix'] === 'gros' ? 'Gros' : 'Détail'; ?></small>
                                    </div>
                                    <div class="text-end">
                                        <span class="fw-bold"><?php echo number_format($item['total'], 2); ?> $</span>
                                        <form method="post" style="display:inline;" class="ms-2">
                                            <input type="hidden" name="index" value="<?php echo $index; ?>">
                                            <button type="submit" name="remove_from_cart" class="btn btn-sm btn-danger"><i class="fas fa-times"></i></button>
                                        </form>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="total-display text-center mb-3">
                            Total: <?php echo number_format($total_panier, 2); ?> $
                        </div>
                        <button class="btn btn-success w-100" data-bs-toggle="modal" data-bs-target="#checkoutModal"><i class="fas fa-check-circle me-2"></i>Valider la vente</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Checkout -->
    <div class="modal fade" id="checkoutModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-check-circle me-2"></i>Valider la vente</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nom de l'acheteur</label>
                            <input type="text" class="form-control" name="nom_acheteur" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Type de paiement</label>
                            <select name="type_paiement" class="form-select" id="typePaiement">
                                <option value="cash">Cash (Paiement immédiat)</option>
                                <option value="credit">Crédit (Paiement différé)</option>
                            </select>
                        </div>
                        <div id="creditInfo" class="alert alert-warning" style="display:none;">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Cette vente sera enregistrée comme crédit. Le client devra payer ultérieurement.
                        </div>
                        <p><strong>Total: <?php echo number_format($total_panier, 2); ?> $</strong></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" name="checkout" class="btn btn-primary">Confirmer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Search Results Styling -->
    <style>
        .med-result {
            background: var(--white);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            border-left: 4px solid var(--primary-green);
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }
        .med-result:hover {
            border-left-color: var(--primary-blue);
            transform: translateX(5px);
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Afficher/masquer l'avertissement de crédit
            $('#typePaiement').on('change', function() {
                if ($(this).val() === 'credit') {
                    $('#creditInfo').show();
                } else {
                    $('#creditInfo').hide();
                }
            });
            
            $('#search').on('input', function() {
                var query = $(this).val();
                if (query.length > 1) {
                    $.ajax({
                        url: 'ajax_search.php',
                        method: 'GET',
                        data: { q: query },
                        success: function(data) {
                            $('#results').html(data);
                        }
                    });
                } else {
                    $('#results').html('');
                }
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