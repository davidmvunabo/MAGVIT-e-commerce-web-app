<?php
session_start();
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['medicament_id'])) {
    $medicament_id = (int)$_POST['medicament_id'];
    $quantite = isset($_POST['quantite']) ? (int)$_POST['quantite'] : 1;

    // Vérifier que le produit existe et est en stock
    $stmt = $pdo->prepare("SELECT qte_stock FROM medicaments WHERE id = ?");
    $stmt->execute([$medicament_id]);
    $product = $stmt->fetch();

    if ($product && $product['qte_stock'] >= $quantite) {
        // Initialiser le panier si nécessaire
        if (!isset($_SESSION['panier'])) {
            $_SESSION['panier'] = [];
        }

        // Ajouter ou mettre à jour la quantité
        if (isset($_SESSION['panier'][$medicament_id])) {
            $_SESSION['panier'][$medicament_id] += $quantite;
        } else {
            $_SESSION['panier'][$medicament_id] = $quantite;
        }

        // Vérifier que la quantité totale ne dépasse pas le stock
        if ($_SESSION['panier'][$medicament_id] > $product['qte_stock']) {
            $_SESSION['panier'][$medicament_id] = $product['qte_stock'];
        }

        // Rediriger vers le panier ou afficher un message
        header('Location: panier.php?success=1');
        exit;
    } else {
        // Produit indisponible
        header('Location: index.php?error=stock');
        exit;
    }
}

// Si accès direct, rediriger vers index
header('Location: index.php');
exit;
?>