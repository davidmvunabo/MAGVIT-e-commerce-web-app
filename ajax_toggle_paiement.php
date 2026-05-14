<?php
require_once 'functions.php';
requireLogin();
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']) && isset($_POST['actif'])) {
    $pdo = getDB();
    $id = (int)$_POST['id'];
    $actif = (int)$_POST['actif'];

    try {
        $stmt = $pdo->prepare("UPDATE config_paiement SET actif = ? WHERE id = ?");
        $stmt->execute([$actif, $id]);

        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Paramètres manquants']);
}
?>