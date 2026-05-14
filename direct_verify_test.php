<?php
// Test direct de la fonction de vérification sans redirections
require_once 'config.php';

$userId = 1; // Remplacez par un ID d'utilisateur réel en attente

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = $_POST['user_id'] ?? null;
}

echo "<h1>Test de vérification de compte</h1>";
echo "<p>ID utilisateur: $userId</p>";

if ($userId) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("UPDATE users SET is_verified = 1 WHERE id = ? AND role != 'admin'");
        $stmt->execute([$userId]);
        
        if ($stmt->rowCount() > 0) {
            echo "<p style='color: green; font-weight: bold;'>✅ Compte vérifié avec succès !</p>";
        } else {
            echo "<p style='color: orange; font-weight: bold;'>⚠️ Compte non trouvé ou déjà vérifié</p>";
        }
        
        // Afficher les comptes en attente
        echo "<h2>Comptes en attente de validation:</h2>";
        $stmt = $pdo->prepare("SELECT * FROM users WHERE is_verified = 0 AND role != 'admin' ORDER BY created_at DESC");
        $stmt->execute();
        $pendingUsers = $stmt->fetchAll();
        
        if (!empty($pendingUsers)) {
            echo "<table border='1' cellpadding='5' cellspacing='0'>";
            echo "<tr><th>ID</th><th>Nom d'utilisateur</th><th>Rôle</th><th>Date de création</th></tr>";
            foreach ($pendingUsers as $user) {
                echo "<tr>";
                echo "<td>{$user['id']}</td>";
                echo "<td>" . htmlspecialchars($user['username']) . "</td>";
                echo "<td>" . htmlspecialchars($user['role']) . "</td>";
                echo "<td>{$user['created_at']}</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p>Aucun compte en attente de validation</p>";
        }
        
    } catch (PDOException $e) {
        echo "<p style='color: red; font-weight: bold;'>❌ Erreur: " . $e->getMessage() . "</p>";
    }
}

echo "<form method='POST'>";
echo "<input type='number' name='user_id' placeholder='ID utilisateur' value='$userId' required>";
echo "<button type='submit'>Vérifier</button>";
echo "</form>";
?>