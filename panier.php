<?php
session_start();
require_once 'config.php';

// Fonction pour calculer le total
function calculerTotal($panier, $pdo) {
    $total = 0;
    if (!empty($panier)) {
        $ids = array_keys($panier);
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $pdo->prepare("SELECT id, prix_detail FROM medicaments WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $products = $stmt->fetchAll(PDO::FETCH_KEY_PAIR); // id => prix

        foreach ($panier as $id => $qty) {
            if (isset($products[$id])) {
                $total += $products[$id] * $qty;
            }
        }
    }
    return $total;
}

// Supprimer un article du panier
if (isset($_GET['remove']) && isset($_SESSION['panier'])) {
    $remove_id = (int)$_GET['remove'];
    unset($_SESSION['panier'][$remove_id]);
    header('Location: panier.php');
    exit;
}

// Mettre à jour les quantités
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'qty_') === 0) {
            $id = (int)substr($key, 4);
            $qty = (int)$value;
            if ($qty <= 0) {
                unset($_SESSION['panier'][$id]);
            } else {
                $_SESSION['panier'][$id] = $qty;
            }
        }
    }
    header('Location: panier.php?updated=1');
    exit;
}

$panier = isset($_SESSION['panier']) ? $_SESSION['panier'] : [];
$total = calculerTotal($panier, $pdo);

// Récupérer les détails des produits dans le panier
$products = [];
if (!empty($panier)) {
    $ids = array_keys($panier);
    $placeholders = str_repeat('?,', count($ids) - 1) . '?';
    $stmt = $pdo->prepare("SELECT * FROM medicaments WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panier - MAGVIT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-orange: #FF8C00;
            --secondary-black: #000000;
            --light-bg: #f8fafc;
            --dark-color: #1a1a1a;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--light-bg);
        }

        .navbar-custom {
            background: linear-gradient(135deg, var(--primary-orange) 0%, var(--secondary-black) 100%) !important;
            padding: 1rem 0;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            color: white !important;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .nav-link {
            color: rgba(255,255,255,0.9) !important;
            font-weight: 500;
            padding: 0.5rem 1rem !important;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .nav-link:hover, .nav-link.active {
            color: white !important;
            background-color: rgba(255,255,255,0.15);
        }

        .cart-item {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 1rem;
            overflow: hidden;
        }

        .cart-item:hover {
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }

        .product-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
        }

        .btn-custom {
            border-radius: 8px;
            font-weight: 500;
            padding: 0.5rem 1.5rem;
        }

        .summary-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            position: sticky;
            top: 20px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-custom">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-shopping-bag"></i>
                <span>MAGVIT</span>
            </a>

            <div class="navbar-nav ms-auto">
                <a href="index.php" class="nav-link">
                    <i class="fas fa-home"></i>
                    <span class="ms-1 d-none d-lg-inline">Accueil</span>
                </a>
                <a href="panier.php" class="nav-link active">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="ms-1 d-none d-lg-inline">Panier (<?php echo count($panier); ?>)</span>
                </a>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <h1 class="mb-4">Votre Panier</h1>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">Produit ajouté au panier avec succès !</div>
        <?php endif; ?>

        <?php if (isset($_GET['updated'])): ?>
            <div class="alert alert-success">Panier mis à jour !</div>
        <?php endif; ?>

        <?php if (empty($panier)): ?>
            <div class="text-center">
                <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                <h3>Votre panier est vide</h3>
                <p>Découvrez nos produits et ajoutez-les à votre panier.</p>
                <a href="index.php" class="btn btn-primary">Continuer mes achats</a>
            </div>
        <?php else: ?>
            <form method="POST">
                <div class="row">
                    <div class="col-lg-8">
                        <?php foreach ($products as $product): ?>
                            <div class="card mb-3">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-2">
                                            <img src="<?php echo $product['image_path'] ? $product['image_path'] : 'images/placeholder.php'; ?>"
                                                 class="img-fluid rounded" alt="<?php echo htmlspecialchars($product['nom']); ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <h5><?php echo htmlspecialchars($product['nom']); ?></h5>
                                            <p class="text-muted"><?php echo htmlspecialchars($product['dosage'] ?? ''); ?></p>
                                            <p class="fw-bold"><?php echo number_format($product['prix_detail'], 2); ?> USD</p>
                                        </div>
                                        <div class="col-md-2">
                                            <input type="number" name="qty_<?php echo $product['id']; ?>"
                                                   value="<?php echo $panier[$product['id']]; ?>" min="1"
                                                   max="<?php echo $product['qte_stock']; ?>" class="form-control">
                                        </div>
                                        <div class="col-md-2 text-end">
                                            <p class="fw-bold"><?php echo number_format($product['prix_detail'] * $panier[$product['id']], 2); ?> USD</p>
                                            <a href="?remove=<?php echo $product['id']; ?>" class="btn btn-sm btn-outline-danger">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <div class="d-flex justify-content-between">
                            <a href="index.php" class="btn btn-outline-secondary">Continuer mes achats</a>
                            <button type="submit" name="update_cart" class="btn btn-primary">Mettre à jour le panier</button>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h5>Résumé de la commande</h5>
                            </div>
                            <div class="card-body">
                                <p class="d-flex justify-content-between">
                                    <span>Sous-total:</span>
                                    <strong><?php echo number_format($total, 2); ?> USD</strong>
                                </p>
                                <p class="d-flex justify-content-between text-muted small">
                                    <span>Frais de livraison:</span>
                                    <span>1.50 USD</span>
                                </p>
                                <hr>
                                <p class="d-flex justify-content-between fw-bold">
                                    <span>Total estimé:</span>
                                    <strong><?php echo number_format($total + 1.5, 2); ?> USD</strong>
                                </p>
                                <small class="text-muted d-block mb-3">
                                    * Frais de livraison inclus lors du paiement
                                </small>
                                <a href="checkout.php" class="btn btn-success w-100">
                                    <i class="fas fa-credit-card"></i> Procéder au paiement
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>