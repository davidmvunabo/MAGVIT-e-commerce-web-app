<?php
// Réinitialiser le statut de l'utilisateur avec l'ID 8
require_once 'config.php';
require_once 'functions.php';

try {
    $pdo = getDB();
    $stmt = $pdo->prepare("UPDATE users SET is_verified = 0 WHERE id = 8");
    $stmt->execute();
    
    echo "✅ Statut de l'utilisateur avec l'ID 8 réinitialisé: en attente de validation";
} catch (PDOException $e) {
    echo "❌ Erreur: " . $e->getMessage();
}
?>