<?php
session_start();
require_once 'config.php';

// Rediriger si panier vide
if (!isset($_SESSION['panier']) || empty($_SESSION['panier'])) {
    header('Location: panier.php');
    exit;
}

// Calculer le total comme dans panier.php
function calculerTotal($panier, $pdo) {
    $total = 0;
    if (!empty($panier)) {
        $ids = array_keys($panier);
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $pdo->prepare("SELECT id, prix_detail FROM medicaments WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $products = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        foreach ($panier as $id => $qty) {
            if (isset($products[$id])) {
                $total += $products[$id] * $qty;
            }
        }
    }
    return $total;
}

$panier = $_SESSION['panier'];
$sousTotal = calculerTotal($panier, $pdo); // Total des produits uniquement
$fraisLivraison = 1.5; // Frais de livraison fixes
$total = $sousTotal + $fraisLivraison; // Total final avec livraison

// Récupérer les méthodes de paiement actives
$stmt = $pdo->prepare("SELECT * FROM config_paiement WHERE actif = 1 ORDER BY type, nom");
$stmt->execute();
$paymentMethods = $stmt->fetchAll();

// Récupérer les détails des produits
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
    <title>Commander - MAGVIT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .payment-option {
            border: 2px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .payment-option.selected {
            border-color: #FF8C00;
            background-color: #fff8f0;
        }
        .payment-details {
            display: none;
            margin-top: 15px;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-light">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-shopping-bag"></i> MAGVIT
            </a>
            <div class="d-flex">
                <a href="panier.php" class="btn btn-outline-primary">
                    <i class="fas fa-shopping-cart"></i> Panier (<?php echo count($panier); ?>)
                </a>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <div class="row">
            <div class="col-lg-8">
                <h1 class="mb-4">Finaliser votre commande</h1>

                <form id="checkout-form" method="POST" action="process_order.php" enctype="multipart/form-data">
                    <!-- Informations client -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5><i class="fas fa-user"></i> Informations personnelles</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="nom" class="form-label">Nom *</label>
                                    <input type="text" class="form-control" id="nom" name="nom" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="prenom" class="form-label">Prénom *</label>
                                    <input type="text" class="form-control" id="prenom" name="prenom" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                            <div class="mb-3">
                                <label for="telephone" class="form-label">Téléphone *</label>
                                <input type="tel" class="form-control" id="telephone" name="telephone" required>
                            </div>
                        <div class="mb-3">
                            <label for="adresse" class="form-label">Adresse de livraison *</label>
                            <textarea class="form-control" id="adresse" name="adresse" rows="3" required></textarea>
                            <small class="text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                Indiquez une adresse précise pour faciliter votre livraison
                            </small>
                        </div>

                        <!-- Géolocalisation -->
                        <div class="mb-3">
                            <div class="d-flex align-items-center justify-content-between">
                                <label class="form-label mb-0">
                                    <i class="fas fa-map-marker-alt text-primary me-2"></i>
                                    Position GPS pour livraison précise
                                </label>
                                <button type="button" id="getLocationBtn" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-crosshairs me-1"></i> Localiser automatiquement
                                </button>
                            </div>
                            <div id="locationStatus" class="mt-2 small text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                Cliquez sur "Localiser automatiquement" pour partager votre position exacte avec votre livreur.
                                Cela permettra une livraison plus rapide et précise.
                            </div>

                            <div class="alert alert-info mt-2 py-2 small">
                                <i class="fas fa-lightbulb me-1"></i>
                                <strong>Conseil:</strong> Activez votre GPS pour une livraison optimale.
                                Votre livreur pourra vous localiser précisément grâce à votre position.
                            </div>
                            <input type="hidden" id="clientLatitude" name="client_latitude">
                            <input type="hidden" id="clientLongitude" name="client_longitude">
                        </div>
                        </div>
                    </div>

                    <!-- Mode de paiement -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5><i class="fas fa-credit-card"></i> Mode de paiement</h5>
                        </div>
                        <div class="card-body">
                            <div class="payment-option" data-payment="maintenant" <?php echo empty($paymentMethods) ? 'style="display: none;"' : ''; ?>>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="mode_paiement" id="pay_now" value="maintenant"
                                           <?php echo empty($paymentMethods) ? 'disabled' : 'required'; ?>>
                                    <label class="form-check-label fw-bold" for="pay_now">
                                        Payer maintenant
                                    </label>
                                </div>
                                <small class="text-muted">Effectuez le paiement avant la livraison</small>
                                <?php if (empty($paymentMethods)): ?>
                                    <div class="text-danger small">Aucune méthode de paiement configurée</div>
                                <?php endif; ?>
                            </div>

                            <div class="payment-option" data-payment="livraison">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="mode_paiement" id="pay_delivery" value="livraison" required>
                                    <label class="form-check-label fw-bold" for="pay_delivery">
                                        Payer à la livraison
                                    </label>
                                </div>
                                <small class="text-muted">Payez en espèces lors de la réception</small>
                            </div>

                            <!-- Détails paiement maintenant -->
                            <div class="payment-details" id="payment-now-details">
                                <h6>Informations de paiement</h6>
                                <?php if (!empty($paymentMethods)): ?>
                                    <div class="mb-3">
                                        <label class="form-label">Choisissez une méthode de paiement</label>
                                        <select class="form-select" name="methode_paiement_id" id="methode_paiement" required>
                                            <option value="">Sélectionnez une méthode</option>
                                            <?php foreach ($paymentMethods as $method): ?>
                                                <option value="<?php echo $method['id']; ?>">
                                                    <?php echo htmlspecialchars($method['nom']); ?> - <?php echo htmlspecialchars($method['numero']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div id="payment-info">
                                        <!-- Informations détaillées affichées ici -->
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        Aucune méthode de paiement n'est actuellement configurée. Veuillez contacter l'administrateur.
                                    </div>
                                <?php endif; ?>
                                <div class="mb-3">
                                    <label for="preuve_paiement" class="form-label">Preuve de paiement *</label>
                                    <input type="file" class="form-control" id="preuve_paiement" name="preuve_paiement"
                                           accept="image/*,.pdf" required>
                                    <small class="text-muted">Formats acceptés: JPG, PNG, PDF</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Notes -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5><i class="fas fa-sticky-note"></i> Notes supplémentaires</h5>
                        </div>
                        <div class="card-body">
                            <textarea class="form-control" name="notes" rows="3" placeholder="Instructions spéciales pour la livraison..."></textarea>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Résumé commande -->
            <div class="col-lg-4">
                <div class="card sticky-top">
                    <div class="card-header">
                        <h5>Résumé de la commande</h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($products as $product): ?>
                            <div class="d-flex justify-content-between mb-2">
                                <span><?php echo htmlspecialchars($product['nom']); ?> (x<?php echo $panier[$product['id']]; ?>)</span>
                                <span><?php echo number_format($product['prix_detail'] * $panier[$product['id']], 2); ?> USD</span>
                            </div>
                        <?php endforeach; ?>
                        <hr>
                        <div class="d-flex justify-content-between">
                            <span>Sous-total:</span>
                            <span><?php echo number_format($sousTotal, 2); ?> USD</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Frais de livraison:</span>
                            <span><?php echo number_format(1.5, 2); ?> USD</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold">
                            <span>Total:</span>
                            <span><?php echo number_format($total, 2); ?> USD</span>
                        </div>
                        <button type="submit" form="checkout-form" class="btn btn-success w-100 mt-3">
                            <i class="fas fa-check"></i> Confirmer la commande
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Stocker les méthodes de paiement pour JavaScript
        const paymentMethods = <?php echo json_encode($paymentMethods); ?>;

        // Gestion des options de paiement
        document.querySelectorAll('.payment-option').forEach(option => {
            option.addEventListener('click', function() {
                const radio = this.querySelector('input[type="radio"]');
                radio.checked = true;

                // Masquer tous les détails
                document.querySelectorAll('.payment-details').forEach(detail => {
                    detail.style.display = 'none';
                });

                // Afficher les détails du paiement sélectionné
                const paymentType = this.dataset.payment;
                if (paymentType === 'maintenant') {
                    document.getElementById('payment-now-details').style.display = 'block';
                    document.getElementById('preuve_paiement').required = true;
                } else {
                    document.getElementById('preuve_paiement').required = false;
                }

                // Mettre à jour les styles
                document.querySelectorAll('.payment-option').forEach(opt => {
                    opt.classList.remove('selected');
                });
                this.classList.add('selected');
            });
        });

        // Gestion de la géolocalisation
        document.getElementById('getLocationBtn').addEventListener('click', function() {
            const btn = this;
            const statusDiv = document.getElementById('locationStatus');
            const latInput = document.getElementById('clientLatitude');
            const lngInput = document.getElementById('clientLongitude');

            // Désactiver le bouton et afficher le chargement
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Localisation...';
            statusDiv.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Recherche de votre position GPS...';
            statusDiv.className = 'mt-2 small text-primary';

            if ("geolocation" in navigator) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        const latitude = position.coords.latitude;
                        const longitude = position.coords.longitude;
                        const accuracy = position.coords.accuracy;

                        // Stocker les coordonnées
                        latInput.value = latitude;
                        lngInput.value = longitude;

                        // Mettre à jour l'interface
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fas fa-check text-success me-1"></i> Position capturée';
                        btn.classList.remove('btn-outline-primary');
                        btn.classList.add('btn-success');

                        statusDiv.innerHTML = `
                            <i class="fas fa-check-circle text-success me-1"></i>
                            Position capturée avec précision de ${Math.round(accuracy)}m
                            <br><small class="text-muted">Coordonnées: ${latitude.toFixed(6)}, ${longitude.toFixed(6)}</small>
                        `;
                        statusDiv.className = 'mt-2 small text-success';

                        // Animation de succès
                        btn.style.animation = 'pulse 0.5s ease-in-out';
                    },
                    function(error) {
                        let errorMessage = '';

                        switch(error.code) {
                            case error.PERMISSION_DENIED:
                                errorMessage = '<i class="fas fa-exclamation-triangle text-danger me-1"></i> Permission GPS refusée. Veuillez autoriser l\'accès à votre position dans les paramètres de votre navigateur.';
                                break;
                            case error.POSITION_UNAVAILABLE:
                                errorMessage = '<i class="fas fa-exclamation-triangle text-warning me-1"></i> Position indisponible. Vérifiez votre connexion GPS.';
                                break;
                            case error.TIMEOUT:
                                errorMessage = '<i class="fas fa-exclamation-triangle text-warning me-1"></i> Délai dépassé. Réessayez.';
                                break;
                            default:
                                errorMessage = '<i class="fas fa-exclamation-triangle text-danger me-1"></i> Erreur inconnue de géolocalisation.';
                                break;
                        }

                        statusDiv.innerHTML = errorMessage;
                        statusDiv.className = 'mt-2 small text-danger';

                        // Réactiver le bouton
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fas fa-crosshairs me-1"></i> Réessayer';
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 15000,
                        maximumAge: 300000 // 5 minutes
                    }
                );
            } else {
                statusDiv.innerHTML = '<i class="fas fa-exclamation-triangle text-danger me-1"></i> Géolocalisation non supportée par votre navigateur.';
                statusDiv.className = 'mt-2 small text-danger';
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-crosshairs me-1"></i> Localiser automatiquement';
            }
        });

        // Gestion du changement de méthode de paiement
        document.getElementById('methode_paiement').addEventListener('change', function() {
            const selectedId = this.value;
            const paymentInfo = document.getElementById('payment-info');

            if (selectedId) {
                const method = paymentMethods.find(m => m.id == selectedId);
                if (method) {
                    paymentInfo.innerHTML = `
                        <div class="alert alert-info">
                            <h6>${method.nom}</h6>
                            <p><strong>Numéro:</strong> <code>${method.numero}</code></p>
                            ${method.description ? `<p>${method.description}</p>` : ''}
                            <p><em>Effectuez le paiement et joignez la preuve ci-dessous.</em></p>
                        </div>
                    `;
                }
            } else {
                paymentInfo.innerHTML = '';
            }
        });

        // Validation avant soumission du formulaire
        document.getElementById('checkout-form').addEventListener('submit', function(e) {
            const latInput = document.getElementById('clientLatitude');
            const lngInput = document.getElementById('clientLongitude');
            const locationStatus = document.getElementById('locationStatus');

            // Vérifier si la position GPS a été capturée
            if (!latInput.value || !lngInput.value) {
                e.preventDefault();

                // Afficher une alerte
                const alertDiv = document.createElement('div');
                alertDiv.className = 'alert alert-warning alert-dismissible fade show mt-2';
                alertDiv.innerHTML = `
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Position GPS recommandée:</strong> Pour une livraison plus précise et rapide,
                    nous vous recommandons de partager votre position GPS en cliquant sur "Localiser automatiquement".
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                `;

                locationStatus.parentNode.insertBefore(alertDiv, locationStatus.nextSibling);

                // Faire défiler vers la section GPS
                document.getElementById('getLocationBtn').scrollIntoView({ behavior: 'smooth' });

                // Attendre un peu puis permettre quand même la soumission
                setTimeout(() => {
                    // Supprimer l'alerte d'avertissement et permettre la soumission
                    alertDiv.remove();
                }, 3000);

                return false;
            }
        });
    </script>
</body>
</html>