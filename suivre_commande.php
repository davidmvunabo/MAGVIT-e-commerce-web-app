<?php
session_start();
require_once 'config.php';

$order = null;
$error = null;

if (isset($_GET['id'])) {
    $orderId = (int)$_GET['id'];

    // Récupérer les détails de la commande
    $stmt = $pdo->prepare("
        SELECT c.*, l.statut as statut_livraison, l.date_livraison_estimee, l.date_livraison_reelle
        FROM commandes_client c
        LEFT JOIN livraison l ON c.id = l.commande_id
        WHERE c.id = ?
    ");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        $error = "Commande non trouvée.";
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'])) {
    $orderId = (int)$_POST['order_id'];
    header("Location: suivre_commande.php?id=$orderId");
    exit;
}

// Fonction pour obtenir le statut en français
function getStatusText($status) {
    $statuses = [
        'en_attente' => 'En attente de traitement',
        'confirmee' => 'Commande confirmée',
        'en_preparation' => 'En préparation',
        'en_livraison' => 'En cours de livraison',
        'livree' => 'Livrée',
        'annulee' => 'Annulée'
    ];
    return $statuses[$status] ?? $status;
}

function getLivraisonStatusText($status) {
    $statuses = [
        'en_attente' => 'En attente',
        'en_cours' => 'En cours',
        'livree' => 'Livrée'
    ];
    return $statuses[$status] ?? $status;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suivre ma commande - MAGVIT</title>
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
            <div class="col-lg-8">
                <h1 class="text-center mb-4">Suivre ma commande</h1>

                <?php if (!$order && !isset($_GET['id'])): ?>
                    <!-- Formulaire de recherche -->
                    <div class="card">
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="order_id" class="form-label">Numéro de commande</label>
                                    <input type="number" class="form-control" id="order_id" name="order_id"
                                           placeholder="Entrez votre numéro de commande" required>
                                </div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search"></i> Suivre ma commande
                                </button>
                            </form>
                        </div>
                    </div>
                <?php elseif ($error): ?>
                    <div class="alert alert-danger text-center">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                    </div>
                    <div class="text-center">
                        <a href="suivre_commande.php" class="btn btn-primary">Réessayer</a>
                    </div>
                <?php elseif ($order): ?>
                    <!-- Détails de la commande -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5><i class="fas fa-receipt"></i> Commande #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Informations client</h6>
                                    <p><strong>Nom:</strong> <?php echo htmlspecialchars($order['client_nom'] . ' ' . $order['client_prenom']); ?></p>
                                    <p><strong>Email:</strong> <?php echo htmlspecialchars($order['client_email']); ?></p>
                                    <p><strong>Téléphone:</strong> <?php echo htmlspecialchars($order['client_telephone']); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Adresse de livraison</h6>
                                    <p><?php echo nl2br(htmlspecialchars($order['adresse_livraison'])); ?></p>
                                </div>
                            </div>
                            <hr>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Date de commande:</strong> <?php echo date('d/m/Y H:i', strtotime($order['date_commande'])); ?></p>
                                    <p><strong>Total:</strong> <?php echo number_format($order['total'], 2); ?> USD</p>
                                    <p><strong>Mode de paiement:</strong>
                                        <?php if ($order['mode_paiement'] === 'maintenant'): ?>
                                            <span class="badge bg-success">Paiement immédiat</span>
                                        <?php else: ?>
                                            <span class="badge bg-info">Paiement à la livraison</span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Statut de la commande:</strong>
                                        <span class="badge bg-<?php
                                            echo $order['statut'] === 'livree' ? 'success' :
                                                 ($order['statut'] === 'annulee' ? 'danger' : 'warning');
                                        ?>">
                                            <?php echo getStatusText($order['statut']); ?>
                                        </span>
                                    </p>
                                    <p><strong>Statut de livraison:</strong>
                                        <span class="badge bg-<?php echo $order['statut_livraison'] === 'livree' ? 'success' : 'secondary'; ?>">
                                            <?php echo getLivraisonStatusText($order['statut_livraison']); ?>
                                        </span>
                                    </p>

                                    <?php if ($order['statut_livraison'] === 'en_cours' && !empty($order['position_token'])): ?>
                                        <div class="alert alert-info">
                                            <h6><i class="fas fa-map-marker-alt text-primary"></i> Suivi en temps réel</h6>
                                            <p class="mb-2">Partagez votre position pour aider votre livreur à vous trouver plus facilement.</p>
                                            <div class="d-flex gap-2">
                                                <a href="share_position.php?token=<?php echo htmlspecialchars($order['position_token']); ?>"
                                                   class="btn btn-primary btn-sm" target="_blank">
                                                    <i class="fas fa-share-alt me-1"></i> Partager ma position
                                                </a>
                                                <a href="update_position.php?token=<?php echo htmlspecialchars($order['position_token']); ?>"
                                                   class="btn btn-outline-primary btn-sm" target="_blank">
                                                    <i class="fas fa-edit me-1"></i> Mettre à jour ma position
                                                </a>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($order['date_livraison_estimee']): ?>
                                        <p><strong>Livraison estimée:</strong> <?php echo date('d/m/Y', strtotime($order['date_livraison_estimee'])); ?></p>
                                    <?php endif; ?>
                                    <?php if ($order['date_livraison_reelle']): ?>
                                        <p><strong>Livrée le:</strong> <?php echo date('d/m/Y H:i', strtotime($order['date_livraison_reelle'])); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Produits commandés -->
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-box"></i> Produits commandés</h5>
                        </div>
                        <div class="card-body">
                            <?php
                            $detailsStmt = $pdo->prepare("
                                SELECT dc.*, m.nom, m.dosage
                                FROM details_commande dc
                                JOIN medicaments m ON dc.medicament_id = m.id
                                WHERE dc.commande_id = ?
                            ");
                            $detailsStmt->execute([$order['id']]);
                            $details = $detailsStmt->fetchAll();
                            ?>

                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Produit</th>
                                            <th>Quantité</th>
                                            <th>Prix unitaire</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($details as $detail): ?>
                                            <tr>
                                                <td>
                                                    <?php echo htmlspecialchars($detail['nom']); ?>
                                                    <?php if ($detail['dosage']): ?>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars($detail['dosage']); ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo $detail['quantite']; ?></td>
                                                <td><?php echo number_format($detail['prix_unitaire'], 2); ?> USD</td>
                                                <td><?php echo number_format($detail['prix_unitaire'] * $detail['quantite'], 2); ?> USD</td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th colspan="3" class="text-end">Total:</th>
                                            <th><?php echo number_format($order['total'], 2); ?> USD</th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="text-center mt-4">
                        <a href="index.php" class="btn btn-primary">Retour à l'accueil</a>
                        <a href="suivre_commande.php" class="btn btn-outline-secondary ms-2">Nouvelle recherche</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>