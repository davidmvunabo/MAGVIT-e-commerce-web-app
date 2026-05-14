<?php
require_once 'functions.php';
requireLogin();

// Vérifier que l'utilisateur est admin ou pharmacien
if (!hasRole('admin') && !hasRole('pharmacist')) {
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id']) && isset($_POST['livreur_id'])) {
    $pdo = getDB();
    $orderId = intval($_POST['order_id']);
    $livreurId = intval($_POST['livreur_id']);

    try {
        // Vérifier que la commande existe et est en préparation
        $stmt = $pdo->prepare("SELECT id FROM commandes_client WHERE id = ? AND statut = 'en_preparation'");
        $stmt->execute([$orderId]);
        $commande = $stmt->fetch();

        if (!$commande) {
            echo json_encode(['success' => false, 'message' => 'Commande non trouvée ou déjà assignée']);
            exit;
        }

        // Vérifier que le livreur existe et est disponible
        $stmt = $pdo->prepare("SELECT id FROM livreurs WHERE id = ? AND statut = 'disponible'");
        $stmt->execute([$livreurId]);
        $livreur = $stmt->fetch();

        if (!$livreur) {
            echo json_encode(['success' => false, 'message' => 'Livreur non disponible']);
            exit;
        }

        // Vérifier que le livreur n'a pas déjà une livraison en cours ou assignée
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM livraison WHERE livreur_id = ? AND statut IN ('en_cours', 'en_attente')");
        $stmt->execute([$livreurId]);
        $livraisonExistante = $stmt->fetch()['count'];

        if ($livraisonExistante > 0) {
            echo json_encode(['success' => false, 'message' => 'Ce livreur a déjà une livraison assignée ou en cours']);
            exit;
        }

        // Assigner le livreur à la livraison
        $stmt = $pdo->prepare("UPDATE livraison SET livreur_id = ? WHERE commande_id = ?");
        $stmt->execute([$livreurId, $orderId]);

        // Mettre à jour le statut du livreur
        $stmt = $pdo->prepare("UPDATE livreurs SET statut = 'en_livraison' WHERE id = ?");
        $stmt->execute([$livreurId]);

        echo json_encode(['success' => true, 'message' => 'Livreur assigné avec succès']);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'assignation: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Paramètres manquants']);
}
?>