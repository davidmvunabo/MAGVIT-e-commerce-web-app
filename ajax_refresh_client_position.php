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
        // Récupérer la position actuelle du client
        $stmt = $pdo->prepare("
            SELECT position_client_lat, position_client_lng, position_client_timestamp
            FROM commandes_client
            WHERE id = ?
        ");
        $stmt->execute([$orderId]);
        $position = $stmt->fetch();

        if ($position && $position['position_client_lat'] && $position['position_client_lng']) {
            echo json_encode([
                'success' => true,
                'position' => [
                    'lat' => floatval($position['position_client_lat']),
                    'lng' => floatval($position['position_client_lng']),
                    'timestamp' => $position['position_client_timestamp']
                ]
            ]);
        } else {
            echo json_encode([
                'success' => true,
                'position' => null,
                'message' => 'Aucune position client disponible'
            ]);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur lors de la récupération: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Paramètres manquants']);
}
?>