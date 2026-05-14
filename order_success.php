<?php
session_start();

if (!isset($_SESSION['order_success'])) {
    header('Location: index.php');
    exit;
}

$orderId = $_SESSION['order_success'];
unset($_SESSION['order_success']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Commande confirmée - MAGVIT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-light">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-shopping-bag"></i> MAGVIT
            </a>
        </div>
    </nav>

    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="text-center mb-5">
                    <i class="fas fa-check-circle fa-5x text-success mb-3"></i>
                    <h1 class="display-4 text-success">Commande confirmée !</h1>
                    <p class="lead">Votre commande a été enregistrée avec succès.</p>
                </div>

                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-receipt"></i> Détails de la commande</h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <strong>Numéro de commande:</strong> #<?php echo str_pad($orderId, 6, '0', STR_PAD_LEFT); ?>
                        </div>

                        <h6>Que se passe-t-il ensuite ?</h6>
                        <ul class="list-unstyled">
                            <li class="mb-2">
                                <i class="fas fa-envelope text-primary me-2"></i>
                                Vous avez reçu un email de confirmation avec tous les détails.
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-clock text-warning me-2"></i>
                                Notre équipe va traiter votre commande dans les plus brefs délais.
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-truck text-info me-2"></i>
                                Vous serez contacté pour organiser la livraison.
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-map-marker-alt text-success me-2"></i>
                                Suivez l'état de votre commande sur cette page.
                            </li>
                        </ul>

                        <div class="mt-4">
                            <a href="suivre_commande.php?id=<?php echo $orderId; ?>" class="btn btn-primary me-2">
                                <i class="fas fa-search"></i> Suivre ma commande
                            </a>
                            <a href="index.php" class="btn btn-outline-secondary">
                                <i class="fas fa-home"></i> Retour à l'accueil
                            </a>
                        </div>
                    </div>
                </div>

                <div class="alert alert-warning mt-4">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Important:</strong> Conservez votre numéro de commande pour toute question.
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>