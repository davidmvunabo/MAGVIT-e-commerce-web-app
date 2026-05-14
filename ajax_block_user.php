<?php
require_once 'functions.php';
requireAdmin(true);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

$userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($userId <= 0 || !in_array($action, ['block', 'unblock'])) {
    echo json_encode(['success' => false, 'message' => 'Paramètres invalides']);
    exit;
}

try {
    $pdo = getDB();
    
    // Vérifier que l'utilisateur existe et n'est pas admin
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'Utilisateur non trouvé']);
        exit;
    }
    
    if ($user['role'] === 'admin') {
        echo json_encode(['success' => false, 'message' => 'Impossible de bloquer un administrateur']);
        exit;
    }
    
    // Mettre à jour le statut is_blocked
    $isBlocked = ($action === 'block') ? 1 : 0;
    $stmt = $pdo->prepare("UPDATE users SET is_blocked = ? WHERE id = ?");
    $stmt->execute([$isBlocked, $userId]);
    
    // Si l'utilisateur est bloqué et connecté, déconnecter le
    if ($isBlocked == 1) {
        // Ceci sera géré par la fonction requireLogin à la prochaine requête
    }
    
    echo json_encode([
        'success' => true,
        'message' => $action === 'block' ? 'Utilisateur bloqué avec succès' : 'Utilisateur débloqué avec succès'
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
?>