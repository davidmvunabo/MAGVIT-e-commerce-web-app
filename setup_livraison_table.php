<?php
require_once 'functions.php';

try {
    $pdo = getDB();

    // Vérifier si la table livraison existe
    $stmt = $pdo->query("SHOW TABLES LIKE 'livraison'");
    $tableExists = $stmt->fetch();

    if (!$tableExists) {
        echo "<h2>❌ Table livraison manquante</h2>";
        echo "<p>Création de la table livraison...</p>";

        // Créer la table livraison
        $createTableSQL = "
        CREATE TABLE IF NOT EXISTS livraison (
            id INT AUTO_INCREMENT PRIMARY KEY,
            commande_id INT NOT NULL,
            livreur_id INT NULL,
            statut ENUM('en_attente', 'en_cours', 'livree') DEFAULT 'en_attente',
            date_livraison_estimee DATE NULL,
            date_livraison_reelle TIMESTAMP NULL,
            notes TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (commande_id) REFERENCES commandes_client(id) ON DELETE CASCADE,
            FOREIGN KEY (livreur_id) REFERENCES livreurs(id) ON DELETE SET NULL
        )";

        $pdo->exec($createTableSQL);
        echo "<p style='color: green;'>✅ Table livraison créée avec succès</p>";
    } else {
        echo "<h2>✅ Table livraison existe</h2>";

        // Vérifier la structure de la table
        $stmt = $pdo->query("DESCRIBE livraison");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $requiredColumns = [
            'id', 'commande_id', 'livreur_id', 'statut',
            'date_livraison_estimee', 'date_livraison_reelle', 'notes'
        ];

        echo "<h3>Structure de la table livraison :</h3>";
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Colonne</th><th>Type</th><th>Null</th><th>Par défaut</th></tr>";

        $missingColumns = [];
        foreach ($columns as $col) {
            echo "<tr>";
            echo "<td>{$col['Field']}</td>";
            echo "<td>{$col['Type']}</td>";
            echo "<td>{$col['Null']}</td>";
            echo "<td>{$col['Default']}</td>";
            echo "</tr>";

            // Vérifier les colonnes requises
            if (in_array($col['Field'], $requiredColumns)) {
                $key = array_search($col['Field'], $requiredColumns);
                unset($requiredColumns[$key]);
            }
        }
        echo "</table>";

        // Ajouter les colonnes manquantes
        if (!empty($requiredColumns)) {
            echo "<h3 style='color: orange;'>⚠️ Colonnes manquantes détectées</h3>";
            foreach ($requiredColumns as $col) {
                switch ($col) {
                    case 'livreur_id':
                        $pdo->exec("ALTER TABLE livraison ADD COLUMN livreur_id INT NULL AFTER commande_id");
                        $pdo->exec("ALTER TABLE livraison ADD CONSTRAINT fk_livreur_id FOREIGN KEY (livreur_id) REFERENCES livreurs(id) ON DELETE SET NULL");
                        echo "<p style='color: green;'>✅ Colonne livreur_id ajoutée</p>";
                        break;
                    case 'date_livraison_estimee':
                        $pdo->exec("ALTER TABLE livraison ADD COLUMN date_livraison_estimee DATE NULL");
                        echo "<p style='color: green;'>✅ Colonne date_livraison_estimee ajoutée</p>";
                        break;
                    case 'date_livraison_reelle':
                        $pdo->exec("ALTER TABLE livraison ADD COLUMN date_livraison_reelle TIMESTAMP NULL");
                        echo "<p style='color: green;'>✅ Colonne date_livraison_reelle ajoutée</p>";
                        break;
                    case 'notes':
                        $pdo->exec("ALTER TABLE livraison ADD COLUMN notes TEXT NULL");
                        echo "<p style='color: green;'>✅ Colonne notes ajoutée</p>";
                        break;
                }
            }
        } else {
            echo "<p style='color: green;'>✅ Toutes les colonnes requises sont présentes</p>";
        }
    }

    // Tester une requête simple pour vérifier que tout fonctionne
    echo "<h3>Test de fonctionnalité</h3>";
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM livraison");
        $result = $stmt->fetch();
        echo "<p style='color: green;'>✅ Requête test réussie : {$result['total']} livraisons en base</p>";
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Erreur de requête : " . htmlspecialchars($e->getMessage()) . "</p>";
    }

    echo "<div style='background: #e8f5e8; padding: 15px; margin: 20px 0; border-radius: 8px;'>";
    echo "<h3>🎯 Prochaines étapes</h3>";
    echo "<p>La table livraison est maintenant correctement configurée.</p>";
    echo "<p><a href='livreur_dashboard.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Accéder au dashboard livreur</a></p>";
    echo "</div>";

} catch (Exception $e) {
    echo "<h2>❌ Erreur générale</h2>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
}
?>