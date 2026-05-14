<?php
// Vérifier le statut de l'utilisateur avec l'ID 8
require_once 'config.php';
require_once 'functions.php';

try {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = 8");
    $stmt->execute();
    $user = $stmt->fetch();
    
    if (!$user) {
        echo "❌ Utilisateur avec l'ID 8 introuvable";
    } else {
        echo "✅ Utilisateur trouvé:\n";
        echo "ID: " . $user['id'] . "\n";
        echo "Nom d'utilisateur: " . $user['username'] . "\n";
        echo "Rôle: " . $user['role'] . "\n";
        echo "Statut vérifié: " . ($user['is_verified'] ? "Oui" : "Non") . "\n";
        echo "Date de création: " . $user['created_at'];
    }
} catch (PDOException $e) {
    echo "❌ Erreur: " . $e->getMessage();
}
?>