<?php
require_once 'functions.php';
requireLogin(true);
requireAdmin(true);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = $_POST['user_id'] ?? null;
    
    if ($userId) {
        try {
            $pdo = getDB();
            $stmt = $pdo->prepare("UPDATE users SET is_verified = 1 WHERE id = ? AND role != 'admin'");
            $stmt->execute([$userId]);
            
            if ($stmt->rowCount() > 0) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Compte vérifié avec succès'
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Compte non trouvé ou déjà vérifié'
                ]);
            }
        } catch (PDOException $e) {
            echo json_encode([
                'success' => false,
                'message' => 'Erreur lors de la vérification: ' . $e->getMessage()
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'ID utilisateur manquant'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée'
    ]);
}
?>