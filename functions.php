<?php
require_once 'config.php';

// Démarrer la session si pas déjà démarrée
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Fonction pour obtenir la connexion PDO
function getDB() {
    global $pdo;
    return $pdo;
}

// Fonction pour vérifier si l'utilisateur est connecté
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Fonction pour vérifier le rôle
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

// Fonction pour vérifier si l'utilisateur est bloqué
function isBlocked() {
    global $pdo;
    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("SELECT is_blocked FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $result = $stmt->fetch();
        return $result['is_blocked'] == 1;
    }
    return false;
}

// Fonction pour vérifier si l'utilisateur est connecté et non bloqué (pour les requêtes AJAX)
function requireLogin($ajax = false) {
    if (!isLoggedIn()) {
        if ($ajax) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Vous devez être connecté pour effectuer cette action'
            ]);
            exit;
        }
        header('Location: login.php');
        exit;
    }
    
    if (isBlocked()) {
        session_destroy();
        if ($ajax) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Votre compte a été bloqué par un administrateur'
            ]);
            exit;
        }
        header('Location: login.php?blocked=1');
        exit;
    }
}

// Fonction pour vérifier si l'utilisateur est admin (pour les requêtes AJAX)
function requireAdmin($ajax = false) {
    if (!hasRole('admin')) {
        if ($ajax) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Vous devez être administrateur pour effectuer cette action'
            ]);
            exit;
        }
        header('Location: index.php');
        exit;
    }
}

// Fonction pour nettoyer les entrées
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

/**
 * Envoie un email de confirmation de vente à l'utilisateur
 * @param int $vente_id ID de la vente
 * @param PDO $pdo Connexion DB
 * @return bool Succès envoi
 */
function sendSaleEmail($vente_id, $pdo) {
    require_once 'vendor/autoload.php';
    
    // Récupérer détails vente
    $stmt = $pdo->prepare("SELECT v.*, u.email, u.username FROM ventes v LEFT JOIN users u ON v.user_id = u.id WHERE v.id = ?");
    $stmt->execute([$vente_id]);
    $vente = $stmt->fetch();
    
    if (!$vente || empty($vente['email'])) {
        return false; // Pas d'email user
    }
    
    // Détails produits
    $stmt = $pdo->prepare("SELECT d.*, m.nom, m.dosage FROM details_vente d JOIN medicaments m ON d.id_medicament = m.id WHERE d.id_vente = ?");
    $stmt->execute([$vente_id]);
    $details = $stmt->fetchAll();
    
    // PHPMailer
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    try {
        // Serveur
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        
        // Destinataires
        $mail->setFrom(FROM_EMAIL, FROM_NAME);
        $mail->addAddress($vente['email'], $vente['username']);
        
        // Contenu
        $mail->isHTML(true);
        $mail->Subject = 'Confirmation Vente #' . str_pad($vente_id, 5, '0', STR_PAD_LEFT);
        
        $html = '<h2>✅ Confirmation de Vente</h2>';
        $html .= '<p>Bonjour ' . htmlspecialchars($vente['username']) . ',</p>';
        $html .= '<p>Votre vente a été enregistrée avec succès.</p>';
        $html .= '<table border="1" cellpadding="10" style="border-collapse: collapse;">';
        $html .= '<tr><th>Produit</th><th>Qté</th><th>Prix</th><th>Total</th></tr>';
        foreach ($details as $item) {
            $html .= '<tr>';
            $html .= '<td>' . htmlspecialchars($item['nom']) . ' (' . htmlspecialchars($item['dosage']) . ')</td>';
            $html .= '<td>' . $item['qte_vendue'] . '</td>';
            $html .= '<td>' . number_format($item['prix_au_moment'], 2) . ' $</td>';
            $html .= '<td>' . number_format($item['qte_vendue'] * $item['prix_au_moment'], 2) . ' $</td>';
            $html .= '</tr>';
        }
        $html .= '<tr style="font-weight: bold;"><td colspan="3">TOTAL</td><td>' . number_format($vente['total_usd'], 2) . ' $</td></tr>';
        $html .= '</table>';
        $html .= '<p><strong>Client:</strong> ' . htmlspecialchars($vente['nom_acheteur'] ?: 'Anonyme') . '</p>';
        $html .= '<p><strong>Paiement:</strong> ' . ucfirst($vente['type_paiement']) . '</p>';
        $html .= '<hr>';
        $html .= '<p>Cordialement,<br>Ets. la grace | AGROVET</p>';
        
        $mail->Body = $html;
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('PHPMailer Error: ' . $mail->ErrorInfo);
        return false;
    }
}

/**
 * Envoie alerte admin pour différents types
 * @param string $type credits|stock|expiration|reappro|mouvements
 * @param array $data Données alerte
 * @param PDO $pdo
 * @return bool
 */
function sendAdminAlert($type, $data, $pdo) {
    require_once 'vendor/autoload.php';
    
    // Récup admin email
    $stmt = $pdo->prepare("SELECT email FROM users WHERE role = 'admin' LIMIT 1");
    $stmt->execute();
    $admin = $stmt->fetch();
    if (!$admin || empty($admin['email'])) return false;
    
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USER;
        $mail->Password = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;
        
        $mail->setFrom(FROM_EMAIL, FROM_NAME);
        $mail->addAddress($admin['email'], 'Admin AGROVET');
        
        $mail->isHTML(true);
        
        switch ($type) {
            case 'credits':
                $mail->Subject = '🚨 ALERTE: ' . $data['nb'] . ' Crédits en attente (' . number_format($data['total'], 2) . ' $)';
                $html = '<h2>🚨 Crédits en attente</h2><p>' . $data['nb'] . ' ventes crédit (' . number_format($data['total'], 2) . ' $) nécessitent suivi.</p><a href="credits.php">Voir</a>';
                break;
            case 'stock':
                $mail->Subject = '⚠️ Ruptures stock: ' . count($data) . ' produits';
                $html = '<h2>⚠️ Ruptures Stock</h2><ul>';
                foreach ($data as $prod) $html .= '<li>' . htmlspecialchars($prod['nom']) . ' (stock: ' . $prod['qte_stock'] . ')</li>';
                $html .= '</ul>';
                break;
            case 'expiration':
                $mail->Subject = '⏰ ' . count($data) . ' produits expirent bientôt';
                $html = '<h2>⏰ Proche Expiration</h2><ul>';
                foreach ($data as $prod) $html .= '<li>' . htmlspecialchars($prod['nom']) . ' expire ' . $prod['days'] . ' jours</li>';
                $html .= '</ul>';
                break;
            case 'reappro':
                $mail->Subject = '📋 ' . $data['nb'] . ' demandes réappro en attente';
                $html = '<h2>📋 Demandes Réappro</h2><p>' . $data['nb'] . ' demandes à traiter.</p>';
                break;
            case 'mouvements':
                $mail->Subject = '📦 ' . $data['nb'] . ' nouveaux mouvements stock';
                $html = '<h2>📦 Mouvements Stock</h2><p>' . $data['nb'] . ' mouvements aujourd\'hui.</p>';
                break;
            default:
                return false;
        }
        
        $mail->Body = $html;
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Admin Alert Error: ' . $e->getMessage());
        return false;
    }
}
?>

