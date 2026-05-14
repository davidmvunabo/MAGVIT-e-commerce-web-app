<?php
// AJAX recherche produits pour catalogue client
header('Content-Type: application/json');

if (!isset($_GET['q']) || strlen($_GET['q']) < 2) {
    echo json_encode([]);
    exit;
}

require_once 'config.php';

$q = '%' . $_GET['q'] . '%';

$stmt = $pdo->prepare("
    SELECT id, nom, dosage, prix_detail, prix_gros, qte_stock 
    FROM medicaments 
    WHERE nom LIKE ? OR dosage LIKE ? 
    ORDER BY nom 
    LIMIT 20
");
$stmt->execute([$q, $q]);
$produits = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($produits);
?>

