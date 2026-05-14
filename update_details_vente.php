<?php
require_once 'functions.php';

try {
    $pdo = getDB();

    // Ajouter les colonnes manquantes à details_vente
    $pdo->exec("ALTER TABLE details_vente ADD COLUMN prix_achat DECIMAL(10,2) DEFAULT 0");
    $pdo->exec("ALTER TABLE details_vente ADD COLUMN type_prix ENUM('detail', 'gros') DEFAULT 'detail'");

    echo "✅ Colonnes ajoutées à details_vente avec succès";

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage();
}
?>