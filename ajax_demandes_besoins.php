<?php
require_once 'functions.php';

// Vérifier la session
requireLogin(true);

$pdo = getDB();

// Traiter les requêtes POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'create':
            // Créer une nouvelle demande
            handleCreateDemande($pdo);
            break;
            
        case 'approve':
            // Approuver une demande (admin only)
            requireAdmin(true);
            handleApproveDemande($pdo);
            break;
            
        case 'reject':
            // Rejeter une demande (admin only)
            requireAdmin(true);
            handleRejectDemande($pdo);
            break;
            
        default:
            echo json_encode([
                'success' => false,
                'message' => 'Action invalide'
            ]);
            break;
    }
}

// Traiter les requêtes GET
else if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'list':
            // Liste des demandes de l'utilisateur courant
            handleListDemandes($pdo);
            break;
            
        case 'list_all':
            // Liste de toutes les demandes (admin only)
            requireAdmin(true);
            handleListAllDemandes($pdo);
            break;
            
        default:
            echo json_encode([
                'success' => false,
                'message' => 'Action invalide'
            ]);
            break;
    }
}

function handleCreateDemande($pdo) {
    $id_medicament = $_POST['id_medicament'] ?? '';
    $quantite_demandee = $_POST['quantite_demandee'] ?? '';
    $motif = $_POST['motif'] ?? '';
    
    // Validation des données
    if (empty($id_medicament) || empty($quantite_demandee)) {
        echo json_encode([
            'success' => false,
            'message' => 'Veuillez remplir tous les champs obligatoires'
        ]);
        return;
    }
    
    if (!is_numeric($id_medicament) || !is_numeric($quantite_demandee) || $quantite_demandee <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Quantité invalide'
        ]);
        return;
    }
    
    try {
        // Vérifier que le médicament existe
        $stmt = $pdo->prepare("SELECT id FROM medicaments WHERE id = ?");
        $stmt->execute([$id_medicament]);
        if (!$stmt->fetch()) {
            echo json_encode([
                'success' => false,
                'message' => 'Médicament non trouvé'
            ]);
            return;
        }
        
        // Créer la demande
        $stmt = $pdo->prepare("INSERT INTO demandes_besoins (user_id, id_medicament, quantite_demandee, motif) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $id_medicament, $quantite_demandee, $motif]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Demande de besoin créée avec succès',
            'demande_id' => $pdo->lastInsertId()
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la création de la demande: ' . $e->getMessage()
        ]);
    }
}

function handleApproveDemande($pdo) {
    $demande_id = $_POST['demande_id'] ?? '';
    
    if (empty($demande_id) || !is_numeric($demande_id)) {
        echo json_encode([
            'success' => false,
            'message' => 'ID de demande invalide'
        ]);
        return;
    }
    
    try {
        // Vérifier que la demande existe et est en attente
        $stmt = $pdo->prepare("SELECT * FROM demandes_besoins WHERE id = ? AND statut = 'en_attente'");
        $stmt->execute([$demande_id]);
        $demande = $stmt->fetch();
        
        if (!$demande) {
            echo json_encode([
                'success' => false,
                'message' => 'Demande non trouvée ou déjà traitée'
            ]);
            return;
        }
        
        // Mettre à jour le statut de la demande
        $stmt = $pdo->prepare("UPDATE demandes_besoins SET statut = 'approuvee', date_traitement = CURRENT_TIMESTAMP, user_traitement = ? WHERE id = ?");
        $stmt->execute([$_SESSION['user_id'], $demande_id]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Demande approuvée avec succès'
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de l\'approbation: ' . $e->getMessage()
        ]);
    }
}

function handleRejectDemande($pdo) {
    $demande_id = $_POST['demande_id'] ?? '';
    
    if (empty($demande_id) || !is_numeric($demande_id)) {
        echo json_encode([
            'success' => false,
            'message' => 'ID de demande invalide'
        ]);
        return;
    }
    
    try {
        // Vérifier que la demande existe et est en attente
        $stmt = $pdo->prepare("SELECT * FROM demandes_besoins WHERE id = ? AND statut = 'en_attente'");
        $stmt->execute([$demande_id]);
        $demande = $stmt->fetch();
        
        if (!$demande) {
            echo json_encode([
                'success' => false,
                'message' => 'Demande non trouvée ou déjà traitée'
            ]);
            return;
        }
        
        // Mettre à jour le statut de la demande
        $stmt = $pdo->prepare("UPDATE demandes_besoins SET statut = 'rejete', date_traitement = CURRENT_TIMESTAMP, user_traitement = ? WHERE id = ?");
        $stmt->execute([$_SESSION['user_id'], $demande_id]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Demande rejetée avec succès'
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors du rejet: ' . $e->getMessage()
        ]);
    }
}

function handleListDemandes($pdo) {
    try {
        $stmt = $pdo->prepare("
            SELECT d.*, m.nom, m.dosage 
            FROM demandes_besoins d 
            JOIN medicaments m ON d.id_medicament = m.id 
            WHERE d.user_id = ? 
            ORDER BY d.date_demande DESC
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $demandes = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'demandes' => $demandes
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la récupération des demandes: ' . $e->getMessage()
        ]);
    }
}

function handleListAllDemandes($pdo) {
    try {
        $stmt = $pdo->prepare("
            SELECT d.*, m.nom, m.dosage, u.username as demandeur 
            FROM demandes_besoins d 
            JOIN medicaments m ON d.id_medicament = m.id 
            JOIN users u ON d.user_id = u.id 
            ORDER BY d.date_demande DESC
        ");
        $stmt->execute();
        $demandes = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'demandes' => $demandes
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la récupération des demandes: ' . $e->getMessage()
        ]);
    }
}
?>
