<?php
require_once 'config.php';
require_once 'functions.php';

if (isset($_GET['q'])) {
    $query = '%' . $_GET['q'] . '%';
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM medicaments WHERE nom LIKE ? AND qte_stock > 0 ORDER BY nom LIMIT 10");
    $stmt->execute([$query]);
    $results = $stmt->fetchAll();

    if ($results) {
        echo '<ul class="list-group">';
        foreach ($results as $med) {
            echo '<li class="list-group-item">';
            echo '<div class="d-flex justify-content-between align-items-center mb-2">';
            echo '<strong>' . htmlspecialchars($med['nom']) . '</strong>';
            echo '<span class="badge bg-secondary">Stock: ' . $med['qte_stock'] . '</span>';
            echo '</div>';
            echo '<div class="d-flex align-items-center">';
            echo '<form method="post" style="display:inline;" class="d-flex align-items-center">';
            echo '<input type="hidden" name="medicament_id" value="' . $med['id'] . '">';
            echo '<div class="me-2">';
            echo '<label class="form-label form-label-sm mb-1">Type de prix:</label>';
            echo '<select name="type_prix" class="form-select form-select-sm">';
            echo '<option value="detail">Détail: ' . number_format($med['prix_detail'], 2) . ' $</option>';
            echo '<option value="gros">Gros: ' . number_format($med['prix_gros'], 2) . ' $</option>';
            echo '</select>';
            echo '</div>';
            echo '<div class="me-2">';
            echo '<label class="form-label form-label-sm mb-1">Qté:</label>';
            echo '<input type="number" name="qte" value="1" min="1" max="' . $med['qte_stock'] . '" style="width:60px;" class="form-control form-control-sm">';
            echo '</div>';
            echo '<button type="submit" name="add_to_cart" class="btn btn-sm btn-primary ms-2 mt-2">Ajouter</button>';
            echo '</form>';
            echo '</div>';
            echo '</li>';
        }
        echo '</ul>';
    } else {
        echo '<p>Aucun médicament trouvé.</p>';
    }
}
?>