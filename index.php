<?php
session_start();
require_once 'config.php';

// Get selected category and search from URL
$selectedCategory = isset($_GET['category']) ? (int)$_GET['category'] : null;
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';

// Fetch categories
$categoriesStmt = $pdo->query("SELECT * FROM categories ORDER BY nom ASC");
$categories = $categoriesStmt->fetchAll();

// Build query for products
$query = "SELECT m.*, c.nom as category_name FROM medicaments m LEFT JOIN categories c ON m.category_id = c.id WHERE m.qte_stock > 0";
$params = [];

if ($selectedCategory) {
    $query .= " AND m.category_id = ?";
    $params[] = $selectedCategory;
}

if (!empty($searchQuery)) {
    $query .= " AND (m.nom LIKE ? OR m.dosage LIKE ? OR c.nom LIKE ?)";
    $searchParam = "%$searchQuery%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

$query .= " ORDER BY m.nom ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get cart count
$cartCount = isset($_SESSION['panier']) ? count($_SESSION['panier']) : 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MAGVIT - Boutique en Ligne</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Swiper CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css" />
    <style>
        :root {
            --primary-orange: #FF8C00; /* Orange clair */
            --secondary-black: #000000; /* Noir */
            --accent-orange: #FFA500; /* Orange plus clair pour accent */
            --light-bg: #f8fafc;
            --dark-color: #1a1a1a;
            --border-color: #e2e8f0;
            --shadow: 0 4px 6px rgba(0,0,0,0.05);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.1);
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--light-bg);
            color: var(--dark-color);
        }

        /* Header Styles */
        .navbar-custom {
            background: linear-gradient(135deg, var(--primary-orange) 0%, var(--secondary-black) 100%) !important;
            padding: 1rem 0;
            box-shadow: var(--shadow-lg);
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            color: white !important;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .navbar-brand i {
            font-size: 1.8rem;
        }

        .nav-link {
            color: rgba(255,255,255,0.9) !important;
            font-weight: 500;
            padding: 0.5rem 1rem !important;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .nav-link:hover {
            color: white !important;
            background-color: rgba(255,255,255,0.15);
        }

        .cart-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #ff4757;
            color: white;
            border-radius: 50%;
            padding: 3px 8px;
            font-size: 11px;
            font-weight: 600;
            min-width: 20px;
            text-align: center;
            border: 2px solid white;
        }

        /* Hero Section */
        .hero-section {
            background: linear-gradient(135deg, var(--primary-orange) 0%, var(--secondary-black) 100%);
            color: white;
            padding: 4rem 0;
            position: relative;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="50" cy="50" r="2" fill="rgba(255,255,255,0.1)"/></svg>');
            opacity: 0.1;
        }

        .hero-content {
            position: relative;
            z-index: 1;
        }

        /* Categories Navigation */
        .categories-nav {
            background: white;
            border-radius: 12px;
            box-shadow: var(--shadow);
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .category-link {
            display: inline-block;
            padding: 0.5rem 1rem;
            margin: 0.25rem;
            border-radius: 25px;
            text-decoration: none;
            color: var(--dark-color);
            background: var(--light-bg);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .category-link:hover,
        .category-link.active {
            background: var(--primary-green);
            color: white;
            border-color: var(--primary-green);
            transform: translateY(-1px);
        }

        /* Product Cards */
        .product-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            height: 100%;
            overflow: hidden;
            border: 1px solid rgba(0,0,0,0.05);
        }

        .product-card:hover {
            border-color: var(--primary-orange);
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .product-image {
            height: 200px;
            object-fit: cover;
            background: var(--light-bg);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .product-image img {
            max-width: 100%;
            max-height: 100%;
            object-fit: cover;
        }

        .product-body {
            padding: 1.25rem;
        }

        .product-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .product-price {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--primary-green);
            margin-bottom: 0.5rem;
        }

        .product-stock {
            font-size: 0.875rem;
            color: #6c757d;
            margin-bottom: 1rem;
        }

        .btn-add-cart {
            background: var(--primary-orange);
            border: none;
            border-radius: 8px;
            padding: 0.5rem 1rem;
            font-weight: 500;
            transition: all 0.3s ease;
            width: 100%;
        }

        .btn-add-cart:hover {
            background: #CC7000;
            transform: translateY(-1px);
        }

        /* Footer */
        .footer {
            background: var(--secondary-black);
            color: white;
            padding: 3rem 0 1rem;
            margin-top: 4rem;
        }

        .footer h5 {
            color: white;
            margin-bottom: 1rem;
        }

        .footer-links {
            list-style: none;
            padding: 0;
        }

        .footer-links li {
            margin-bottom: 0.5rem;
        }

        .footer-links a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .footer-links a:hover {
            color: white;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero-section {
                padding: 2rem 0;
                text-align: center;
            }

            .categories-nav {
                padding: 1rem;
            }

            .category-link {
                display: block;
                margin: 0.25rem 0;
                text-align: center;
            }
        }

        /* Loading animation */
        .loading {
            opacity: 0.6;
            pointer-events: none;
        }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        /* Search box */
        .search-box {
            min-width: 250px;
        }

        .search-box .input-group {
            box-shadow: var(--shadow);
            border-radius: 25px;
            overflow: hidden;
        }

        .search-box .form-control {
            border: none;
            padding: 0.5rem 1rem;
        }

        .search-box .form-control:focus {
            box-shadow: none;
        }

        .search-box .btn {
            border: none;
            padding: 0.5rem 1rem;
        }

        /* Loading animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .product-card {
            animation: fadeIn 0.5s ease-out;
        }

        /* Responsive improvements */
        @media (max-width: 768px) {
            .categories-nav {
                padding: 1rem;
            }

            .search-box {
                min-width: auto;
                margin-top: 1rem;
            }

            .hero-section {
                padding: 2rem 0;
                text-align: center;
            }

            .hero-content h1 {
                font-size: 2rem;
            }
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--light-bg);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--primary-green);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #155724;
        }

        /* Swiper Styles */
        .featured-products-swiper {
            overflow: visible;
        }

        .product-swiper-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            height: 100%;
            overflow: hidden;
            border: 1px solid rgba(0,0,0,0.05);
        }

        .product-swiper-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 40px rgba(0,0,0,0.15);
        }

        .product-image-container {
            position: relative;
            height: 200px;
            overflow: hidden;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        }

        .product-swiper-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .product-swiper-card:hover .product-swiper-image {
            transform: scale(1.05);
        }

        .product-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            color: #adb5bd;
        }

        .stock-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            z-index: 2;
        }

        .stock-badge.low-stock {
            background: #dc3545;
            color: white;
        }

        .stock-badge.in-stock {
            background: #28a745;
            color: white;
        }

        .add-to-cart-overlay {
            position: absolute;
            bottom: -50px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--primary-green);
            color: white;
            border: none;
            border-radius: 20px;
            padding: 8px 16px;
            font-size: 0.875rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s ease;
            z-index: 3;
            box-shadow: 0 4px 12px rgba(27, 127, 55, 0.3);
        }

        .product-swiper-card:hover .add-to-cart-overlay {
            bottom: 12px;
        }

        .product-info {
            padding: 1.25rem;
        }

        .product-category {
            background: var(--light-bg);
            color: var(--primary-green);
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .product-title {
            font-size: 1rem;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 0.25rem;
            line-height: 1.3;
        }

        .product-title a {
            color: inherit;
        }

        .product-title a:hover {
            color: var(--primary-green);
        }

        .product-dosage {
            margin-bottom: 0.5rem;
        }

        .product-price {
            font-size: 1.125rem;
            color: var(--primary-orange);
            margin-bottom: 0.25rem;
        }

        .product-stock-info {
            margin-bottom: 0.75rem;
        }

        .product-actions .btn {
            border-radius: 8px;
            font-weight: 500;
        }

        /* Swiper Navigation */
        .swiper-navigation {
            display: flex;
            gap: 0.5rem;
        }

        .swiper-navigation .btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            border: 2px solid var(--primary-green);
            color: var(--primary-green);
            transition: all 0.3s ease;
        }

        .swiper-navigation .btn:hover {
            background: var(--primary-green);
            color: white;
            transform: scale(1.1);
        }

        /* Swiper Pagination */
        .swiper-pagination {
            position: relative !important;
            margin-top: 2rem;
        }

        .swiper-pagination-bullet {
            width: 12px;
            height: 12px;
            background: var(--border-color);
            opacity: 0.5;
            transition: all 0.3s ease;
        }

        .swiper-pagination-bullet-active {
            background: var(--primary-orange);
            opacity: 1;
            transform: scale(1.2);
        }

        /* Statistics */
        .stat-item {
            padding: 1rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 1rem;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-orange);
            margin-bottom: 0.25rem;
        }

        .stat-label {
            font-size: 0.9rem;
            color: var(--dark-color);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Responsive Swiper */
        @media (max-width: 768px) {
            .product-swiper-card {
                margin: 0 0.5rem;
            }

            .product-info {
                padding: 1rem;
            }

            .product-title {
                font-size: 0.9rem;
            }

            .product-price {
                font-size: 1rem;
            }

            .swiper-navigation {
                display: none;
            }

            .stat-item {
                margin-bottom: 0.5rem;
            }
        }

        /* Animation des cartes au survol */
        .product-swiper-card {
            position: relative;
        }

        .product-swiper-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(27, 127, 55, 0.05) 0%, rgba(0, 86, 179, 0.05) 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
            border-radius: 16px;
            z-index: 1;
        }

        .product-swiper-card:hover::before {
            opacity: 1;
        }

        .product-info {
            position: relative;
            z-index: 2;
        }

        /* Mini cards pour offres spéciales et nouveautés */
        .product-mini-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            overflow: hidden;
            transition: all 0.3s ease;
            cursor: pointer;
            height: 100%;
        }

        .product-mini-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .product-mini-image {
            width: 100%;
            height: 80px;
            object-fit: cover;
        }

        .product-mini-placeholder {
            width: 100%;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--light-bg);
        }

        .product-mini-info {
            padding: 0.75rem;
        }

        .product-mini-title {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 0.25rem;
            line-height: 1.2;
        }

        .product-mini-price {
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--primary-orange);
            margin-bottom: 0.25rem;
        }

        /* Trust indicators */
        .trust-item {
            padding: 1.5rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            transition: transform 0.3s ease;
        }

        .trust-item:hover {
            transform: translateY(-2px);
            border-left: 4px solid var(--primary-orange);
        }

        .trust-item h6 {
            color: var(--dark-color);
            margin-bottom: 0.25rem;
        }

        /* Animations d'entrée */
        .animate-in {
            animation: fadeInUp 0.6s ease-out forwards;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Initial state for animated elements */
        .product-swiper-card,
        .stat-item,
        .trust-item {
            opacity: 0;
            transform: translateY(30px);
        }

        .product-swiper-card.animate-in,
        .stat-item.animate-in,
        .trust-item.animate-in {
            opacity: 1;
            transform: translateY(0);
        }
    </style>
</head>
<body>
    <!-- Header -->
    <nav class="navbar navbar-expand-lg navbar-custom">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-shopping-bag"></i>
                <span>MAGVIT</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link <?php echo !$selectedCategory ? 'active' : ''; ?>" href="index.php">
                            <i class="fas fa-home me-1"></i>Accueil
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#about">
                            <i class="fas fa-info-circle me-1"></i>À propos
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#contact">
                            <i class="fas fa-phone me-1"></i>Contact
                        </a>
                    </li>
                </ul>

                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a href="panier.php" class="nav-link position-relative">
                            <i class="fas fa-shopping-cart"></i>
                            <span class="ms-1 d-none d-lg-inline">Panier</span>
                            <?php if ($cartCount > 0): ?>
                                <span class="cart-badge"><?php echo $cartCount; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="suivre_commande.php" class="nav-link">
                            <i class="fas fa-search"></i>
                            <span class="ms-1 d-none d-lg-inline">Suivre commande</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="livreur_login.php" class="nav-link">
                            <i class="fas fa-truck"></i>
                            <span class="ms-1 d-none d-lg-inline">Espace Livreur</span>
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="agentDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-shield"></i>
                            <span class="ms-1 d-none d-lg-inline">Espace Agent</span>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="login.php"><i class="fas fa-sign-in-alt me-2"></i>Connexion Agent</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="register.php"><i class="fas fa-user-plus me-2"></i>Créer compte</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <div class="hero-content">
                        <h1 class="display-4 fw-bold mb-3">MAGVIT - Votre Magasin en Ligne</h1>
                        <p class="lead mb-4 fs-5">
                            Découvrez notre sélection de produits de qualité à prix compétitifs.
                            Commandez en ligne et faites-vous livrer à domicile.
                        </p>
                        <a href="#products" class="btn btn-light btn-lg px-4 py-2 fw-semibold">
                            <i class="fas fa-shopping-bag me-2"></i>Découvrir nos produits
                        </a>
                    </div>
                </div>
                <div class="col-lg-4 d-none d-lg-block">
                    <img src="images/pharmacy-hero.png" alt="Pharmacie" class="img-fluid" onerror="this.style.display='none'">
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Products Swiper -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row align-items-center mb-4">
                <div class="col-lg-6">
                    <h2 class="mb-0">
                        <i class="fas fa-star text-warning me-2"></i>
                        Produits Populaires
                    </h2>
                    <p class="text-muted mt-2 mb-0">Découvrez nos produits les plus demandés</p>
                </div>
                <div class="col-lg-6 text-end">
                    <div class="swiper-navigation">
                        <button class="btn btn-outline-primary me-2 swiper-prev-featured">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <button class="btn btn-outline-primary swiper-next-featured">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Swiper -->
            <div class="swiper featured-products-swiper">
                <div class="swiper-wrapper">
                    <?php
                    // Récupérer tous les produits pour le swiper (limitons à 20 pour performance)
                    $featuredStmt = $pdo->prepare("
                        SELECT m.*, c.nom as category_name
                        FROM medicaments m
                        LEFT JOIN categories c ON m.category_id = c.id
                        WHERE m.qte_stock > 0
                        ORDER BY m.qte_stock DESC, m.nom ASC
                        LIMIT 20
                    ");
                    $featuredStmt->execute();
                    $featuredProducts = $featuredStmt->fetchAll();

                    foreach ($featuredProducts as $product):
                    ?>
                    <div class="swiper-slide">
                        <div class="product-swiper-card">
                            <div class="product-image-container">
                                <?php if (!empty($product['image_path']) && file_exists($product['image_path'])): ?>
                                    <img src="<?php echo htmlspecialchars($product['image_path']); ?>"
                                         alt="<?php echo htmlspecialchars($product['nom']); ?>"
                                         class="product-swiper-image">
                                <?php else: ?>
                                    <div class="product-placeholder">
                                        <i class="fas fa-pills fa-3x text-muted"></i>
                                    </div>
                                <?php endif; ?>

                                <!-- Badge stock -->
                                <?php if ($product['qte_stock'] < 10): ?>
                                    <div class="stock-badge low-stock">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        Stock faible
                                    </div>
                                <?php elseif ($product['qte_stock'] > 50): ?>
                                    <div class="stock-badge in-stock">
                                        <i class="fas fa-check-circle"></i>
                                        En stock
                                    </div>
                                <?php endif; ?>

                                <!-- Bouton ajouter au panier rapide -->
                                <button class="add-to-cart-overlay" onclick="quickAddToCart(<?php echo $product['id']; ?>, '<?php echo addslashes($product['nom']); ?>')">
                                    <i class="fas fa-cart-plus"></i>
                                    <span>Ajouter</span>
                                </button>
                            </div>

                            <div class="product-info">
                                <?php if (!empty($product['category_name'])): ?>
                                    <div class="product-category">
                                        <?php echo htmlspecialchars($product['category_name']); ?>
                                    </div>
                                <?php endif; ?>

                                <h6 class="product-title">
                                    <a href="#product-<?php echo $product['id']; ?>" class="text-decoration-none">
                                        <?php echo htmlspecialchars($product['nom']); ?>
                                    </a>
                                </h6>

                                <?php if ($product['dosage']): ?>
                                    <div class="product-dosage text-muted small">
                                        <?php echo htmlspecialchars($product['dosage']); ?>
                                    </div>
                                <?php endif; ?>

                                <div class="product-price">
                                    <strong><?php echo number_format($product['prix_detail'], 2); ?> USD</strong>
                                </div>

                                <div class="product-stock-info">
                                    <small class="text-muted">
                                        <i class="fas fa-boxes me-1"></i>
                                        <?php echo $product['qte_stock']; ?> disponibles
                                    </small>
                                </div>

                                <div class="product-actions mt-2">
                                    <button class="btn btn-primary btn-sm w-100" onclick="quickAddToCart(<?php echo $product['id']; ?>, '<?php echo addslashes($product['nom']); ?>')">
                                        <i class="fas fa-cart-plus me-1"></i>
                                        Ajouter au panier
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <div class="swiper-pagination mt-4"></div>
            </div>

            <!-- Statistiques rapides -->
            <div class="row mt-4">
                <div class="col-md-3 text-center">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo count($products); ?>+</div>
                        <div class="stat-label">Produits</div>
                    </div>
                </div>
                <div class="col-md-3 text-center">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo count($categories); ?>+</div>
                        <div class="stat-label">Catégories</div>
                    </div>
                </div>
                <div class="col-md-3 text-center">
                    <div class="stat-item">
                        <div class="stat-number">24h</div>
                        <div class="stat-label">Livraison</div>
                    </div>
                </div>
                <div class="col-md-3 text-center">
                    <div class="stat-item">
                        <div class="stat-number">100%</div>
                        <div class="stat-label">Qualité</div>
                    </div>
                </div>
            </div>

            <!-- Voir tous les produits -->
            <div class="text-center mt-4">
                <a href="#products" class="btn btn-outline-primary btn-lg">
                    <i class="fas fa-th me-2"></i>
                    Explorer tous les produits
                </a>
            </div>
        </div>
    </section>

    <!-- Additional Product Sections -->
    <section class="py-4">
        <div class="container">
            <div class="row">
                <!-- Produits en promotion -->
                <div class="col-lg-6 mb-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-danger text-white">
                            <h5 class="mb-0">
                                <i class="fas fa-fire me-2"></i>
                                Offres Spéciales
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <?php
                                // Récupérer quelques produits au hasard pour les "offres spéciales"
                                $specialStmt = $pdo->prepare("
                                    SELECT m.*, c.nom as category_name
                                    FROM medicaments m
                                    LEFT JOIN categories c ON m.category_id = c.id
                                    WHERE m.qte_stock > 0
                                    ORDER BY RAND()
                                    LIMIT 4
                                ");
                                $specialStmt->execute();
                                $specialProducts = $specialStmt->fetchAll();

                                foreach ($specialProducts as $product):
                                ?>
                                <div class="col-6">
                                    <div class="product-mini-card">
                                        <?php if (!empty($product['image_path']) && file_exists($product['image_path'])): ?>
                                            <img src="<?php echo htmlspecialchars($product['image_path']); ?>"
                                                 alt="<?php echo htmlspecialchars($product['nom']); ?>"
                                                 class="product-mini-image">
                                        <?php else: ?>
                                            <div class="product-mini-placeholder">
                                                <i class="fas fa-pills text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div class="product-mini-info">
                                            <h6 class="product-mini-title"><?php echo htmlspecialchars(substr($product['nom'], 0, 20)); ?>...</h6>
                                            <div class="product-mini-price"><?php echo number_format($product['prix_detail'], 2); ?> USD</div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="text-center mt-3">
                                <a href="#products" class="btn btn-outline-danger btn-sm">
                                    Voir plus d'offres
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Nouveaux produits -->
                <div class="col-lg-6 mb-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0">
                                <i class="fas fa-star me-2"></i>
                                Nouveaux Produits
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <?php
                                // Récupérer les derniers produits ajoutés
                                $newStmt = $pdo->prepare("
                                    SELECT m.*, c.nom as category_name
                                    FROM medicaments m
                                    LEFT JOIN categories c ON m.category_id = c.id
                                    WHERE m.qte_stock > 0
                                    ORDER BY m.created_at DESC
                                    LIMIT 4
                                ");
                                $newStmt->execute();
                                $newProducts = $newStmt->fetchAll();

                                foreach ($newProducts as $product):
                                ?>
                                <div class="col-6">
                                    <div class="product-mini-card">
                                        <?php if (!empty($product['image_path']) && file_exists($product['image_path'])): ?>
                                            <img src="<?php echo htmlspecialchars($product['image_path']); ?>"
                                                 alt="<?php echo htmlspecialchars($product['nom']); ?>"
                                                 class="product-mini-image">
                                        <?php else: ?>
                                            <div class="product-mini-placeholder">
                                                <i class="fas fa-pills text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div class="product-mini-info">
                                            <h6 class="product-mini-title"><?php echo htmlspecialchars(substr($product['nom'], 0, 20)); ?>...</h6>
                                            <div class="product-mini-price"><?php echo number_format($product['prix_detail'], 2); ?> USD</div>
                                            <small class="text-success">
                                                <i class="fas fa-certificate me-1"></i>Nouveau
                                            </small>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="text-center mt-3">
                                <a href="#products" class="btn btn-outline-success btn-sm">
                                    Découvrir les nouveautés
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Categories Navigation and Search -->
    <div class="container" id="products">
        <div class="categories-nav">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="mb-0">
                    <i class="fas fa-tags me-2"></i>Catégories de produits
                </h4>
                <div class="search-box">
                    <form method="GET" class="d-flex">
                        <?php if ($selectedCategory): ?>
                            <input type="hidden" name="category" value="<?php echo $selectedCategory; ?>">
                        <?php endif; ?>
                        <div class="input-group">
                            <input type="text" class="form-control" name="search" placeholder="Rechercher un produit..."
                                   value="<?php echo htmlspecialchars($searchQuery); ?>">
                            <button class="btn btn-outline-secondary" type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                            <?php if (!empty($searchQuery)): ?>
                                <a href="<?php echo $selectedCategory ? '?category=' . $selectedCategory : 'index.php'; ?>" class="btn btn-outline-secondary">
                                    <i class="fas fa-times"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <div class="categories-list">
                <a href="index.php" class="category-link <?php echo !$selectedCategory && !isset($_GET['search']) ? 'active' : ''; ?>">
                    <i class="fas fa-th-large me-1"></i>Tous les produits
                </a>
                <?php foreach ($categories as $category): ?>
                    <a href="?category=<?php echo $category['id']; ?>"
                       class="category-link <?php echo $selectedCategory == $category['id'] ? 'active' : ''; ?>">
                        <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($category['nom']); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Search/Filter Info -->
        <?php if ($selectedCategory || !empty($searchQuery)): ?>
            <div class="alert alert-info d-flex align-items-center">
                <i class="fas fa-info-circle me-2"></i>
                <div>
                    <?php if ($selectedCategory): ?>
                        Produits dans la catégorie "<?php
                        foreach ($categories as $cat) {
                            if ($cat['id'] == $selectedCategory) {
                                echo htmlspecialchars($cat['nom']);
                                break;
                            }
                        }
                        ?>"
                        <?php if (!empty($searchQuery)): ?> | <?php endif; ?>
                    <?php endif; ?>
                    <?php if (!empty($searchQuery)): ?>
                        Résultats pour "<?php echo htmlspecialchars($searchQuery); ?>"
                    <?php endif; ?>
                    <span class="ms-2 badge bg-primary"><?php echo count($products); ?> produit(s)</span>
                    <a href="index.php" class="btn btn-sm btn-outline-primary ms-2">
                        <i class="fas fa-times me-1"></i>Voir tout
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <!-- Products Grid -->
        <?php if (count($products) > 0): ?>
            <div class="row">
                <?php foreach ($products as $product): ?>
                    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
                        <div class="product-card">
                            <div class="product-image">
                                <?php if (!empty($product['image_path']) && file_exists($product['image_path'])): ?>
                                    <img src="<?php echo htmlspecialchars($product['image_path']); ?>"
                                         alt="<?php echo htmlspecialchars($product['nom']); ?>">
                                <?php else: ?>
                                    <div class="w-100 h-100 d-flex align-items-center justify-content-center bg-light">
                                        <i class="fas fa-pills fa-3x text-muted"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="product-body">
                                <h5 class="product-title"><?php echo htmlspecialchars($product['nom']); ?></h5>

                                <?php if (!empty($product['category_name'])): ?>
                                    <small class="text-muted d-block mb-2">
                                        <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($product['category_name']); ?>
                                    </small>
                                <?php endif; ?>

                                <?php if ($product['dosage']): ?>
                                    <small class="text-muted d-block mb-2">
                                        <i class="fas fa-flask me-1"></i><?php echo htmlspecialchars($product['dosage']); ?>
                                    </small>
                                <?php endif; ?>

                                <div class="product-price">
                                    <?php echo number_format($product['prix_detail'], 2); ?> USD
                                </div>

                                <div class="product-stock">
                                    <i class="fas fa-boxes me-1"></i><?php echo $product['qte_stock']; ?> en stock
                                </div>

                                <form method="POST" action="add_to_cart.php" class="add-to-cart-form">
                                    <input type="hidden" name="medicament_id" value="<?php echo $product['id']; ?>">
                                    <div class="input-group mb-2">
                                        <span class="input-group-text">Qté</span>
                                        <input type="number" name="quantite" value="1" min="1"
                                               max="<?php echo $product['qte_stock']; ?>" class="form-control">
                                    </div>
                                    <button type="submit" class="btn btn-add-cart">
                                        <i class="fas fa-cart-plus me-2"></i>Ajouter au panier
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-box-open"></i>
                <h3>Aucun produit trouvé</h3>
                <p>
                    <?php if ($selectedCategory): ?>
                        Aucun produit disponible dans cette catégorie pour le moment.
                        <br><a href="index.php" class="text-decoration-none">Voir tous les produits</a>
                    <?php else: ?>
                        Aucun produit n'est disponible pour le moment. Revenez bientôt !
                    <?php endif; ?>
                </p>
            </div>
        <?php endif; ?>
    </div>

    <!-- About Section -->
    <section class="py-5 bg-light" id="about">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h2 class="mb-4">À propos de MAGVIT</h2>
                    <p class="lead mb-3">
                        Depuis des années, nous sommes votre magasin de référence,
                        spécialisé dans la vente de produits de qualité.
                    </p>
                    <p class="mb-4">
                        Notre équipe de professionnels qualifiés vous propose une large gamme de produits
                        à prix compétitifs. Nous mettons l'accent sur la qualité, la sécurité
                        et le service client personnalisé.
                    </p>
                    <div class="row text-center">
                        <div class="col-4">
                            <div class="mb-2">
                                <i class="fas fa-award fa-2x text-success"></i>
                            </div>
                            <h6>Qualité garantie</h6>
                        </div>
                        <div class="col-4">
                            <div class="mb-2">
                                <i class="fas fa-truck fa-2x text-primary"></i>
                            </div>
                            <h6>Livraison rapide</h6>
                        </div>
                        <div class="col-4">
                            <div class="mb-2">
                                <i class="fas fa-user-md fa-2x text-info"></i>
                            </div>
                            <h6>Conseil expert</h6>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <img src="images/veterinary-pharmacy.jpg" alt="Pharmacie vétérinaire"
                         class="img-fluid rounded shadow" onerror="this.style.display='none'">
                </div>
            </div>
        </div>
    </section>

    <!-- Trust Indicators -->
    <section class="py-4 bg-light">
        <div class="container">
            <div class="row text-center">
                <div class="col-md-3 mb-3">
                    <div class="trust-item">
                        <i class="fas fa-shield-alt fa-2x text-success mb-2"></i>
                        <h6>Produits Certifiés</h6>
                        <small class="text-muted">Qualité garantie</small>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="trust-item">
                        <i class="fas fa-truck fa-2x text-primary mb-2"></i>
                        <h6>Livraison Rapide</h6>
                        <small class="text-muted">24h en moyenne</small>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="trust-item">
                        <i class="fas fa-user-md fa-2x text-info mb-2"></i>
                        <h6>Conseil Expert</h6>
                        <small class="text-muted">Pharmaciens qualifiés</small>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="trust-item">
                        <i class="fas fa-lock fa-2x text-warning mb-2"></i>
                        <h6>Paiement Sécurisé</h6>
                        <small class="text-muted">Données protégées</small>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer" id="contact">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h5><i class="fas fa-shopping-bag me-2"></i>MAGVIT</h5>
                    <p class="mb-3">
                        Votre magasin en ligne de confiance depuis des années.
                        Nous proposons une large gamme de produits de qualité.
                    </p>
                    <div class="social-links">
                        <a href="#" class="text-white me-3"><i class="fab fa-facebook fa-lg"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-twitter fa-lg"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-instagram fa-lg"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-whatsapp fa-lg"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-4">
                    <h5>Produits</h5>
                    <ul class="footer-links">
                        <?php foreach (array_slice($categories, 0, 5) as $category): ?>
                            <li><a href="?category=<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['nom']); ?></a></li>
                        <?php endforeach; ?>
                        <li><a href="index.php">Tous les produits</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-md-4 mb-4">
                    <h5>Services</h5>
                    <ul class="footer-links">
                        <li><a href="#contact">Livraison à domicile</a></li>
                        <li><a href="#contact">Conseils vétérinaires</a></li>
                        <li><a href="suivre_commande.php">Suivi de commande</a></li>
                        <li><a href="#contact">Support client</a></li>
                    </ul>
                </div>
                <div class="col-lg-4 col-md-4 mb-4">
                    <h5>Contact</h5>
                    <ul class="footer-links">
                        <li><i class="fas fa-map-marker-alt me-2"></i>Adresse de la pharmacie</li>
                        <li><i class="fas fa-phone me-2"></i>+XXX XXX XXX XXX</li>
                        <li><i class="fas fa-envelope me-2"></i>contact@agrovet.com</li>
                        <li><i class="fas fa-clock me-2"></i>Lun-Sam: 8h-18h</li>
                    </ul>
                </div>
            </div>
            <hr class="my-4">
            <div class="text-center">
                <p class="mb-0">&copy; 2024 MAGVIT. Tous droits réservés.</p>
            </div>
        </div>
    </footer>

    <!-- Toast pour notifications -->
    <div class="toast-container position-fixed top-0 end-0 p-3">
        <div id="successToast" class="toast align-items-center text-white bg-success border-0" role="alert">
            <div class="d-flex">
                <div class="toast-body">
                    <i class="fas fa-check-circle me-2"></i>Produit ajouté au panier !
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Swiper JS -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js"></script>
    <script>
        // Gestion de l'ajout au panier
        document.querySelectorAll('.add-to-cart-form').forEach(form => {
            form.addEventListener('submit', function(e) {
                e.preventDefault();

                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Ajout...';
                submitBtn.classList.add('loading');

                const formData = new FormData(this);

                fetch('add_to_cart.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.text())
                .then(data => {
                    // Afficher le toast de succès
                    const toast = new bootstrap.Toast(document.getElementById('successToast'));
                    toast.show();

                    // Mettre à jour le compteur du panier
                    updateCartCount();

                    // Remettre le bouton à l'état normal
                    submitBtn.innerHTML = originalText;
                    submitBtn.classList.remove('loading');
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    submitBtn.innerHTML = originalText;
                    submitBtn.classList.remove('loading');
                });
            });
        });

        // Fonction pour mettre à jour le compteur du panier
        function updateCartCount() {
            fetch('get_cart_count.php')
                .then(response => response.json())
                .then(data => {
                    const cartBadge = document.querySelector('.cart-badge');
                    if (data.count > 0) {
                        if (cartBadge) {
                            cartBadge.textContent = data.count;
                        } else {
                            // Créer le badge s'il n'existe pas
                            const cartLink = document.querySelector('a[href="panier.php"]');
                            if (cartLink) {
                                const badge = document.createElement('span');
                                badge.className = 'cart-badge';
                                badge.textContent = data.count;
                                cartLink.style.position = 'relative';
                                cartLink.appendChild(badge);
                            }
                        }
                    } else {
                        if (cartBadge) {
                            cartBadge.remove();
                        }
                    }
                });
        }

        // Smooth scroll pour les ancres
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                if (!this.hasAttribute('data-bs-toggle')) { // Éviter les conflits avec Bootstrap
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth'
                        });
                    }
                }
            });
        });

        // Fonction d'ajout rapide au panier
        function quickAddToCart(productId, productName) {
            // Créer un modal de confirmation rapide
            const modalHtml = `
                <div class="modal fade" id="quickAddModal" tabindex="-1">
                    <div class="modal-dialog modal-sm">
                        <div class="modal-content">
                            <div class="modal-body text-center p-4">
                                <div class="mb-3">
                                    <i class="fas fa-cart-plus fa-3x text-success"></i>
                                </div>
                                <h6>Produit ajouté !</h6>
                                <p class="text-muted small">${productName}</p>
                                <button type="button" class="btn btn-primary btn-sm" onclick="viewCart()">
                                    Voir le panier
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            // Ajouter le modal au DOM
            document.body.insertAdjacentHTML('beforeend', modalHtml);

            // Simuler l'ajout au panier
            const formData = new FormData();
            formData.append('medicament_id', productId);
            formData.append('quantite', '1');

            fetch('add_to_cart.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(data => {
                // Afficher le modal
                const modal = new bootstrap.Modal(document.getElementById('quickAddModal'));
                modal.show();

                // Mettre à jour le compteur du panier
                updateCartCount();

                // Supprimer le modal après 3 secondes
                setTimeout(() => {
                    modal.hide();
                    document.getElementById('quickAddModal').remove();
                }, 3000);
            })
            .catch(error => {
                console.error('Erreur:', error);
                // Supprimer le modal en cas d'erreur
                document.getElementById('quickAddModal').remove();
            });
        }

        // Fonction pour voir le panier
        function viewCart() {
            window.location.href = 'panier.php';
        }

        // Fonction d'animation d'entrée
        function animateOnScroll() {
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animate-in');
                    }
                });
            }, observerOptions);

            // Observer les éléments à animer
            document.querySelectorAll('.product-swiper-card, .stat-item, .trust-item').forEach(item => {
                observer.observe(item);
            });
        }

        // Initialiser au chargement
        document.addEventListener('DOMContentLoaded', function() {
            updateCartCount();

            // Initialiser les animations d'entrée
            animateOnScroll();

            // Initialiser le Swiper
            const featuredSwiper = new Swiper('.featured-products-swiper', {
                slidesPerView: 1,
                spaceBetween: 20,
                loop: true,
                autoplay: {
                    delay: 4000,
                    disableOnInteraction: false,
                },
                pagination: {
                    el: '.swiper-pagination',
                    clickable: true,
                },
                navigation: {
                    nextEl: '.swiper-next-featured',
                    prevEl: '.swiper-prev-featured',
                },
                breakpoints: {
                    576: {
                        slidesPerView: 2,
                        spaceBetween: 20,
                    },
                    768: {
                        slidesPerView: 3,
                        spaceBetween: 20,
                    },
                    992: {
                        slidesPerView: 4,
                        spaceBetween: 20,
                    },
                    1200: {
                        slidesPerView: 5,
                        spaceBetween: 20,
                    },
                },
                on: {
                    init: function () {
                        // Animation d'entrée des slides
                        setTimeout(() => {
                            document.querySelectorAll('.product-swiper-card').forEach((card, index) => {
                                setTimeout(() => {
                                    card.style.opacity = '1';
                                    card.style.transform = 'translateY(0)';
                                }, index * 100);
                            });
                        }, 100);
                    },
                }
            });

            // Animation d'entrée des cartes
            document.querySelectorAll('.product-swiper-card').forEach(card => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'all 0.5s ease';
            });
        });
    </script>
</body>
</html>