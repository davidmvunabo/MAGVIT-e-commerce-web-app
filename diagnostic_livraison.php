<?php
require_once 'functions.php';

try {
    $pdo = getDB();

    echo "<h2>🔍 Diagnostic du système de livraison</h2>";

    // Test 1: Géolocalisation de la pharmacie
    echo "<h3>📍 Test 1: Géolocalisation pharmacie</h3>";
    echo "<p>La carte utilise maintenant la géolocalisation automatique de l'ordinateur admin.</p>";
    echo "<p>Si la géolocalisation échoue, elle utilise les coordonnées par défaut d'Abidjan.</p>";

    // Test 2: Vérifier les commandes disponibles
    echo "<h3>📦 Test 2: Commandes en attente de livraison</h3>";
    $stmt = $pdo->query("
        SELECT COUNT(*) as total FROM commandes_client
        WHERE statut IN ('en_preparation', 'en_livraison')
    ");
    $commandesCount = $stmt->fetch()['total'];
    echo "<p>Nombre de commandes actives : <strong>{$commandesCount}</strong></p>";

    if ($commandesCount > 0) {
        $stmt = $pdo->query("
            SELECT c.id, c.client_nom, c.client_prenom, c.statut, l.livreur_id
            FROM commandes_client c
            LEFT JOIN livraison l ON c.id = l.commande_id
            WHERE c.statut IN ('en_preparation', 'en_livraison')
            LIMIT 5
        ");
        $commandes = $stmt->fetchAll();

        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>ID Commande</th><th>Client</th><th>Statut</th><th>Livreur assigné</th></tr>";
        foreach ($commandes as $cmd) {
            $livreurStatus = $cmd['livreur_id'] ? '<span style="color: green;">✅ Oui</span>' : '<span style="color: red;">❌ Non</span>';
            echo "<tr>";
            echo "<td>{$cmd['id']}</td>";
            echo "<td>{$cmd['client_nom']} {$cmd['client_prenom']}</td>";
            echo "<td>{$cmd['statut']}</td>";
            echo "<td>{$livreurStatus}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }

    // Test 3: Vérifier les livreurs disponibles
    echo "<h3>🚚 Test 3: Livreurs disponibles</h3>";
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM livreurs WHERE statut != 'indisponible'");
    $livreursCount = $stmt->fetch()['total'];
    echo "<p>Nombre de livreurs actifs : <strong>{$livreursCount}</strong></p>";

    if ($livreursCount > 0) {
        $stmt = $pdo->query("
            SELECT nom, prenom, telephone, statut
            FROM livreurs
            WHERE statut != 'indisponible'
            ORDER BY nom, prenom
        ");
        $livreurs = $stmt->fetchAll();

        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Nom</th><th>Téléphone</th><th>Statut</th></tr>";
        foreach ($livreurs as $livreur) {
            $statusColor = $livreur['statut'] === 'disponible' ? 'green' : ($livreur['statut'] === 'en_livraison' ? 'orange' : 'red');
            echo "<tr>";
            echo "<td>{$livreur['prenom']} {$livreur['nom']}</td>";
            echo "<td>{$livreur['telephone']}</td>";
            echo "<td><span style='color: {$statusColor};'>{$livreur['statut']}</span></td>";
            echo "</tr>";
        }
        echo "</table>";
    }

    // Test 4: Vérifier la table livraison
    echo "<h3>📋 Test 4: Table livraison</h3>";
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM livraison");
    $livraisonsCount = $stmt->fetch()['total'];
    echo "<p>Nombre d'entrées dans livraison : <strong>{$livraisonsCount}</strong></p>";

    // Test 5: Vérifier les assignations
    echo "<h3>🔗 Test 5: Assignations livreur</h3>";
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM livraison WHERE livreur_id IS NOT NULL");
    $assignationsCount = $stmt->fetch()['total'];
    echo "<p>Nombre de livraisons assignées : <strong>{$assignationsCount}</strong></p>";

    // Instructions d'utilisation
    echo "<div style='background: #e8f5e8; padding: 20px; margin: 20px 0; border-radius: 8px;'>";
    echo "<h3>📖 Instructions d'utilisation</h3>";
    echo "<h4>Pour l'administrateur :</h4>";
    echo "<ol>";
    echo "<li>Accédez à <strong>delivery_map.php</strong></li>";
    echo "<li>La carte détecte automatiquement votre position (pharmacie)</li>";
    echo "<li>Cliquez sur une commande dans la liste de gauche pour la sélectionner</li>";
    echo "<li>Choisissez un livreur dans le menu déroulant</li>";
    echo "<li>Cliquez sur 'Assigner' pour attribuer la livraison</li>";
    echo "</ol>";

    echo "<h4>Pour le livreur :</h4>";
    echo "<ol>";
    echo "<li>Connectez-vous via <strong>livreur_login.php</strong></li>";
    echo "<li>Utilisez votre numéro de téléphone et mot de passe</li>";
    echo "<li>Consultez vos livraisons dans <strong>livreur_dashboard.php</strong></li>";
    echo "<li>Suivez l'itinéraire sur la carte interactive</li>";
    echo "</ol>";
    echo "</div>";

    echo "<div style='background: #fff3cd; padding: 15px; margin: 20px 0; border-radius: 8px;'>";
    echo "<h3>⚠️ Notes importantes</h3>";
    echo "<ul>";
    echo "<li>Assurez-vous que la géolocalisation est activée dans votre navigateur</li>";
    echo "<li>Les livreurs doivent avoir un mot de passe défini pour se connecter</li>";
    echo "<li>Utilisez <strong>setup_livreurs_passwords.php</strong> pour définir les mots de passe automatiquement</li>";
    echo "<li>Les commandes doivent être en statut 'en_preparation' pour pouvoir être assignées</li>";
    echo "</ul>";
    echo "</div>";

} catch (Exception $e) {
    echo "<h2>❌ Erreur</h2>";
    echo "<p><strong>Détails :</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>Fichier :</strong> " . htmlspecialchars($e->getFile()) . "</p>";
    echo "<p><strong>Ligne :</strong> " . $e->getLine() . "</p>";
}
?>