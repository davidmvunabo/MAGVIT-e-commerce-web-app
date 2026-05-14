<?php
require_once 'functions.php';
requireLogin();

// Vérifier que l'utilisateur est admin ou pharmacien (livreur)
if (!hasRole('admin') && !hasRole('pharmacist')) {
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['latitude']) && isset($_POST['longitude'])) {
    $pdo = getDB();
    $latitude = floatval($_POST['latitude']);
    $longitude = floatval($_POST['longitude']);
    $userId = $_SESSION['user_id'];

    try {
        // Mettre à jour la position du livreur actuel
        $stmt = $pdo->prepare("UPDATE livreurs SET latitude = ?, longitude = ?, derniere_mise_a_jour = NOW() WHERE id = ?");
        $stmt->execute([$latitude, $longitude, $userId]);

        echo json_encode(['success' => true, 'message' => 'Position mise à jour']);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur lors de la mise à jour: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Paramètres manquants']);
}
?>