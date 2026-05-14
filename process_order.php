<?php
session_start();
require_once 'config.php';
require_once 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Rediriger si panier vide
if (!isset($_SESSION['panier']) || empty($_SESSION['panier'])) {
    header('Location: panier.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: checkout.php');
    exit;
}

// Fonction de validation
function validateInput($data) {
    $errors = [];

    if (empty(trim($data['nom']))) $errors[] = "Le nom est requis";
    if (empty(trim($data['prenom']))) $errors[] = "Le prénom est requis";
    if (empty(trim($data['email'])) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = "Email invalide";
    if (empty(trim($data['telephone']))) $errors[] = "Le téléphone est requis";
    if (empty(trim($data['adresse']))) $errors[] = "L'adresse est requise";
    if (empty($data['mode_paiement']) || !in_array($data['mode_paiement'], ['maintenant', 'livraison'])) $errors[] = "Mode de paiement invalide";

    return $errors;
}

// Calculer le total
function calculerTotal($panier, $pdo) {
    $total = 0;
    if (!empty($panier)) {
        $ids = array_keys($panier);
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $pdo->prepare("SELECT id, prix_detail FROM medicaments WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $products = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        foreach ($panier as $id => $qty) {
            if (isset($products[$id])) {
                $total += $products[$id] * $qty;
            }
        }
    }
    return $total;
}

// Gestion de l'upload de fichier
function uploadProof($file) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $allowedTypes = ['image/jpeg', 'image/png', 'application/pdf'];
    if (!in_array($file['type'], $allowedTypes)) {
        return null;
    }

    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('proof_') . '.' . $extension;
    $filepath = 'uploads/' . $filename;

    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return $filepath;
    }

    return null;
}

// Fonction de géolocalisation d'adresse
function geolocateAddress($address) {
    // Utiliser Nominatim (OpenStreetMap) pour la géolocalisation
    $encodedAddress = urlencode($address . ', Côte d\'Ivoire');
    $url = "https://nominatim.openstreetmap.org/search?format=json&q={$encodedAddress}&limit=1";

    $context = stream_context_create([
        'http' => [
            'timeout' => 10,
            'user_agent' => 'PharmaGO/1.0'
        ]
    ]);

    $response = @file_get_contents($url, false, $context);

    if ($response) {
        $data = json_decode($response, true);
        if (!empty($data) && isset($data[0]['lat']) && isset($data[0]['lon'])) {
            return [
                'latitude' => floatval($data[0]['lat']),
                'longitude' => floatval($data[0]['lon'])
            ];
        }
    }

    // Valeurs par défaut pour Abidjan si géolocalisation échoue
    return [
        'latitude' => 5.3167,
        'longitude' => -4.0333
    ];
}

