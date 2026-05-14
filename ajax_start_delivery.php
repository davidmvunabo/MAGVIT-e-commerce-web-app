<?php
require_once 'functions.php';
requireLogin();

// Vérifier que l'utilisateur est admin ou pharmacien
if (!hasRole('admin') && !hasRole('pharmacist')) {
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'])) {
    $pdo = getDB();
    $orderId = intval($_POST['order_id']);

    try {
        // Démarrer une transaction
        $pdo->beginTransaction();

        // Mettre à jour le statut de la commande
        $stmt = $pdo->prepare("UPDATE commandes_client SET statut = 'en_livraison' WHERE id = ?");
        $stmt->execute([$orderId]);

        // Mettre à jour le statut de la livraison
        $stmt = $pdo->prepare("UPDATE livraison SET statut = 'en_cours' WHERE commande_id = ?");
        $stmt->execute([$orderId]);

        // Valider la transaction
        $pdo->commit();

        echo json_encode(['success' => true, 'message' => 'Livraison démarrée avec succès']);

    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Erreur lors du démarrage de la livraison: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Paramètres manquants']);
}
?>