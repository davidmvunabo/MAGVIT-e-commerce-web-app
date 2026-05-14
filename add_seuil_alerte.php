<?php
require_once 'config.php';

try {
    // Vérifier si la colonne seuil_alerte existe
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM information_schema.COLUMNS 
        WHERE TABLE_SCHEMA = 'pharmago' 
        AND TABLE_NAME = 'medicaments' 
        AND COLUMN_NAME = 'seuil_alerte'");
    $columnExists = $stmt->fetch()['count'] > 0;

    if (!$columnExists) {
        // Ajouter la colonne seuil_alerte
        $pdo->exec("ALTER TABLE medicaments ADD COLUMN seuil_alerte INT DEFAULT 10");
        echo "Colonne seuil_alerte ajoutée avec succès!";
    } else {
        echo "La colonne seuil_alerte existe déjà.";
    }
    
    // Vérifier les produits avec stock bas
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM medicaments WHERE qte_stock <= 10");
    $alerts = $stmt->fetch()['count'];
    echo "\nProduits avec stock bas (qte_stock <= 10): " . $alerts;
    
    // Afficher les détails
    $stmt = $pdo->query("SELECT id, nom, qte_stock, IFNULL(seuil_alerte, 10) as seuil FROM medicaments WHERE qte_stock <= 10 ORDER BY qte_stock ASC LIMIT 10");
    $produits = $stmt->fetchAll();
    
    if (count($produits) > 0) {
        echo "\n\nProduits à réapprovisionner:\n";
        foreach ($produits as $p) {
            echo "- " . $p['nom'] . ": Stock=" . $p['qte_stock'] . ", Seuil=" . $p['seuil'] . "\n";
        }
    }
    
} catch (Exception $e) {
    echo "Erreur: " . $e->getMessage();
}
?>
