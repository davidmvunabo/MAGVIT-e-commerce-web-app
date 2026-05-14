<?php
// Fonction pour obtenir les produits par catégorie avec recherche
function getProducts($pdo, $categoryId = null, $search = '', $limit = null, $offset = 0) {
    $query = "SELECT m.*, c.nom as category_name FROM medicaments m LEFT JOIN categories c ON m.category_id = c.id WHERE m.qte_stock > 0";
    $params = [];

    if ($categoryId) {
        $query .= " AND m.category_id = ?";
        $params[] = $categoryId;
    }

    if (!empty($search)) {
        $query .= " AND (m.nom LIKE ? OR m.dosage LIKE ? OR c.nom LIKE ?)";
        $searchParam = "%$search%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }

    $query .= " ORDER BY m.nom ASC";

    if ($limit) {
        $query .= " LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
    }

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Fonction pour compter les produits
function countProducts($pdo, $categoryId = null, $search = '') {
    $query = "SELECT COUNT(*) as total FROM medicaments m LEFT JOIN categories c ON m.category_id = c.id WHERE m.qte_stock > 0";
    $params = [];

    if ($categoryId) {
        $query .= " AND m.category_id = ?";
        $params[] = $categoryId;
    }

    if (!empty($search)) {
        $query .= " AND (m.nom LIKE ? OR m.dosage LIKE ? OR c.nom LIKE ?)";
        $searchParam = "%$search%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    return $stmt->fetch()['total'];
}

// API pour la recherche AJAX
if (isset($_GET['ajax']) && $_GET['ajax'] === 'search') {
    header('Content-Type: application/json');

    $categoryId = isset($_GET['category']) ? (int)$_GET['category'] : null;
    $search = isset($_GET['q']) ? trim($_GET['q']) : '';
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $perPage = 12;
    $offset = ($page - 1) * $perPage;

    require_once 'config.php';
    $pdo = getDB();

    $products = getProducts($pdo, $categoryId, $search, $perPage, $offset);
    $total = countProducts($pdo, $categoryId, $search);
    $totalPages = ceil($total / $perPage);

    echo json_encode([
        'products' => $products,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_products' => $total,
            'per_page' => $perPage
        ]
    ]);
    exit;
}
?>