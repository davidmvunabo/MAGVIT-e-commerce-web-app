<?php
// Test d'authentification automatique
require_once 'config.php';
require_once 'functions.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Créer un admin si nécessaire
try {
    $pdo = getDB();
    
    // Vérifier si l'admin existe
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = 'admin' AND role = 'admin'");
    $stmt->execute();
    $admin = $stmt->fetch();
    
    if (!$admin) {
        echo "<p style='color: orange; font-weight: bold;'>Admin introuvable, création en cours...</p>";
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role, is_verified, created_at) VALUES (?, ?, 'admin', 1, NOW())");
        $stmt->execute(['admin', $password]);
        $adminId = $pdo->lastInsertId();
        echo "<p style='color: green; font-weight: bold;'>✅ Admin créé avec succès (ID: $adminId)</p>";
    } else {
        echo "<p style='color: green; font-weight: bold;'>✅ Admin existe déjà</p>";
    }
    
    // Authentification automatique
    $_SESSION['user_id'] = $admin['id'];
    $_SESSION['username'] = $admin['username'];
    $_SESSION['role'] = $admin['role'];
    
    echo "<p style='color: green; font-weight: bold;'>✅ Authentification réussie</p>";
    echo "<p>Session active: " . (session_status() === PHP_SESSION_ACTIVE ? "Oui" : "Non") . "</p>";
    echo "<p>ID utilisateur: " . $_SESSION['user_id'] . "</p>";
    echo "<p>Nom d'utilisateur: " . $_SESSION['username'] . "</p>";
    echo "<p>Rôle: " . $_SESSION['role'] . "</p>";
    
    // Rediriger vers admin.php après 2 secondes
    echo "<p>Redirection vers admin.php...</p>";
    header('Refresh: 2; URL=admin.php');
    
} catch (PDOException $e) {
    echo "<p style='color: red; font-weight: bold;'>❌ Erreur: " . $e->getMessage() . "</p>";
}
?>