<?php
require_once 'fpdf/fpdf.php';
require_once 'functions.php';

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

class PDF extends FPDF {
    function Header() {
        $this->SetFont('Arial','B',25);
        $this->Cell(0,10,'Ets. la grace | AGROVET - Facture',0,1,'C');
        $this->Ln(10);
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial','I',18);
        $this->Cell(0,10,'Page '.$this->PageNo().'/{nb}',0,0,'C');
    }
}

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial','',22);

$pdf->Cell(0,10,'Nom de l\'acheteur: ' . htmlspecialchars($vente['nom_acheteur']),0,1);
$pdf->Cell(0,10,'Date: ' . $vente['date_vente'],0,1);
$pdf->Ln(10);

$pdf->SetFont('Arial','B',22);
$pdf->Cell(80,10,'Produit',1);
$pdf->Cell(20,10,'Qté',1);
$pdf->Cell(30,10,'Prix Unitaire',1);
$pdf->Cell(30,10,'Total',1);
$pdf->Ln();

$pdf->SetFont('Arial','',22);
foreach ($details as $detail) {
    $pdf->Cell(80,10,htmlspecialchars($detail['nom']),1);
    $pdf->Cell(20,10,$detail['qte_vendue'],1);
    $pdf->Cell(30,10,number_format($detail['prix_au_moment'], 2) . ' $',1);
    $pdf->Cell(30,10,number_format($detail['qte_vendue'] * $detail['prix_au_moment'], 2) . ' $',1);
    $pdf->Ln();
}

$pdf->SetFont('Arial','B',22);
$pdf->Cell(130,10,'Total',1);
$pdf->Cell(30,10,number_format($vente['total_usd'], 2) . ' $',1);

$pdf->Output('facture_' . $vente_id . '.pdf', 'I');

// Ajouter un script JavaScript pour l'impression automatique
?>
<script>
    // Attendre que le PDF soit chargé puis lancer l'impression
    window.onload = function() {
        setTimeout(function() {
            window.print();
        }, 1000);
    };
</script>