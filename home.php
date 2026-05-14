<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacie Vétérinaire - Ets. la grace | AGROVET</title>
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <link rel="icon" type="image/png" href="favicon.png">
    <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png">
    <link rel="manifest" href="site.webmanifest">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-green: #1B7F37;
            --primary-blue: #0056B3;
            --dark-color: #1a1a1a;
            --light-bg: #f8fafc;
            --white: #ffffff;
            --border-color: #e2e8f0;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-bg);
            color: var(--dark-color);
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-blue) 100%);
            color: var(--white);
            padding: 80px 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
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
            background: url('data:image/svg+xml,<svg width="100" height="100" xmlns="http://www.w3.org/2000/svg"><defs><pattern id="grid" width="100" height="100" patternUnits="userSpaceOnUse"><path d="M 100 0 L 0 0 0 100" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="1"/></pattern></defs><rect width="100%" height="100%" fill="url(%23grid)"/></svg>');
            opacity: 0.3;
        }
        
        .hero-content {
            position: relative;
            z-index: 1;
            animation: fadeInUp 1s ease-out;
        }
        
        .hero-title {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        
        .hero-subtitle {
            font-size: 1.5rem;
            margin-bottom: 40px;
            opacity: 0.9;
        }
        
        .hero-buttons {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .btn-primary-custom {
            background: var(--white);
            color: var(--primary-green);
            border: none;
            padding: 15px 30px;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary-custom:hover {
            background: var(--primary-green);
            color: var(--white);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }
        
        .btn-secondary-custom {
            background: transparent;
            color: var(--white);
            border: 2px solid var(--white);
            padding: 15px 30px;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-secondary-custom:hover {
            background: var(--white);
            color: var(--primary-green);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }
        
        .features-section {
            padding: 100px 0;
            background: var(--white);
        }
        
        .feature-card {
            background: var(--white);
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            padding: 40px;
            text-align: center;
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
        }
        
        .feature-icon {
            font-size: 4rem;
            color: var(--primary-green);
            margin-bottom: 20px;
        }
        
        .feature-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 15px;
            color: var(--dark-color);
        }
        
        .feature-description {
            font-size: 1rem;
            color: #6c757d;
            line-height: 1.6;
        }
        
        .about-section {
            padding: 100px 0;
            background: var(--light-bg);
        }
        
        .about-content {
            background: var(--white);
            border-radius: 12px;
            padding: 60px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        
        .about-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 30px;
            color: var(--primary-green);
            border-bottom: 3px solid var(--primary-green);
            padding-bottom: 15px;
            display: inline-block;
        }
        
        .about-description {
            font-size: 1.1rem;
            line-height: 1.8;
            color: #6c757d;
            margin-bottom: 30px;
        }
        
        .footer {
            background: var(--dark-color);
            color: var(--white);
            padding: 60px 0;
        }
        
        .footer-content {
            text-align: center;
        }
        
        .footer-logo {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 20px;
            color: var(--primary-green);
        }
        
        .footer-links {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .footer-link {
            color: var(--white);
            text-decoration: none;
            transition: color 0.3s ease;
            font-size: 1.1rem;
        }
        
        .footer-link:hover {
            color: var(--primary-green);
        }
        
        .footer-social {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .social-icon {
            color: var(--white);
            font-size: 1.5rem;
            transition: all 0.3s ease;
        }
        
        .social-icon:hover {
            color: var(--primary-green);
            transform: translateY(-3px);
        }
        
        .footer-bottom {
            border-top: 1px solid rgba(255,255,255,0.1);
            padding-top: 30px;
            margin-top: 30px;
            color: #6c757d;
            font-size: 0.9rem;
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
        
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }
            
            .hero-subtitle {
                font-size: 1.2rem;
            }
            
            .hero-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .feature-card {
                padding: 30px;
            }
            
            .about-content {
                padding: 40px;
            }
            
            .about-title {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 hero-content">
                    <h1 class="hero-title">
                        <i class="fas fa-pills me-3"></i>
                        Ets. la grace | AGROVET
                    </h1>
                    <p class="hero-subtitle">
                        Votre partenaire de confiance pour la santé animale
                    </p>
                    <p class="hero-subtitle">
                        Gestion professionnelle de votre pharmacie vétérinaire
                    </p>
                    <div class="hero-buttons">
                        <a href="login.php" class="btn-primary-custom">
                            <i class="fas fa-sign-in-alt me-2"></i>
                            Se connecter
                        </a>
                        <a href="register.php" class="btn-secondary-custom">
                            <i class="fas fa-user-plus me-2"></i>
                            Créer un compte
                        </a>
                    </div>
                </div>
                <div class="col-lg-6 d-none d-lg-block">
                    <div class="hero-image">
                        <img src="logo.jpeg" alt="Pharmacie Vétérinaire" class="img-fluid rounded-3 shadow-lg" style="max-height: 500px;">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features-section">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center mb-5">
                    <h2 class="about-title">Nos Services</h2>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-box"></i>
                        </div>
                        <h3 class="feature-title">Gestion de Stock</h3>
                        <p class="feature-description">
                            Suivez en temps réel les stocks de vos produits vétérinaires. Gérez les entrées, les sorties et les alertes de stock.
                        </p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-cash-register"></i>
                        </div>
                        <h3 class="feature-title">Caisse Electronique</h3>
                        <p class="feature-description">
                            Facturez vos clients avec une interface simple et intuitive. Générez des reçu PDF automatiquement.
                        </p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h3 class="feature-title">Rapports Analytics</h3>
                        <p class="feature-description">
                            Analysez vos ventes, votre chiffre d'affaires et vos performances avec des rapports détaillés.
                        </p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-exchange-alt"></i>
                        </div>
                        <h3 class="feature-title">Mouvements Stock</h3>
                        <p class="feature-description">
                            Enregistrez tous les mouvements de stock (réapprovisionnements, retours, ajustements).
                        </p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <h3 class="feature-title">Administration</h3>
                        <p class="feature-description">
                            Gérez les utilisateurs et validez les comptes avec un tableau de bord administrateur complet.
                        </p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h3 class="feature-title">Sécurité Avancée</h3>
                        <p class="feature-description">
                            Accès sécurisé avec gestion des rôles et des permissions pour chaque utilisateur.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section class="about-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <div class="about-content">
                        <h2 class="about-title">À Propos de Nous</h2>
                        <p class="about-description">
                            Ets. la grace | AGROVET est votre partenaire de confiance dans la gestion de pharmacie vétérinaire moderne.
                            Nous avons conçu une application web complète pour répondre à tous les besoins de votre entreprise.
                        </p>
                        <p class="about-description">
                            Que vous soyez un pharmacien vétérinaire, un technicien ou un administrateur, notre solution vous simplifie
                            la vie avec des outils puissants et une interface conviviale.
                        </p>
                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <h4 class="feature-title">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    Téléchargement gratuit
                                </h4>
                                <p class="feature-description">
                                    Installez et utilisez notre application gratuitement. Aucun coût caché.
                                </p>
                            </div>
                            <div class="col-md-6 mb-4">
                                <h4 class="feature-title">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    Support 24/7
                                </h4>
                                <p class="feature-description">
                                    Notre équipe est disponible pour vous aider à toute heure.
                                </p>
                            </div>
                            <div class="col-md-6 mb-4">
                                <h4 class="feature-title">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    Mise à jour régulière
                                </h4>
                                <p class="feature-description">
                                    Nouvelles fonctionnalités ajoutées régulièrement.
                                </p>
                            </div>
                            <div class="col-md-6 mb-4">
                                <h4 class="feature-title">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    Données sécurisées
                                </h4>
                                <p class="feature-description">
                                    Vos données sont sécurisées et sauvegardées automatiquement.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-logo">
                    <i class="fas fa-pills me-2"></i>
                    Ets. la grace | AGROVET
                </div>
                <div class="footer-links">
                    <a href="#" class="footer-link">Accueil</a>
                    <a href="#" class="footer-link">Services</a>
                    <a href="#" class="footer-link">À propos</a>
                    <a href="#" class="footer-link">Contact</a>
                </div>
                <div class="footer-social">
                    <a href="#" class="social-icon">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="#" class="social-icon">
                        <i class="fab fa-twitter"></i>
                    </a>
                    <a href="#" class="social-icon">
                        <i class="fab fa-linkedin-in"></i>
                    </a>
                    <a href="#" class="social-icon">
                        <i class="fab fa-instagram"></i>
                    </a>
                </div>
                <div class="footer-bottom">
                    <p>&copy; 2026 Ets. la grace | AGROVET. Tous droits réservés.</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>

        // Animate elements on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.animation = 'fadeInUp 0.8s ease-out forwards';
                }
            });
        }, observerOptions);

        // Observe all feature cards and about section
        document.querySelectorAll('.feature-card, .about-content').forEach(el => {
            el.style.opacity = '0';
            observer.observe(el);
        });
    </script>
</body>
</html>
