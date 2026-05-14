<?php
require_once 'functions.php';

// Script pour définir des mots de passe par défaut aux livreurs existants
try {
    $pdo = getDB();

    // Vérifier si la colonne password existe
    $stmt = $pdo->query("SHOW COLUMNS FROM livreurs LIKE 'password'");
    $passwordColumnExists = $stmt->fetch();

    if (!$passwordColumnExists) {
        echo "<h2>❌ Colonne password manquante</h2>";
        echo "<p>La colonne password n'existe pas dans la table livreurs.</p>";
        echo "<p>Exécutez d'abord : <code>ALTER TABLE livreurs ADD COLUMN password VARCHAR(255) NULL AFTER email;</code></p>";
        exit;
    }

    // Récupérer tous les livreurs sans mot de passe
    $stmt = $pdo->query("SELECT id, nom, prenom, telephone FROM livreurs WHERE password IS NULL OR password = ''");
    $livreurs = $stmt->fetchAll();

    if (empty($livreurs)) {
        echo "<h2>✅ Tous les livreurs ont déjà un mot de passe</h2>";
        echo "<p>Aucun livreur n'a besoin de mot de passe par défaut.</p>";
    } else {
        echo "<h2>🔧 Attribution de mots de passe aux livreurs</h2>";
        echo "<table border='1' style='border-collapse: collapse; margin: 20px 0;'>";
        echo "<tr><th>ID</th><th>Nom</th><th>Téléphone</th><th>Mot de passe défini</th></tr>";

        foreach ($livreurs as $livreur) {
            // Générer un mot de passe par défaut basé sur le téléphone (6 derniers chiffres)
            $defaultPassword = substr($livreur['telephone'], -6);
            $hashedPassword = password_hash($defaultPassword, PASSWORD_DEFAULT);

            // Mettre à jour le livreur avec le mot de passe
            $updateStmt = $pdo->prepare("UPDATE livreurs SET password = ? WHERE id = ?");
            $updateStmt->execute([$hashedPassword, $livreur['id']]);

            echo "<tr>";
            echo "<td>{$livreur['id']}</td>";
            echo "<td>{$livreur['prenom']} {$livreur['nom']}</td>";
            echo "<td>{$livreur['telephone']}</td>";
            echo "<td><strong style='color: green;'>{$defaultPassword}</strong></td>";
            echo "</tr>";
        }

        echo "</table>";

        echo "<div style='background: #e8f5e8; padding: 15px; margin: 20px 0; border-radius: 8px;'>";
        echo "<h3>📱 Instructions de connexion</h3>";
        echo "<p>Les livreurs peuvent maintenant se connecter avec :</p>";
        echo "<ul>";
        echo "<li><strong>Numéro de téléphone :</strong> Leur numéro enregistré</li>";
        echo "<li><strong>Mot de passe :</strong> Les 6 derniers chiffres de leur téléphone</li>";
        echo "</ul>";
        echo "<p><a href='livreur_login.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Aller à la connexion livreur</a></p>";
        echo "</div>";
    }

    // Afficher tous les livreurs avec leur statut de mot de passe
    echo "<h3>📋 État de tous les livreurs</h3>";
    $stmt = $pdo->query("SELECT id, nom, prenom, telephone, password IS NOT NULL as has_password FROM livreurs ORDER BY nom, prenom");
    $allLivreurs = $stmt->fetchAll();

    echo "<table border='1' style='border-collapse: collapse; margin: 20px 0;'>";
    echo "<tr><th>ID</th><th>Nom</th><th>Téléphone</th><th>Mot de passe défini</th></tr>";

    foreach ($allLivreurs as $livreur) {
        $status = $livreur['has_password'] ? '<span style="color: green;">✅ Oui</span>' : '<span style="color: red;">❌ Non</span>';
        echo "<tr>";
        echo "<td>{$livreur['id']}</td>";
        echo "<td>{$livreur['prenom']} {$livreur['nom']}</td>";
        echo "<td>{$livreur['telephone']}</td>";
        echo "<td>{$status}</td>";
        echo "</tr>";
    }

    echo "</table>";

} catch (Exception $e) {
    echo "<h2>❌ Erreur</h2>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
}
?>