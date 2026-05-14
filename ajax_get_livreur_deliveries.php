<?php
session_start();
require_once 'functions.php';

// Vérifier si le livreur est connecté
if (!isset($_SESSION['livreur_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

$pdo = getDB();

// Récupérer les livraisons du livreur
$stmt = $pdo->prepare("
    SELECT c.*, l.statut as statut_livraison
    FROM commandes_client c
    LEFT JOIN livraison lv ON c.id = lv.commande_id
    WHERE lv.livreur_id = ? AND c.statut IN ('en_preparation', 'en_livraison')
    ORDER BY c.date_commande ASC
");
$stmt->execute([$_SESSION['livreur_id']]);
$deliveries = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'success' => true,
    'deliveries' => $deliveries
]);
?>