<?php
require_once 'functions.php';
requireLogin();

if (!isset($_GET['vente_id'])) {
    die('ID de vente manquant.');
}

$vente_id = intval($_GET['vente_id']);

$pdo = getDB();

// Récupérer la vente
$stmt = $pdo->prepare("SELECT * FROM ventes WHERE id = ?");
$stmt->execute([$vente_id]);
$vente = $stmt->fetch();

if (!$vente) {
    die('Vente non trouvée.');
}

// Récupérer les détails
$stmt = $pdo->prepare("SELECT d.*, m.nom FROM details_vente d JOIN medicaments m ON d.id_medicament = m.id WHERE d.id_vente = ?");
$stmt->execute([$vente_id]);
$details = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reçu - MAGVIT</title>
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <link rel="icon" type="image/png" href="favicon.png">
    <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png">
    <link rel="manifest" href="site.webmanifest">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-orange: #FF8C00;
            --secondary-black: #000000;
            --accent-orange: #FFA500;
            --dark-color: #1a1a1a;
            --white: #ffffff;
        }
        body {
            font-family: 'Courier New', Courier, monospace;
            background-color: #f5f5f5;
            padding: 20px;
        }
        .receipt {
            background: var(--white);
            max-width: 80mm;
            margin: 0 auto;
            padding: 20px;
            border: 1px solid #ddd;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .receipt-header {
            text-align: center;
            border-bottom: 2px dashed #333;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }
        .receipt-header h4 {
            margin: 0;
            font-weight: bold;
        }
        .receipt-header p {
            margin: 5px 0 0;
            font-size: 18px;
        }
        .receipt-info {
            margin-bottom: 15px;
            font-size: 15px;
        }
        .receipt-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .receipt-table th, .receipt-table td {
            padding: 5px;
            text-align: left;
            font-size: 15px;
        }
        .receipt-table th {
            border-bottom: 1px solid #333;
        }
        .receipt-total {
            text-align: right;
            font-size: 22px;
            font-weight: bold;
            border-top: 2px dashed #333;
            padding-top: 15px;
        }
        .receipt-footer {
            text-align: center;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 2px dashed #333;
            font-size: 12px;
        }
        .action-buttons {
            text-align: center;
            margin-top: 20px;
        }
        .btn-print {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-blue) 100%);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
        }
        .btn-print:hover {
            opacity: 0.9;
        }
        @media print {
            body * {
                visibility: hidden;
            }
            .receipt, .receipt * {
                visibility: visible;
            }
            .receipt {
                position: absolute;
                left: 0;
                top: 0;
                box-shadow: none;
                border: none;
            }
            .action-buttons {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="receipt">
         <div class="receipt-header">
             <div style="margin-bottom: 10px;">
                 <img src="logo.jpeg" alt="Logo" style="max-width: 100px; max-height: 80px;">
             </div>
              <h4><i class="fas fa-shopping-bag"></i> MAGVIT</h4>
            <p>RCCM: CD/GOM/RCCM 22-A-01532 </br>
            id. Nat: 19-G4701-N38514L</br>
            
               +243 991 507 299, 994 230 236 </br>
        
            
                E-mail: rachelkindja@gmail.com</br>
            </p>
            <p>Facture N°: <?php echo str_pad($vente_id, 5, '0', STR_PAD_LEFT); ?></p>
        </div>
        
        <div class="receipt-info">
            <p><strong>Client:</strong> <?php echo htmlspecialchars($vente['nom_acheteur'] ?: 'Anonyme'); ?></p>
            <p><strong>Date:</strong> <?php echo date('d/m/Y H:i', strtotime($vente['date_vente'])); ?></p>
            <p><strong>Opérateur:</strong> <?php echo htmlspecialchars($_SESSION['username'] ?? 'Système'); ?></p>
            <p><strong>Type de paiement:</strong> <?php echo $vente['type_paiement'] === 'credit' ? 'Crédit' : 'Cash'; ?></p>
            <?php if ($vente['type_paiement'] === 'credit'): ?>
            <p><strong>Statut:</strong> 
                <?php if ($vente['statut_paiement'] === 'paye'): ?>
                    <span class="badge bg-success">Payé</span>
                <?php else: ?>
                    <span class="badge bg-warning">En attente</span>
                <?php endif; ?>
            </p>
            <?php if ($vente['statut_paiement'] === 'paye' && $vente['date_paiement']): ?>
            <p><strong>Date de paiement:</strong> <?php echo date('d/m/Y H:i', strtotime($vente['date_paiement'])); ?></p>
            <?php endif; ?>
            <?php endif; ?>
        </div>

        <table class="receipt-table">
            <thead>
                <tr>
                    <th>Produit</th>
                    <th>Qté</th>
                    <th>Prix</th>
                    <th>Type</th>
                    <th>Total</th>
                    <th>Bénéfice</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($details as $detail): 
                    $bénéfice = $detail['prix_au_moment'] - ($detail['prix_achat'] ?? 0);
                    $total_bénéfice = $bénéfice * $detail['qte_vendue'];
                    $type_prix_label = isset($detail['type_prix']) && $detail['type_prix'] === 'gros' ? 'Gros' : 'Détail';
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($detail['nom']); ?></td>
                    <td><?php echo $detail['qte_vendue']; ?></td>
                    <td><?php echo number_format($detail['prix_au_moment'], 0); ?> $</td>
                    <td><?php echo $type_prix_label; ?></td>
                    <td><?php echo number_format($detail['qte_vendue'] * $detail['prix_au_moment'], 0); ?> $</td>
                    <td><?php echo number_format($total_bénéfice, 0); ?> $</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="receipt-total">
            TOTAL: <?php echo number_format($vente['total_usd'], 0); ?> $
        </div>
        
        <?php if ($vente['type_paiement'] === 'credit' && $vente['statut_paiement'] === 'en_attente'): ?>
        <div style="background: #fff3cd; padding: 10px; border-radius: 5px; text-align: center; margin: 15px 0;">
            <strong>⚠️ FACTURE PROVISOIRE - CRÉDIT</strong><br>
            <small>Cette facture n'est pas définitive. Elle le sera uniquement après le règlement complet.</small>
        </div>
        <?php endif; ?>

        <div class="receipt-footer">
            <p>
                Une marchandise vendue n'est ni reprise ni retournée</br>
                Merci pour votre achat!</br>
                Conservez ce reçu comme preuve d'achat</br>
                A</br>
                Goma
            </p>
        </div>

        <div class="action-buttons">
            <button class="btn-print" onclick="window.print()">
                <i class="fas fa-print me-2"></i>Imprimer le reçu
            </button>
            <br><br>
            <a href="pos.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Nouvelle vente
            </a>
        </div>
    </div>

    <script>
        // Impression automatique au chargement de la page
        window.onload = function() {
            // Petit délai pour s'assurer que tout est chargé
            setTimeout(function() {
                // Lancer l'impression automatiquement
                window.print();
            }, 500);
        };
    </script>
</body>
</html>