// Fonction d'envoi d'email
function sendOrderEmail($orderData, $products, $positionToken = null, $hasGpsLocation = false) {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USER;
        $mail->Password = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;

        $mail->setFrom(FROM_EMAIL, FROM_NAME);
        $mail->addAddress($orderData['email'], $orderData['nom'] . ' ' . $orderData['prenom']);
        $mail->addReplyTo(REPLY_TO_EMAIL);

        $mail->isHTML(true);
        $mail->Subject = 'Confirmation de votre commande - Ets. la grace | AGROVET';

        $body = "
        <h2>Merci pour votre commande !</h2>
        <p>Bonjour {$orderData['nom']} {$orderData['prenom']},</p>
        <p>Votre commande n°{$orderData['id']} a été enregistrée avec succès.</p>

        <h3>Détails de la commande :</h3>
        <ul>";

        foreach ($products as $product) {
            $body .= "<li>{$product['nom']} - Quantité: {$product['quantite']} - Prix: " . number_format($product['prix_unitaire'] * $product['quantite'], 2) . " USD</li>";
        }

        $body .= "</ul>
        <p><strong>Total: " . number_format($orderData['total'], 2) . " USD</strong></p>
        <p><strong>Mode de paiement:</strong> " . ($orderData['mode_paiement'] == 'maintenant' ? 'Paiement immédiat' : 'Paiement à la livraison') . "</p>
        <p><strong>Adresse de livraison:</strong> {$orderData['adresse_livraison']}</p>
        <p><strong>Téléphone:</strong> {$orderData['telephone']}</p>";

        if ($hasGpsLocation) {
            $body .= "<p><strong><i class=\"fas fa-check-circle text-success\"></i> Position GPS capturée:</strong> Coordonnées précises enregistrées pour une livraison optimale.</p>";
        }

        if ($orderData['notes']) {
            $body .= "<p><strong>Notes:</strong> {$orderData['notes']}</p>";
        }

        $body .= "
        <p>Nous vous contacterons bientôt pour confirmer la livraison.</p>";

        // Ajouter la section de partage de position si token disponible
        if ($positionToken) {
            $shareUrl = "https://" . $_SERVER['HTTP_HOST'] . "/share_position.php?token=" . $positionToken;
            $body .= "

        <div style=\"background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 20px 0;\">
            <h4 style=\"margin-top: 0; color: #1B7F37;\"><i class=\"fas fa-map-marker-alt\"></i> Suivi de livraison en temps réel</h4>
            <p style=\"margin-bottom: 10px;\">Pour nous aider à vous livrer plus rapidement et précisément, vous pouvez partager votre position en temps réel :</p>
            <p style=\"margin-bottom: 10px;\">
                <a href=\"{$shareUrl}\"
                   style=\"background: #1B7F37; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin-right: 10px;\">
                    <i class=\"fas fa-share-alt\"></i> Partager ma position (temps réel)
                </a>
                <a href=\"https://" . $_SERVER['HTTP_HOST'] . "/update_position.php?token=" . $positionToken . "\"
                   style=\"background: #0056B3; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;\">
                    <i class=\"fas fa-edit\"></i> Mettre à jour ma position
                </a>
            </p>
            <small style=\"color: #6c757d;\">
                <i class=\"fas fa-info-circle\"></i> Ce lien est unique à votre commande et sécurisé.
            </small>
        </div>";
        }

        $body .= "
        <p>Cordialement,<br>L'équipe MAGVIT</p>";

        foreach ($products as $product) {
            $body .= "<li>{$product['nom']} - Quantité: {$product['quantite']} - Prix: " . number_format($product['prix_unitaire'] * $product['quantite'], 2) . " USD</li>";
        }

        $body .= "</ul>
        <p><strong>Total: " . number_format($orderData['total'], 2) . " USD</strong></p>
        <p><strong>Mode de paiement:</strong> " . ($orderData['mode_paiement'] == 'maintenant' ? 'Paiement immédiat' : 'Paiement à la livraison') . "</p>
        <p><strong>Adresse de livraison:</strong> {$orderData['adresse_livraison']}</p>
        <p><strong>Téléphone:</strong> {$orderData['telephone']}</p>";

        if ($orderData['notes']) {
            $body .= "<p><strong>Notes:</strong> {$orderData['notes']}</p>";
        }

        $body .= "
        <p>Nous vous contacterons bientôt pour confirmer la livraison.</p>

        <div style=\"background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 20px 0;\">
            <h4 style=\"margin-top: 0; color: #1B7F37;\"><i class=\"fas fa-map-marker-alt\"></i> Suivi de livraison en temps réel</h4>
            <p style=\"margin-bottom: 10px;\">Pour nous aider à vous livrer plus rapidement et précisément, vous pouvez partager votre position en temps réel :</p>
            <p style=\"margin-bottom: 0;\">
                <a href=\"https://" . $_SERVER['HTTP_HOST'] . "/share_position.php?token=" . $positionToken . "\"
                   style=\"background: #1B7F37; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;\">
                    <i class=\"fas fa-share-alt\"></i> Partager ma position
                </a>
            </p>
            <small style=\"color: #6c757d;\">
                <i class=\"fas fa-info-circle\"></i> Ce lien est unique à votre commande et sécurisé.
            </small>
        </div>

        <p>Cordialement,<br>L'équipe Ets. la grace | AGROVET</p>";

        $mail->Body = $body;
        $mail->AltBody = strip_tags($body);

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Erreur envoi email: " . $mail->ErrorInfo);
        return false;
    }
}

$panier = $_SESSION['panier'];
$sousTotal = calculerTotal($panier, $pdo); // Total des produits uniquement
$fraisLivraison = 1.5; // Frais de livraison fixes
$total = $sousTotal + $fraisLivraison; // Total final avec livraison
$errors = validateInput($_POST);

if (!empty($errors)) {
    $_SESSION['checkout_errors'] = $errors;
    header('Location: checkout.php');
    exit;
}

// Gérer l'upload de la preuve si paiement maintenant
$preuvePath = null;
if ($_POST['mode_paiement'] === 'maintenant') {
    $preuvePath = uploadProof($_FILES['preuve_paiement'] ?? null);
    if (!$preuvePath) {
        $_SESSION['checkout_errors'] = ["Erreur lors de l'upload de la preuve de paiement"];
        header('Location: checkout.php');
        exit;
    }
}

