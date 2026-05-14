<?php
require_once 'functions.php';
requireLogin();
requireAdmin();

header('Content-Type: application/json');

$pdo = getDB();

// Chiffre d'affaires du jour
$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT SUM(total_usd) as ca_jour FROM ventes WHERE DATE(date_vente) = ?");
$stmt->execute([$today]);
$ca_jour = floatval($stmt->fetch()['ca_jour'] ?? 0);

// Chiffre d'affaires du mois
$month = date('Y-m');
$stmt = $pdo->prepare("SELECT SUM(total_usd) as ca_mois FROM ventes WHERE DATE_FORMAT(date_vente, '%Y-%m') = ?");
$stmt->execute([$month]);
$ca_mois = floatval($stmt->fetch()['ca_mois'] ?? 0);

// Nombre de ventes du jour
$stmt = $pdo->prepare("SELECT COUNT(*) as nb_ventes FROM ventes WHERE DATE(date_vente) = ?");
$stmt->execute([$today]);
$nb_ventes_jour = intval($stmt->fetch()['nb_ventes'] ?? 0);

// Dernière vente
$last_vente_id = isset($_GET['last_id']) ? intval($_GET['last_id']) : 0;
$stmt = $pdo->prepare("SELECT v.*, COUNT(d.id) as nb_produits, u.username as operateur 
    FROM ventes v 
    LEFT JOIN details_vente d ON v.id = d.id_vente 
    LEFT JOIN users u ON v.user_id = u.id 
    WHERE v.id > ? 
    GROUP BY v.id 
    ORDER BY v.date_vente DESC");
$stmt->execute([$last_vente_id]);
$new_ventes = $stmt->fetchAll();

// Historique des ventes récentes (pour mise à jour complète)
$stmt = $pdo->query("SELECT v.*, COUNT(d.id) as nb_produits, u.username as operateur 
    FROM ventes v 
    LEFT JOIN details_vente d ON v.id = d.id_vente 
    LEFT JOIN users u ON v.user_id = u.id 
    GROUP BY v.id 
    ORDER BY v.date_vente DESC 
    LIMIT 20");
$ventes = $stmt->fetchAll();

// Trouver le dernier ID de vente
$max_id = 0;
foreach ($ventes as $v) {
    if ($v['id'] > $max_id) {
        $max_id = $v['id'];
    }
}

// Nombre de produits en rupture de stock
try {
    // Essayer d'abord avec la colonne seuil_alerte
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM medicaments WHERE qte_stock <= IFNULL(seuil_alerte, 10)");
    $result = $stmt->fetch();
    $alerts_stock = intval($result['count'] ?? 0);
    
    // Si le résultat est 0, vérifier aussi les produits avec stock <= 10
    if ($alerts_stock == 0) {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM medicaments WHERE qte_stock <= 10");
        $alerts_stock = intval($stmt->fetch()['count'] ?? 0);
    }
} catch (Exception $e) {
    // Si une erreur se produit, utiliser une requête simple
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM medicaments WHERE qte_stock <= 10");
    $alerts_stock = intval($stmt->fetch()['count'] ?? 0);
}

// Nombre de produits approchant de la date d'expiration (dans les 3 mois)
$threeMonthsFromNow = date('Y-m-d', strtotime('+3 months'));
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM medicaments WHERE date_peremption <= ? AND date_peremption >= CURDATE() AND qte_stock > 0");
$stmt->execute([$threeMonthsFromNow]);
$alerts_expiration = intval($stmt->fetch()['count'] ?? 0);

// Récupérer les détails des produits expirant dans les 3 mois (pour affichage dans la section alertes)
$stmt = $pdo->prepare("
    SELECT id, nom, dosage, date_peremption, qte_stock 
    FROM medicaments 
    WHERE date_peremption <= ? AND date_peremption >= CURDATE() AND qte_stock > 0 
    ORDER BY date_peremption ASC
");
$stmt->execute([$threeMonthsFromNow]);
$products_expiring = $stmt->fetchAll();

echo json_encode([
    'ca_jour' => $ca_jour,
    'ca_mois' => $ca_mois,
    'nb_ventes_jour' => $nb_ventes_jour,
    'ventes' => $ventes,
    'new_ventes' => $new_ventes,
    'last_id' => $max_id,
    'alerts_stock' => $alerts_stock,
    'alerts_expiration' => $alerts_expiration,
    'products_expiring' => $products_expiring,
    'timestamp' => time()
]);
