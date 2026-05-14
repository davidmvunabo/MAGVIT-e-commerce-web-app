<?php
session_start();
require_once 'functions.php';

// Vérifier si c'est un livreur connecté
if (!isset($_SESSION['livreur_id'])) {
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé - Session livreur requise']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'])) {
    $pdo = getDB();
    $orderId = intval($_POST['order_id']);
    $livreurId = $_SESSION['livreur_id'];

    try {
        // Vérifier que cette livraison est bien assignée à ce livreur
        $stmt = $pdo->prepare("
            SELECT lv.id FROM livraison lv
            WHERE lv.commande_id = ? AND lv.livreur_id = ?
        ");
        $stmt->execute([$orderId, $livreurId]);
        $livraison = $stmt->fetch();

        if (!$livraison) {
            throw new Exception('Cette livraison ne vous est pas assignée');
        }

        // Démarrer une transaction
        $pdo->beginTransaction();

        // Récupérer les détails de la commande
        $stmt = $pdo->prepare("
            SELECT c.*, l.id as livraison_id
            FROM commandes_client c
            LEFT JOIN livraison l ON c.id = l.commande_id
            WHERE c.id = ?
        ");
        $stmt->execute([$orderId]);
        $commande = $stmt->fetch();

        if (!$commande) {
            throw new Exception('Commande non trouvée');
        }

        if ($commande['statut'] !== 'en_livraison') {
            throw new Exception('La commande n\'est pas en cours de livraison');
        }

        // Récupérer les détails de la commande (produits commandés)
        $stmt = $pdo->prepare("
            SELECT dc.*, m.nom, m.prix_detail, m.prix_gros
            FROM details_commande dc
            JOIN medicaments m ON dc.id_medicament = m.id
            WHERE dc.id_commande = ?
        ");
        $stmt->execute([$orderId]);
        $details_commande = $stmt->fetchAll();

        if (empty($details_commande)) {
            throw new Exception('Aucun détail de commande trouvé');
        }

        // Calculer le total
        $total = 0;
        foreach ($details_commande as $detail) {
            $prix = ($detail['type_prix'] === 'gros') ? $detail['prix_gros'] : $detail['prix_detail'];
            $total += $prix * $detail['quantite'];
        }

        // Insérer la vente
        $stmt = $pdo->prepare("
            INSERT INTO ventes (
                nom_acheteur, total_usd, user_id, type_paiement, statut_paiement,
                date_vente, mode_livraison
            ) VALUES (?, ?, ?, 'maintenant', 'paye', NOW(), 'livraison')
        ");
        $stmt->execute([
            $commande['client_nom'] . ' ' . $commande['client_prenom'],
            $total,
            1, // Utilisateur admin pour les ventes par livraison
        ]);
        $vente_id = $pdo->lastInsertId();

        // Insérer les détails de vente et mettre à jour le stock
        foreach ($details_commande as $detail) {
            $prix = ($detail['type_prix'] === 'gros') ? $detail['prix_gros'] : $detail['prix_detail'];

            // Récupérer le prix d'achat le plus récent
            $stmt_pa = $pdo->prepare("
                SELECT prix_achat FROM prix_achat
                WHERE id_medicament = ?
                ORDER BY date_ajout DESC LIMIT 1
            ");
            $stmt_pa->execute([$detail['id_medicament']]);
            $prix_achat = $stmt_pa->fetchColumn() ?: 0;

            // Insérer le détail de vente
            $stmt = $pdo->prepare("
                INSERT INTO details_vente (
                    id_vente, id_medicament, qte_vendue, prix_au_moment,
                    prix_achat, type_prix
                ) VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $vente_id,
                $detail['id_medicament'],
                $detail['quantite'],
                $prix,
                $prix_achat,
                $detail['type_prix']
            ]);

            // Mettre à jour le stock
            $stmt = $pdo->prepare("
                UPDATE medicaments
                SET qte_stock = qte_stock - ?
                WHERE id = ?
            ");
            $stmt->execute([$detail['quantite'], $detail['id_medicament']]);

            // Enregistrer le mouvement de stock
            $stmt = $pdo->prepare("
                INSERT INTO mouvements_stock (
                    id_medicament, type_mouvement, quantite, motif, user_id
                ) VALUES (?, 'sortie', ?, ?, ?)
            ");
            $stmt->execute([
                $detail['id_medicament'],
                $detail['quantite'],
                'Vente livraison #' . $vente_id,
                1 // Admin user for delivery sales
            ]);
        }

        // Marquer la livraison comme terminée
        $stmt = $pdo->prepare("UPDATE livraison SET statut = 'livree', date_livraison_reelle = NOW() WHERE commande_id = ?");
        $stmt->execute([$orderId]);

        // Marquer la commande comme livrée
        $stmt = $pdo->prepare("UPDATE commandes_client SET statut = 'livree', date_livraison = NOW() WHERE id = ?");
        $stmt->execute([$orderId]);

        // Valider la transaction
        $pdo->commit();

        echo json_encode([
            'success' => true,
            'message' => 'Livraison terminée avec succès',
            'receipt_url' => 'receipt.php?vente_id=' . $vente_id
        ]);

    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Erreur lors de la finalisation: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Paramètres manquants']);
}
?>