try {
    $pdo->beginTransaction();

    // Géolocaliser l'adresse de livraison
    $address = trim($_POST['adresse']);
    $coordinates = geolocateAddress($address);

    // Générer un token unique pour le partage de position
    $positionToken = bin2hex(random_bytes(32));

    // Récupérer les coordonnées GPS du client si fournies
    $clientLat = isset($_POST['client_latitude']) && !empty($_POST['client_latitude']) ? floatval($_POST['client_latitude']) : null;
    $clientLng = isset($_POST['client_longitude']) && !empty($_POST['client_longitude']) ? floatval($_POST['client_longitude']) : null;

    // Insérer la commande
    $stmt = $pdo->prepare("
        INSERT INTO commandes_client
        (client_nom, client_prenom, client_email, client_telephone, adresse_livraison, latitude, longitude, position_client_lat, position_client_lng, total, mode_paiement, notes, position_token)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        trim($_POST['nom']),
        trim($_POST['prenom']),
        trim($_POST['email']),
        trim($_POST['telephone']),
        $address,
        $coordinates['latitude'],
        $coordinates['longitude'],
        $clientLat,
        $clientLng,
        $total,
        $_POST['mode_paiement'],
        trim($_POST['notes'] ?? ''),
        $positionToken
    ]);

    $orderId = $pdo->lastInsertId();

    // Insérer les détails de commande
    $stmt = $pdo->prepare("
        INSERT INTO details_commande (commande_id, medicament_id, quantite, prix_unitaire)
        VALUES (?, ?, ?, ?)
    ");

    $products = [];
    foreach ($panier as $medicamentId => $qty) {
        // Récupérer le prix
        $priceStmt = $pdo->prepare("SELECT prix_detail, nom FROM medicaments WHERE id = ?");
        $priceStmt->execute([$medicamentId]);
        $product = $priceStmt->fetch();

        if ($product) {
            $stmt->execute([$orderId, $medicamentId, $qty, $product['prix_detail']]);
            $products[] = [
                'nom' => $product['nom'],
                'quantite' => $qty,
                'prix_unitaire' => $product['prix_detail']
            ];

            // Mettre à jour le stock
            $updateStmt = $pdo->prepare("UPDATE medicaments SET qte_stock = qte_stock - ? WHERE id = ?");
            $updateStmt->execute([$qty, $medicamentId]);
        }
    }

    // Insérer le paiement si applicable
    if ($_POST['mode_paiement'] === 'maintenant' && $preuvePath) {
        $methodePaiementId = (int)$_POST['methode_paiement_id'];

        // Récupérer les détails de la méthode de paiement
        $methodStmt = $pdo->prepare("SELECT * FROM config_paiement WHERE id = ?");
        $methodStmt->execute([$methodePaiementId]);
        $method = $methodStmt->fetch();

        if ($method) {
            $paymentStmt = $pdo->prepare("
                INSERT INTO paiements (commande_id, montant, methode, numero_paiement, preuve_paiement)
                VALUES (?, ?, ?, ?, ?)
            ");
            $paymentStmt->execute([$orderId, $total, $method['type'], $method['numero'], $preuvePath]);
        }
    }

    // Insérer dans livraison
    $livraisonStmt = $pdo->prepare("
        INSERT INTO livraison (commande_id)
        VALUES (?)
    ");
    $livraisonStmt->execute([$orderId]);

    $pdo->commit();

    // Envoyer l'email
    $orderData = [
        'id' => $orderId,
        'nom' => $_POST['nom'],
        'prenom' => $_POST['prenom'],
        'email' => $_POST['email'],
        'telephone' => $_POST['telephone'],
        'adresse_livraison' => $_POST['adresse'],
        'total' => $total,
        'mode_paiement' => $_POST['mode_paiement'],
        'notes' => $_POST['notes'] ?? ''
    ];

    sendOrderEmail($orderData, $products, $positionToken, ($clientLat && $clientLng));

    // Vider le panier
    unset($_SESSION['panier']);

    // Rediriger vers page de succès
    $_SESSION['order_success'] = $orderId;
    header('Location: order_success.php');
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Erreur commande: " . $e->getMessage());
    $_SESSION['checkout_errors'] = ["Erreur lors du traitement de la commande"];
    header('Location: checkout.php');
    exit;
}
?>