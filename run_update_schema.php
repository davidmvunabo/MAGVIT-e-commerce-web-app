<?php
// Script PHP pour exécuter la mise à jour du schéma
require_once 'config.php';

try {
    // Lire et exécuter le fichier update_schema.sql
    $sql = file_get_contents('update_schema.sql');
    
    // Exécuter le script SQL
    $pdo->exec($sql);
    
    echo "<h2>✅ Mise à jour du schéma réussie!</h2>";
    echo "<p>La colonne is_blocked a été ajoutée à la table users.</p>";
    echo "<p>Vous pouvez maintenant vous connecter à votre compte.</p>";
    echo '<a href="login.php" class="btn btn-primary">Se connecter</a>';
} catch (PDOException $e) {
    echo "<h2>❌ Erreur lors de la mise à jour du schéma</h2>";
    echo "<p>Erreur: " . $e->getMessage() . "</p>";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mise à jour du schéma - Ets. la grace | AGROVET</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4>Mise à jour du schéma de base de données</h4>
                    </div>
                    <div class="card-body">
                        <?php 
                        // Le contenu PHP est déjà affiché ci-dessus
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
