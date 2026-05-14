<?php
require_once 'functions.php';
requireLogin();
requireAdmin();

$pdo = getDB();

// Statistiques principales
try {
$today = date('Y-m-d');
$thisMonth = date('Y-m');


// Ventes du jour (inclut les ventes physiques et commandes en ligne)
$stmt = $pdo->prepare("SELECT SUM(total_usd) as ca_jour FROM ventes WHERE DATE(date_vente) = ?");
$stmt->execute([$today]);
$ca_jour = floatval($stmt->fetch()['ca_jour'] ?? 0);

// Ajouter les commandes en ligne payées du jour
try {
    $stmt = $pdo->prepare("SELECT SUM(total) as ca_commandes FROM commandes_client WHERE DATE(date_commande) = ? AND mode_paiement = 'maintenant'");
    $stmt->execute([$today]);
    $ca_commandes = floatval($stmt->fetch()['ca_commandes'] ?? 0);
    $ca_jour += $ca_commandes;
} catch (Exception $e) {
    // Table commandes_client n'existe peut-être pas encore
    $ca_commandes = 0;
}

// Ventes du mois
$stmt = $pdo->prepare("SELECT SUM(total_usd) as ca_mois FROM ventes WHERE DATE_FORMAT(date_vente, '%Y-%m') = ?");
$stmt->execute([$thisMonth]);
$ca_mois = floatval($stmt->fetch()['ca_mois'] ?? 0);

// Commandes en ligne du jour
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_commandes FROM commandes_client WHERE DATE(date_commande) = ?");
    $stmt->execute([$today]);
    $total_commandes_jour = intval($stmt->fetch()['total_commandes'] ?? 0);
} catch (Exception $e) {
    $total_commandes_jour = 0;
}

