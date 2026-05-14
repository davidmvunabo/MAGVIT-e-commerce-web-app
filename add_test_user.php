<?php
require_once 'config.php';

try {
    $username = 'testuser';
    $password = password_hash('testpassword', PASSWORD_DEFAULT);
    $role = 'pharmacist';
    $isVerified = 1;
    
    $stmt = $pdo->prepare("INSERT INTO users (username, password, role, is_verified, nom, prenom, email, telephone, adresse) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$username, $password, $role, $isVerified, 'Doe', 'John', 'john.doe@example.com', '+1234567890', '123 Rue de la Pharmacie']);
    
    echo "Utilisateur test ajouté avec succès!";
} catch (PDOException $e) {
    echo "Erreur: " . $e->getMessage();
}
?>