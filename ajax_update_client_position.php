<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['token']) && isset($_POST['latitude']) && isset($_POST['longitude'])) {
    require_once 'config.php';
    $pdo = getDB();

    $token = trim($_POST['token']);
    $latitude = floatval($_POST['latitude']);
    $longitude = floatval($_POST['longitude']);

    try {
        // Mettre à jour la position du client
        $stmt = $pdo->prepare("
            UPDATE commandes_client
            SET position_client_lat = ?, position_client_lng = ?, position_client_timestamp = NOW()
            WHERE position_token = ? AND statut IN ('en_preparation', 'en_livraison')
        ");
        $stmt->execute([$latitude, $longitude, $token]);

        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Position mise à jour']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Token invalide ou commande terminée']);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur lors de la mise à jour: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Paramètres manquants']);
}
?>