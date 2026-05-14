<?php
session_start();
require_once 'functions.php';

// Vérifier si c'est un livreur connecté
if (!isset($_SESSION['livreur_id'])) {
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé - Session livreur requise']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'])) {
    $pdo = getDB();
    $orderId = intval($_POST['order_id']);
    $livreurId = $_SESSION['livreur_id'];

    try {
        // Démarrer une transaction
        $pdo->beginTransaction();

        // Vérifier que la commande existe et est en préparation
        $stmt = $pdo->prepare("SELECT id, statut FROM commandes_client WHERE id = ?");
        $stmt->execute([$orderId]);
        $commande = $stmt->fetch();

        if (!$commande) {
            throw new Exception('Commande non trouvée');
        }

        if ($commande['statut'] !== 'en_preparation') {
            throw new Exception('Cette commande n\'est pas en attente de livraison');
        }

        // Vérifier que cette livraison est bien assignée à ce livreur
        $stmt = $pdo->prepare("
            SELECT lv.id FROM livraison lv
            WHERE lv.commande_id = ? AND lv.livreur_id = ?
        ");
        $stmt->execute([$orderId, $livreurId]);
        $livraison = $stmt->fetch();

        if (!$livraison) {
            throw new Exception('Cette livraison ne vous est pas assignée ou n\'existe pas');
        }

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