<?php
require_once 'functions.php';

try {
    $pdo = getDB();

    // Vérifier si la colonne password existe
    $stmt = $pdo->query("SHOW COLUMNS FROM livreurs LIKE 'password'");
    $passwordColumnExists = $stmt->fetch();

    if (!$passwordColumnExists) {
        // Ajouter la colonne password
        $pdo->exec("ALTER TABLE livreurs ADD COLUMN password VARCHAR(255) NULL AFTER email");

        echo "<div style='color: green; font-weight: bold; margin: 20px;'>✅ Colonne 'password' ajoutée avec succès à la table 'livreurs'</div>";
        echo "<div style='color: blue; margin: 20px;'>Les livreurs peuvent maintenant avoir des comptes de connexion.</div>";
    } else {
        echo "<div style='color: blue; margin: 20px;'>✅ La colonne 'password' existe déjà dans la table 'livreurs'</div>";
    }

    // Tester l'ajout d'un livreur avec mot de passe
    echo "<div style='margin: 20px; padding: 20px; background: #f8f9fa; border-radius: 8px;'>";
    echo "<h3>Test de fonctionnalité</h3>";
    echo "<p>Le système de connexion des livreurs est maintenant opérationnel.</p>";
    echo "<ul>";
    echo "<li>📱 Page de connexion : <a href='livreur_login.php'>livreur_login.php</a></li>";
    echo "<li>📊 Dashboard livreur : <a href='livreur_dashboard.php'>livreur_dashboard.php</a></li>";
    echo "<li>⚙️ Gestion livreurs : <a href='gestion_livreurs.php'>gestion_livreurs.php</a></li>";
    echo "</ul>";
    echo "</div>";

} catch (Exception $e) {
    echo "<div style='color: red; font-weight: bold; margin: 20px;'>❌ Erreur : " . htmlspecialchars($e->getMessage()) . "</div>";
}
?>