// Toutes les commandes en attente
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as commandes_attente FROM commandes_client WHERE statut = 'en_attente'");
    $stmt->execute();
    $commandes_attente = intval($stmt->fetch()['commandes_attente'] ?? 0);
} catch (Exception $e) {
    $commandes_attente = 0;
}

    // Crédits en attente
    $stmt = $pdo->query("SELECT COUNT(*) as nb_credits, SUM(total_usd) as total_credits FROM ventes WHERE type_paiement = 'credit' AND statut_paiement = 'en_attente'");
    $creditsData = $stmt->fetch();
    $nb_credits_en_attente = intval($creditsData['nb_credits'] ?? 0);
    $total_credits_en_attente = floatval($creditsData['total_credits'] ?? 0);

    // Utilisateurs et comptes
    $stmt = $pdo->prepare("SELECT COUNT(*) as comptes_attente FROM users WHERE is_verified = 0 AND role != 'admin'");
    $stmt->execute();
    $comptes_attente = intval($stmt->fetch()['comptes_attente'] ?? 0);

    $stmt = $pdo->prepare("SELECT COUNT(*) as total_pharmacists FROM users WHERE is_verified = 1 AND role = 'pharmacist'");
    $stmt->execute();
    $total_pharmacists = intval($stmt->fetch()['total_pharmacists'] ?? 0);

    // Récupérer la liste des pharmaciens
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE is_verified = 1 AND role = 'pharmacist' ORDER BY username ASC");
        $stmt->execute();
        $pharmacists = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {
        $pharmacists = [];
    }

    // Stock et produits
    $stmt = $pdo->query("SELECT COUNT(*) as total_produits FROM medicaments");
    $total_produits = intval($stmt->fetch()['total_produits'] ?? 0);

    $stmt = $pdo->query("SELECT COUNT(*) as stock_faible FROM medicaments WHERE qte_stock <= seuil_alerte AND qte_stock > 0");
    $stock_faible = intval($stmt->fetch()['stock_faible'] ?? 0);

    $stmt = $pdo->query("SELECT COUNT(*) as rupture_stock FROM medicaments WHERE qte_stock = 0");
    $rupture_stock = intval($stmt->fetch()['rupture_stock'] ?? 0);

    // Livraisons
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as livraisons_actives FROM livraison WHERE statut IN ('en_cours', 'en_attente')");
        $livraisons_actives = intval($stmt->fetch()['livraisons_actives'] ?? 0);
    } catch (Exception $e) {
        $livraisons_actives = 0;
    }

    // Demandes de besoins
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as demandes_attente FROM demandes_besoins WHERE statut = 'en_attente'");
        $stmt->execute();
        $demandes_attente = intval($stmt->fetch()['demandes_attente'] ?? 0);
    } catch (Exception $e) {
        $demandes_attente = 0;
    }

    // Livreurs
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as total_livreurs FROM livreurs");
        $total_livreurs = intval($stmt->fetch()['total_livreurs'] ?? 0);

        $stmt = $pdo->query("SELECT COUNT(*) as livreurs_disponibles FROM livreurs WHERE statut = 'disponible'");
        $livreurs_disponibles = intval($stmt->fetch()['livreurs_disponibles'] ?? 0);
    } catch (Exception $e) {
        $total_livreurs = 0;
        $livreurs_disponibles = 0;
    }

    // Utilisateurs en attente de validation
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE is_verified = 0 AND role != 'admin' ORDER BY created_at DESC");
        $stmt->execute();
        $pendingUsers = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {
        $pendingUsers = [];
    }

    // Demandes de besoins en attente
    try {
        $stmt = $pdo->prepare("
            SELECT d.*, m.nom, m.dosage, u.username as demandeur
            FROM demandes_besoins d
            JOIN medicaments m ON d.id_medicament = m.id
            JOIN users u ON d.user_id = u.id
            WHERE d.statut = 'en_attente'
            ORDER BY d.date_demande DESC
        ");
        $stmt->execute();
        $demandesEnAttente = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {
        $demandesEnAttente = [];
    }

    // Récupérer les ventes récentes pour compter celles du jour
    try {
        $stmt = $pdo->query("SELECT id, date_vente FROM ventes ORDER BY date_vente DESC LIMIT 100");
        $ventes_count = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {
        $ventes_count = [];
    }

    // Compter les ventes du jour
    $ventes_du_jour = 0;
    if (is_array($ventes_count) && !empty($ventes_count)) {
        $ventes_du_jour = count(array_filter($ventes_count, function($v) {
            return isset($v['date_vente']) && date('Y-m-d', strtotime($v['date_vente'])) == date('Y-m-d');
        }));
    }

    // Récupérer les ventes récentes pour l'affichage
    try {
        $stmt = $pdo->query("
            SELECT v.*,
                   COUNT(d.id) as nb_produits,
                   COALESCE(u.username, 'Système') as operateur
            FROM ventes v
            LEFT JOIN details_vente d ON v.id = d.id_vente
            LEFT JOIN users u ON v.user_id = u.id
            GROUP BY v.id
            ORDER BY v.date_vente DESC
            LIMIT 20
        ");
        $ventes = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {
        $ventes = [];
    }

} catch (Exception $e) {
    // En cas d'erreur, définir des valeurs par défaut
    error_log("Erreur dans les statistiques admin: " . $e->getMessage());
    $ca_jour = 0.00;
    $ca_mois = 0.00;
    $total_commandes_jour = 0;
    $commandes_attente = 0;
    $nb_credits_en_attente = 0;
    $total_credits_en_attente = 0.00;
    $comptes_attente = 0;
    $total_pharmacists = 0;
    $total_produits = 0;
    $stock_faible = 0;
    $rupture_stock = 0;
    $livraisons_actives = 0;
    $demandes_attente = 0;
    $total_livreurs = 0;
    $livreurs_disponibles = 0;
    $ventes_du_jour = 0;
    $pendingUsers = [];
    $demandesEnAttente = [];
    $ventes = [];
    $ventes_count = [];
}

// Alertes système
$alertes = [];

if ($comptes_attente > 0) {
    $alertes[] = [
        'type' => 'info',
        'icon' => 'fas fa-user-plus',
        'title' => 'Comptes en attente',
        'message' => "$comptes_attente compte(s) utilisateur en attente de validation.",
        'action' => '#users-section',
        'action_text' => 'Voir les comptes'
    ];
}

if ($commandes_attente > 0) {
    $alertes[] = [
        'type' => 'warning',
        'icon' => 'fas fa-shopping-cart',
        'title' => 'Commandes en attente',
        'message' => "$commandes_attente commande(s) en ligne en attente de traitement.",
        'action' => 'admin_commandes.php',
        'action_text' => 'Voir les commandes'
    ];
}

if ($stock_faible > 0) {
    $alertes[] = [
        'type' => 'warning',
        'icon' => 'fas fa-exclamation-triangle',
        'title' => 'Stock faible',
        'message' => "$stock_faible produit(s) en stock faible.",
        'action' => 'stock.php',
        'action_text' => 'Voir le stock'
    ];
}

if ($rupture_stock > 0) {
    $alertes[] = [
        'type' => 'danger',
        'icon' => 'fas fa-times-circle',
        'title' => 'Rupture de stock',
        'message' => "$rupture_stock produit(s) en rupture de stock.",
        'action' => 'stock.php',
        'action_text' => 'Voir le stock'
    ];
}

if ($nb_credits_en_attente > 0) {
    $alertes[] = [
        'type' => 'info',
        'icon' => 'fas fa-credit-card',
        'title' => 'Crédits en attente',
        'message' => "$nb_credits_en_attente crédit(s) en attente pour " . number_format($total_credits_en_attente, 2) . " USD.",
        'action' => '#credits-section',
        'action_text' => 'Voir les crédits'
    ];
}

if ($demandes_attente > 0) {
    $alertes[] = [
        'type' => 'info',
        'icon' => 'fas fa-clipboard-list',
        'title' => 'Demandes de besoins',
        'message' => "$demandes_attente demande(s) de réapprovisionnement en attente.",
        'action' => '#demandes-section',
        'action_text' => 'Voir les demandes'
    ];
}

// Vérifier les méthodes de paiement
try {
    $stmt = $pdo->query("SELECT COUNT(*) as nb_paiements FROM config_paiement WHERE actif = 1");
    $nbPaiementsActifs = intval($stmt->fetch()['nb_paiements'] ?? 0);

    if ($nbPaiementsActifs == 0) {
        $alertes[] = [
            'type' => 'danger',
            'icon' => 'fas fa-exclamation-triangle',
            'title' => 'Configuration paiement',
            'message' => 'Aucune méthode de paiement configurée pour la boutique.',
            'action' => 'admin_paiement.php',
            'action_text' => 'Configurer'
        ];
    }
} catch (Exception $e) {
    // Table config_paiement n'existe peut-être pas encore
    $alertes[] = [
        'type' => 'warning',
        'icon' => 'fas fa-database',
        'title' => 'Configuration requise',
        'message' => 'La configuration de paiement doit être initialisée.',
        'action' => 'admin_paiement.php',
        'action_text' => 'Configurer'
    ];
}

    // Toutes les demandes (pour historique)
    $stmt = $pdo->prepare("
        SELECT d.*, m.nom, m.dosage, u.username as demandeur 
        FROM demandes_besoins d 
        JOIN medicaments m ON d.id_medicament = m.id 
        JOIN users u ON d.user_id = u.id 
        ORDER BY d.date_demande DESC
    ");
    $stmt->execute();
    $toutesDemandes = $stmt->fetchAll();
?>